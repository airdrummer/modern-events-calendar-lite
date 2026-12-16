<?php
/** no direct access **/
defined('MECEXEC') or die();

/**
 * Webnus MEC class.
 * @author Webnus <info@webnus.net>
 */
class MEC_feature_mec extends MEC_base
{
    /**
     * @var MEC_factory
     */
    public $factory;

    /**
     * @var MEC_db
     */
    public $db;

    /**
     * @var MEC_main
     */
    public $main;

    /**
     * @var MEC_notifications
     */
    public $notifications;
    public $settings;
    public $ml_settings;
    public $page;
    public $PT;

    /**
     * Why the last plugin_activation_request() did not return a licence:
     * ['type' => 'network'|'rejected', 'reason' => translated text].
     * "network" = the licence server was not (usefully) reached; "rejected" =
     * it answered and said no (limit reached, expired, unknown code...).
     *
     * @var array|null
     */
    private $activation_error = null;

    /**
     * Constructor method
     * @author Webnus <info@webnus.net>
     */
    public function __construct()
    {
        // Import MEC Factory
        $this->factory = $this->getFactory();

        // Import MEC DB
        $this->db = $this->getDB();

        // Import MEC Main
        $this->main = $this->getMain();

        // Import MEC Notifications
        $this->notifications = $this->getNotifications();

        // MEC Settings
        $this->settings = $this->main->get_settings();

        // MEC Multilingual Settings
        $this->ml_settings = $this->main->get_ml_settings();
    }

    /**
     * Initialize calendars feature
     * @author Webnus <info@webnus.net>
     */
    public function init()
    {
        $this->factory->action('admin_menu', [$this, 'menus']);
        $this->factory->action('admin_menu', [$this, 'support_menu'], 21);
        $this->factory->action('init', [$this, 'register_post_type']);
        $this->factory->action('add_meta_boxes', [$this, 'register_meta_boxes'], 1);
        $this->factory->action('add_meta_boxes_mec_calendars', [$this, 'tag_mec_metaboxes'], 9999);
        $this->factory->filter('post_row_actions', [$this, 'action_links'], 10, 2);
        $this->factory->action('admin_init', [$this, 'duplicate_shortcode']);
        $this->factory->filter('admin_body_class', [$this, 'admin_body_class']);

        $this->factory->action('parent_file', [$this, 'mec_parent_menu_highlight']);
        $this->factory->action('submenu_file', [$this, 'mec_sub_menu_highlight']);

        $this->factory->action('current_screen', [$this, 'booking_badge']);
        $this->factory->action('current_screen', [$this, 'events_badge']);

        // Google Maps API
        $this->factory->filter('mec_gm_include', [$this, 'gm_include']);

        $this->factory->filter('manage_mec_calendars_posts_columns', [$this, 'filter_columns']);
        $this->factory->action('manage_mec_calendars_posts_custom_column', [$this, 'filter_columns_content'], 10, 2);

        $this->factory->action('save_post', [$this, 'save_calendar']);
        $this->factory->action('admin_notices', [$this, 'calendar_validation_notices']);
        $this->factory->filter('enter_title_here', [$this, 'enter_title_here'], 10, 2);

        // BuddyPress Integration
        $this->factory->action('mec_booking_confirmed', [$this->main, 'bp_add_activity']);
        $this->factory->action('mec_booking_verified', [$this->main, 'bp_add_activity']);
        $this->factory->action('bp_register_activity_actions', [$this->main, 'bp_register_activity_actions']);
        $this->factory->action('bp_setup_nav', [$this->main, 'bp_add_profile_menu']);

        // Mailchimp Integration
        $this->factory->action('mec_booking_verified', [$this->main, 'mailchimp_add_subscriber']);

        // Campaign Monitor Integration
        $this->factory->action('mec_booking_verified', [$this->main, 'campaign_monitor_add_subscriber']);

        // MailerLite Integration
        $this->factory->action('mec_booking_verified', [$this->main, 'mailerlite_add_subscriber']);

        // Constant Contact Integration
        $this->factory->action('mec_booking_verified', [$this->main, 'constantcontact_add_subscriber']);

        // Active Campaign Integration
        $this->factory->action('mec_booking_verified', [$this->main, 'active_campaign_add_subscriber']);

        // AWeber Integration
        $this->factory->action('mec_booking_verified', [$this->main, 'aweber_add_subscriber']);

        // MailPoet Integration
        $this->factory->action('mec_booking_verified', [$this->main, 'mailpoet_add_subscriber']);

        // Sendfox Integration
        $this->factory->action('mec_booking_verified', [$this->main, 'sendfox_add_subscriber']);

        $booking_notification_hook = 'mec_booking_completed';
        if (isset($this->settings['notification_gdpr']) && $this->settings['notification_gdpr']) $booking_notification_hook = 'mec_booking_verified';

        // MEC Notifications
        $this->factory->action('mec_booking_completed', [$this->notifications, 'email_verification']);
        $this->factory->action($booking_notification_hook, [$this->notifications, 'booking_notification'], 11);
        $this->factory->action('mec_booking_completed', [$this->notifications, 'admin_notification'], 12);
        $this->factory->action('mec_booking_confirmed', [$this->notifications, 'booking_confirmation'], 10, 2);
        $this->factory->action('mec_booking_canceled', [$this->notifications, 'booking_cancellation'], 12);
        $this->factory->action('mec_booking_rejected', [$this->notifications, 'booking_rejection'], 12);
        $this->factory->action('mec_fes_added', [$this->notifications, 'new_event'], 50, 2);
        $this->factory->action('mec_after_publish_admin_event', [$this->notifications, 'new_event'], 10, 2);
        $this->factory->action('mec_event_published', [$this->notifications, 'user_event_publishing'], 10, 3);
        $this->factory->action('mec_event_soldout', [$this->notifications, 'event_soldout'], 10, 2);
        $this->factory->action('mec_booking_moved_notify', [$this->notifications, 'booking_moved'], 11, 4);

        $this->page = isset($_GET['page']) ? sanitize_text_field($_GET['page']) : 'MEC-settings';

        // MEC Post Type Name
        $this->PT = $this->main->get_main_post_type();

        // Disable Block Editor
        $gutenberg_status = (!isset($this->settings['gutenberg']) || (isset($this->settings['gutenberg']) && $this->settings['gutenberg']));
        if ($gutenberg_status)
        {
            $this->factory->filter('gutenberg_can_edit_post_type', [$this, 'gutenberg'], 10, 2);
            $this->factory->filter('use_block_editor_for_post_type', [$this, 'gutenberg'], 10, 2);
        }

        // Export Settings
        $this->factory->action('wp_ajax_download_settings', [$this, 'download_settings']);

        // Import Settings
        $this->factory->action('wp_ajax_import_settings', [$this, 'import_settings']);

        // License Activation
        $this->factory->action('wp_ajax_activate_license', [$this, 'activate_license']);
        $this->factory->action('wp_ajax_revoke_license', [$this, 'revoke_license']);

        // Support page: create one-time context token on my.webnus.net
        $this->factory->action('wp_ajax_mec_support_context', [$this, 'support_context']);

        // Close Notification
        $this->factory->action('wp_ajax_close_notification', [$this, 'close_notification']);

        // Close Custom Text Notification
        $this->factory->action('wp_ajax_close_cmsg_notification', [$this, 'close_cmsg_notification']);

        // IA-01: per-user, temporary dismissal of the Lite upsell card on the
        // dashboard. The card returns automatically after 30 days (the
        // template compares the stored timestamp), so this only records when
        // the user closed it.
        $this->factory->action('wp_ajax_mec_intro_upsell_dismiss', [$this, 'dismiss_intro_upsell']);

        // I-02: per-user dismissal of the remote dashboard announcement,
        // keyed by the remote post ID - a NEW announcement (different ID)
        // shows again, the dismissed one stays gone for that user.
        $this->factory->action('wp_ajax_mec_intro_remote_dismiss', [$this, 'dismiss_intro_remote']);
        $this->factory->action('wp_ajax_close_cmsg_2_notification', [$this, 'close_cmsg_2_notification']);

        // Occurrences Dropdown
        $this->factory->action('wp_ajax_mec_occurrences_dropdown', [$this, 'dropdown']);

        // Scheduler Cronjob
        $schedule = $this->getSchedule();
        $this->factory->action('mec_scheduler', [$schedule, 'cron']);

        $syncSchedule = $this->getSyncSchedule();
        $this->factory->action('mec_syncScheduler', [$syncSchedule, 'sync']);

        // Dashboard Metaboxes
        $this->factory->action('wp_dashboard_setup', [$this, 'dashboard_widgets']);

        // Dashboard Metabox Total Booking ajax
        $this->factory->action('wp_ajax_total-booking-get-reports', [$this, 'dashboard_widget_total_booking_ajax_handler']);

        // Custom Capability Map
        if (is_admin()) $this->factory->filter('map_meta_cap', [$this, 'map_meta_cap'], 10, 4);

        // Protected Content Shortcode
        if ($this->getPRO()) $this->factory->shortcode('mec-only-booked-users', [$this, 'only_booked_users_content']);

        // Assets Per Page
        if (!function_exists('is_plugin_active')) include_once ABSPATH . 'wp-admin/includes/plugin.php';

        $this->factory->filter('mec_include_frontend_assets', [$this, 'assets_per_page']);

        if (isset($this->settings['assets_per_page_status']) and $this->settings['assets_per_page_status'])
        {
            $this->factory->action('add_meta_boxes', [$this, 'register_assets_per_page_meta_boxes'], 1);
            $this->factory->action('save_post', [$this, 'assets_per_page_save_page'], 10, 2);
        }

        // SEO Title
        $this->factory->filter('pre_get_document_title', [$this, 'page_title'], 1000);

        // Event Latest Event Date Time
        $this->factory->action('mec_save_event_data', function ()
        {
            update_option('mec_latest_event_datetime', current_time('YmdHis'), 'no');
        });

        // Kses
        MEC::import('app.libraries.kses');

        $this->factory->filter('mec_kses_tags', ['MEC_kses', 'tags'], 10, 2);
        $this->factory->filter('safe_style_css', ['MEC_kses', 'styles']);

        // Upload
        $this->factory->filter('upload_mimes', [$this, 'upload_mimes']);

        // Download Debug Log File
        $this->factory->action('admin_init', [$this, 'download_debug_log_file']);

        // Database Setup
        $this->factory->action('wp_ajax_mec_maintenance_reinstall', [$this, 'rerun_sql']);

        // Constant Contact Authorize
        $this->factory->action('admin_init', [$this, 'constantcontact_authorize']);

    }

    /* Activate License */
    public function activate_license()
    {
        // Package, not licence. Gating this on getPRO() would mean an
        // unlicensed site could never enter its licence - a deadlock that is
        // unrecoverable without FTP once the ramp reaches its final phase.
        if ($this->isProBuild())
        {
            // Current User is not Permitted
            if (!current_user_can('manage_options')) $this->main->response(['success' => 0, 'code' => 'ADMIN_ONLY']);

            if (!wp_verify_nonce(sanitize_text_field($_REQUEST['nonce'] ?? ''), 'mec_settings_nonce')) exit();

            // Multisite: the licence belongs to the network and is entered on
            // the main site only. Refusing here as well as hiding the form
            // means a subsite cannot overwrite the network's licence by
            // posting to this endpoint directly.
            if (class_exists('MEC_license') and !MEC_license::is_license_site())
            {
                echo MEC_kses::element(json_encode([
                    'message' => esc_html__('This network is licensed from its main site. Please activate there - every site in the network is covered by that one activation.', 'modern-events-calendar-lite'),
                    'status' => false,
                    'button_text' => esc_html__('Activate', 'modern-events-calendar-lite'),
                ]));
                wp_die();
            }

            $options = get_option('mec_options');
            $previous_code = (string) ($options['purchase_code'] ?? '');

            $options['product_name'] = sanitize_text_field($_REQUEST['content']['LicenseTypeJson'] ?? '');
            $options['purchase_code'] = sanitize_text_field($_REQUEST['content']['PurchaseCodeJson'] ?? '');

            // product_id belongs to the code it was resolved for. Sending the
            // old one with a different code makes the store answer
            // item_name_mismatch for a perfectly valid licence (e.g. a site that
            // once held a different product's code). Let the server resolve it.
            if ($previous_code !== $options['purchase_code']) $options['product_id'] = '';
            $payload = [];

            $verify = $this->plugin_activation_request($options);

            if ($verify && isset($verify->item_link))
            {
                update_option('mec_license_status', 'active');
                delete_transient('mec_activation_network_error');
                $options['product_id'] = $verify->item_id;

                // The legacy endpoint above only unlocks auto-updates. The
                // runtime licence is the signed token, and without one this
                // site would still ramp down despite having just activated, so
                // claim a token in the same request.
                $claim = true;

                if (class_exists('MEC_license'))
                {
                    $license = MEC_license::instance();

                    $claim = $license->claim($options['purchase_code']);
                    $license->record_claim($claim);

                    // A site that already held a valid token is licensed even
                    // if this particular claim did not go through.
                    if ($claim !== true and $license->licensed()) $claim = true;
                }

                // 'success' and 'claim_failed' are protocol tokens the script
                // compares against, NOT prose - they must never be run through
                // a translation function, or the comparison fails on every
                // non-English site.
                $payload['button_text'] = esc_html__('Revoke License', 'modern-events-calendar-lite');

                if ($claim === true)
                {
                    $payload['message'] = 'success';
                    $payload['status'] = true;
                }
                else
                {
                    // The dashboard renders its green tick from the TOKEN, so
                    // reporting success here when the claim failed is exactly
                    // what produced a green tick that turned into a red cross
                    // as soon as the page reloaded. Report what the reloaded
                    // page will show, and say why.
                    //
                    // Still not an "activation failed": the purchase code is
                    // valid and has been stored, so the customer must not be
                    // sent to re-enter a code that was never the problem.
                    $payload['message'] = 'claim_failed';
                    $payload['status'] = false;
                    $payload['reason'] = class_exists('MEC_feature_licensegate')
                        ? MEC_feature_licensegate::reason_text($claim, 'claim')
                        : esc_html__('This site could not be licensed. Please contact support.', 'modern-events-calendar-lite');
                }
            }
            else
            {
                // Network/infrastructure failure - the store was never reached,
                // so blaming the purchase code would send the customer hunting
                // for a problem their code does not have. The JS swaps the
                // message for res.reason, exactly like claim_failed.
                $error = $this->activation_error;

                if (is_array($error) and $error['type'] === 'rejected')
                {
                    // The store answered and said no. Say why - never "server
                    // unreachable", which sends the customer to retry something
                    // that will keep failing (e.g. a licence with no slots left).
                    $payload['message'] = 'rejected';
                    $payload['reason'] = $error['reason'];
                }
                elseif (get_transient('mec_activation_network_error'))
                {
                    $payload['message'] = 'network_error';
                    $payload['reason'] = is_array($error) ? $error['reason'] : esc_html__('The license server could not be reached, so your purchase code could not be checked. Please try again in a few minutes. If it keeps failing, contact support.', 'modern-events-calendar-lite');
                }
                else
                {
                    $payload['message'] = 'failed';
                }

                $payload['status'] = false;
                $payload['button_text'] = esc_html__('Activate', 'modern-events-calendar-lite');
                update_option('mec_license_status', 'faild');
            }

            update_option('mec_options', $options);
            $payload = json_encode($payload);
            echo MEC_kses::element($payload);
            wp_die();
        }
    }

    public function revoke_license()
    {
        // Package, not licence - see activate_license().
        if ($this->isProBuild())
        {
            // Current User is not Permitted
            if (!current_user_can('manage_options')) $this->main->response(['success' => 0, 'code' => 'ADMIN_ONLY']);

            if (!wp_verify_nonce(sanitize_text_field($_REQUEST['nonce'] ?? ''), 'mec_settings_nonce')) exit();

            // Only the main site may revoke - a subsite doing so would strip
            // the licence from every other site on the network.
            if (class_exists('MEC_license') and !MEC_license::is_license_site())
            {
                echo MEC_kses::element(json_encode([
                    'message' => esc_html__('This network is licensed from its main site. The license can only be revoked there.', 'modern-events-calendar-lite'),
                    'status' => false,
                    'button_text' => esc_html__('Revoke License', 'modern-events-calendar-lite'),
                ]));
                wp_die();
            }

            $options = get_option('mec_options');

            // Capture the code BEFORE clearing it - revoke() needs it to
            // deactivate the EDD activation for this site.
            $purchase_code = $options['purchase_code'] ?? '';

            $options['product_name'] = '';
            $options['purchase_code'] = '';
            $options['product_id'] = '';
            update_option('mec_options', $options);

            // The licence is no longer active, so the status must not be left behind
            delete_option('mec_license_status');

            // Revoke on the store side (deactivate EDD + bump serial) AND drop
            // the local token. This frees the customer's activation slot so they
            // can reuse the code on another site, and prevents replay of the
            // token we held.
            $revoked = true;
            if (class_exists('MEC_license'))
            {
                $revoked = MEC_license::instance()->revoke($purchase_code);
            }

            $payload = ['message' => 'revoked', 'status' => true, 'button_text' => esc_html__('Activate', 'modern-events-calendar-lite')];

            // Pro is off on this site either way, so this stays a success. But
            // if the store did not confirm that the activation was released,
            // say so here rather than let the customer discover it later, when
            // the code will not activate anywhere else and nothing explains it.
            if ($revoked !== true) $payload['warning'] = $this->revoke_warning($revoked);

            $payload = json_encode($payload);
            echo MEC_kses::element($payload);
            wp_die();
        }
    }

    /**
     * Why a revoke did not free the activation on the store side.
     *
     * Each one says what DID happen (Pro is off here) before what did not, so
     * the customer is not left thinking the revoke silently failed altogether.
     *
     * @param string $reason machine-readable code from MEC_license::revoke()
     * @return string
     */
    private function revoke_warning($reason)
    {
        switch ($reason)
        {
            case 'EDD_NOT_DEACTIVATED':
                return esc_html__('Your license key is already tied to another domain. Please change the domain tied to your license from your account on Webnus, then activate it here again.', 'modern-events-calendar-lite');

            case 'NO_CODE':
                return esc_html__('Pro has been turned off on this site. Because it was activated without a purchase code, support may still need to release the activation for you.', 'modern-events-calendar-lite');

            case 'HTTP_ERROR':
            case 'NO_ENDPOINT':
            default:
                return esc_html__('Pro has been turned off on this site, but the license server could not be reached, so your activation may still be in use. Please contact support if the code will not activate elsewhere.', 'modern-events-calendar-lite');
        }
    }

    // MEC activation request
    public function plugin_activation_request($options)
    {
        $code = $options['purchase_code'];
        if (empty($code)) return false;

        $product_name = $options['product_name'];
        $item_id = $options['product_id'];

        // The SAME string the token claim sends, so one activation produces one
        // EDD row. These two calls used to disagree - this one sent the full
        // home URL while the claim sent the bare host - so a subdirectory
        // install registered twice (webnus.top AND webnus.top/staff-2) and
        // burned two activation slots per activation.
        //
        // On multisite this also resolves to the network's main site, matching
        // the one-licence-per-network rule rather than activating each subsite.
        $url = class_exists('MEC_license') ? MEC_license::site_url() : get_home_url();
        // format=json: the store then answers a refusal as {"error","message"}
        // instead of bare prose, so "the store said no" can be told apart from
        // "the store was never reached". Older servers ignore the parameter.
        $verify_url = MEC_API_ACTIVATION . '/activation/verify?category=mec&license=' . $code . '&url=' . $url . '&item_id=' . $item_id . '&format=json';
        $this->activation_error = null;

        $response = wp_remote_get($verify_url, [
            'body' => null,
            // Long enough for a slow store, short enough that a blocked or
            // hanging endpoint does not freeze the settings page for two
            // minutes - the licence check runs on a page load the admin is
            // staring at. The token claim uses 15 for the same reason.
            'timeout' => 30,
            'redirection' => '10',
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/83.0.4103.116 Safari/537.36',
        ]);

        // Transport-level failure: DNS, connection, timeout. The store was
        // never reached, so this is not an answer about the purchase code.
        // Leave a note so the dashboard can say "server unreachable" instead
        // of blaming the code the customer just paid for.
        if (is_wp_error($response))
        {
            set_transient('mec_activation_network_error', 1, 10 * MINUTE_IN_SECONDS);
            $this->activation_error = ['type' => 'network', 'reason' => $this->transport_error_text($response)];
            return false;
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $body = (string) wp_remote_retrieve_body($response);
        $data = json_decode($body);

        if (!is_object($data))
        {
            // A short plain-text sentence with HTTP 200 is the store's own
            // answer (older servers refuse in prose, e.g. "Your license key has
            // reached its activation limit."). Show it rather than pretend the
            // server was unreachable.
            $text = trim($body);
            if ($status === 200 and $text !== '' and strlen($text) < 200 and strpos($text, '<') === false)
            {
                delete_transient('mec_activation_network_error');
                $this->activation_error = ['type' => 'rejected', 'reason' => sanitize_text_field($text)];
                return false;
            }

            // Anything else (HTML from a WAF/proxy, empty body, 5xx) is an
            // infrastructure page, not a store answer.
            set_transient('mec_activation_network_error', 1, 10 * MINUTE_IN_SECONDS);
            $this->activation_error = ['type' => 'network', 'reason' => sprintf(
                /* translators: %d: HTTP status code */
                esc_html__('The license server returned an unexpected response (HTTP %d). Please try again in a few minutes. If it keeps failing, contact support.', 'modern-events-calendar-lite'),
                $status
            )];
            return false;
        }

        // The store answered and refused.
        if (isset($data->error))
        {
            delete_transient('mec_activation_network_error');
            $this->activation_error = ['type' => 'rejected', 'reason' => $this->activation_refusal_text((string) $data->error, isset($data->message) ? (string) $data->message : '')];
            return false;
        }

        return $data;
    }

    /**
     * Why the HTTP request itself failed.
     *
     * The common cause on staging copies is WP_HTTP_BLOCK_EXTERNAL (or a "safety"
     * mu-plugin): WordPress refuses the request locally, nothing ever reaches
     * the licence server, and "try again in a few minutes" is useless advice.
     *
     * @param WP_Error $error
     * @return string
     */
    private function transport_error_text($error)
    {
        $message = (string) $error->get_error_message();

        if ($error->get_error_code() === 'http_request_not_executed' or (defined('WP_HTTP_BLOCK_EXTERNAL') and WP_HTTP_BLOCK_EXTERNAL and stripos($message, 'block') !== false))
        {
            return esc_html__("Outgoing requests are blocked on this site (WP_HTTP_BLOCK_EXTERNAL or a security plugin), so the license server cannot be contacted. Please allow my.webnus.net, for example by adding define( 'WP_ACCESSIBLE_HOSTS', 'my.webnus.net' ); to wp-config.php, then try again.", 'modern-events-calendar-lite');
        }

        $text = esc_html__('The license server could not be reached, so your purchase code could not be checked. Please try again in a few minutes. If it keeps failing, contact support.', 'modern-events-calendar-lite');

        if ($message !== '') $text .= ' ' . sprintf(
            /* translators: %s: technical error message */
            esc_html__('Details: %s', 'modern-events-calendar-lite'),
            sanitize_text_field($message)
        );

        return $text;
    }

    /**
     * Customer-facing text for a refusal code from the activation server.
     *
     * @param string $code     machine-readable code from /activation/verify
     * @param string $fallback the server's own wording, used for unknown codes
     * @return string
     */
    private function activation_refusal_text($code, $fallback = '')
    {
        switch ($code)
        {
            case 'no_activations_left':
                return esc_html__('This license has reached its activation limit. Deactivate it on one of your other sites from your Webnus account (or upgrade your license), then try again.', 'modern-events-calendar-lite');

            case 'expired':
                return esc_html__('This license has expired. Please renew it to activate it on this site.', 'modern-events-calendar-lite');

            case 'revoked':
                return esc_html__('This license has been disabled. Please contact support.', 'modern-events-calendar-lite');

            case 'invalid_license':
                return esc_html__('This purchase code was not recognised. Please check that you copied it correctly.', 'modern-events-calendar-lite');

            case 'item_name_mismatch':
                return esc_html__('This purchase code belongs to a different product or license type. Please check the license type you selected.', 'modern-events-calendar-lite');

            case 'site_inactive':
                return esc_html__('This license is not active for this site address.', 'modern-events-calendar-lite');
        }

        $fallback = sanitize_text_field($fallback);
        return $fallback !== '' ? $fallback : esc_html__('Activation failed. Check your purchase code - it must match your license type.', 'modern-events-calendar-lite');
    }

    private function backup_settings(array $options, ?array $current = null)
    {
        $settings_keys = [
            'api_keys', 'active_campaign_api_key', 'campm_api_key', 'constantcontact_api_key',
            'constantcontact_client_secret', 'constantcontact_refresh_token', 'google_geocoding_api_key', 'google_maps_api_key',
            'google_recaptcha_sitekey', 'google_recaptcha_secretkey', 'google_recaptcha_v3_sitekey', 'google_recaptcha_v3_secretkey',
            'mailerlite_api_key', 'mchimp_api_key', 'mtcaptcha_sitekey', 'mtcaptcha_privatekey',
            'sms_twilio_account_sid', 'sms_twilio_auth_token',
            'weather_module_vs_api_key', 'weather_module_wa_api_key',
        ];
        $gateway_keys = [
            'account', 'api_username', 'api_password', 'api_signature', 'client_id',
            'publishable_key', 'secret', 'secret_key', 'webhook_secret',
        ];

        if ($current !== null && $this->backup_credential_is_missing($options['purchase_code'] ?? null)) unset($options['product_id'], $options['product_name']);
        $options = $this->backup_credentials($options, $current, ['purchase_code', 'product_id', 'product_name']);
        $settings = $this->backup_credentials((array) ($options['settings'] ?? []), $current === null ? null : (array) ($current['settings'] ?? []), $settings_keys);
        if ($settings || isset($options['settings'])) $options['settings'] = $settings;

        $gateways = (array) ($options['gateways'] ?? []);
        $current_gateways = (array) ($current['gateways'] ?? []);
        foreach (array_keys($gateways + $current_gateways) as $id)
        {
            $gateway = $this->backup_credentials((array) ($gateways[$id] ?? []), $current === null ? null : (array) ($current_gateways[$id] ?? []), $gateway_keys);
            if ($gateway || isset($gateways[$id])) $gateways[$id] = $gateway;
        }
        if ($gateways || isset($options['gateways'])) $options['gateways'] = $gateways;

        return $options;
    }

    private function backup_credentials(array $options, ?array $current, array $keys)
    {
        foreach ($keys as $key)
        {
            if ($current !== null)
            {
                $value = $options[$key] ?? null;
                if ($key === 'api_keys')
                {
                    // A masked key list cannot safely replace the site's current list.
                    if (is_array($value) && $value && !array_filter($value, function ($entry) {
                        return !is_array($entry) || $this->backup_credential_is_missing($entry['key'] ?? null);
                    })) continue;
                }
                else if (!$this->backup_credential_is_missing($value)) continue;
                if (isset($current[$key]))
                {
                    $options[$key] = $current[$key];
                    continue;
                }
            }
            unset($options[$key]);
        }

        return $options;
    }

    private function backup_credential_is_missing($value)
    {
        return !is_scalar($value) || trim((string) $value) === '' ||
            preg_match('/\*{3,}|[\x{2022}\x{25CF}]{3,}|^\[?(?:redacted|masked)\]?$/iu', trim((string) $value));
    }

    /* Download MEC settings */
    public function download_settings()
    {
        // Current User is not Permitted
        if (!current_user_can('mec_settings') and !current_user_can('administrator')) $this->main->response(['success' => 0, 'code' => 'ADMIN_ONLY']);

        if (!wp_verify_nonce(sanitize_text_field($_REQUEST['nonce']), 'mec_settings_download'))
        {
            exit();
        }

        $content = wp_json_encode($this->backup_settings((array) get_option('mec_options')));

        header('Content-type: application/txt');
        header('Content-Description: MEC Settings');
        header('Content-Disposition: attachment; filename="mec_options_backup_' . date('d-m-Y') . '.json"');
        header('Content-Transfer-Encoding: binary');
        header('Expires: 0');
        header('Cache-Control: no-cache, no-store, max-age=0, must-revalidate');
        print_r($content);
        wp_die();
    }

    /* Close addons notification */
    public function close_notification()
    {
        // Current User is not Permitted
        if (!current_user_can('mec_settings') and !current_user_can('administrator')) $this->main->response(['success' => 0, 'code' => 'ADMIN_ONLY']);
        if (!wp_verify_nonce(sanitize_text_field($_REQUEST['nonce']), 'mec_settings_nonce')) exit();

        update_option('mec_addons_notification_option', 'open');
        wp_die();
    }

    /* Close addons notification */
    public function close_cmsg_2_notification()
    {
        // Current User is not Permitted
        if (!current_user_can('mec_settings') and !current_user_can('administrator')) $this->main->response(['success' => 0, 'code' => 'ADMIN_ONLY']);
        if (!wp_verify_nonce(sanitize_text_field($_REQUEST['nonce']), 'mec_settings_nonce')) exit();

        update_option('mec_custom_msg_2_close_option', 'open');
        wp_die();
    }

    /* Close addons notification */
    public function close_cmsg_notification()
    {
        // Current User is not Permitted
        if (!current_user_can('mec_settings') and !current_user_can('administrator')) $this->main->response(['success' => 0, 'code' => 'ADMIN_ONLY']);
        if (!wp_verify_nonce(sanitize_text_field($_REQUEST['nonce']), 'mec_settings_nonce')) exit();

        update_option('mec_custom_msg_close_option', 'open');
        wp_die();
    }

    /* IA-01: dismiss the dashboard Lite upsell card for this user only.
       Per-user on purpose: one editor closing the card must not hide it for
       the person who can actually upgrade. The card resurfaces after 30 days
       - the template decides from the timestamp, this only records it. */
    public function dismiss_intro_upsell()
    {
        if (!is_user_logged_in()) $this->main->response(['success' => 0, 'code' => 'LOGIN_REQUIRED']);
        if (!wp_verify_nonce(sanitize_text_field($_REQUEST['nonce']), 'mec_settings_nonce')) exit();

        update_user_meta(get_current_user_id(), 'mec_intro_upsell_dismissed', time());
        wp_die();
    }

    /* I-02: dismiss the remote announcement card for this user, keyed by
       the remote post ID. Per-user on purpose (WP admin-notice pattern):
       the stored ID only hides THAT announcement; anything new the feed
       publishes shows up until it is dismissed in turn. */
    public function dismiss_intro_remote()
    {
        if (!is_user_logged_in()) $this->main->response(['success' => 0, 'code' => 'LOGIN_REQUIRED']);
        if (!wp_verify_nonce(sanitize_text_field($_REQUEST['nonce']), 'mec_settings_nonce')) exit();

        update_user_meta(get_current_user_id(), 'mec_intro_remote_dismissed', absint($_REQUEST['post_id']));
        wp_die();
    }

    /* Import MEC settings */
    public function import_settings()
    {
        // Current User is not Permitted
        if (!current_user_can('mec_settings') and !current_user_can('administrator')) $this->main->response(['success' => 0, 'code' => 'ADMIN_ONLY']);
        if (!wp_verify_nonce(sanitize_text_field($_REQUEST['nonce']), 'mec_settings_nonce')) exit();

        $options = $this->main->sanitize_deep_array($_REQUEST['content'] ?? []);
        if (!is_array($options))
        {
            echo '<div class="mec-message-import-error mec-error">' . esc_html__('Your option is not in JSON format. Please insert correct options in this field and try again.', 'modern-events-calendar-lite') . '</div>';
            exit();
        }
        else
        {
            if (empty($options))
            {
                echo '<div class="mec-message-import-error mec-error">' . esc_html__('Your options field can not be empty!', 'modern-events-calendar-lite') . '</div>';
                exit;
            }
            else
            {
                update_option('mec_options', $this->backup_settings($options, (array) get_option('mec_options')));
                echo '<div class="mec-message-import-success mec-success">' . esc_html__('Your options imported successfuly.', 'modern-events-calendar-lite') . '</div>';
            }
        }

        wp_die();
    }

    /**
     * highlighting menu when click on taxonomy
     * @param string $parent_file
     * @return string
     * @author Webnus <info@webnus.net>
     */
    public function mec_parent_menu_highlight($parent_file)
    {
        global $current_screen;

        $taxonomy = $current_screen->taxonomy;
        $post_type = $current_screen->post_type;

        // Don't do amything if the post type is not our post type
        if (!in_array($post_type, [
            $this->PT,
            $this->main->get_email_post_type(),
            $this->main->get_certificate_post_type(),
        ])) return $parent_file;

        // Other Post Types
        if ($post_type === $this->main->get_email_post_type()) return 'mec-intro';
        if ($post_type === $this->main->get_certificate_post_type()) return 'mec-intro';

        // Tag Taxonomy
        $tag_taxonomy = apply_filters('mec_taxonomy_tag', '');

        switch ($taxonomy)
        {
            case 'mec_category':
            case $tag_taxonomy:
            case 'mec_label':
            case 'mec_location':
            case 'mec_organizer':
            case 'mec_speaker':
            case 'mec_sponsor':

                $parent_file = 'mec-intro';
                break;

            default:
                //nothing
                break;
        }

        return $parent_file;
    }

    public function mec_sub_menu_highlight($submenu_file)
    {
        global $current_screen;

        $taxonomy = $current_screen->taxonomy;
        $post_type = $current_screen->post_type;

        // Don't do amything if the post type is not our post type
        if (!in_array($post_type, [
            $this->PT,
            $this->main->get_email_post_type(),
            $this->main->get_certificate_post_type(),
        ])) return $submenu_file;

        // Other Post Types
        if ($post_type === $this->main->get_email_post_type()) return 'edit.php?post_type=' . $post_type;
        if ($post_type === $this->main->get_certificate_post_type()) return 'edit.php?post_type=' . $post_type;

        // Tag Taxonomy
        $tag_taxonomy = apply_filters('mec_taxonomy_tag', '');

        switch ($taxonomy)
        {
            case 'mec_category':

                $submenu_file = 'edit-tags.php?taxonomy=mec_category&post_type=' . $this->PT;
                break;
            case $tag_taxonomy:

                $submenu_file = 'edit-tags.php?taxonomy=' . $tag_taxonomy . '&post_type=' . $this->PT;
                break;
            case 'mec_label':

                $submenu_file = 'edit-tags.php?taxonomy=mec_label&post_type=' . $this->PT;
                break;
            case 'mec_location':

                $submenu_file = 'edit-tags.php?taxonomy=mec_location&post_type=' . $this->PT;
                break;
            case 'mec_organizer':

                $submenu_file = 'edit-tags.php?taxonomy=mec_organizer&post_type=' . $this->PT;
                break;
            case 'mec_speaker':

                $submenu_file = 'edit-tags.php?taxonomy=mec_speaker&post_type=' . $this->PT;
                break;
            case 'mec_sponsor':

                $submenu_file = 'edit-tags.php?taxonomy=mec_sponsor&post_type=' . $this->PT;
                break;
            default:
                //nothing
                break;
        }

        return $submenu_file;
    }

    /**
     * Add the support menu
     * @author Webnus <info@webnus.net>
     */
    public function support_menu()
    {
        add_submenu_page('mec-intro', esc_html__('MEC - Support', 'modern-events-calendar-lite'), esc_html__('Support', 'modern-events-calendar-lite'), 'manage_options', 'MEC-support', [$this, 'support_page']);
    }

    /**
     * Add the .mec-ds-settings body class on the settings page (UX plan item D1).
     * Report & IX pages share the same design-system tokens (section 31 of
     * backend-refinements.css) so they render on the settings look.
     * @param string $classes
     * @return string
     * @author Webnus <info@webnus.net>
     */
    public function admin_body_class($classes)
    {
        $page = isset($_REQUEST['page']) ? sanitize_text_field($_REQUEST['page']) : '';

        if(in_array(trim($page), ['MEC-settings', 'MEC-report', 'MEC-ix', 'MEC-ai', 'MEC-support', 'MEC-addons', 'MEC-go-pro'])) $classes .= ' mec-ds-settings';

        // Post screens that use the event editor design (.mec-metabox). Add-ons can join through the filter.
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if ($screen and !empty($screen->post_type) and in_array($screen->post_type, (array) apply_filters('mec_design_post_types', ['mec-events', 'mec_calendars', 'mec-books', 'mec-webhooks']), true)) $classes .= ' mec-admin-screen';

        return $classes;
    }

    /**
     * Add the calendars menu
     * @author Webnus <info@webnus.net>
     */
    public function menus()
    {
        global $submenu;
        unset($submenu['mec-intro'][2]);

        remove_menu_page('edit.php?post_type=mec-events');
        remove_menu_page('edit.php?post_type=mec_calendars');
        do_action('before_mec_submenu_action');

        add_submenu_page('mec-intro', esc_html__('Add Event', 'modern-events-calendar-lite'), esc_html__('Add Event', 'modern-events-calendar-lite'), apply_filters('mec_menu_cap', 'edit_posts', 'add_event'), 'post-new.php?post_type=' . $this->PT);
        add_submenu_page('mec-intro', esc_html__('Tags', 'modern-events-calendar-lite'), esc_html__('Tags', 'modern-events-calendar-lite'), apply_filters('mec_menu_cap', 'edit_others_posts', 'tags'), 'edit-tags.php?taxonomy=' . apply_filters('mec_taxonomy_tag', '') . '&post_type=' . $this->PT);
        add_submenu_page('mec-intro', esc_html($this->main->m('taxonomy_categories', esc_html__('Categories', 'modern-events-calendar-lite'))), esc_html($this->main->m('taxonomy_categories', esc_html__('Categories', 'modern-events-calendar-lite'))), apply_filters('mec_menu_cap', 'edit_others_posts', 'categories'), 'edit-tags.php?taxonomy=mec_category&post_type=' . $this->PT);
        add_submenu_page('mec-intro', esc_html($this->main->m('taxonomy_labels', esc_html__('Labels', 'modern-events-calendar-lite'))), esc_html($this->main->m('taxonomy_labels', esc_html__('Labels', 'modern-events-calendar-lite'))), apply_filters('mec_menu_cap', 'edit_others_posts', 'labels'), 'edit-tags.php?taxonomy=mec_label&post_type=' . $this->PT);
        add_submenu_page('mec-intro', esc_html($this->main->m('taxonomy_locations', esc_html__('Locations', 'modern-events-calendar-lite'))), esc_html($this->main->m('taxonomy_locations', esc_html__('Locations', 'modern-events-calendar-lite'))), apply_filters('mec_menu_cap', 'edit_others_posts', 'locations'), 'edit-tags.php?taxonomy=mec_location&post_type=' . $this->PT);

        // Organizers Menu
        if (!isset($this->settings['organizers_status']) || $this->settings['organizers_status'])
        {
            add_submenu_page('mec-intro', esc_html($this->main->m('taxonomy_organizers', esc_html__('Organizers', 'modern-events-calendar-lite'))), esc_html($this->main->m('taxonomy_organizers', esc_html__('Organizers', 'modern-events-calendar-lite'))), apply_filters('mec_menu_cap', 'edit_others_posts', 'organizers'), 'edit-tags.php?taxonomy=mec_organizer&post_type=' . $this->PT);
        }

        // Speakers Menu
        if (isset($this->settings['speakers_status']) and $this->settings['speakers_status'])
        {
            add_submenu_page('mec-intro', esc_html($this->main->m('taxonomy_speakers', esc_html__('Speakers', 'modern-events-calendar-lite'))), esc_html($this->main->m('taxonomy_speakers', esc_html__('Speakers', 'modern-events-calendar-lite'))), apply_filters('mec_menu_cap', 'edit_others_posts', 'speakers'), 'edit-tags.php?taxonomy=mec_speaker&post_type=' . $this->PT);
        }

        // Sponsors Menu
        if ($this->getPRO() and isset($this->settings['sponsors_status']) and $this->settings['sponsors_status'])
        {
            add_submenu_page('mec-intro', esc_html($this->main->m('taxonomy_sponsors', esc_html__('Sponsors', 'modern-events-calendar-lite'))), esc_html($this->main->m('taxonomy_sponsors', esc_html__('Sponsors', 'modern-events-calendar-lite'))), apply_filters('mec_menu_cap', 'edit_others_posts', 'sponsors'), 'edit-tags.php?taxonomy=mec_sponsor&post_type=' . $this->PT);
        }

        $capability = current_user_can('administrator') ? 'manage_options' : 'mec_shortcodes';
        $capability = apply_filters('mec_menu_cap', $capability, 'shortcodes');
        add_submenu_page('mec-intro', esc_html__('Shortcodes', 'modern-events-calendar-lite'), esc_html__('Shortcodes', 'modern-events-calendar-lite'), $capability, 'edit.php?post_type=mec_calendars');

        // Auto Email Menu
        if ($this->getPRO() and isset($this->settings['auto_emails_module_status']) and $this->settings['auto_emails_module_status'])
        {
            $capability = apply_filters('mec_menu_cap', 'manage_options', 'emails');
            add_submenu_page('mec-intro', esc_html__('Emails', 'modern-events-calendar-lite'), esc_html__('Emails', 'modern-events-calendar-lite'), $capability, 'edit.php?post_type=mec-emails');
        }

        // Certificates Menu
        if ($this->getPRO() and isset($this->settings['certificate_status']) and $this->settings['certificate_status'])
        {
            $capability = apply_filters('mec_menu_cap', 'manage_options', 'certificate');
            add_submenu_page('mec-intro', esc_html__('Certificates', 'modern-events-calendar-lite'), esc_html__('Certificates', 'modern-events-calendar-lite'), $capability, 'edit.php?post_type=' . $this->main->get_certificate_post_type());
        }

        // Webhooks Menu
        if (isset($this->settings['webhooks_status']) and $this->settings['webhooks_status'])
        {
            $capability = apply_filters('mec_menu_cap', 'manage_options', 'webhooks');
            add_submenu_page('mec-intro', esc_html__('Webhooks', 'modern-events-calendar-lite'), esc_html__('Webhooks', 'modern-events-calendar-lite'), $capability, 'edit.php?post_type=mec-webhooks');
        }

        $capability = (current_user_can('administrator') ? 'manage_options' : 'mec_settings');
        add_submenu_page('mec-intro', esc_html__('MEC - Settings', 'modern-events-calendar-lite'), esc_html__('Settings', 'modern-events-calendar-lite'), apply_filters('mec_menu_cap', $capability, 'settings'), 'MEC-settings', [$this, 'page']);
        do_action('mec_after_settings_submenu', $capability);

        add_submenu_page('mec-intro', esc_html__('MEC - Addons', 'modern-events-calendar-lite'), esc_html__('Addons', 'modern-events-calendar-lite'), apply_filters('mec_menu_cap', 'manage_options', 'addons'), 'MEC-addons', [$this, 'addons']);
        add_submenu_page('mec-intro', esc_html__('MEC - Wizard', 'modern-events-calendar-lite'), esc_html__('Wizard', 'modern-events-calendar-lite'), apply_filters('mec_menu_cap', 'edit_pages', 'wizard'), 'MEC-wizard', [$this, 'setup_wizard']);

        // Package, not licence. Someone running the Pro package already bought
        // it; telling them to "Go Pro" because their licence is not activated
        // is wrong, and it points them at the store instead of at the
        // activation screen that would actually fix their site.
        if (!$this->isProBuild()) add_submenu_page('mec-intro', esc_html__('MEC - Go Pro', 'modern-events-calendar-lite'), esc_html__('Go Pro', 'modern-events-calendar-lite'), apply_filters('mec_menu_cap', 'manage_options', 'go_pro'), 'MEC-go-pro', [$this, 'go_pro']);
        do_action('after_mec_submenu_action');
    }

    /**
     * Get Wizard page
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function setup_wizard()
    {
        $this->display_wizard();
    }

    /**
     * Show Wizard page
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function display_wizard()
    {
        $path = MEC::import('app.features.mec.wizard', true, true);
        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());

        // Creation wizards: self-contained dialogs that must not go through
        // MEC_kses (it strips SVG geometry and some ARIA attributes).
        include MEC::import('app.features.popup.event', true, true);
        include MEC::import('app.features.popup.shortcode', true, true);
    }

    /**
     * Register post type of calendars/custom shortcodes
     * @author Webnus <info@webnus.net>
     *
     */
    public function register_post_type()
    {
        $elementor = class_exists('MEC_Shortcode_Builder') && did_action('elementor/loaded') ? true : false;

        register_post_type('mec_calendars',
            [
                'labels' => [
                    'name' => __('Shortcodes', 'modern-events-calendar-lite'),
                    'singular_name' => __('Shortcode', 'modern-events-calendar-lite'),
                    'add_new' => __('Add Shortcode', 'modern-events-calendar-lite'),
                    'add_new_item' => __('Add New Shortcode', 'modern-events-calendar-lite'),
                    'not_found' => __('No shortcodes found!', 'modern-events-calendar-lite'),
                    'all_items' => __('All Shortcodes', 'modern-events-calendar-lite'),
                    'edit_item' => __('Edit shortcodes', 'modern-events-calendar-lite'),
                    'not_found_in_trash' => __('No shortcodes found in Trash!', 'modern-events-calendar-lite'),
                ],
                'public' => $elementor,
                'show_in_nav_menus' => false,
                'show_in_admin_bar' => $elementor,
                'show_ui' => true,
                'has_archive' => false,
                'exclude_from_search' => true,
                'publicly_queryable' => $elementor,
                'show_in_menu' => 'mec-intro',
                'supports' => ['title'],
            ]
        );

        do_action('mec_register_post_type');
    }

    /**
     * Filter columns of calendars/custom shortcodes
     * @param array $columns
     * @return array
     * @author Webnus <info@webnus.net>
     */
    public function filter_columns($columns)
    {
        $columns['shortcode'] = esc_html__('Shortcode', 'modern-events-calendar-lite');
        return $columns;
    }

    /**
     * Filter column content of calendars/custom shortcodes
     * @param string $column_name
     * @param int $post_id
     * @author Webnus <info@webnus.net>
     */
    public function filter_columns_content($column_name, $post_id)
    {
        if ($column_name == 'shortcode')
        {
            echo '[MEC id="' . $post_id . '"]';
        }
    }

    /**
     * Register meta boxes of calendars/custom shortcodes
     * @author Webnus <info@webnus.net>
     */
    public function register_meta_boxes()
    {
        // Fix conflict between Ultimate GDPR and niceSelect
        $screen = get_current_screen();
        if ($screen->id == 'mec_calendars') remove_all_actions('acf/input/admin_head');

        add_meta_box('mec_calendar_display_options', esc_html__('Display Options', 'modern-events-calendar-lite'), [$this, 'meta_box_display_options'], 'mec_calendars', 'normal', 'high');
        add_meta_box('mec_calendar_filter', esc_html__('Filter Options', 'modern-events-calendar-lite'), [$this, 'meta_box_filter'], 'mec_calendars', 'normal', 'high');
        add_meta_box('mec_calendar_shortcode', esc_html__('Shortcode', 'modern-events-calendar-lite'), [$this, 'meta_box_shortcode'], 'mec_calendars', 'side');
        add_meta_box('mec_calendar_search_form', esc_html__('Search Form', 'modern-events-calendar-lite'), [$this, 'meta_box_search_form'], 'mec_calendars', 'side');
        add_meta_box('mec_calendar_icons', esc_html__('Icon Options', 'modern-events-calendar-lite'), [$this, 'meta_box_icons'], 'mec_calendars', 'normal', 'low');
    }

    /**
     * Tags the shortcode editor metaboxes with .mec-metabox so they share the
     * event editor design (see MEC_main::tag_mec_metaboxes).
     * @author Webnus <info@webnus.net>
     */
    public function tag_mec_metaboxes()
    {
        $this->main->tag_mec_metaboxes('mec_calendars');
    }

    public function action_links($actions, $post)
    {
        if ($post->post_type != 'mec_calendars') return $actions;

        // Editor and Higher
        if (current_user_can('edit_post', $post->ID))
        {
            // Duplicate Button
            $actions['mec-duplicate'] = '<a href="' . esc_url($this->main->add_qs_vars(['mec-action' => 'duplicate-shortcode', 'id' => $post->ID])) . '">' . esc_html__('Duplicate', 'modern-events-calendar-lite') . '</a>';
        }

        return $actions;
    }

    public function duplicate_shortcode()
    {
        // It's not a duplicate request
        if (!isset($_GET['mec-action']) or (isset($_GET['mec-action']) and sanitize_text_field($_GET['mec-action']) != 'duplicate-shortcode')) return false;

        // Shortcode ID to duplicate
        $id = isset($_GET['id']) ? (int) sanitize_text_field($_GET['id']) : 0;
        if (!$id) return false;

        // Only editor and higher
        if (!current_user_can('edit_post', $id)) return false;

        // Duplicate Shortcode
        $new_post_id = $this->main->duplicate_post($id);

        wp_redirect('post.php?post=' . $new_post_id . '&action=edit');
        exit;
    }

    /**
     * Save calendars/custom shortcodes
     * @param int $post_id
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function save_calendar($post_id)
    {
        // Check if our nonce is set.
        if (!isset($_POST['mec_calendar_nonce'])) return;

        // Verify that the nonce is valid.
        if (!wp_verify_nonce(sanitize_text_field($_POST['mec_calendar_nonce']), 'mec_calendar_data')) return;

        // If this is an autosave, our form has not been submitted, so we don't want to do anything.
        if (defined('DOING_AUTOSAVE') and DOING_AUTOSAVE) return;

        $terms = isset($_POST['mec_tax_input']) ? $this->main->sanitize_deep_array($_POST['mec_tax_input']) : [];

        $categories_arr = (isset($terms['mec_category']) and is_array($terms['mec_category'])) ? $terms['mec_category'] : [];
        $ex_categories_arr = (isset($terms['mec_ex_category']) and is_array($terms['mec_ex_category'])) ? $terms['mec_ex_category'] : [];
        foreach ($ex_categories_arr as $ex_category)
        {
            $f = array_search($ex_category, $categories_arr);
            if (is_numeric($f)) unset($categories_arr[$f]);
        }

        $categories = sanitize_text_field(implode(',', $categories_arr));
        $ex_categories = sanitize_text_field(implode(',', $ex_categories_arr));

        $locations_arr = (isset($terms['mec_location']) and is_array($terms['mec_location'])) ? $terms['mec_location'] : [];
        $ex_locations_arr = (isset($terms['mec_ex_location']) and is_array($terms['mec_ex_location'])) ? $terms['mec_ex_location'] : [];
        foreach ($ex_locations_arr as $ex_location)
        {
            $f = array_search($ex_location, $locations_arr);
            if (is_numeric($f)) unset($locations_arr[$f]);
        }

        $locations = sanitize_text_field(implode(',', $locations_arr));
        $ex_locations = sanitize_text_field(implode(',', $ex_locations_arr));

        $organizers_arr = (isset($terms['mec_organizer']) and is_array($terms['mec_organizer'])) ? $terms['mec_organizer'] : [];
        $ex_organizers_arr = (isset($terms['mec_ex_organizer']) and is_array($terms['mec_ex_organizer'])) ? $terms['mec_ex_organizer'] : [];
        foreach ($ex_organizers_arr as $ex_organizer)
        {
            $f = array_search($ex_organizer, $organizers_arr);
            if (is_numeric($f)) unset($organizers_arr[$f]);
        }

        $organizers = sanitize_text_field(implode(',', $organizers_arr));
        $ex_organizers = sanitize_text_field(implode(',', $ex_organizers_arr));

        $speakers_arr = (isset($terms['mec_speaker']) and is_array($terms['mec_speaker'])) ? $terms['mec_speaker'] : [];
        $ex_speakers_arr = (isset($terms['mec_ex_speaker']) and is_array($terms['mec_ex_speaker'])) ? $terms['mec_ex_speaker'] : [];
        foreach ($ex_speakers_arr as $ex_speaker)
        {
            $f = array_search($ex_speaker, $speakers_arr);
            if (is_numeric($f)) unset($speakers_arr[$f]);
        }

        $speakers = sanitize_text_field(implode(',', $speakers_arr));
        $ex_speakers = sanitize_text_field(implode(',', $ex_speakers_arr));

        $sponsors = (isset($terms['mec_sponsor']) and is_array($terms['mec_sponsor'])) ? sanitize_text_field(implode(',', $terms['mec_sponsor'])) : '';

        $labels_arr = (isset($terms['mec_label']) and is_array($terms['mec_label'])) ? $terms['mec_label'] : [];
        $ex_labels_arr = (isset($terms['mec_ex_labels']) and is_array($terms['mec_ex_labels'])) ? $terms['mec_ex_labels'] : [];
        foreach ($ex_labels_arr as $ex_label)
        {
            $f = array_search($ex_label, $labels_arr);
            if (is_numeric($f)) unset($labels_arr[$f]);
        }

        $labels = sanitize_text_field(implode(',', $labels_arr));
        $ex_labels = sanitize_text_field(implode(',', $ex_labels_arr));

        $tags = isset($terms['mec_tag']) && is_array($terms['mec_tag']) ? $terms['mec_tag'] : [];
        $ex_tags = isset($terms['mec_ex_tags']) && is_array($terms['mec_ex_tags']) ? $terms['mec_ex_tags'] : [];

        $authors_arr = (isset($terms['mec_author']) and is_array($terms['mec_author'])) ? $terms['mec_author'] : [];
        $ex_authors_arr = (isset($terms['mec_ex_authors']) and is_array($terms['mec_ex_authors'])) ? $terms['mec_ex_authors'] : [];

        foreach ($ex_authors_arr as $ex_author)
        {
            $f = array_search($ex_author, $authors_arr);
            if (is_numeric($f)) unset($authors_arr[$f]);
        }

        $authors = sanitize_text_field(implode(',', $authors_arr));
        $ex_authors = sanitize_text_field(implode(',', $ex_authors_arr));

        // Fix tags
        if (is_array($tags) and count($tags) == 1 and trim($tags[0]) == '') $tags = [];
        if (is_array($tags))
        {
            $tags = array_map('trim', $tags);
            $tags = implode(',', $tags);
        }

        // Fix Ex tags
        if (is_array($ex_tags) and count($ex_tags) == 1 and trim($ex_tags[0]) == '') $ex_tags = [];
        if (is_array($ex_tags))
        {
            $ex_tags = array_map('trim', $ex_tags);
            $ex_tags = implode(',', $ex_tags);
        }

        update_post_meta($post_id, 'label', $labels);
        update_post_meta($post_id, 'ex_label', $ex_labels);
        update_post_meta($post_id, 'category', $categories);
        update_post_meta($post_id, 'ex_category', $ex_categories);
        update_post_meta($post_id, 'location', $locations);
        update_post_meta($post_id, 'ex_location', $ex_locations);
        update_post_meta($post_id, 'organizer', $organizers);
        update_post_meta($post_id, 'ex_organizer', $ex_organizers);
        update_post_meta($post_id, 'speaker', $speakers);
        update_post_meta($post_id, 'ex_speaker', $ex_speakers);
        update_post_meta($post_id, 'sponsor', $sponsors);
        update_post_meta($post_id, 'tag', $tags);
        update_post_meta($post_id, 'ex_tag', $ex_tags);
        update_post_meta($post_id, 'author', $authors);
        update_post_meta($post_id, 'ex_author', $ex_authors);

        do_action('mec_shortcode_filters_save', $post_id, $terms);

        $mec = (isset($_POST['mec']) ? $this->main->sanitize_deep_array($_POST['mec']) : []);

        // Icons
        $icons = isset($mec['icons']) && is_array($mec['icons']) ? $mec['icons'] : [];
        update_post_meta($post_id, 'mec_icons', $icons);

        $skin = (isset($mec['skin']) ? sanitize_text_field($mec['skin']) : '');
        $skin = trim(trim($skin), "\"'");
        $start_date_type = ((isset($mec['sk-options'][$skin]) and isset($mec['sk-options'][$skin]['start_date_type'])) ? sanitize_text_field($mec['sk-options'][$skin]['start_date_type']) : 'today');
        $end_date_type = ((isset($mec['sk-options'][$skin]) and isset($mec['sk-options'][$skin]['end_date_type'])) ? sanitize_text_field($mec['sk-options'][$skin]['end_date_type']) : 'date');

        $ongoing = ((isset($mec['show_only_ongoing_events']) and $mec['show_only_ongoing_events']) ? 1 : 0);

        // Set start date to Today because of showing ongoing events
        if ($ongoing and in_array($skin, ['list', 'grid', 'agenda', 'timeline'])) $mec['sk-options'][$skin]['start_date_type'] = 'today';
        // Enable "Show Past Events" option since the start date is past
        else if (in_array($start_date_type, ['yesterday', 'start_last_year', 'start_last_month', 'start_last_week'])) $mec['show_past_events'] = 1;

        // Set date filter type to dropdown because of skin
        $month_filter_type = null;
        if (
            isset($mec['sf-options']) and
            is_array($mec['sf-options']) and
            isset($mec['sf-options'][$skin]) and
            is_array($mec['sf-options'][$skin]) and
            isset($mec['sf-options'][$skin]['month_filter']) and
            is_array($mec['sf-options'][$skin]['month_filter']) and
            isset($mec['sf-options'][$skin]['month_filter']['type'])
        ) $month_filter_type = $mec['sf-options'][$skin]['month_filter']['type'];

        if (!in_array($skin, ['list', 'grid', 'agenda', 'timeline', 'map', 'custom']) and $month_filter_type == 'date-range-picker') $mec['sf-options'][$skin]['month_filter']['type'] = 'dropdown';

        // Enable Descending Order
        if ($start_date_type === 'date' and $end_date_type === 'date' and isset($mec['sk-options'][$skin]) and isset($mec['sk-options'][$skin]['start_date']) and isset($mec['sk-options'][$skin]['maximum_date_range']) and trim($mec['sk-options'][$skin]['start_date']) and trim($mec['sk-options'][$skin]['maximum_date_range']) and strtotime($mec['sk-options'][$skin]['start_date']) > strtotime($mec['sk-options'][$skin]['maximum_date_range'])) $mec['sk-options'][$skin]['order_method'] = 'DESC';

        foreach ($mec as $key => $value) update_post_meta($post_id, $key, $value);

        // Non-blocking validation warnings (UX audit - Issue 4)
        $warnings = [];

        $skin_options = (isset($mec['sk-options'][$skin]) and is_array($mec['sk-options'][$skin])) ? $mec['sk-options'][$skin] : [];
        $start_date = (isset($skin_options['start_date']) and trim($skin_options['start_date']) != '') ? trim($skin_options['start_date']) : '';
        $maximum_date_range = (isset($skin_options['maximum_date_range']) and trim($skin_options['maximum_date_range']) != '') ? trim($skin_options['maximum_date_range']) : '';

        if ($start_date_type === 'date' and $start_date != '' and strtotime($start_date) === false) $warnings[] = sprintf(esc_html__('The start date "%s" is not a valid date. The calendar may render empty or incorrectly on the front end.', 'modern-events-calendar-lite'), $start_date);
        if ($end_date_type === 'date' and $maximum_date_range != '' and strtotime($maximum_date_range) === false) $warnings[] = sprintf(esc_html__('The maximum date "%s" is not a valid date. The calendar may render empty or incorrectly on the front end.', 'modern-events-calendar-lite'), $maximum_date_range);
        if ($start_date != '' and $maximum_date_range != '' and strtotime($start_date) and strtotime($maximum_date_range) and strtotime($start_date) > strtotime($maximum_date_range)) $warnings[] = sprintf(esc_html__('The start date (%1$s) is after the maximum date (%2$s). Events will be listed in reverse order. Swap the dates if this is unintentional.', 'modern-events-calendar-lite'), $start_date, $maximum_date_range);

        // Single-event skins need a valid event to render (round-2 proposal - required-event check)
        if (in_array($skin, ['cover', 'countdown', 'available_spot']))
        {
            $event_id = (isset($skin_options['event_id']) and trim($skin_options['event_id']) != '') ? trim($skin_options['event_id']) : '';

            if ($event_id === '' or (int) $event_id === 0) $warnings[] = esc_html__('This skin displays a single event, but no event is chosen. The front end will stay empty until you pick one. If no events exist yet, create an event first.', 'modern-events-calendar-lite');
            elseif ((int) $event_id === -1)
            {
                // "Next Upcoming Event" auto mode: needs at least one upcoming event
                $upcoming_ids = $this->main->get_upcoming_event_ids();
                if (!is_array($upcoming_ids) or !count($upcoming_ids)) $warnings[] = esc_html__('"Next Upcoming Event" is selected, but no upcoming events were found. The front end will stay empty until an event is scheduled.', 'modern-events-calendar-lite');
            }
            elseif (get_post_status((int) $event_id) !== 'publish') $warnings[] = sprintf(esc_html__('The selected event (ID %s) is not published anymore. Pick another event to keep the calendar working.', 'modern-events-calendar-lite'), $event_id);
        }

        if (count($warnings)) set_transient('mec_cal_validation_' . $post_id, $warnings, 120);
        else delete_transient('mec_cal_validation_' . $post_id);
    }

    /**
     * Show non-blocking validation warnings after saving a calendar/shortcode
     * @author Webnus <info@webnus.net>
     */
    public function calendar_validation_notices()
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen or !in_array($screen->base, ['post', 'post_new']) or $screen->post_type !== 'mec_calendars') return;

        $post_id = get_the_ID();
        if (!$post_id) return;

        $warnings = get_transient('mec_cal_validation_' . $post_id);
        if (!$warnings or !is_array($warnings) or !count($warnings)) return;

        delete_transient('mec_cal_validation_' . $post_id);

        echo '<div class="notice notice-warning is-dismissible mec-admin-notice"><p><strong>' . esc_html__('MEC Shortcode: please review', 'modern-events-calendar-lite') . '</strong></p><ul style="list-style:disc;padding-inline-start:20px;margin-top:4px">';
        foreach ($warnings as $warning) echo '<li>' . esc_html($warning) . '</li>';
        echo '</ul></div>';
    }

    /**
     * Annotate the title placeholder of the calendar/shortcode post type
     * (UX audit - Issue 14): the WP title is only an internal name, visitors never see it.
     * @param string $text
     * @param WP_Post $post
     * @return string
     * @author Webnus <info@webnus.net>
     */
    public function enter_title_here($text, $post)
    {
        if ($post and isset($post->post_type) and $post->post_type === 'mec_calendars') return esc_html__('Internal name (not shown to visitors)', 'modern-events-calendar-lite');
        return $text;
    }

    /**
     * Show content of filter meta box
     * @param object $post
     * @author Webnus <info@webnus.net>
     */
    public function meta_box_filter($post)
    {
        $path = MEC::import('app.features.mec.meta_boxes.filter', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of shortcode meta box
     * @param object $post
     * @author Webnus <info@webnus.net>
     */
    public function meta_box_shortcode($post)
    {
        $path = MEC::import('app.features.mec.meta_boxes.shortcode', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of search form meta box
     * @param object $post
     * @author Webnus <info@webnus.net>
     */
    public function meta_box_search_form($post)
    {
        $path = MEC::import('app.features.mec.meta_boxes.search_form', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of display options meta box
     * @param object $post
     * @author Webnus <info@webnus.net>
     */
    public function meta_box_display_options($post)
    {
        $path = MEC::import('app.features.mec.meta_boxes.display_options', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of skin options meta box
     * @param object $post
     * @author Webnus <info@webnus.net>
     */
    public function meta_box_skin_options($post)
    {
        $path = MEC::import('app.features.mec.meta_boxes.skin_options', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of icons meta box
     * @param object $post
     * @author Webnus <info@webnus.net>
     */
    public function meta_box_icons($post)
    {
        $path = MEC::import('app.features.mec.meta_boxes.icons', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Get Addons page
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function go_pro()
    {
        $this->display_go_pro();
    }

    /**
     * Show go_pro page
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function display_go_pro()
    {
        $path = MEC::import('app.features.mec.go-pro', true, true);
        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Get Addons page
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function addons()
    {
        $this->display_addons();
    }

    /**
     * Show Addons page
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function display_addons()
    {
        $path = MEC::import('app.features.mec.addons', true, true);
        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show support page
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function display_support()
    {
        $path = MEC::import('app.features.mec.support-page', true, true);
        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * support page
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function support_page()
    {
        $this->display_support();
    }

    /**
     * AJAX: collect system report server-side and ask my.webnus for a ctx token.
     * License key never leaves PHP / browser JS.
     *
     * @return void
     */
    public function support_context()
    {
        if (!check_ajax_referer('mec_support', 'nonce', false)) {
            wp_send_json_error(['reason' => 'forbidden'], 403);
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['reason' => 'forbidden'], 403);
        }

        $theme = wp_get_theme();
        $topic = isset($_POST['topic']) ? sanitize_text_field(wp_unslash($_POST['topic'])) : '';
        $message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';
        $updated = isset($_POST['updated']) && '1' === (string) $_POST['updated'];
        $include_sys = !isset($_POST['include_sys']) || '1' === (string) $_POST['include_sys'];

        $mec_options = get_option('mec_options');
        $license_key = (is_array($mec_options) && !empty($mec_options['purchase_code']))
            ? (string) $mec_options['purchase_code']
            : '';
        $license_product = (is_array($mec_options) && !empty($mec_options['product_name']))
            ? (string) $mec_options['product_name']
            : '';

        // Same entitlement logic as Support page (token / partner), never the raw key.
        $is_pro = $this->isProBuild();
        $token_ok = ($is_pro && class_exists('MEC_license')) ? (bool) MEC_license::instance()->licensed() : false;
        $partner = ($is_pro && class_exists('MEC_license')) ? MEC_license::instance()->partner_licence() : null;
        $lic_active = ($token_ok || is_array($partner));
        if (!$is_pro) {
            $license_status = 'Lite';
        } elseif ($lic_active) {
            $license_status = 'Active';
        } elseif ($license_key !== '') {
            $license_status = 'Expired';
        } else {
            $license_status = 'Not activated';
        }

        $memory = (string) ini_get('memory_limit');
        $curl_on = function_exists('curl_version');
        $debug_on = (defined('WP_DEBUG') && WP_DEBUG);

        // Leading blank lines so the user can type their issue above the report in Crisp.
        $report_text = "\n\n" . implode("\n", [
            '### System report (MEC Support page)',
            'Home URL: ' . home_url(),
            'Site URL: ' . site_url(),
            'MEC: ' . (defined('MEC_VERSION') ? MEC_VERSION : '') . ' (' . ($is_pro ? 'Pro' : 'Lite') . ') - License: ' . $license_status,
            'WordPress: ' . get_bloginfo('version') . ' - Multisite: ' . (is_multisite() ? 'Yes' : 'No') . ' - Locale: ' . get_locale(),
            'PHP: ' . PHP_VERSION . ' - Memory: ' . $memory . ' - cURL: ' . ($curl_on ? 'Yes' : 'No') . ' - WP_DEBUG: ' . ($debug_on ? 'On' : 'Off'),
        ]);

        $report = [
            'mec_version' => defined('MEC_VERSION') ? MEC_VERSION : '',
            'package' => $is_pro ? 'Pro' : 'Lite',
            'license_status' => $license_status,
            'license_product' => $license_product,
            'wp' => get_bloginfo('version'),
            'php' => PHP_VERSION,
            'memory' => $memory,
            'multisite' => is_multisite(),
            'locale' => get_locale(),
            'curl' => $curl_on,
            'debug' => $debug_on,
            'theme' => trim($theme->get('Name') . ' ' . $theme->get('Version')),
            'active_plugins' => $include_sys ? $this->support_context_active_plugins() : [],
            'home_url' => home_url(),
            'site_url_report' => site_url(),
            'report_text' => $report_text,
            'ticket_topic' => $topic,
            'ticket_message' => $message,
            'ticket_updated' => $updated,
        ];

        $endpoint = apply_filters(
            'mec_support_context_endpoint',
            'https://my.webnus.net/wp-json/webnus-support/v1/context'
        );

        $portal = apply_filters(
            'mec_support_context_portal',
            'https://my.webnus.net/support-tickets/'
        );

        // Lite / no key: open portal without ctx (fallback copy left to JS).
        if ($license_key === '') {
            wp_send_json_error([
                'fallback' => true,
                'reason' => 'no_license',
                'message' => 'No license key stored on this site.',
                'report' => $report,
                'url' => $portal,
            ]);
        }

        $response = wp_remote_post($endpoint, [
            'timeout' => 12,
            'headers' => ['Content-Type' => 'application/json'],
            'body' => wp_json_encode([
                'license_key' => $license_key,
                'site_url' => home_url(),
                'product' => 'mec',
                'report' => $report,
            ]),
        ]);

        if (is_wp_error($response)) {
            wp_send_json_error([
                'fallback' => true,
                'reason' => 'http_error',
                'message' => $response->get_error_message(),
                'report' => $report,
                'url' => $portal,
            ]);
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $raw = wp_remote_retrieve_body($response);
        $body = json_decode($raw, true);
        if (!is_array($body)) {
            $body = [];
        }

        if (in_array($code, [403, 429], true) && !empty($body['reason'])) {
            wp_send_json_error([
                'reason' => sanitize_key($body['reason']),
                'message' => isset($body['message']) ? sanitize_text_field($body['message']) : '',
                'fallback' => false,
            ], $code);
        }

        if (!empty($body['url']) && false !== strpos($body['url'], 'ctx=')) {
            wp_send_json([
                'token' => isset($body['token']) ? sanitize_text_field($body['token']) : '',
                'url' => esc_url_raw($body['url']),
            ]);
        }

        $remote_msg = isset($body['message']) ? sanitize_text_field($body['message']) : '';
        if ('' === $remote_msg) {
            // HTML fatal pages from WP won't JSON-decode — surface a short raw snippet.
            $remote_msg = 'HTTP ' . $code;
            if ($raw !== '') {
                $snippet = wp_strip_all_tags($raw);
                $snippet = preg_replace('/\s+/', ' ', $snippet);
                $snippet = substr(trim((string) $snippet), 0, 240);
                if ($snippet !== '') {
                    $remote_msg .= ' — ' . $snippet;
                }
            }
        }

        // Do not put system report in the portal URL (leaks data + bypasses rate limit / ownership).
        wp_send_json_error([
            'fallback' => true,
            'reason' => isset($body['reason']) ? sanitize_key($body['reason']) : 'remote_error',
            'message' => $remote_msg,
            'where' => isset($body['where']) ? sanitize_text_field((string) $body['where']) : '',
            'url' => add_query_arg('view', 'create', $portal),
            'http' => $code,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function support_context_active_plugins()
    {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $all = get_plugins();
        $active = (array) get_option('active_plugins', []);
        $list = [];

        foreach ($active as $file) {
            if (!isset($all[$file])) {
                continue;
            }
            $name = isset($all[$file]['Name']) ? $all[$file]['Name'] : $file;
            $ver = isset($all[$file]['Version']) ? $all[$file]['Version'] : '';
            $list[] = trim($name . ' ' . $ver);
            if (count($list) >= 80) {
                break;
            }
        }

        return $list;
    }

    /**
     * Show content settings menu
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function page()
    {
        $tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'MEC-settings';

        // Same single #mec-wrap root the Report (MEC-report) and Import /
        // Export (MEC-ix) pages render, so every settings tab shares it.
        echo '<div class="wrap" id="mec-wrap">';

        if ($tab == 'MEC-customcss') $this->styles();
        else if ($tab == 'MEC-ie') $this->import_export();
        else if ($tab == 'MEC-notifications') $this->notifications();
        else if ($tab == 'MEC-messages') $this->messages();
        else if ($tab == 'MEC-styling') $this->styling();
        else if ($tab == 'MEC-single') $this->single();
        else if ($tab == 'MEC-fes') $this->fes();
        else if ($tab == 'MEC-booking') $this->booking();
        else if ($tab == 'MEC-modules') $this->modules();
        else if ($tab == 'MEC-integrations') $this->integrations();
        else
        {
            // Some add-ons print their whole tab from inside this filter (and
            // others from the action below). Capture whatever they print so the
            // standard page header can always be placed above it, whichever
            // way the add-on renders.
            ob_start();
            $is_custom = apply_filters('mec_is_custom_settings', false, $tab);
            $filter_output = ob_get_clean();

            if ($is_custom)
            {
                $this->custom_settings_head($tab);

                echo $filter_output; // phpcs:ignore WordPress.Security.EscapeOutput -- printed by the add-on that owns the tab
                do_action('mec_display_settings_page', $tab);
            }
            else $this->settings();
        }

        echo '</div>';
    }

    /**
     * Prints the standard header above an add-on settings tab, identical to the
     * header core tabs print. Add-ons describe their tab through
     * 'mec_settings_custom_tab_meta' (title, icon, lead); core ships defaults
     * for the MEC add-ons that own a tab so they are consistent out of the box.
     *
     * @param string $tab
     * @return void
     */
    public function custom_settings_head($tab)
    {
        $defaults = [
            'mec-user-dashboard' => [
                'title' => __('User Dashboard', 'modern-events-calendar-lite'),
                'icon' => 'dashicons-admin-users',
                'lead' => __('Set up the front-end user dashboard: its page, layout and the sections your users can see.', 'modern-events-calendar-lite'),
            ],
            'mec-virtual-events' => [
                'title' => __('Virtual Events', 'modern-events-calendar-lite'),
                'icon' => 'dashicons-video-alt2',
                'lead' => __('Connect meeting platforms and choose the defaults for your virtual events.', 'modern-events-calendar-lite'),
            ],
            'mec-rsvp' => [
                'title' => __('RSVP', 'modern-events-calendar-lite'),
                'icon' => 'dashicons-groups',
                'lead' => __('Let visitors respond to your events and control RSVP forms, limits and reminders.', 'modern-events-calendar-lite'),
            ],
            'mec-seat' => [
                'title' => __('Seat', 'modern-events-calendar-lite'),
                'icon' => 'dashicons-tickets-alt',
                'lead' => __('Configure seat selection for event bookings.', 'modern-events-calendar-lite'),
            ],
            'mec-invoice' => [
                'title' => __('Invoice Options', 'modern-events-calendar-lite'),
                'icon' => 'dashicons-media-text',
                'lead' => __('Customize the invoices generated for bookings.', 'modern-events-calendar-lite'),
            ],
        ];

        $meta = isset($defaults[strtolower($tab)]) ? $defaults[strtolower($tab)] : [];

        /**
         * Add-ons: ['title' => 'RSVP', 'icon' => 'dashicons-groups', 'lead' => 'One line description']
         */
        $filtered = apply_filters('mec_settings_custom_tab_meta', $meta, $tab);
        if (is_array($filtered)) $meta = array_merge($meta, $filtered);

        $this->main->render_settings_page_head(
            isset($meta['title']) ? (string) $meta['title'] : '',
            isset($meta['icon']) ? (string) $meta['icon'] : 'dashicons-admin-generic',
            isset($meta['lead']) ? (string) $meta['lead'] : ''
        );
    }

    /**
     * Show content of settings tab
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function settings()
    {
        $path = MEC::import('app.features.mec.settings', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of styles tab
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function styles()
    {
        $path = MEC::import('app.features.mec.styles', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of styling tab
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function styling()
    {
        $path = MEC::import('app.features.mec.styling', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of single tab
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function single()
    {
        $path = MEC::import('app.features.mec.single', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of Frontend Event Submission tab
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function fes()
    {
        $path = MEC::import('app.features.mec.fes', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of booking tab
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function booking()
    {
        $path = MEC::import('app.features.mec.booking', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of modules tab
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function modules()
    {
        $path = MEC::import('app.features.mec.modules', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of import/export tab
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function import_export()
    {
        $path = MEC::import('app.features.mec.ie', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of notifications tab
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function notifications()
    {
        $path = MEC::import('app.features.mec.notifications', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of messages tab
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function messages()
    {
        $path = MEC::import('app.features.mec.messages', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Show content of integrations tab
     * @return void
     * @author Webnus <info@webnus.net>
     */
    public function integrations()
    {
        $path = MEC::import('app.features.mec.integrations', true, true);

        ob_start();
        include $path;
        echo MEC_kses::full(ob_get_clean());
    }

    /**
     * Whether to include google map library
     * @param boolean $gm_include
     * @return boolean
     * @author Webnus <info@webnus.net>
     */
    public function gm_include($gm_include)
    {
        // Don't include the library if google Maps API is set to don't load
        if (isset($this->settings['google_maps_dont_load_api']) and $this->settings['google_maps_dont_load_api']) return false;

        return $gm_include;
    }

    /**
     * Single Event Display Method
     * @param string $skin
     * @param int $value
     * @param int $image_popup
     * @return string
     */
    public function sed_method_field($skin, $value = 0, $image_popup = 0)
    {
        $image_popup_html = '<div class="mec-form-row mec-field mec-field--check mec-image-popup-wrap">
            <label class="mec-check" for="mec_skin_' . esc_attr($skin) . '_image_popup">
                <input type="hidden" name="mec[sk-options][' . esc_attr($skin) . '][image_popup]" value="0" />
                <input type="checkbox" name="mec[sk-options][' . esc_attr($skin) . '][image_popup]" id="mec_skin_' . esc_attr($skin) . '_image_popup" value="1" ';

        if ($image_popup == 1 or $image_popup == 'on') $image_popup_html .= ' checked="checked"';

        $image_popup_html .= '/><span>' . esc_html__('Display content\'s images as Popup', 'modern-events-calendar-lite') . '</span></label>
        </div>';

        return '<div class="mec-form-row mec-field mec-sed-method-wrap">
            <div class="mec-field__label">
                <label for="mec_skin_' . esc_attr($skin) . '_sed_method">' . esc_html__('Single Event Display Method', 'modern-events-calendar-lite') . '</label>
            </div>
            <div class="mec-field__control">
                <input type="hidden" name="mec[sk-options][' . esc_attr($skin) . '][sed_method]" value="' . esc_attr($value) . '" id="mec_skin_' . esc_attr($skin) . '_sed_method_field" />
                <ul class="mec-sed-methods" data-for="#mec_skin_' . esc_attr($skin) . '_sed_method_field">
                    <li data-method="0" class="' . (!$value ? 'active' : '') . '"><a href="#mec_skin_' . esc_attr($skin) . '_sed_method_field">' . esc_html__('Current Window', 'modern-events-calendar-lite') . '</a></li>
                    <li data-method="new" class="' . ($value === 'new' ? 'active' : '') . '"><a href="#mec_skin_' . esc_attr($skin) . '_sed_method_field">' . esc_html__('New Window', 'modern-events-calendar-lite') . '</a></li>
                    <li data-method="m1" class="' . ($value === 'm1' ? 'active' : '') . '"><a href="#mec_skin_' . esc_attr($skin) . '_sed_method_field">' . esc_html__('Modal Popup', 'modern-events-calendar-lite') . '</a></li>
                    <li data-method="no" class="' . ($value === 'no' ? 'active' : '') . '"><a href="#mec_skin_' . esc_attr($skin) . '_sed_method_field">' . esc_html__('Disable Link', 'modern-events-calendar-lite') . '</a></li>
                </ul>
            </div>
        </div>' . MEC_kses::form($image_popup_html);
    }

    public function order_method_field($skin, $value = 'ASC', $key = 'order_method')
    {
        return '<div class="mec-form-row mec-field mec-field--check">
            <label class="mec-check" for="mec_skin_' . esc_attr($skin) . '_' . esc_attr($key) . '">
                <input type="hidden" name="mec[sk-options][' . esc_attr($skin) . '][' . esc_attr($key) . ']" value="ASC" />
                <input type="checkbox" name="mec[sk-options][' . esc_attr($skin) . '][' . esc_attr($key) . ']" id="mec_skin_' . esc_attr($skin) . '_' . esc_attr($key) . '" value="DESC" ' . ($value == 'DESC' ? 'checked="checked"' : '') . ' /><span>' . esc_html__('Descending Order', 'modern-events-calendar-lite') . '</span>
            </label>
            <p class="mec-field__help">' . esc_html__('Enable this option to sort events in descending order.', 'modern-events-calendar-lite') . '</p>
        </div>';
    }

    public function image_size_field($skin, $value = 'default', $args = [])
    {
        $sizes = [
            'default' => esc_html__('Default', 'modern-events-calendar-lite'),
            'thumbnail' => esc_html__('Thumbnail', 'modern-events-calendar-lite'),
            'medium' => esc_html__('Medium', 'modern-events-calendar-lite'),
            'medium_large' => esc_html__('Medium Large', 'modern-events-calendar-lite'),
            'large' => esc_html__('Large', 'modern-events-calendar-lite'),
            'full' => esc_html__('Full', 'modern-events-calendar-lite'),
        ];

        $args = array_merge([
            'hide' => false,
            'hide_for_styles' => [],
        ], is_array($args) ? $args : []);

        $hide_for_styles = array_filter(array_map(static function ($style) {
            if (!is_string($style)) return '';

            $style = preg_replace('/[^A-Za-z0-9_-]/', '', $style);

            return trim((string) $style);
        }, (array) ($args['hide_for_styles'] ?? [])));

        $classes = [
            'mec-form-row',
            'mec-field',
            'mec-image-size-field',
            'mec-image-size-field-' . sanitize_html_class($skin),
        ];

        $data_attributes = ' data-skin="' . esc_attr($skin) . '"';

        if (!empty($args['hide'])) {
            $classes[] = 'mec-util-hidden';
            $data_attributes .= ' data-force-hidden="1"';
        }

        if (!empty($hide_for_styles)) {
            $data_attributes .= ' data-hide-styles="' . esc_attr(implode(',', $hide_for_styles)) . '"';
        }

        $html = '<div class="' . esc_attr(implode(' ', $classes)) . '"' . $data_attributes . '>
            <div class="mec-field__label"><label for="mec_skin_' . esc_attr($skin) . '_image_size">' . esc_html__('Image Size', 'modern-events-calendar-lite') . '</label></div>
            <div class="mec-field__control"><select class="wn-mec-select" name="mec[sk-options][' . esc_attr($skin) . '][image_size]" id="mec_skin_' . esc_attr($skin) . '_image_size">';

        foreach ($sizes as $key => $label) {
            $selected = ($value === $key) ? 'selected="selected"' : '';
            $html .= '<option value="' . esc_attr($key) . '" ' . $selected . '>' . $label . '</option>';
        }

        $html .= '</select></div></div>';

        return $html;
    }

    public function booking_button_field($skin, $value = 0)
    {
        $booking_status = (!isset($this->settings['booking_status']) or (isset($this->settings['booking_status']) and !$this->settings['booking_status'])) ? false : true;
        if (!$booking_status) return '';

        return '<div class="mec-form-row mec-field mec-field--check mec-booking-button-wrap mec-not-list-liquid mec-not-grid-liquid mec-not-daily_view-liquid mec-not-full_calendar-liquid">
            <label class="mec-check" for="mec_skin_' . esc_attr($skin) . '_booking_button">
                <input type="hidden" name="mec[sk-options][' . esc_attr($skin) . '][booking_button]" value="0" />
                <input type="checkbox" name="mec[sk-options][' . esc_attr($skin) . '][booking_button]" id="mec_skin_' . esc_attr($skin) . '_booking_button" value="1" ' . ($value == '1' ? 'checked="checked"' : '') . ' /><span>' . esc_html__('Booking Button / Icon', 'modern-events-calendar-lite') . '</span>
            </label>
            <p class="mec-field__help">' . esc_html__('Enable this option to display booking button / icon in this shortcode.', 'modern-events-calendar-lite') . '</p>
        </div>';
    }

    public function display_organizer_field($skin, $value = 0)
    {
        return '<div class="mec-form-row mec-field mec-field--check mec-display-organizer-wrap mec-not-grid-liquid mec-not-daily_view-liquid">
            <label class="mec-check" for="mec_skin_' . esc_attr($skin) . '_display_organizer">
                <input type="hidden" name="mec[sk-options][' . esc_attr($skin) . '][display_organizer]" value="0" />
                <input type="checkbox" name="mec[sk-options][' . esc_attr($skin) . '][display_organizer]" id="mec_skin_' . esc_attr($skin) . '_display_organizer" value="1" ' . ($value == '1' ? 'checked="checked"' : '') . ' /><span>' . esc_html__('Display Organizers', 'modern-events-calendar-lite') . '</span>
            </label>
            <p class="mec-field__help">' . esc_html__('Enable this option to display events organizers in this shortcode.', 'modern-events-calendar-lite') . '</p>
        </div>';
    }

    public function display_custom_data_field($skin, $value = 0)
    {
        return '<div class="mec-form-row mec-field mec-field--check mec-display-organizer-wrap mec-not-list-liquid mec-not-grid-liquid mec-not-daily_view-liquid mec-not-full_calendar-liquid">
            <label class="mec-check" for="mec_skin_' . esc_attr($skin) . '_custom_data">
                <input type="hidden" name="mec[sk-options][' . esc_attr($skin) . '][custom_data]" value="0" />
                <input type="checkbox" name="mec[sk-options][' . esc_attr($skin) . '][custom_data]" id="mec_skin_' . esc_attr($skin) . '_custom_data" value="1" ' . ($value == '1' ? 'checked="checked"' : '') . ' /><span>' . esc_html__('Display Custom Fields', 'modern-events-calendar-lite') . '</span>
            </label>
            <p class="mec-field__help">' . esc_html__('Enable this option to display events custom data in this shortcode.', 'modern-events-calendar-lite') . '</p>
        </div>';
    }

    public function display_pagination_field($skin, $options = [])
    {
        $value = isset($options['pagination']) ? (string) $options['pagination'] : '';

        // Legacy Option
        if (trim($value) === '' and isset($options['load_more_button'])) $value = $options['load_more_button'] ? 'loadmore' : '0';

        return '<div class="mec-form-row mec-field mec-event-pagination-container mec-not-' . esc_attr($skin) . '-liquid">
            <div class="mec-field__label">
                <label for="mec_skin_' . esc_attr($skin) . '_pagination">' . esc_html__('Pagination Method', 'modern-events-calendar-lite') . '</label>
            </div>
            <div class="mec-field__control">
                <select name="mec[sk-options][' . esc_attr($skin) . '][pagination]" id="mec_skin_' . esc_attr($skin) . '_pagination">
                    <option value="loadmore" ' . ($value === 'loadmore' ? 'selected' : '') . '>' . esc_html__('Load More Button', 'modern-events-calendar-lite') . '</option>
                    <option value="scroll" ' . ($value === 'scroll' ? 'selected' : '') . '>' . esc_html__('Infinite Scroll', 'modern-events-calendar-lite') . '</option>
                    <option value="nextprev" ' . ($value === 'nextprev' ? 'selected' : '') . '>' . esc_html__('Next / Prev', 'modern-events-calendar-lite') . '</option>
                    <option value="0" ' . ($value === '0' ? 'selected' : '') . '>' . esc_html__('Disabled', 'modern-events-calendar-lite') . '</option>
                </select>
            </div>
        </div>';
    }

    public function display_price_field($skin, $value = 0)
    {
        return ($skin === 'full_calendar' ? '<p class="mec-field__help mec-not-full_calendar-liquid">' . esc_html__("The price shows in List View and Tile View.", 'modern-events-calendar-lite') . '</p>' : '') . '
        <div class="mec-form-row mec-field mec-field--check mec-event-price-container mec-not-' . esc_attr($skin) . '-liquid">
            <label class="mec-check" for="mec_skin_' . esc_attr($skin) . '_display_price">
                <input type="hidden" name="mec[sk-options][' . esc_attr($skin) . '][display_price]" value="0" />
                <input type="checkbox" name="mec[sk-options][' . esc_attr($skin) . '][display_price]" id="mec_skin_' . esc_attr($skin) . '_display_price" value="1" ' . ($value == '1' ? 'checked="checked"' : '') . ' />
                <span>' . esc_html__('Display Event Price', 'modern-events-calendar-lite') . '</span>
            </label>
            <p class="mec-field__help">' . esc_html__('Enable this option to display events price in this shortcode.', 'modern-events-calendar-lite') . '</p>
        </div>';
    }

    public function display_status_bar_field($skin, $value = 0)
    {
        return '<div class="mec-form-row mec-field mec-field--check mec-status-bar-display-wrapper mec-util-hidden" id="mec_skin_' . esc_attr($skin) . '_display_status_bar_field">
            <label class="mec-check" for="mec_skin_' . esc_attr($skin) . '_status_bar">
                <input type="hidden" name="mec[sk-options][' . esc_attr($skin) . '][status_bar]" value="0" />
                <input type="checkbox" name="mec[sk-options][' . esc_attr($skin) . '][status_bar]" id="mec_skin_' . esc_attr($skin) . '_status_bar" value="1" ' . ($value == '1' ? 'checked="checked"' : '') . ' /><span>' . esc_html__('Display Status Bar', 'modern-events-calendar-lite') . '</span>
            </label>
            <p class="mec-field__help">' . esc_html__('Enable this option to display the status bar in this shortcode.', 'modern-events-calendar-lite') . '</p>
        </div>';
    }

    public function display_progress_bar_field($skin, $value)
    {
        // Module is not enabled
        if (!isset($this->settings['progress_bar_status']) or (isset($this->settings['progress_bar_status']) and !$this->settings['progress_bar_status'])) return '';

        return '<div class="mec-form-row mec-field mec-field--check mec-progress-bar-display-wrapper mec-util-hidden" id="mec_skin_' . esc_attr($skin) . '_display_progress_bar_field">
            <label class="mec-check" for="mec_skin_' . esc_attr($skin) . '_display_progress_bar">
                <input type="hidden" name="mec[sk-options][' . esc_attr($skin) . '][display_progress_bar]" value="0" />
                <input type="checkbox" name="mec[sk-options][' . esc_attr($skin) . '][display_progress_bar]" id="mec_skin_' . esc_attr($skin) . '_display_progress_bar" value="1" ' . ($value ? 'checked="checked"' : '') . ' />
                <span>' . esc_html__('Display Progress Bar (Ongoing Events)', 'modern-events-calendar-lite') . '</span>
            </label>
        </div>';
    }

    public function display_detailed_time_field($skin, $value = 0)
    {
        return '<div class="mec-form-row mec-field mec-field--check mec-not-daily_view-liquid">
            <label class="mec-check" for="mec_skin_' . esc_attr($skin) . '_detailed_time">
                <input type="hidden" name="mec[sk-options][' . esc_attr($skin) . '][detailed_time]" value="0" />
                <input type="checkbox" name="mec[sk-options][' . esc_attr($skin) . '][detailed_time]" id="mec_skin_' . esc_attr($skin) . '_detailed_time" value="1" ' . ($value == '1' ? 'checked="checked"' : '') . ' /><span>' . esc_html__('Detailed Time', 'modern-events-calendar-lite') . '</span>
            </label>
            <p class="mec-field__help">' . esc_html__('For Multiple Day Events', 'modern-events-calendar-lite') . '</p>
        </div>';
    }

    /**
     * Disable Gutenberg Editor for MEC Post Types
     * @param boolean $status
     * @param string $post_type
     * @return bool
     */
    public function gutenberg($status, $post_type)
    {
        if (in_array($post_type, [$this->PT, $this->main->get_book_post_type(), $this->main->get_shortcode_post_type()])) return false;
        return $status;
    }

    private function get_badge_count_cache_ttl()
    {
        $ttl = apply_filters('mec_badge_count_cache_ttl', (5 * MINUTE_IN_SECONDS));
        return ((int) $ttl > 0 ? (int) $ttl : (5 * MINUTE_IN_SECONDS));
    }

    private function get_badge_count($type, $user_id, $post_type, $meta_key, $user_last_view_date, $latest_datetime)
    {
        $cache_key = 'mec_badge_count_' . $type . '_' . md5($user_id . '|' . $latest_datetime . '|' . $user_last_view_date);
        $count = get_transient($cache_key);

        if ($count !== false) return (int) $count;

        $query = new WP_Query([
            'post_type' => $post_type,
            'post_status' => 'any',
            'fields' => 'ids',
            'posts_per_page' => -1,
            'no_found_rows' => true,
            'suppress_filters' => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'meta_query' => [
                [
                    'key' => $meta_key,
                    'value' => $user_last_view_date,
                    'compare' => '>=',
                ],
            ],
        ]);

        $count = count($query->posts);
        set_transient($cache_key, (int) $count, $this->get_badge_count_cache_ttl());

        return (int) $count;
    }

    /**
     * Show Booking Badge.
     * @param object $screen
     * @return void
     */
    public function booking_badge($screen)
    {
        $user_id = get_current_user_id();
        $user_last_view_date = get_user_meta($user_id, 'mec_user_last_view_date', true);

        if (!trim($user_last_view_date))
        {
            update_user_meta($user_id, 'mec_user_last_view_date', date('YmdHis', current_time('timestamp')));
            return;
        }

        $latest_booking_datetime = get_option('mec_latest_booking_datetime');
        if ($latest_booking_datetime and (int) $latest_booking_datetime <= (int) $user_last_view_date) return;

        $count = $this->get_badge_count(
            'booking',
            $user_id,
            $this->main->get_book_post_type(),
            'mec_book_date_submit',
            $user_last_view_date,
            $latest_booking_datetime
        );

        if ($count != 0)
        {
            // Append Booking Badge To Booking Menu.
            global $menu;

            $badge = ' <span class="update-plugins count-%%count%%"><span class="plugin-count">%%count%%</span></span>';
            $menu_item = wp_list_filter($menu, [2 => 'edit.php?post_type=' . $this->main->get_book_post_type()]);
            if (is_array($menu_item) and count($menu_item))
            {
                $menu[key($menu_item)][0] .= str_replace('%%count%%', esc_attr($count), $badge);
            }
        }

        if (isset($screen->id) and $screen->id == 'edit-mec-books')
        {
            update_user_meta($user_id, 'mec_user_last_view_date', date('YmdHis', current_time('timestamp')));
        }
    }

    /**
     * Show Events Badge.
     * @param object $screen
     * @return void
     */
    public function events_badge($screen)
    {
        if (!current_user_can('administrator') and !current_user_can('editor')) return;

        $user_id = get_current_user_id();
        $user_last_view_date_events = get_user_meta($user_id, 'mec_user_last_view_date_events', true);

        if (!trim($user_last_view_date_events))
        {
            update_user_meta($user_id, 'mec_user_last_view_date_events', date('YmdHis', current_time('timestamp', 0)));
            return;
        }

        $latest_event_datetime = get_option('mec_latest_event_datetime');
        if ($latest_event_datetime and (int) $latest_event_datetime <= (int) $user_last_view_date_events) return;

        $count = $this->get_badge_count(
            'event',
            $user_id,
            $this->main->get_main_post_type(),
            'mec_event_date_submit',
            $user_last_view_date_events,
            $latest_event_datetime
        );

        if ($count != 0)
        {
            // Append Events Badge To Event Menu.
            global $menu;

            $badge = ' <span class="update-plugins count-%%count%%"><span class="plugin-count">%%count%%</span></span>';
            $menu_item = wp_list_filter($menu, [2 => 'mec-intro']);
            if (is_array($menu_item) and count($menu_item))
            {
                $menu[key($menu_item)][0] .= str_replace('%%count%%', esc_attr($count), $badge);
            }
        }

        if (isset($screen->id) and $screen->id == 'edit-mec-events')
        {
            update_user_meta($user_id, 'mec_user_last_view_date_events', date('YmdHis', current_time('timestamp', 0)));
        }
    }

    /**
     * Add MEC metaboxes in WordPress dashboard
     * @author Webnus <info@webnus.net>
     */
    public function dashboard_widgets()
    {
        wp_add_dashboard_widget(
            'mec_widget_news_features',
            esc_html__('Modern Events Calendar', 'modern-events-calendar-lite'),
            [$this, 'widget_news']
        );

        if ($this->getPRO() and current_user_can('mec_settings') and isset($this->settings['booking_status']) and $this->settings['booking_status'])
        {
            wp_add_dashboard_widget(
                'mec_widget_total_bookings',
                esc_html__('Total Bookings', 'modern-events-calendar-lite'),
                [$this, 'widget_total_bookings']
            );
        }
    }

    /**
     * MEC render metabox in WordPress dashboard
     * @author Webnus <info@webnus.net>
     */
    public function widget_news()
    {
        $add_new_event_button = '';

        if (current_user_can('edit_posts'))
        {
            $add_new_event_button = '<a href="' . esc_url(admin_url('post-new.php?post_type=mec-events')) . '" class="button">
                <span aria-hidden="true" class="dashicons dashicons-plus"></span>
                ' . esc_html__('Create New Event', 'modern-events-calendar-lite') . '
            </a>';
        }

        // Head Section
        echo '<div class="mec-metabox-head-wrap">
            <div class="mec-metabox-head-version">
                <img alt="" src="' . esc_url(plugin_dir_url(__FILE__) . '../../assets/img/mec-logo-icon.png') . '" width="32" height="32" />
                <p>' . ($this->getPRO() ? esc_html__('Modern Events Calendar', 'modern-events-calendar-lite') : esc_html__('Modern Events Calendar (Lite)', 'modern-events-calendar-lite')) . '</p>
                ' . $add_new_event_button . '
            </div>
            <div class="mec-metabox-head-button"></div>
            <div style="clear:both"></div>
        </div>';

        // Upcoming Events
        $upcoming_events = $this->main->get_upcoming_events(3);

        echo '<div class="mec-metabox-upcoming-wrap">
            <h3 class="mec-metabox-feed-head">' . esc_html__('Upcoming Events', 'modern-events-calendar-lite') . '</h3>
            <ul>';

        foreach ($upcoming_events as $date => $content)
        {
            foreach ($content as $array_id => $event)
            {
                $location_id = $this->main->get_master_location_id($event);

                $event_title = $event->data->title;
                $event_link  = $event->data->permalink;
                $event_date  = $this->main->date_i18n(get_option('date_format'), $event->date['start']['date']);

                $location = get_term($location_id, 'mec_location');

                $location_name = '';

                if (isset($location->name))
                {
                    $location_name = $location->name;
                }

                echo '<li>
                    <span aria-hidden="true" class="dashicons dashicons-calendar-alt"></span>

                    <div class="mec-metabox-upcoming-event">
                        <a href="' . esc_url($event_link) . '">' . esc_html($event_title) . '</a>

                        <div class="mec-metabox-upcoming-event-location">
                            ' . esc_html($location_name) . '
                        </div>
                    </div>

                    <div class="mec-metabox-upcoming-event-date">
                        ' . esc_html($event_date) . '
                    </div>

                    <div style="clear:both"></div>
                </li>';
            }
        }

        echo '</ul></div>';

        /**
         * News Cache
         */
        $obj = get_transient('mec_webnus_news');

        // Fetch fresh data if transient expired
        if (false === $obj)
        {
            $response = wp_remote_get(
                'https://webnus.net/wp-json/wninfo/v1/posts/',
                [
                    'timeout'     => 5,
                    'redirection' => 5,
                    'sslverify'   => true,
                    'user-agent'  => 'Mozilla/5.0',
                    'headers'     => [
                        'Accept' => 'application/json',
                    ],
                ]
            );

            // Default empty array
            $obj = [];

            // Ensure request succeeded
            if (!is_wp_error($response))
            {
                $body = wp_remote_retrieve_body($response);

                $decoded = json_decode($body);

                // Ensure valid array response
                if (is_array($decoded) && !empty($decoded))
                {
                    $obj = $decoded;

                    // Cache for 24 hours
                    set_transient('mec_webnus_news', $obj, DAY_IN_SECONDS);
                }
            }

            // Cache empty result so we don't retry on every page load
            if (empty($obj))
            {
                set_transient('mec_webnus_news', [], 6 * HOUR_IN_SECONDS);
            }
        }

        // News
        if (!empty($obj) && is_array($obj))
        {
            echo '<h3 class="mec-metabox-feed-head">' . esc_html__('News & Updates', 'modern-events-calendar-lite') . '</h3>
            <div class="mec-metabox-feed-content">
                <ul>';

            foreach ($obj as $key => $value)
            {
                if (
                    !is_object($value)
                    || !isset($value->title)
                    || !isset($value->content)
                    || !isset($value->link)
                )
                {
                    continue;
                }

                echo '<li>
                    <a href="' . esc_url($value->link) . '" target="_blank" rel="noopener noreferrer">
                        ' . esc_html($value->title) . '
                    </a>

                    <p>' . esc_html($value->content) . '</p>
                </li>';
            }

            echo '</ul></div>';
        }

        // Footer Links
        echo '<div class="mec-metabox-footer">
            <a href="https://webnus.net/blog/" target="_blank" rel="noopener noreferrer">
                ' . esc_html__('Blog', 'modern-events-calendar-lite') . '
                <span aria-hidden="true" class="dashicons dashicons-external"></span>
            </a>

            <a href="https://webnus.net/dox/modern-events-calendar/" target="_blank" rel="noopener noreferrer">
                ' . esc_html__('Help', 'modern-events-calendar-lite') . '
                <span aria-hidden="true" class="dashicons dashicons-external"></span>
            </a>';

        if ($this->getPRO())
        {
            echo '<a href="https://webnus.net/mec-purchase" target="_blank" rel="noopener noreferrer">
                ' . esc_html__('Go Pro', 'modern-events-calendar-lite') . '
                <span aria-hidden="true" class="dashicons dashicons-external"></span>
            </a>';
        }

        echo '</div>';
    }

    public function dashboard_widget_total_booking_ajax_handler()
    {
        if (!current_user_can('mec_settings') && !current_user_can('manage_options')) wp_send_json_error(null, 403);

        $start = isset($_REQUEST['start']) ? sanitize_text_field($_REQUEST['start']) : date('Y-m-d', strtotime('-15 days'));
        $end = isset($_REQUEST['end']) ? sanitize_text_field($_REQUEST['end']) : date('Y-m-d');
        $type = isset($_REQUEST['type']) ? sanitize_text_field($_REQUEST['type']) : 'daily';
        $chart = isset($_REQUEST['chart']) ? sanitize_text_field($_REQUEST['chart']) : 'bar';

        ob_start();
        $this->display_total_booking_chart($start, $end, $type, $chart);
        $r = ob_get_clean();

        wp_send_json($r);
    }

    public function display_total_booking_chart($start, $end, $type = 'daily', $chart = 'bar')
    {
        $start = (!empty($start) ? $start : date('Y-m-d', strtotime('-15 days')));
        $end = (!empty($end) ? $end : date('Y-m-d'));

        $periods = $this->main->get_date_periods($start, $end, $type);

        $stats = '';
        $labels = '';
        foreach ($periods as $period)
        {
            $post_type = $this->main->get_book_post_type();
            $posts_ids = $this->db->select("SELECT `ID` FROM `#__posts` WHERE `post_type`='" . $post_type . "' AND `post_date`>='" . $period['start'] . "' AND `post_date`<='" . $period['end'] . "'", 'loadColumn');

            if (count($posts_ids)) $total_sells = $this->db->select("SELECT SUM(`meta_value`) FROM `#__postmeta` WHERE `meta_key`='mec_price' AND `post_id` IN (" . implode(',', $posts_ids) . ")", 'loadResult');
            else $total_sells = 0;

            $labels .= '"' . $period['label'] . '",';
            $stats .= $total_sells . ',';
        }

        $currency = $this->main->get_currency_sign();

        echo '<canvas id="mec_total_bookings_chart" width="600" height="300"></canvas>';
        echo '<script>
            jQuery(document).ready(function()
            {
                var ctx = document.getElementById("mec_total_bookings_chart");
                var mecSellsChart = new Chart(ctx,
                {
                    type: "' . esc_js($chart) . '",
                    data:
                    {
                        labels: [' . trim($labels, ', ') . '],
                        datasets: [
                        {
                            label: "' . esc_js(sprintf(esc_html__('Total Sales (%s)', 'modern-events-calendar-lite'), $currency)) . '",
                            data: [' . trim($stats, ', ') . '],
                            backgroundColor: "rgba(159, 216, 255, 0.3)",
                            borderColor: "#36A2EB",
                            borderWidth: 1
                        }]
                    }
                });
            });
        </script>';
    }

    public function widget_total_bookings()
    {
        $current_page = isset($_GET['page']) ? sanitize_text_field($_GET['page']) : 'dashboard';

        wp_enqueue_script('mec-chartjs-script');
        wp_enqueue_script('mec-total-booking-reports-script', $this->main->asset('js/total-booking-reports.js'));
        wp_localize_script('mec-total-booking-reports-script', 'mec_ajax_data', [
            'ajaxurl' => admin_url('admin-ajax.php'),
        ]);
        ?>
        <div class="w-row <?php echo(($current_page == 'dashboard') ? 'mec-dashboard-widget-total-bookings' : ''); ?>">
            <div class="w-col-sm-12">
                <div class="w-box total-bookings mec-intro-card">
                    <h2 class="w-box-head">
                        <?php echo esc_html__('Total Bookings', 'modern-events-calendar-lite'); ?>
                    </h2>
                    <div class="w-box-content">
                        <ul>
                            <li class="mec-chart-this-month"><a href="<?php echo esc_url(add_query_arg([
                                    'sort' => 'this_month',
                                    'start' => date('Y-m-01'),
                                    'end' => date('Y-m-t'),
                                    'type' => 'daily',
                                ])); ?>"><?php esc_html_e('This Month', 'modern-events-calendar-lite'); ?></a></li>
                            <li class="mec-chart-last-month"><a href="<?php echo esc_url(add_query_arg([
                                    'sort' => 'last_month',
                                    'start' => date('Y-m-01', strtotime('-1 Month')),
                                    'end' => date('Y-m-t', strtotime('-1 Month')),
                                    'type' => 'daily',
                                ])); ?>"><?php esc_html_e('Last Month', 'modern-events-calendar-lite'); ?></a></li>
                            <li class="mec-chart-this-year"><a href="<?php echo esc_url(add_query_arg([
                                    'sort' => 'this_year',
                                    'start' => date('Y-01-01'),
                                    'end' => date('Y-12-31'),
                                    'type' => 'monthly',
                                ])); ?>"><?php esc_html_e('This Year', 'modern-events-calendar-lite'); ?></a></li>
                            <li class="mec-chart-last-year"><a href="<?php echo esc_url(add_query_arg([
                                    'sort' => 'last_year',
                                    'start' => date('Y-01-01', strtotime('-1 Year')),
                                    'end' => date('Y-12-31', strtotime('-1 Year')),
                                    'type' => 'monthly',
                                ])); ?>"><?php esc_html_e('Last Year', 'modern-events-calendar-lite'); ?></a></li>
                        </ul>
                        <script>
                        </script>
                        <?php
                        $start = date('Y-m-d', strtotime('-15 days'));
                        $end = date('Y-m-d');
                        $type = 'daily';
                        $chart = 'bar';
                        ?>
                        <form class="mec-sells-filter" method="GET" action="">
                            <?php if ($current_page != 'dashboard'): ?><input type="hidden" name="page"
                                                                              value="mec-intro"/><?php endif; ?>
                            <input type="text" class="mec_date_picker" name="start"
                                   placeholder="<?php esc_attr_e('Start Date', 'modern-events-calendar-lite'); ?>"
                                   value="<?php echo esc_attr($start); ?>"/>
                            <input type="text" class="mec_date_picker" name="end"
                                   placeholder="<?php esc_attr_e('End Date', 'modern-events-calendar-lite'); ?>"
                                   value="<?php echo esc_attr($end); ?>"/>
                            <select name="type">
                                <option
                                    value="daily" selected="selected"><?php esc_html_e('Daily', 'modern-events-calendar-lite'); ?></option>
                                <option
                                    value="monthly"><?php esc_html_e('Monthly', 'modern-events-calendar-lite'); ?></option>
                                <option
                                    value="yearly"><?php esc_html_e('Yearly', 'modern-events-calendar-lite'); ?></option>
                            </select>
                            <select name="chart">
                                <option
                                    value="bar" selected="selected"><?php esc_html_e('Bar', 'modern-events-calendar-lite'); ?></option>
                                <option
                                    value="line"><?php esc_html_e('Line', 'modern-events-calendar-lite'); ?></option>
                            </select>
                            <button type="submit"><?php esc_html_e('Filter', 'modern-events-calendar-lite'); ?></button>
                        </form>
                        <div id="mec-total-booking-report">
                            <?php
                            $this->display_total_booking_chart($start, $end, $type, $chart);
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    public function widget_print()
    {
        $start_year = $min_start_year = $this->db->select("SELECT MIN(cast(meta_value as unsigned)) AS date FROM `#__postmeta` WHERE `meta_key`='mec_start_date'", 'loadResult');
        $end_year = $max_end_year = $this->db->select("SELECT MAX(cast(meta_value as unsigned)) AS date FROM `#__postmeta` WHERE `meta_key`='mec_end_date'", 'loadResult');
        $current_month = current_time('m');

        // E-01: with no dated events MIN/MAX come back NULL and the year loop
        // below produced empty selects - a broken form on exactly the fresh
        // installs that need guidance the most. Show an empty state with a
        // way forward instead of the crippled form.
        $mec_has_dated_events = ($start_year && $end_year && (int) $start_year <= (int) $end_year);
        ?>
        <div class="w-row">
            <div class="w-col-sm-12">
                <div class="w-box total-bookings print-events mec-intro-card">
                    <h2 class="w-box-head">
                        <?php echo esc_html__('Print Calendar', 'modern-events-calendar-lite'); ?>
                    </h2>
                    <div class="w-box-content">
                        <?php if ($mec_has_dated_events): ?>
                        <form method="GET" action="<?php echo home_url(); ?>" target="_blank">
                            <input type="hidden" name="method" value="mec-print">
                            <select name="mec-year" title="<?php esc_attr_e('Year', 'modern-events-calendar-lite'); ?>">
                                <?php for ($i = $start_year; $i <= $end_year; $i++): ?>
                                    <option
                                        value="<?php echo esc_attr($i); ?>" <?php echo ($i == date('Y', current_time('timestamp'))) ? 'selected="selected"' : ''; ?>><?php echo esc_html($i); ?></option>
                                <?php endfor; ?>
                            </select>
                            <select name="mec-month" title="<?php esc_attr_e('Month', 'modern-events-calendar-lite'); ?>">
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                    <option
                                        value="<?php echo($i < 10 ? esc_attr('0' . $i) : esc_attr($i)); ?>" <?php echo($current_month == $i ? 'selected="selected"' : ''); ?>><?php echo esc_html($this->main->date_i18n('F', mktime(0, 0, 0, $i, 10))); ?></option>
                                <?php endfor; ?>
                            </select>
                            <button type="submit"><?php esc_html_e('View Printable Calendar', 'modern-events-calendar-lite'); ?></button>
                        </form>
                        <?php else: ?>
                        <p style="margin:0 0 14px;color:#7a868d;font-size:13px;">
                            <?php esc_html_e('Nothing to print yet - once your events have dates, a printable monthly calendar can be generated here.', 'modern-events-calendar-lite'); ?>
                        </p>
                        <a class="mec-intro-btn" href="<?php echo esc_url(admin_url('post-new.php?post_type=mec-events')); ?>"><?php esc_html_e('Add New Event', 'modern-events-calendar-lite'); ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    public function map_meta_cap($caps, $cap, $user_id, $args)
    {
        if ('mec_bookings' == $cap) $caps = ['mec_bookings'];
        return $caps;
    }

    public function only_booked_users_content($atts, $content = '')
    {
        // Current User
        $user_id = get_current_user_id();

        // Guest User
        if (!$user_id) return '';

        // Event
        global $mec_current_event;

        // Invalid Event
        if (!$mec_current_event || !isset($mec_current_event->ID)) return '';

        // Date
        $date = $mec_current_event->date ?? [];
        $start_timestamp = (isset($date['start']) and isset($date['start']['timestamp'])) ? $date['start']['timestamp'] : null;
        $end_timestamp = (isset($date['end']) and isset($date['end']['timestamp'])) ? $date['end']['timestamp'] : null;

        // Invalid Date
        if (!$start_timestamp or !$end_timestamp) return '';

        // Not Booked
        if (!$this->main->is_user_booked($user_id, $mec_current_event->ID, $start_timestamp)) return '';

        // Booked
        return $content;
    }

    public function register_assets_per_page_meta_boxes()
    {
        $post_types = $this->assets_per_page_post_types();
        add_meta_box('mec_metabox_app', esc_html__('Include MEC Assets', 'modern-events-calendar-lite'), [$this, 'meta_box_assets_per_page'], $post_types, 'side', 'low');
    }

    public function meta_box_assets_per_page($post)
    {
        $mec_include_assets = get_post_meta($post->ID, 'mec_include_assets', true);
        ?>
        <div class="mec-assets-per-page-metabox">
            <label for="mec_include_assets">
                <input type="hidden" name="mec_include_assets" value="0"/>
                <input type="checkbox" name="mec_include_assets"
                       id="mec_include_assets" <?php echo($mec_include_assets ? 'checked="checked"' : ''); ?>
                       value="1"/>
                <?php esc_html_e('Include Modern Events Calendar Assets (CSS, JavaScript, etc files.)', 'modern-events-calendar-lite'); ?>
            </label>
        </div>
        <?php
    }

    public function assets_per_page_save_page($post_id, $post)
    {
        // If this is an autosave, our form has not been submitted, so we don't want to do anything.
        if (defined('DOING_AUTOSAVE') and DOING_AUTOSAVE) return;

        $post_types = $this->assets_per_page_post_types();

        // Not a Supported Post Type
        if (!in_array($post->post_type, $post_types)) return;

        if (isset($_POST['mec_include_assets']))
        {
            $mec_include_assets = sanitize_text_field($_POST['mec_include_assets']);
            update_post_meta($post_id, 'mec_include_assets', $mec_include_assets);
        }
    }

    public function assets_per_page($status)
    {
        global $post;
        $status_per_page = 1;
        if ($post)
        {
            $post_types = $this->assets_per_page_post_types();

            if (isset($post->post_type) and in_array($post->post_type, $post_types))
            {
                $status_per_page = get_post_meta($post->ID, 'mec_include_assets', true);
                if (trim($status_per_page) == '') $status_per_page = 0;
            }
        }

        if (is_plugin_active('buddyboss-platform/bp-loader.php') &&
            is_plugin_active('mec-buddyboss/mec-buddyboss.php') &&
            (isset($this->settings['assets_per_page_status']) and $this->settings['assets_per_page_status']))
        {

            if (isset($post->is_page) && $status_per_page == 0) $status_per_page = 1;

            return (boolean) $status_per_page;
        }

        // Turned Off
        if (!isset($this->settings['assets_per_page_status']) or (isset($this->settings['assets_per_page_status']) and !$this->settings['assets_per_page_status'])) return $status;
        // Turned On
        else
        {
            $status = (boolean) $status_per_page;
        }

        return $status;
    }

    public function assets_per_page_post_types()
    {
        return apply_filters('mec_assets_per_page_post_types', ['page', 'post', 'forum', 'topic', 'reply']);
    }

    public function page_title($title)
    {
        // Occurrences Status
        $occurrences_status = (isset($this->settings['per_occurrences_status']) and $this->settings['per_occurrences_status'] and $this->getPRO());

        if (is_singular($this->main->get_main_post_type()) and $occurrences_status)
        {
            global $post;

            $timestamp = ((isset($_GET['time']) and $_GET['time']) ? (int) sanitize_text_field($_GET['time']) : null);

            $occurrence = (isset($_GET['occurrence']) ? sanitize_text_field($_GET['occurrence']) : null);
            if (!$timestamp and $occurrence) $timestamp = strtotime($occurrence) + (int) get_post_meta($post->ID, 'mec_start_day_seconds', true);

            if (!$timestamp)
            {
                $render = $this->getRender();
                $dates = $render->dates($post->ID, null, 1, date('Y-m-d', strtotime('Yesterday')));

                if (isset($dates[0]) and isset($dates[0]['start']) and isset($dates[0]['start']['timestamp'])) $timestamp = $dates[0]['start']['timestamp'];
            }

            $title = MEC_feature_occurrences::param($post->ID, $timestamp, 'title', $title);
        }

        return $title;
    }

    public function dropdown()
    {
        // Check if our nonce is set.
        if (!isset($_POST['_wpnonce'])) $this->main->response(['success' => 0, 'code' => 'NONCE_MISSING']);

        // Verify that the nonce is valid.
        if (!wp_verify_nonce(sanitize_text_field($_POST['_wpnonce']), 'mec_occurrences_dropdown')) $this->main->response(['success' => 0, 'code' => 'NONCE_IS_INVALID']);

        $date = isset($_POST['date']) ? sanitize_text_field($_POST['date']) : '';
        $id = isset($_POST['id']) ? sanitize_text_field($_POST['id']) : '';

        // Date is invalid!
        if (!trim($date) or !trim($id)) $this->main->response(['success' => 0, 'code' => 'DATE_OR_ID_IS_INVALID']);

        $dates = explode(':', $date);

        $limit = 100;
        $now = $dates[0];
        $_6months_ago = strtotime('-6 Months', $now);

        $occ = new MEC_feature_occurrences();
        $occurrences = $occ->get_dates($id, $now, $limit);

        $date_format = get_option('date_format');
        $time_format = get_option('time_format');
        $datetime_format = $date_format . ' ' . $time_format;

        $success = 0;
        $html = '<option class="mec-load-occurrences" value="' . esc_attr($_6months_ago . ':' . $_6months_ago) . '">' . esc_html__('Previous Occurrences', 'modern-events-calendar-lite') . '</option>';

        $i = 1;
        foreach ($occurrences as $occurrence)
        {
            $success = 1;
            $html .= '<option value="' . esc_attr($occurrence->tstart . ':' . $occurrence->tend) . '" ' . ($i === 1 ? 'selected="selected"' : '') . '>' . date_i18n($datetime_format, $occurrence->tstart) . '</option>';
            $i++;
        }

        if (count($occurrences) >= $limit and isset($occurrence)) $html .= '<option class="mec-load-occurrences" value="' . esc_attr($occurrence->tstart . ':' . $occurrence->tend) . '">' . esc_html__('Next Occurrences', 'modern-events-calendar-lite') . '</option>';

        $this->main->response(['success' => $success, 'html' => $html]);
    }

    public function upload_mimes($mimes)
    {
        if (!is_array($mimes)) return $mimes;

        if (!isset($mimes['zip'])) $mimes['zip'] = 'application/zip';
        return $mimes;
    }

    /**
     * @param       $skin
     * @param array $options
     * @return string
     */
    public function search_form_event_fields($skin, $options = [])
    {
        // Feature Disabled
        if (!isset($this->settings['display_event_fields_search']) or (isset($this->settings['display_event_fields_search']) and !$this->settings['display_event_fields_search'])) return '';

        $event_fields = $this->main->get_event_fields();
        $field_options = (isset($options['fields']) and is_array($options['fields']) and count($options['fields'])) ? $options['fields'] : [];

        // No Fields
        if (!is_array($event_fields) or (is_array($event_fields) and !count($event_fields))) return '';

        ob_start();
        foreach ($event_fields as $field_id => $event_field)
        {
            // Templates
            if (!is_numeric($field_id)) continue;

            $label = isset($event_field['label']) ? $event_field['label'] : '';
            $type = isset($event_field['type']) ? $event_field['type'] : '';

            if (!$label or !$type) continue;
            if (in_array($type, ['p', 'email', 'url', 'tel'])) continue;
            ?>
            <div class="mec-form-row mec-field">
                <div class="mec-field__label">
                    <label for="mec_sf_<?php echo esc_attr($skin); ?>_fields_<?php echo esc_attr($field_id); ?>"><?php echo esc_html__($label); ?></label>
                </div>
                <div class="mec-field__control">
                    <select
                        name="mec[sf-options][<?php echo esc_attr($skin); ?>][fields][<?php echo esc_attr($field_id); ?>][type]"
                        id="mec_sf_<?php echo esc_attr($skin); ?>_fields_<?php echo esc_attr($field_id); ?>">
                        <option
                            value="0" <?php if (isset($field_options[$field_id]) and isset($field_options[$field_id]['type']) and $field_options[$field_id]['type'] == '0') echo 'selected="selected"'; ?>><?php esc_html_e('Disabled', 'modern-events-calendar-lite'); ?></option>
                        <?php if (in_array($type, ['text', 'textarea'])): ?>
                            <option
                                value="text_input" <?php if (isset($field_options[$field_id]) and isset($field_options[$field_id]['type']) and $field_options[$field_id]['type'] == 'text_input') echo 'selected="selected"'; ?>><?php esc_html_e('Text Input', 'modern-events-calendar-lite'); ?></option>
                        <?php elseif ($type === 'date'): ?>
                            <option
                                value="date-range-picker" <?php if (isset($field_options[$field_id]) and isset($field_options[$field_id]['type']) and $field_options[$field_id]['type'] == 'date-range-picker') echo 'selected="selected"'; ?>><?php esc_html_e('Date Range Picker', 'modern-events-calendar-lite'); ?></option>
                        <?php else: ?>
                            <option
                                value="dropdown" <?php if (isset($field_options[$field_id]) and isset($field_options[$field_id]['type']) and $field_options[$field_id]['type'] == 'dropdown') echo 'selected="selected"'; ?>><?php esc_html_e('Dropdown', 'modern-events-calendar-lite'); ?></option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            <?php
        }

        $fields = ob_get_clean();

        if (is_string($fields) and trim($fields)) $fields = '<div class="mec-panel__head"><h4 class="mec-panel__title">' . esc_html__('Event Fields', 'modern-events-calendar-lite') . '</h4></div>' . $fields;
        return $fields;
    }

    /**
     * @return void
     */
    public function download_debug_log_file()
    {
        if (!isset($_REQUEST['mec-download-log-file']) || !$_REQUEST['mec-download-log-file']) return;

        // Current User is not Permitted
        if (!current_user_can('manage_options')) return;

        $log_file = WP_CONTENT_DIR . '/debug.log';
        if (defined('WP_DEBUG_LOG') && is_string(WP_DEBUG_LOG)) $log_file = WP_DEBUG_LOG;

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename=' . basename('debug.log'));
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($log_file));
        readfile($log_file);
        exit;
    }

    /**
     * @return void
     */
    public function rerun_sql()
    {
        // Current User is not Permitted
        if (!current_user_can('manage_options')) return;

        // Create Tables
        if (!$this->main->create_mec_tables())
        {
            $message = sprintf(
                /* translators: %s: Comma separated list of database tables */
                esc_html__('These tables could not be created: %s', 'modern-events-calendar-lite'),
                esc_html(implode(', ', $this->main->get_missing_mec_tables()))
            );

            $errors = array_unique($this->main->mec_tables_errors);
            if (count($errors)) $message .= ' ' . esc_html(implode(' | ', $errors));

            wp_send_json(["success" => 0, 'message' => $message]);
        }

        // Response
        wp_send_json(["success" => 1, 'message' => esc_html__('Database setup is done.')]);
    }

    public function constantcontact_authorize()
    {
        $state = $_GET['state'] ?? '';

        // Not Authorization Request
        if($state !== 'mec-constantcontact-authorize') return;

        // admin_init also runs for guests on admin-ajax.php, and this replaces the site's Constant Contact account
        if(!current_user_can('manage_options') && !current_user_can('mec_settings')) return;

        $code = $_GET['code'] ?? '';

        $client_id = isset($this->settings['constantcontact_api_key']) && trim($this->settings['constantcontact_api_key'])
            ? $this->settings['constantcontact_api_key']
            : '';

        $client_secret = isset($this->settings['constantcontact_client_secret']) && trim($this->settings['constantcontact_client_secret'])
            ? $this->settings['constantcontact_client_secret']
            : '';

        $auth = $client_id . ':' . $client_secret;
        $credentials = base64_encode($auth);

        $response  = wp_remote_post("https://authz.constantcontact.com/oauth2/default/v1/token", [
            'body' => [
                'code' => $code,
                'redirect_uri' => admin_url(),
                'grant_type' => 'authorization_code',
            ],
            'timeout' => '10',
            'redirection' => '10',
            'headers' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Authorization' => 'Basic ' . $credentials
            ],
        ]);

        $status = wp_remote_retrieve_response_code($response);
        if($status !== 200) return;

        $JSON = wp_remote_retrieve_body($response);
        $results = json_decode($JSON);

        $refresh_token = $results->refresh_token ?? '';

        // Save Refresh Token
        if (trim($refresh_token))
        {
            update_option('mec_constantcontact_refresh_token', $refresh_token, 'no');

            wp_redirect(admin_url('admin.php?page=MEC-settings&tab=MEC-integrations#constantcontact_option'));
            exit;
        }
    }

}
