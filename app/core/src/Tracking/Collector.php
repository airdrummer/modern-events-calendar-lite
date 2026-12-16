<?php

namespace MEC\Tracking;

/**
 * Gathers MEC product-usage data for analytics.
 *
 * Pure data collection: every method returns an array and sends nothing. The
 * PostHog transport (PostHog::capture) and the weekly Snapshot job consume
 * these arrays. Nothing here reads secrets, customer PII, or event content.
 */
class Collector
{
    /**
     * Cached MEC settings sub-array.
     *
     * @var array
     */
    protected $settings;

    /**
     * Cached raw mec_options (settings + gateways + …).
     *
     * @var array
     */
    protected $options;

    /**
     * Map of gateway numeric id (in mec_options['gateways']) => friendly name.
     *
     * @var array
     */
    protected static $gateway_ids = array(
        1 => 'pay_locally',
        2 => 'paypal_express',
        3 => 'paypal_credit_card',
        4 => 'free',
        5 => 'stripe',
        6 => 'woocommerce',
        7 => 'stripe_connect',
        8 => 'bank_transfer',
        9 => 'paypal_standard',
        // WooCommerce cart checkout (Transaction.php). Its bookings were
        // counted as 'add_to_woocommerce_cart' but it never appeared as an
        // enabled gateway (F1 plan, B7).
        1995 => 'add_to_woocommerce_cart',
    );

    /**
     * Option: unix time of the latest wp-admin visit by a content editor
     * (written by Snapshot::record_admin_activity()).
     */
    const ADMIN_ACTIVITY_OPTION = 'mec_posthog_last_admin_activity';

    /**
     * On/off setting keys we report, grouped only for readability.
     *
     * @var array
     */
    protected static $flag_keys = array(
        // Tier 1 / core
        'booking_status', 'wc_status', 'mec_cart_status', 'fes_guest_status',
        // Tier 2 modules
        'speakers_status', 'sponsors_status', 'organizers_status', 'countdown_status',
        'google_maps_status', 'weather_module_status', 'qrcode_module_status', 'local_time_module_status',
        'event_gallery_status', 'social_network_status', 'next_event_module_status', 'export_module_status',
        'progress_bar_status', 'banner_status', 'faq_status', 'trailer_url_status',
        // Tier 4 communications / value-add
        'auto_emails_module_status', 'sms_status', 'certificate_status',
        // Tier 5 environmental (security / dev)
        'restful_api_status', 'google_recaptcha_status', 'mtcaptcha_status',
        // Tier 3 marketing (MEC's own settings-driven integrations)
        'mchimp_status', 'campm_status', 'mailerlite_status', 'constantcontact_status',
        'active_campaign_status', 'aweber_status', 'mailpoet_status', 'sendfox_status',
        // Tier 3 community / LMS (MEC settings flags)
        'bp_status', 'ld_status', 'pmp_status',
    );

    /**
     * Subset of flag keys counted as "modules" for the power-user signal.
     *
     * @var array
     */
    protected static $module_keys = array(
        'speakers_status', 'sponsors_status', 'organizers_status', 'countdown_status',
        'google_maps_status', 'weather_module_status', 'qrcode_module_status', 'local_time_module_status',
        'event_gallery_status', 'social_network_status', 'next_event_module_status', 'export_module_status',
        'progress_bar_status', 'banner_status', 'faq_status', 'trailer_url_status',
    );

    public function __construct()
    {
        // Read fresh from the option (update_option refreshes WP's cache), rather
        // than \MEC\Settings\Settings which caches mec_options at construction and
        // can be stale right after a save.
        $this->options = get_option('mec_options', array());
        if (!is_array($this->options)) $this->options = array();

        $this->settings = (isset($this->options['settings']) && is_array($this->options['settings'])) ? $this->options['settings'] : array();
    }

    /**
     * All tracked on/off flags as ints (0/1).
     *
     * @return array
     */
    public function feature_flags()
    {
        $flags = array();
        foreach (self::$flag_keys as $key)
        {
            $flags[$key] = (isset($this->settings[$key]) && $this->settings[$key]) ? 1 : 0;
        }

        return $flags;
    }

    /**
     * How many Tier-2 modules are enabled (power-user signal).
     *
     * @return int
     */
    public function module_count()
    {
        $count = 0;
        foreach (self::$module_keys as $key)
        {
            if (isset($this->settings[$key]) && $this->settings[$key]) $count++;
        }

        return $count;
    }

    /**
     * Enabled payment gateways (names). No credentials.
     *
     * @return array List of enabled gateway names.
     */
    public function enabled_gateways()
    {
        $enabled = array();
        $options = $this->get_gateways_options();
        foreach (self::$gateway_ids as $id => $name)
        {
            if (isset($options[$id]['status']) && $options[$id]['status']) $enabled[] = $name;
        }

        return $enabled;
    }

    /**
     * Per-gateway transaction counts across all bookings (behavioral).
     *
     * @return array name => count
     */
    public function gateway_transactions()
    {
        global $wpdb;
        $rows = $wpdb->get_results(
            "SELECT COUNT(meta_id) AS c, meta_value AS gateway FROM {$wpdb->postmeta} WHERE meta_key = 'mec_gateway' GROUP BY meta_value",
            ARRAY_A
        );

        $out = array();
        if (is_array($rows))
        {
            foreach ($rows as $row)
            {
                // Meta value is the gateway class name, e.g. MEC_gateway_stripe.
                $name = str_replace('MEC_gateway_', '', (string) $row['gateway']);
                if ($name === '') $name = 'unknown';
                $out[$name] = (int) $row['c'];
            }
        }

        return $out;
    }

    /**
     * External plugin / theme integrations present on the site.
     *
     * @return array key => 0/1
     */
    public function integrations()
    {
        $theme = wp_get_theme();

        return array(
            'woocommerce'  => class_exists('WooCommerce') ? 1 : 0,
            'elementor'    => did_action('elementor/loaded') ? 1 : 0,
            'divi'         => ($theme && $theme->get_template() === 'Divi') ? 1 : 0,
            'beaver'       => class_exists('FLBuilder') ? 1 : 0,
            'wpbakery'     => function_exists('vc_map') ? 1 : 0,
            'kingcomposer' => function_exists('kc_add_map') ? 1 : 0,
            'wpml'         => class_exists('SitePress') ? 1 : 0,
            'polylang'     => function_exists('pll_default_language') ? 1 : 0,
            'buddypress'   => (function_exists('buddypress') || class_exists('BuddyPress') || function_exists('bp_is_active') || class_exists('BuddyBoss')) ? 1 : 0,
            'learndash'    => defined('LEARNDASH_VERSION') ? 1 : 0,
            'pmpro'        => defined('PMPRO_VERSION') ? 1 : 0,
            'acf'          => class_exists('ACF') ? 1 : 0,
        );
    }

    /**
     * Environment / technical signals.
     *
     * @return array
     */
    public function environment()
    {
        global $wp_version;
        $theme = wp_get_theme();

        return array(
            'php_version'  => PHP_VERSION,
            'wp_version'   => isset($wp_version) ? $wp_version : null,
            'mec_version'  => defined('MEC_VERSION') ? MEC_VERSION : null,
            'multisite'    => (function_exists('is_multisite') && is_multisite()) ? 1 : 0,
            'multilingual' => $this->main() && $this->main()->is_multilingual() ? 1 : 0,
            'theme'        => $theme ? $theme->get('Name') : null,
            'locale'       => get_locale(),
        );
    }

    /**
     * Behavioral counts (heavier queries) — for the weekly snapshot only.
     *
     * @return array
     */
    public function behavior()
    {
        $events_published = $this->count_published_events();
        $gateway_bookings = $this->gateway_transactions();

        // Real usage, not configuration (F1 plan, B4): how many published
        // events actually use a feature, as a count bucket and as a share of
        // all published events.
        $usage = array();
        foreach (array(
            'organizer' => $this->count_events_with_organizer(),
            'speakers'  => $this->count_events_in_taxonomy('mec_speaker'),
            'tickets'   => $this->count_events_with_tickets(),
            'recurring' => $this->count_recurring_events(),
        ) as $name => $count)
        {
            $usage['events_with_' . $name . '_bucket'] = Util::bucket($count);
            $usage['events_with_' . $name . '_share']  = Util::share_bucket($count, $events_published);
        }

        return array_merge(array(
            'bookings_30d'             => $this->count_confirmed_bookings(true),
            // B8: paid vs free, and the all-time total (raw site totals).
            'bookings_30d_paid'        => $this->count_confirmed_bookings(true, true),
            'bookings_total_confirmed' => $this->count_confirmed_bookings(false),
            'events_published'         => $events_published,
            'fes_events'               => $this->count_fes_events(),
            // B7: same all-time per-gateway counts under an accurate name.
            // 'gateway_txns' is kept for one release so existing dashboards
            // and queries keep working; remove it afterwards.
            'gateway_bookings_all_time' => $gateway_bookings,
            'gateway_txns'             => $gateway_bookings,
            // B3 / B6: is the site alive?
            'upcoming_events_bucket'          => $this->upcoming_events_bucket(),
            'last_event_created_days_bucket'  => $this->last_event_created_days_bucket(),
            'last_admin_activity_days_bucket' => $this->last_admin_activity_days_bucket(),
        ), $usage);
    }

    /**
     * Confirmed bookings.
     *
     * "Paid" uses the same definition as mec_booking_completed's
     * payment_status = 'paid': a price above zero AND an online gateway.
     * Pay Locally bookings (and bookings without a gateway, which MEC treats
     * as Pay Locally) are offline money not yet received, so they are not
     * counted as paid.
     *
     * @param bool $last_30_days Only bookings created in the last 30 days.
     * @param bool $paid_only    Only paid bookings (see above).
     * @return int
     */
    protected function count_confirmed_bookings($last_30_days, $paid_only = false)
    {
        $main = $this->main();
        if (!$main) return 0;

        $meta_query = array(array('key' => 'mec_confirmed', 'value' => 1, 'compare' => '='));
        if ($paid_only)
        {
            $meta_query[] = array('key' => 'mec_price', 'value' => 0, 'compare' => '>', 'type' => 'DECIMAL(20,4)');
            $meta_query[] = array('key' => 'mec_gateway', 'value' => array('MEC_gateway_pay_locally', ''), 'compare' => 'NOT IN');
        }

        $args = array(
            'post_type'        => $main->get_book_post_type(),
            'post_status'      => array('publish', 'future', 'pending', 'private'),
            'posts_per_page'   => 1,
            'fields'           => 'ids',
            'no_found_rows'    => false,
            'meta_query'       => $meta_query,
        );
        if ($last_30_days) $args['date_query'] = array(array('after' => '30 days ago'));

        $q = new \WP_Query($args);

        return (int) $q->found_posts;
    }

    /**
     * Published events that have a real organizer. MEC stores organizer id
     * 1 as "no organizer", so only ids above 1 count.
     *
     * @return int
     */
    protected function count_events_with_organizer()
    {
        return $this->count_events_with_meta('mec_organizer_id', 'CAST(m.meta_value AS UNSIGNED) > 1');
    }

    /**
     * Published events with at least one ticket defined.
     *
     * @return int
     */
    protected function count_events_with_tickets()
    {
        return $this->count_events_with_meta('mec_tickets', "m.meta_value NOT IN ('', 'a:0:{}')");
    }

    /**
     * Published recurring events.
     *
     * @return int
     */
    protected function count_recurring_events()
    {
        return $this->count_events_with_meta('mec_repeat_status', "m.meta_value = '1'");
    }

    /**
     * Published events whose meta $key matches a fixed SQL condition on
     * m.meta_value. $condition is always a literal from this class.
     *
     * @param string $key
     * @param string $condition
     * @return int
     */
    protected function count_events_with_meta($key, $condition)
    {
        global $wpdb;
        $main = $this->main();
        if (!$main) return 0;

        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s
             WHERE p.post_type = %s AND p.post_status = 'publish' AND {$condition}",
            $key,
            $main->get_main_post_type()
        ));
    }

    /**
     * Published events with at least one term of $taxonomy.
     *
     * @param string $taxonomy
     * @return int
     */
    protected function count_events_in_taxonomy($taxonomy)
    {
        global $wpdb;
        $main = $this->main();
        if (!$main) return 0;

        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
             INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = %s
             WHERE p.post_type = %s AND p.post_status = 'publish'",
            $taxonomy,
            $main->get_main_post_type()
        ));
    }

    /**
     * How many published events still have an occurrence in the future
     * (from MEC's dates table). Null when the table cannot be read.
     *
     * @return string|null
     */
    protected function upcoming_events_bucket()
    {
        global $wpdb;
        $main = $this->main();
        if (!$main) return null;

        $suppress = $wpdb->suppress_errors(true);
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT d.post_id) FROM {$wpdb->prefix}mec_dates d
             INNER JOIN {$wpdb->posts} p ON p.ID = d.post_id
             WHERE d.tstart >= %d AND p.post_type = %s AND p.post_status = 'publish'",
            time(),
            $main->get_main_post_type()
        ));
        $wpdb->suppress_errors($suppress);

        return ($count === null) ? null : Util::bucket((int) $count);
    }

    /**
     * Days since the newest published event was created. Null when there
     * are no published events.
     *
     * @return string|null
     */
    protected function last_event_created_days_bucket()
    {
        global $wpdb;
        $main = $this->main();
        if (!$main) return null;

        $latest = $wpdb->get_var($wpdb->prepare(
            "SELECT MAX(post_date_gmt) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish' AND post_date_gmt > '1970-01-02'",
            $main->get_main_post_type()
        ));
        if (!$latest) return null;

        $ts = strtotime($latest . ' UTC');
        if (!$ts) return null;

        return Util::days_bucket((time() - $ts) / DAY_IN_SECONDS);
    }

    /**
     * Days since someone last worked in wp-admin. Null until the first visit
     * after this version is installed.
     *
     * @return string|null
     */
    protected function last_admin_activity_days_bucket()
    {
        $last = (int) get_option(self::ADMIN_ACTIVITY_OPTION, 0);
        if (!$last) return null;

        return Util::days_bucket((time() - $last) / DAY_IN_SECONDS);
    }

    /**
     * Published events.
     *
     * @return int
     */
    protected function count_published_events()
    {
        $main = $this->main();
        if (!$main) return 0;

        $counts = wp_count_posts($main->get_main_post_type());

        return isset($counts->publish) ? (int) $counts->publish : 0;
    }

    /**
     * Events submitted through the Frontend Event Submission form.
     *
     * @return int
     */
    protected function count_fes_events()
    {
        $main = $this->main();
        if (!$main) return 0;

        $q = new \WP_Query(array(
            'post_type'        => $main->get_main_post_type(),
            'post_status'      => 'any',
            'posts_per_page'   => 1,
            'fields'           => 'ids',
            'no_found_rows'    => false,
            'meta_query'       => array(array('key' => 'mec_created_by_fes', 'value' => 1, 'compare' => '=')),
        ));

        return (int) $q->found_posts;
    }

    /**
     * Configured SMS provider name (never credentials). MEC currently ships Twilio.
     *
     * @return string|null
     */
    public function sms_provider()
    {
        if (empty($this->settings['sms_status'])) return null;

        return apply_filters('mec_posthog_sms_provider', 'twilio');
    }

    /**
     * Raw gateways options array from mec_options.
     *
     * @return array
     */
    protected function get_gateways_options()
    {
        return (isset($this->options['gateways']) && is_array($this->options['gateways'])) ? $this->options['gateways'] : array();
    }

    /**
     * The MEC_main instance.
     *
     * @return \MEC_main|null
     */
    protected function main()
    {
        if (class_exists('\MEC\Base') && method_exists('\MEC\Base', 'get_main')) return \MEC\Base::get_main();

        return null;
    }
}
