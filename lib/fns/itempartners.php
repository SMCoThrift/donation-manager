<?php

namespace DonationManager\itempartners;
use function DonationManager\organizations\{is_orphaned_donation,get_org_transdepts};
use function DonationManager\transdepts\{get_trans_dept_contact};

/**
 * Item partners: providers that pick up only certain donation options (for
 * example, clothing) in a list of orphan zips, without being a partner for
 * the zip.
 *
 * An Organization becomes one under Organization Options → Item-Only
 * Partner. In its zips, for orphaned donations that aren't Expedited
 * (priority) requests:
 *
 * - A donation whose only items are a partner's items (items that are
 *   otherwise marked "no pickup") goes through instead of stopping at the
 *   no-pickup message. It's emailed to the partner instead of the orphaned
 *   donation contacts.
 * - A donation that also has an item we pick up goes to the orphaned
 *   donation contacts as usual, and the partner gets a copy.
 *
 * Fee-based pickup on the pick up dates step works as before. A donation
 * that went to a partner keeps one `_item_partner` meta row per partner
 * Organization ID (for the Dashboard count), and `_item_partner_only` is `1` when the
 * partner's items were all it had: the orphan follow-up email skips those.
 */

const PARTNER_META = '_item_partner';
const ACTIVE_META = 'item_partner_active';
const ONLY_META = '_item_partner_only';

/**
 * Normalizes a zip code for comparison (pickup codes drop leading zeros).
 *
 * @param string $zip The zip code.
 * @return string The zip code without leading zeros.
 */
function normalize_zip( $zip ){
  return ltrim( trim( (string) $zip ), '0' );
}

/**
 * The item-only partners that are turned on: Organizations with Item-Only
 * Partner on (Organization Options → Item-Only Partner). Their items are the
 * Organization's Donation Options, and requests go to their Transportation
 * Department contact (or the Organization's default contact).
 *
 * @return array [ [ 'id', 'name', 'emails' => [], 'items' => [ term IDs ], 'zips' => [ zip => true ] ] ].
 */
function get_partners(){
  static $partners = null;
  if( ! is_null( $partners ) )
    return $partners;

  $partners = [];
  $org_ids = get_posts( [
    'post_type'   => 'organization',
    'post_status' => 'publish',
    'numberposts' => -1,
    'fields'      => 'ids',
    'meta_key'    => 'item_partner_active',
    'meta_value'  => '1',
  ] );

  foreach( $org_ids as $org_id ){
    $items = wp_get_post_terms( $org_id, 'donation_option', [ 'fields' => 'ids' ] );
    $zips = [];
    foreach( preg_split( '/[^0-9]+/', (string) get_post_meta( $org_id, 'item_partner_zip_codes', true ), -1, PREG_SPLIT_NO_EMPTY ) as $zip )
      $zips[ normalize_zip( $zip ) ] = true;

    $emails = [];
    $trans_dept_ids = get_org_transdepts( $org_id );
    if( $trans_dept_ids ){
      $contact = get_trans_dept_contact( $trans_dept_ids[0] );
      $emails[] = $contact['contact_email'];
      if( ! empty( $contact['cc_emails'] ) )
        $emails = array_merge( $emails, preg_split( '/[\s,;]+/', (string) $contact['cc_emails'] ) );
    } else {
      $emails[] = get_field( 'default_trans_dept_contact_contact_email', $org_id );
    }
    $emails = array_values( array_unique( array_filter( array_map( 'trim', $emails ), 'is_email' ) ) );

    if( is_wp_error( $items ) || ! $items || ! $zips || ! $emails )
      continue;

    $partners[] = [
      'id'     => (int) $org_id,
      'name'   => get_the_title( $org_id ),
      'emails' => $emails,
      'items'  => array_map( 'intval', $items ),
      'zips'   => $zips,
    ];
  }

  return $partners;
}

/**
 * The partners that pick up any of these items in this zip.
 *
 * @param string $pickup_code The zip code.
 * @param array  $item_ids    Donation option term IDs.
 * @return array Partners, as get_partners() returns them.
 */
function get_matching_partners( $pickup_code, $item_ids ){
  $zip = normalize_zip( $pickup_code );
  $item_ids = array_map( 'intval', (array) $item_ids );
  if( '' === $zip || ! $item_ids )
    return [];

  $matching = [];
  foreach( get_partners() as $partner ){
    if( isset( $partner['zips'][ $zip ] ) && array_intersect( $item_ids, $partner['items'] ) )
      $matching[] = $partner;
  }
  return $matching;
}

/**
 * Whether any of these items is one we pick up (the donation option's
 * `pickup` field).
 *
 * @param array $item_ids Donation option term IDs.
 * @return bool
 */
function has_pickup_item( $item_ids ){
  foreach( (array) $item_ids as $term_id ){
    if( get_field( 'pickup', 'donation_option_' . (int) $term_id ) )
      return true;
  }
  return false;
}

/**
 * The item partners a donation goes to: orphaned, not an Expedited
 * (priority) request, and with a partner's item in a partner's zip.
 *
 * @param array $donor The donation, as stored in `$_SESSION['donor']`.
 * @return array Partners, as get_partners() returns them.
 */
function get_donor_partners( $donor ){
  if( ! is_array( $donor ) || empty( $donor['items'] ) || empty( $donor['pickup_code'] ) || empty( $donor['trans_dept_id'] ) )
    return [];
  if( isset( $donor['priority'] ) && 1 == $donor['priority'] )
    return [];
  if( isset( $donor['orphan_provider_id'] ) && is_numeric( $donor['orphan_provider_id'] ) )
    return [];
  if( ! is_orphaned_donation( $donor['trans_dept_id'] ) )
    return [];

  return get_matching_partners( $donor['pickup_code'], array_keys( $donor['items'] ) );
}

/**
 * Whether a donation's items are only ones a partner picks up, so it goes to
 * the partner alone.
 *
 * @param array $donor The donation, as stored in `$_SESSION['donor']`.
 * @return bool
 */
function is_partner_only( $donor ){
  return get_donor_partners( $donor ) && ! has_pickup_item( array_keys( $donor['items'] ) );
}

/**
 * Records which partners a donation was sent to.
 *
 * @param int   $donation_id The donation ID.
 * @param array $partners    Partners, as get_partners() returns them.
 * @param bool  $only        Whether the partner's items were all it had.
 */
function record_partners( $donation_id, $partners, $only ){
  $donation_id = (int) $donation_id;
  if( ! $donation_id || ! $partners )
    return;

  $recorded = array_map( 'intval', get_post_meta( $donation_id, PARTNER_META ) );
  foreach( $partners as $partner ){
    if( ! in_array( $partner['id'], $recorded, true ) )
      add_post_meta( $donation_id, PARTNER_META, $partner['id'] );
  }
  update_post_meta( $donation_id, ONLY_META, $only? 1 : 0 );
}

/**
 * Requests sent to each partner between two dates.
 *
 * @param string $start First day, Y-m-d.
 * @param string $end   Last day, Y-m-d.
 * @return array Partner Organization ID => [ 'total', 'only' ].
 */
function get_counts( $start, $end ){
  global $wpdb;

  $rows = $wpdb->get_results( $wpdb->prepare(
    "SELECT m.meta_value AS org_id, COUNT(*) AS total, SUM( IF( o.meta_value = '1', 1, 0 ) ) AS only
    FROM {$wpdb->postmeta} AS m
    INNER JOIN {$wpdb->posts} AS p ON p.ID = m.post_id
    LEFT JOIN {$wpdb->postmeta} AS o ON o.post_id = m.post_id AND o.meta_key = %s
    WHERE m.meta_key = %s AND p.post_type = 'donation' AND p.post_status = 'publish'
      AND p.post_date >= %s AND p.post_date < %s
    GROUP BY m.meta_value",
    ONLY_META, PARTNER_META, $start . ' 00:00:00', date( 'Y-m-d', strtotime( $end . ' +1 day' ) ) . ' 00:00:00'
  ), ARRAY_A );

  $counts = [];
  foreach( (array) $rows as $row )
    $counts[ (int) $row['org_id'] ] = [ 'total' => (int) $row['total'], 'only' => (int) $row['only'] ];
  return $counts;
}

/**
 * Lets Donations → All Donations list only donations sent to an item partner
 * (`&donman_item_partner=<org ID>`), for the link on the Dashboard widget.
 *
 * @param \WP_Query $query The query.
 */
function filter_partner_donations( $query ){
  if( ! is_admin() || ! $query->is_main_query() || empty( $_GET['donman_item_partner'] ) || 'donation' != $query->get( 'post_type' ) )
    return;
  $query->set( 'meta_query', [ [ 'key' => PARTNER_META, 'value' => absint( $_GET['donman_item_partner'] ) ] ] );
}
add_action( 'pre_get_posts', __NAMESPACE__ . '\\filter_partner_donations' );
