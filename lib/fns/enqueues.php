<?php

namespace DonationManager\enqueues;

function enqueue_scripts(){

  if( isset( $_SESSION['donor']['form'] ) ){
      switch( $_SESSION['donor']['form'] ) {
          case 'contact-details':
              wp_register_script( 'jquery-mask-plugin', DONMAN_PLUGIN_URL . 'lib/components/vendor/jquery-mask-plugin/dist/jquery.mask.min.js', ['jquery'] );
              wp_enqueue_script( 'contactdetails', DONMAN_PLUGIN_URL . 'lib/js/contactdetails.js', ['jquery','jquery-mask-plugin'] );
          break;

          case 'select-preferred-pickup-dates':
              enqueue_datepicker( isset( $_SESSION['donor']['org_id'] )? $_SESSION['donor']['org_id'] : null );
          break;
      } // switch( $_SESSION['donor']['form'] )
  } // if( isset( $_SESSION['donor']['form'] ) )

  

  // Remove Dashicons on the frontend
  if (!is_admin() && !is_user_logged_in()) {
    wp_dequeue_style('dashicons');
    wp_deregister_style('dashicons');
  }  

  if( is_user_logged_in() ) {
    wp_enqueue_style( 'user-dashboard', DONMAN_PLUGIN_URL . 'lib/css/user-dashboard.css', null, filemtime( DONMAN_PLUGIN_PATH . 'lib/css/user-dashboard.css' ) );
    wp_enqueue_script( 'userportal', DONMAN_PLUGIN_URL . 'lib/js/userportal.js');
  }

  if( ! wp_script_is( 'jquery', 'done' ) )
  wp_enqueue_script( 'jquery' );
 if(defined('DM_GOOGLE_MAPS_API_KEY')){
  	wp_register_script( 'googlemaps', 'https://maps.googleapis.com/maps/api/js?key=' . DM_GOOGLE_MAPS_API_KEY, null, '1.0', true ); // &callback=initMap
 }
  wp_register_script( 'donors-by-zipcode', DONMAN_PLUGIN_URL . 'lib/js/donors-by-zipcode.js', ['googlemaps'], filemtime( DONMAN_PLUGIN_PATH . 'lib/js/donors-by-zipcode.js' ), true );

  $zipCodeMapsUrl = 'https://zipcodes.pickupmydonation.com/zipcodes/' ;
  wp_localize_script( 'donors-by-zipcode', 'wpvars', [ 'zipCodeMapsUrl' => $zipCodeMapsUrl ]);

  $dmscripts = file_get_contents( DONMAN_PLUGIN_PATH . 'lib/js/scripts.js' );
  wp_add_inline_script( 'jquery', $dmscripts );
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_scripts', 101 );

/**
 * Which pickup dates an organization takes: its pickup days of the week and
 * the earliest and latest date a donor can choose. The donation form's date
 * picker and the priority upgrade page both use these.
 *
 * @param int|null $org_id Organization ID. Without one, the defaults apply.
 * @return array [ 'dow' => int[] (0-6, Sun-Sat), 'min' => \DateTime, 'max' => \DateTime ].
 */
function get_pickup_date_settings( $org_id = null ){
  // Default pickup days are Mon-Sat:
  $pickup_dow = array( 1, 2, 3, 4, 5, 6 );

  // Default scheduling interval is 24hrs which is 2 days for the purposes of our date picker
  $scheduling_interval = 2;

  if( is_numeric( $org_id ) ) {
      $pickup_dow_array = array_unique( (array) get_field( 'pickup_settings_pickup_dates', $org_id ) );

      /**
       * BUGFIX: Pickup Days of the Week were stored as strings in PMD 2.0.
       * In PMD 3.0, we store these values as numbers (0-6 for Sun-Sat).
       * However, we still have some old string values from importing PMD 2.0
       * orgs. The follow code accounts for this by discarding the values
       * saved for the Org and using the default values above.
       */
      if( isset( $pickup_dow_array ) && is_array( $pickup_dow_array ) && isset( $pickup_dow_array[0] ) && ! is_numeric( $pickup_dow_array[0] ) )
        unset( $pickup_dow_array );

      if( isset( $pickup_dow_array[0] ) && is_array( $pickup_dow_array[0] ) && ( 0 == count( $pickup_dow_array[0] ) ) )
          unset( $pickup_dow_array ); // No pickup days set for org, skip $pickup_dow_array processing b/c it is empty!

      if( isset( $pickup_dow_array ) && is_array( $pickup_dow_array ) && 0 < count( $pickup_dow_array ) ){
          $pickup_dow = array();
          foreach( $pickup_dow_array as $day ){
              $pickup_dow[] = intval( $day );
          }
      }

      $scheduling_interval = get_field( 'pickup_settings_minimum_scheduling_interval', $org_id );
  }

  if( empty( $scheduling_interval ) || ! is_numeric( $scheduling_interval ) )
      $scheduling_interval = 2;

  $min = new \DateTime();
  $min->add( new \DateInterval( 'P' . $scheduling_interval . 'D' ) );
  $min->setTime( 0, 0 );
  $max = clone $min;
  $max->add( new \DateInterval( 'P90D' ) );

  return [ 'dow' => $pickup_dow, 'min' => $min, 'max' => $max ];
}

/**
 * Loads the pickup date picker (lib/js/gl-datepicker.js), which turns every
 * `.date` input on the page into a calendar of the organization's dates.
 *
 * @param int|null $org_id Organization ID.
 */
function enqueue_datepicker( $org_id = null ){
  wp_enqueue_style( 'gl-datepicker', DONMAN_PLUGIN_URL . 'lib/css/glDatePicker.pmd.css' );
  wp_enqueue_script( 'gl-datepicker', DONMAN_PLUGIN_URL . 'lib/js/glDatePicker.min.js', ['jquery'], filemtime( DONMAN_PLUGIN_PATH . '/lib/js/glDatePicker.min.js' ) );
  wp_enqueue_script( 'gl-datepicker-init', DONMAN_PLUGIN_URL . 'lib/js/gl-datepicker.js', ['gl-datepicker'], filemtime( DONMAN_PLUGIN_PATH . '/lib/js/gl-datepicker.js' ) );

  $settings = get_pickup_date_settings( $org_id );
  $min = $settings['min'];
  $max = $settings['max'];
  wp_localize_script( 'gl-datepicker-init', 'vars', [
      'minPickUp0' => $min->format( 'Y' ),
      'minPickUp1' => $min->format( 'n' ) - 1,
      'minPickUp2' => $min->format( 'j' ),
      'maxPickUp0' => $max->format( 'Y' ),
      'maxPickUp1' => $max->format( 'n' ) - 1,
      'maxPickUp2' => $max->format( 'j' ),
      'pickup_dow' => $settings['dow'],
  ] );
}
