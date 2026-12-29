# Donation Manager

**Contributors:** TheWebist \
**Tags:** donations, CPT \
**Requires at least:** 6.5.0 \
**Tested up to:** 6.8.3 \
**Requires PHP:** 8.1 \
**Stable tag:** 5.15.2 \
**License:** GPLv2 or later \
**License URI:** https://www.gnu.org/licenses/gpl-2.0.html

A complete donation intake system for WordPress.

## Changelog

### 5.15.2

* Partner API posts that get "403 Forbidden" are now retried, like timeouts and server errors (up to three attempts over about 35 minutes). On December 28, 1-800-GOT-JUNK's API returned 403s on and off for two hours while accepting other leads, and the 18 leads it refused were never retried.

### 5.15.1

* Fixed a crash on the "Describe Your Donation" step: when the form came back with an error (for example, no description) and the posted donation options were missing an entry, PHP threw a TypeError and the donor's submission failed.

### 5.15.0

* Item-only partners: an Organization with Item-Only Partner on (Organization Options) picks up only its own Donation Options, such as clothing, in a list of orphan zips, without becoming the partner for them. In those zips, a donation with only its items goes on past the "no pick up" message and is sent to that Organization instead of the orphaned donation contacts. A donation that also has items we pick up goes to the orphaned donation contacts as usual, and the Organization gets a copy that names its items. Expedited (priority) requests are unchanged. Set up first for Good Steward (clothing).
* The donor's confirmation names the item-only partner, and the orphan follow-up email skips donations that went only to one (logged as "item partner only").
* New "Item Partner Requests" Dashboard widget: requests sent to each item-only partner for the last 30 days, this month, last month and all time, and how many had only its items. Each partner links to its donations.

### 5.14.1

* Compiled templates (`lib/templates/compiled/`) are no longer tracked: each site builds its own from the `.hbs` files. Recompiled copies left production's Composer checkout dirty, which stopped the 5.14.0 deploy from updating the plugin.
* Removed the MailHog workarounds that shortened email subjects to 40 characters and swapped the donor confirmation's subject on local `.test` sites. Local copies use Mailpit, which shows full subjects. No change on production.

### 5.14.0

* Priority upgrade page (orphan follow-up email): when any of the donor's original pickup dates is earlier than the partner could now schedule, the page asks for three new dates and times with the donation form's date picker, and the partner gets only the new ones. Donors confirming days after their dates had passed sent partners leads with dates in the past (1-800-GOT-JUNK flagged two on 2026-12-10). The original dates are kept in `_priority_upgraded_from_pickup_times`.
* Partners are told when a donation is a follow-up lead: an orange "Follow-up lead" box at the top of the notification email, "(Follow-up Lead)" at the end of its subject, and a "FOLLOW-UP LEAD" section at the top of the 1-800-GOT-JUNK and College Hunks API notes, e.g. "Originally submitted November 30; the donor chose 1-800-GOT-JUNK? on December 8 from our follow-up email."
* The donation form's date picker settings are now shared (`enqueues\get_pickup_date_settings()`, `enqueues\enqueue_datepicker()`). No change to the form.

### 5.13.3

* The contact details step requires a 10-digit phone number, in the browser and on the server. 1-800-GOT-JUNK's API rejects any other length, about a quarter of its failures since 2026-11-19.
* 1-800-GOT-JUNK API posts send the pickup address when the donor gave one different from their home address, and put the home address in the notes. GOT-JUNK checks the address it's sent against its service areas, so donors living outside an area were rejected as "Area Not Serviced" even when the items were inside it.

### 5.13.2

* Security: the College Hunks router no longer writes its whole API request, bearer token included, through `uber_log()`, which printed it in any WP-CLI run that posted to College Hunks.

### 5.13.1

* Fix: partner API posts (1-800-GOT-JUNK, College Hunks) queued while the every-minute cron run was in progress were lost. That run saved back the copy of the `cron` option it read at boot, wiping events added since. About 7% of 1-800-GOT-JUNK posts were never sent from 2026-10-15 to 2026-11-18. WP-CLI and WP-Cron now always read `cron` from the database, and web requests do once they change a cron event.

### 5.13.0

* GA4: a new `priority_partner_donation` event fires on the thank-you page when a donation was sent to a priority partner (the donor picked one, or an orphaned donor accepted fee-based pickup and the zip's priority partners got it by API or email). It carries `partner`, `route` (`direct` or `orphan_fee_based`) and `delivery` (`api` or `email`), for a Google Ads conversion action.
* GA4: `donation_completed` has a new `donation_type` parameter: `priority`, `nonprofit` or `orphan`.
* Each donation sent to a priority partner records the partner in `_priority_partner` post meta, so GA4's count can be checked against ours. Orphan follow-up upgrades are recorded as `followup_upgrade` but fire no GA4 event.
* `is_priority()` no longer fails for an organization with no pickup settings.

### 5.12.2

* Dashboard: the two stats widgets always sit in their columns (stats left, Orphaned Donation Stats right), even for users who saved a different widget order before. Dragging and the move arrows are turned off.

### 5.12.1

* Dashboard: the PickUpMyDonation.com Stats widget is two-thirds wide and the Orphaned Donation Stats widget sits beside it, one-third wide (stacked below 800px). The follow-up widget's table fits the narrower column.

### 5.12.0

* Orphan follow-up email: 48 hours after an orphaned donation whose donor declined fee-based pickup, the donor gets one email offering the priority partner(s) in their zip. Zips without a priority partner get nothing. Turn it on, and set the delay, under Donation Manager → General (off by default).
* The email's button opens a new Priority Upgrade page (`[priority-upgrade]` shortcode on a page with the slug `priority-upgrade`). When the donor confirms, the same donation moves to the partner and is sent to them as a priority donation (email and/or API), with no second donation created.
* `wp dm orphan-followup` sends each batch (run it every 15 minutes from the site user's crontab), lists who's due (`--dry-run`), or sends a test copy (`--donation=<id> --to=<email>`).
* New "Orphaned Donation Stats" Dashboard widget: orphans who declined fee-based pickup, follow-ups sent, upgrades and upgrade rate, by partner. Upgrades also count in the partner rows of the existing stats.
* `wp dm resend` and the upgrade share a new `get_donation_data()`, which also no longer warns on unused pickup time rows.

### 5.11.3

* `wp dm stats rebuild` refuses a `--from` before the oldest donation on the site, or to run while `wp dm archive` is still deleting, so archived days keep their stats.

### 5.11.2

* Stats: Priority donations stand out: tinted Priority columns, a combined "Priority donations" chart, and a Dashboard tile and chart.
* Stats: the Total row's numbers now line up with their columns.

### 5.11.1

* Stats charts: hovering a bar shows a tooltip with that day or month's donations, orphaned donations and partner API volume and success rates.
* Stats: removed the Orphaned "Emails" column.

### 5.11.0

* New Donations → Stats page: donations, orphaned donations and partner API stats (1-800-GOT-JUNK?, College Hunks) by month, with each month drilling down to its days.
* The wp-admin Dashboard now shows only a PickUpMyDonation.com stats widget (last 30 days, donations per day, this month vs. last month). All other Dashboard widgets are removed.
* Stats come from a new daily rollup table (DB version 3.4.0), refreshed every 15 minutes by WP-Cron, so viewing them never scans donations. Run `wp dm stats rebuild` once after updating to backfill it.

### 5.10.1

* Orphaned Donations grid: searching (e.g. by store name) no longer takes ~9s. Donations are totaled per contact before the contacts join. Results are unchanged.

### 5.10.0

* Speed up zip-radius lookups (Donations list, orphaned-donation routing, donor zip search, REST zip search): a bounding box in front of the distance formula plus new indexes (DB version 3.3.0). Results are unchanged.
* Donations list, API Response column: show Queued and Sending states and non-timeout transport errors (previously blank), and look up shared data once per page.
* Save donors' screening answers with the donation so `wp dm resend` includes them.

### 5.9.0

* Send partner API posts (1-800-GOT-JUNK, College Hunks) from WP-Cron instead of during the donor's form submission, so a slow partner API no longer holds the donor or a PHP worker.
* Retry timed-out, unreachable and 5xx partner API posts at +5 and +30 minutes (3 attempts).
* Post each donation to each partner once; the orphaned-donation path no longer sends College Hunks a second post.
* Email webmaster@ and show an admin notice when queued partner API posts are more than 15 minutes overdue.

### 5.8.2

* Fix PHP warnings in the Orphaned Donations Providers grid when a request has no sort column or search.

### 5.8.1

* Index `contact_id` and `donation_id` on the orphaned donations table (DB version 3.2.0). The Orphaned Donations grid and the donation_id lookups no longer scan the whole table.
* Count the Orphaned Donations and Providers grid rows with a COUNT query instead of fetching every matching row.
* Debounce search on the Orphaned Donations and Providers grids so typing doesn't send a request per keystroke.

### 5.8.0

* Only start a PHP session where the donation flow needs one. The home page, city pages, organization pages, and other pages showing the zip/donation code form no longer set a session cookie, so the server's page cache can store them.
* Start each donation with a clean donor session when the zip/donation code form is submitted.
* Record the referring site and landing page in the browser and submit them with the zip/donation code form.
* Fix the referer saved with a donation always being the previous page of the donation flow.
* Recompile the `form0.city-page` template so zip/donation code forms on city pages enter the donation flow.

### 5.7.1

* Fix GA4 donation_completed event re-firing on refresh of the thank-you page (session persistence bug).

### 5.7.0

* GA4 Conversion tracking for completed donations.
* Replace Grunt with Composer scripts for readme/pot generation
* Update ignore files for the new readme/pot build tooling
* Add missing text domain in required-checks.php notice string.

### 5.6.1

* Updating language in Donor Confirmation email (changing references to "donation" to "pickup request").

### 5.6.0

Version 5.6.0 delivers major backend improvements focused on session management, redirect handling, and debugging capabilities. The donation form submission handler has been completely rewritten to process requests more reliably, moving from the `init` hook to `template_redirect` to eliminate duplicate processing and ensure predictable behavior throughout the multi-step donation flow.

Session handling is now centralized through new utility functions that guarantee secure session initialization, preserve donor state across redirects, and prevent accidental data loss. Enhanced debugging provides flow-based tracking with unique request IDs, making it easier to trace individual donor journeys through server logs. The CHHJ integration has been updated to post to their new API endpoint with automatic account type detection based on donor information.

* Complete rewrite of form submission handler, moved from `init` to `template_redirect` hook for more reliable processing.
* Enhanced routing logic with better step detection and redirect bounce protection.
* New `donman_start_session()` utility for centralized, secure session initialization with static guards and secure configuration.
* New `donman_safe_redirect()` utility for preserving donor session state during navigation with comprehensive debug logging.
* Hardened session reset logic that prevents accidental data loss during active donation flows using `_in_flow` flag tracking.
* Added `_recent_redirect_ref` for improved redirect reference tracking.
* Added `reset` attribute to `[donationform]` shortcode for manual session clearing.
* Updated CHHJ API integration to post to new endpoint defined via `CHHJ_API_EP` and `CHHJ_API_TOKEN` constants.
* Dynamic account type detection (commercial vs. residential) based on presence of company name in donation.
* Flow-based debugging with unique request IDs (UUIDs) for tracking individual donor sessions across redirects.
* Enhanced `uber_log()` with session-aware header printing, color-coded output, and improved timestamp formatting.
* SECURITY: Replaced all `header()` redirect calls with WordPress `wp_safe_redirect()` across all callback files.
* Added `isset()` checks for company name, pickup location, and session variables to prevent PHP notices.
* Improved `$nextpage` URL handling with validation for empty/null attributes and external URLs.
* Updated contact details form field label from "Phone" to "Mobile Phone" for clearer donor expectations.

### 5.5.0

* Initial implementation of new CHHJ API.
* BUGFIX: When an organization had their settings set to "Skip Screening Questions", we were unsetting `$_SESSION['donor']`. To fix, we are now setting `$_SESSION['donor']['_redirecting']` and testing for that before unsetting the donor array.

### 5.4.5

* Correctly calling `acf_add_options_page()` inside `acf/init` hook. Removes "Notice: Function _load_textdomain_just_in_time was called incorrectly."

### 5.4.4

* When running `wp dm archive <year> --month=<month>`, allow for setting the number of months back we can archive donations via `DM_ARCHIVE_LIMIT`.

### 5.4.3

* Adjusting defaults for `wp dm supabase sync donations` with `$start_date=yesterday` and `$end_date=today` if no values passed.

### 5.4.2.5

* BUGFIX: Adding missing parenthesis.

### 5.4.2.4

* BUGFIX: Don't validate start/end dates if not set.

### 5.4.2.3

* Only logging warnings/errors for `wp dm supabase sync donations`.

### 5.4.2.2

* Indicating number of found donations when running `wp dm supabase sync donations`. 

### 5.4.2.1

* BUGFIX: Fixing test for $total_donations in `wp dm supabase sync donations`.

### 5.4.2

* Adding `$test` argument to `DonationManager\Organizations\get_priority_organizations()`.
* Adjusted output of `wp dm supabase sync donations` to show a progress bar followed by log entries.

### 5.4.1

* Adding `start_date` and `end_date` options to `wp dm supabase sync donations`.

### 5.4.0

* Supabase sync for Donation CPTs via `wp dm supabase sync donations`.
* Specify the limit for Supabase syncing via the `--limit=<limit>` parameter. Currently works for `donations`.

### 5.3.4

* Removing Dashicons for frontend users.

### 5.3.3

* Loading `user-dashboard.css` only when user is logged in.

### 5.3.2

* Removing enqueue for HTMX in favor of the plugin enqueuing.

### 5.3.1

* Loading HTMX locally.

### 5.3.0

* Supabase syncing for Organizations and Transportation Departments via WP CLI (`wp dm supabase`).
* Declare `orphaned_donations_hook` to fix PHP 8.2 warning.

### 5.2.0

* Updating social links in Donor Confirmation, Monthly Donor Report, and Transportation Department Notification emails.
* Adding `{{year}}` variable to email footers to allow for dynamic insertion of current year in the copyright notice.
* Adding `--force` and `--orgs` options to `$ wp dm report`.
* BUGFIX: Admin alerts for `invalid_link`, `missing_org_transdept_notification`, and `zipcode_mismatch` updated to utilize the "User Portal Notification" template. Previously they were set to use the legacy "Blank Template" which no longer exists resulting in an empty email which generated a fail over our transactional email API.
* BUGFIX: Correcting redirect for an `invalid_link` to return to the home page.

### 5.1.0

* Not adding alert styling to Step 1 Note when alert HTML is already present.
* Adjusting "Prices start as low" text from "$50" to "$100".
* Adding documentation for `[getalert/]` shortcode.

### 5.0.0

* Saving `api_post_timestamp`.

### 4.9.6

* BUGFIX: Correcting variable collision in `cli.resend.php`.

### 4.9.5

* BUGFIX: Correctly referencing variable for `$pickup_code` in `cli.resend.php`.

### 4.9.4

* BUGFIX: Adding namespacing for `get_organizations()` call in `cli.resend.php`.

### 4.9.3

* Setting "api" routing method when resending donations with PickUpMyDonation.com as the Org.

### 4.9.2

* Updating Communications Consent notice.

### 4.9.1

* Setting `api_response_code=pending` when attempting to resend a donation via `wp dm resend`.

### 4.9.0

* Adding `wp dm resend` for resending failed API posts.

### 4.8.5

* Correcting storage logic for cURL Gateway Timeouts.
* Removing "Reason" column from "Fails" table for `wp dm stats priority`.

### 4.8.4

* Update API Save Response Code to 408 when Response Message contains "cURL error 28: Operation timed out".

### 4.8.3

* BUGFIX: Preventing division by zero in `wp dm stats priority` when no donations have been recorded for an organization.

### 4.8.2

* BUGFIX: Updating variable naming in `wp dm stats priority`.

### 4.8.1

* BUGFIX: Correctly storing donation stats with `wp dm stats priority`.

### 4.8.0

* Adding `wp dm stats priority` for generating priority partner stats.

### 4.7.3

* Storing 1800GJ API Response->body->message in `api_response_message`.

### 4.7.2

* Adding 1800GJ API Stats widget.

### 4.7.1

* Adding "The Good Truck" to `wp dm fixallzips`.

### 4.7.0

* Saving `api_method` when posting to an API. This paves the way for a rewrite of our stats code.

### 4.6.0

* Now sending API submissions for Orphaned Donations.

### 4.5.6

* Updating post timeout from 10 to 15s for 1800GJ API.

### 4.5.5

* Fixing conditional statement so that emails are still sent when posting to 1800GJ API.
* Addressing unset variables during "Skip Pick Up Dates" donation flow.

### 4.5.4

* Compiling HBS templates with `sms_consent_note`.

### 4.5.3

* Adding SMS Consent note.

### 4.5.2

* Adding additional data sanitization for GOTJUNK API posts.

### 4.5.1

* Checking for and using `GOTJUNK_API_EP` when sending an API post for 1-800-Got-Junk.

### 4.5.0

* Adding API Routing for 1-800-GOT-JUNK.

### 4.4.6

* Major update to `get_organizations()`: We are removing leading "zeros" from pickup codes. So, if a donor searches on `01420`, `get_organizations( "01420" )` will search for Transportation Departments which have "1420" as their assigned zip code.
* Updating `wp dm fixzips` to remove leading "zeros" during import of zip codes from a CSV.
* Adding `wp dm fixallzips` to process all CSVs found in the Franchisee Maps directory.
* Adding `--hidefranchiseelist` option to `wp dm fixzips`.
* Adding `--hidetable` option to `wp dm fixzips`.
* Fixing: "Using ${var} in strings is deprecated, use {$var} instead"

### 4.4.5.2

* BUGFIX: Updating check for building `$edit_url` in `get_organizations()` so that edit link for Priority Orgs will show for logged in admins.

### 4.4.5.1

* BUGFIX: Newer versions of Bower require `name` to be lowercase with no spaces. Changed `"name": "Donation Manager WordPress Plugin"` to `"name": "donation-manager-wordpress-plugin"` in bower.json.

### 4.4.5

* Custom handling display of Pickup Codes in admin listing for Trans Depts. Now departments with greater than 201 pick up codes show a number indicating how many are mapped to the department rather than listing them all in the admin table listing.
* Adding --reset switch for `wp cli fixzips`
* Checking for `DONMAN_DEV_ENV` when sending Transportation Department notification. This allows for easy localhost testing. If "Development Environment", then we are sending the notification email even if the provider receives donations via their API.

### 4.4.4.6

* BUGFIX: Setting `permission_callback` for zip code search to `__return_true`.

### 4.4.4.5

* BUGFIX: Setting correct relative path in `donation-reports.php` to allow for downloading of "Combined Reports".

### 4.4.4.4

* BUGFIX: Updating `$provide_additional_details` to support ACF Field definition for `true/false` field in `lib/fns/shortcode/donationform/screening-questions.php`.

### 4.4.4.3

* BUGFIX: Updating `site_url()` to `home_url()` in instances where we're building URL refs from the site's Home URL.

### 4.4.4.2

* Updating copyright year in email footers.

### 4.4.4.1

* BUGFIX: Additional image path corrections in email templates.

### 4.4.4

* BUGFIX: Correcting image paths in email templates.

### 4.4.3

* BUGFIX: Hard-coding `from:support@pickupmydonation.com` for  Sender Authentication in New Account Email.

### 4.4.2

* BUGFIX: Checking for array and array key before checking variable.

### 4.4.1

* BUGFIX: Checking if variable is an array before running `array_key_exists()` in `/lib/fns/callback/05.validate-contact-details.php`.

### 4.4.0

* Adding `org`, `org-inactive`, and `rejected` user roles.
* Login/logout redirects for `org` users.

### 4.3.1

* Adding `[get_additional_options_form]` for loading Additional Organization Options form in the User Portal.

### 4.3.0

* Adding User Portal.

### 4.2.4

* Hiding "Preferred Contact Method" field from donor form, setting Preferred Contact Method to always be "Phone".

### 4.2.3

* Updating for Composer install compatiblity.

### 4.2.2

* Minor edit to "Fee-Based Pickup Service" note on "Select Your Organization" view.

### 4.2.1

* Updating "No Damaged Items Message" by adding `{store_signature}` as an available token and documenting available tokens for the ACF field.

### 4.2.0

* Updating `[donors_in_your_area]` to pull KML from [https://zipcodes.pickupmydonation.com](https://zipcodes.pickupmydonation.com).
* Deactivating "Click to Claim".

### 4.1.0

* Removing "Fee-Based/Priority" option from the "Select Your Organization" screen.

### 4.0.0

* Updating "Fee-Based" option to utilize generic verbiage during the "Select Your Organization" step.

### 3.9.4

* Adding "Prices start as low as..." call out to Fee-Based note on Step 4.

### 3.9.3

* Adding "PriorityPickup" column to CSV export in "My Donations > Donation Reports > Combined Donations" report.

### 3.9.2

* Adding "Fails" column to "College Hunks API Stats" widget.
* Adding "Note" to the bottom of the "College Hunks API Stats" widget explaining "Fails".

### 3.9.1.1

* BUGFIX: Setting required constants to `null` when not set to avoid fatal error upon setup.

### 3.9.1

* Updating output for `wp dm archive` to correctly show the `$donation_stats` that would be written to the database.
* Correcting examples in documentation for `wp dm archive`.

### 3.9.0

* Adding "Fee-Based" option on Step 4 allowing donors to choose whether or not we send their donation to fee-based providers.

### 3.8.0.1

* BUGFIX: Accounting for "Pick Up Days of the Week" values stored as "strings" from PMD 2.0 Org imports. Now we set the available pick up days to the default (Mon-Sat) when this happens.

### 3.8.0

* Now orphaned donations are sent to priority partners using the Email delivery method. Previously, orhpans would only get sent using the API method which meant that only College Hunks would receive orphaned donations.

### 3.7.5

* Using `usort()` to sort Pick Up Times returned by `get_pickuptimes()`.

### 3.7.4

* Adding "Store Relations" and "Org Page Options" to `lib/acf-json/`.
* Correctly retrieving values for Pick Up Days of the Week and Min. Scheduling Interval.
* Updating holiday/restricted pick up dates for the Step 4 screen.

### 3.7.3

* Adding option to use the Transportation Department's name when displaying to users in the "Select Your Organization" list. This allows us to use one parent Organization for multiple Transportation Departments.
* `send_email()` now always returns before sending the `trans_dept_notification` if the `routing_method` is not `email`.
* Setting defaults for Transportation Contact details in the `donor_confirmation` email.
* Removing dependency on `get_submit_button()` WP helper function as this function can only be used in an admin context ( see [get_submit_button user contributed notes](https://developer.wordpress.org/reference/functions/get_submit_button/#comment-3641)). Was throwing an error when calling via the WP REST API.

### 3.7.2.2

* BUGFIX: Correcting variable name to `$is_chhj_pickupcode` in `send_api_post()`.

### 3.7.2.1

* Adding `wp dm test` for `is_valid_pickupcode()`.

### 3.7.2

* Updatin `send_api_post()` to only post to an external API if the pickup code is valid for the organization.
* Adding `is_valid_pickupcode()` for determining if a pickup code is valid given a search string to compare against the returned organizations for the pickup code.
* Updating "API Response" column to list available organizations for a given pickup code when no `api_post` meta field value exists.

### 3.7.1

* Adding `ksort()` to stats displayed by `chhj_stats_dashboard_widget()`.
* Adding "Success Rate" column to `chhj_stats_dashboard_widget()`.

### 3.7.0.3

* BUGFIX: Adjusting switch statement in `lib/fns/apirouting.php` to route donations to the CHHJ API when `$routing_method` is also equal to `chhj_api`. This is in addition to accepting `api-chhj`. This fixes the issue where although the `trans_dept_notification` switch in `lib/fns/emails.php` was calling `send_api_post()` if `if( 'email' != $donor['routing_method'] )`, the actual `send_api_post()` function did not have a switch statement to handle the PMD 3.0 `$routing_method` value of `chhj_api` as defined in the ACF Field under each organization's "Pickup Settings".

### 3.7.0.2

* Allowing HTML in "Customer Description" field inside `email.donation-receipt.hbs`.

### 3.7.0.1

* Accepting `api-chhj` in addition to `chhj_api` as valid matching conditions for "Routing Method" column for Organization admin listing.

### 3.7.0

* Adding "Routing Method" column to Organization admin listing.

### 3.6.6

* Adding "College Hunks API Stats" dashboard widget.

### 3.6.5.4

* Updating "Click to Claim" link text in compiled file.

### 3.6.5.3

* Updating link in "Click To Claim" emails from "Click To Claim This Donation" to "View This Donation".

### 3.6.5.2

* BUGFIX: Correctly spliting multiple organization emails when sending monthly reports.

### 3.6.5.1

* Adding post_type=page as additional display param for City Pages ACF Field Group.

### 3.6.5

* Updating User Photo Uploads to include an ACF Option for making them required. Now, by default, User Photo Uploads are "optional".
* Removed `get_socialshare_copy()` as it is no longer in use.

### 3.6.4.3

* Better response code handling for API Response column in Donation CPT admin listings.

### 3.6.4.2

* Adding `custom_column_api_response_content()` to handle display of HTML in the API Response column in admin Donation CPT listings.

### 3.6.4.1

* Saving API response code and message as separate fields.
* Better handling of API response data.

### 3.6.4

* Restoring "Skip Pick Up Dates" functionality.

### 3.6.3.3

* BUGFIXES: Checking for variables before using in code.
* Adding option to turn on Debug Mode with Verbose set to ON.

### 3.6.3.2

* Checking for variables existence.

### 3.6.3.1

* BUGFIX: Checking if variable is_array() before running array_key_exists() in `04.validate-screening-questions.php`.
* Checking if array key exists in `describe-your-donation.php`.

### 3.6.3

* Introducing `DMDEBUG_VERBOSE` constant for "verbose mode" debugging.
* Moved several `uber_log()` called into "verbose mode" during the `[donationform]` process.

### 3.6.2.1

* Bugfix: Addressing correct namespace in `[unsubscribe-orphaned-contact]` shortcode.

### 3.6.2

* Updating `wp dm fixzips` to work with new PMD 3.0 data structures.

### 3.6.1.1

* Updating admin column width for Pickup Codes on Transportation Department CPT listing.

### 3.6.1

* Updating CHHJ API Response to show plaintext errors stored in `api_response` meta field.

### 3.6.0

* API Response monitoring via new "API Response" column in the Donation CPT admin listing.

### 3.5.1.1

* Removing call to `print_r()` before saving CHHJ API Response.

### 3.5.1

* Saving CHHJ API Response as serialized array.
* Adding admin CSS for Donation listing and API Response column.

### 3.5.0

* Updating `wp dm report --type=organizations` to correctly pull data from donations.
* Updating `wp dm report` to work without needing to enter a YYYY-MM.

### 3.4.2.2

* BUGFIX: Removing orphaned donation note from Exclusive Partners emails.

### 3.4.2.1

* BUGFIX: Checking if `$contacts` is null before using `count()` in `get_priority_organizations()`.
* Including note in Trans Dept notifications in markets without any contacts.

### 3.4.2

* Listing orphaned donation notifications in the Donations admin post listing.

### 3.4.1

* Updating email address in Transportation Department note for Orphaned Donation emails.
* Removing social sharing note from Donor Confirmation email.

### 3.4.0

* New Feature: `[click_to_claim]` shortcode for processing "Click to Claim" links.
* Removing "social sharing" note on donation receipt.
* Adding `get_contact()` for retrieving contact details of Network Providers.

### 3.3.9.7

* BUGFIX: Using `DONMAN_DEV_ENV` instead of `WP_DEBUG` to accomodate SpinupWP default settings in production.

### 3.3.9.6

* BUGFIX: PHP 8 compatiblity: Removing optional parameter appearing before required parameter in `DonationRouter::save_api_response()`.
* Adding WP CLI test for `get_donation_routing_method()`.

### 3.3.9.5

* BUGFIX: Fixing `get_donations_by_area()` so that the zip code for a donation is returned to be used in grabbing the coordinates for a donation.
* Adding `get_donation_zip_code()` for retrieving a donation's zip code given a Donation ID.

### 3.3.9.4

* BUGFIX: Updating `custom_save_post()` to handle integer (i.e. Org ID) returned from `organization` field.

### 3.3.9.3

* Correctly calling `CHHJDonationRouter` from the parent namespace inside `send_api_post()`.
* Checking for `$_SESSION['donor']` in `send_email()` before setting variables.

### 3.3.9.2

* Setting `publicly_queryable` and `show_in_rest` to `false` for Donations CPT.
* Setting `exclude_from_search` to `true` for Donations CPT.

### 3.3.9.1

* BUGFIX: Adding PMD 2.0 images.

### 3.3.9

* Styling/Layout for `[donors_in_your_area/]`.
* Correcting namespace function calls in `api.rest.php` for use with `[donors_in_your_area/]`.
* Adding `stat` attribute to `[donation-stats]` for calling "donations-last-month" and "donations-last-month-value".

### 3.3.8

* Adding `orphaned_donation_exists()`.

### 3.3.7.2

* BUGFIX: Refactoring screening questions to work with Taxonomy Order plugin.

### 3.3.7.1

* BUGFIX: Checking if variable isset() inside `get_screening_questions()` rather than true/false.

### 3.3.7

* Setting `DMDEBUG` constant.
* DEBUG output for donor emails in `send_email()`.

### 3.3.6

* BUGFIX: Manually setting ACF Display Rules for City Page Options to include the Page ID for "City Pages" on the production server. By doing this, any time we update the plugin on production, the City Page Options should be properly displayed for child pages of the "City Pages" page.
* BUGFIX: Checking for object before attempting to retrieve object property in `custom_save_post()`.

### 3.3.5

* BUGFIX: Converting variable assigments to work with ACF true/false fields when working with Organization Pickup Settings.

### 3.3.4

* BUGFIX: Checking for array in `get_realtor_ads()`.

### 3.3.3

* BUGFIX: Moving `$template` variable assigment inside `lib/fns/shortcode/donationform/default.php` to allow all other steps to properly set their own form templates.

### 3.3.2

* Setting default initial donation form for `[donationform/]`.
* Showing available `template=""` options for initial `[donationform/]` option.

### 3.3.1

* Adding `sort_column` option to `[list_pages/]`.
* Updating `list_pages()` to use `get_posts()` instead of `get_pages()`.

### 3.3.0

* Adding "Alternate Title" to City Page options.
* Adding `[list_pages/]` shortcode for listing the children of a page.

### 3.2.1

* BUGFIX: Checking for numeric value before attempting `+=` operation in `get_archived_donations()`.

### 3.2.0

* Adding City Pages sidebar shortcode (i.e. `[city_page_sidebar/]`).
* Adding City Pages realtor description shortcode (i.e. `[city_page_realtor_description/]`).
* Adding `[donationform template="form0.city-page" /]` template for City Page.
* Adding "template" attribute for `[donationform/]` shortcode.

### 3.1.0

* Adding City Pages ACF fields.

### 3.0.2

* Updating `lib/fns/admin.php::custom_save_post()` to properly obtain the `$org_id`.

### 3.0.1

* Adding `pickup_code` taxonomy to `lib/cpt/`.
* Adding Github URL to README.

### 3.0.0

* Complete rewrite of PMD 2.0.
* Setting up CPTs and Taxonomies inside `lib/cpt/`.
* Storing ACF definitions in `lib/acf-json/`.
* Dismissable admin notifications.
