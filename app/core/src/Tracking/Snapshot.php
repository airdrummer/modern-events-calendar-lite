<?php

namespace MEC\Tracking;

/**
 * Weekly usage snapshot.
 *
 * Sends a periodic `mec_usage_snapshot` event carrying feature flags,
 * integrations, environment, and behavioral counts (bookings, events, gateway
 * transactions, FES submissions). Scheduled daily via WP-Cron but throttled to
 * run at most once per week, so it stays cheap and resilient to missed runs.
 * Consent is enforced downstream by PostHog::capture().
 */
class Snapshot
{
    const HOOK = 'mec_posthog_snapshot';
    const LAST_RUN_OPTION = 'mec_posthog_last_snapshot';

    /**
     * Consecutive failed snapshot deliveries since the last delivered one.
     */
    const FAILED_ATTEMPTS_OPTION = 'mec_posthog_snapshot_failed_attempts';

    /**
     * Consecutive daily retries before a failing site waits a full interval.
     */
    const MAX_DAILY_RETRIES = 3;

    /**
     * Register hooks.
     *
     * @return void
     */
    public function init()
    {
        // Runs in cron context (Base boots on every request, including wp-cron.php).
        add_action(self::HOOK, array($this, 'run'));

        // Ensure the schedule exists whenever an admin loads the dashboard.
        add_action('admin_init', array($this, 'maybe_schedule'));

        // Remember when someone last worked in wp-admin (F1 plan, B6).
        add_action('admin_init', array($this, 'record_admin_activity'));

        // Clean up on plugin deactivation.
        if (defined('MEC_ABSPATH') && defined('MEC_FILENAME'))
        {
            register_deactivation_hook(MEC_ABSPATH . MEC_FILENAME, array($this, 'unschedule'));
        }
    }

    /**
     * Ensure the daily cron event is scheduled.
     *
     * @return void
     */
    public function maybe_schedule()
    {
        if (!wp_next_scheduled(self::HOOK))
        {
            wp_schedule_event(time(), 'daily', self::HOOK);
        }
    }

    /**
     * Store the time of the latest real wp-admin visit by a content editor,
     * at most twice a day (one option write), so the snapshot can tell an
     * abandoned site from a maintained one. Only a timestamp, no user data.
     *
     * @return void
     */
    public function record_admin_activity()
    {
        if (function_exists('wp_doing_ajax') && wp_doing_ajax()) return;
        if (defined('DOING_CRON') && DOING_CRON) return;
        if (!function_exists('current_user_can') || !current_user_can('edit_posts')) return;
        if (!PostHog::is_allowed()) return;

        $last = (int) get_option(Collector::ADMIN_ACTIVITY_OPTION, 0);
        if ($last && (time() - $last) < 12 * HOUR_IN_SECONDS) return;

        // Autoloaded (a single integer), so the read above costs no query on
        // each admin page load.
        update_option(Collector::ADMIN_ACTIVITY_OPTION, time(), true);
    }

    /**
     * Remove the scheduled event.
     *
     * @return void
     */
    public function unschedule()
    {
        wp_clear_scheduled_hook(self::HOOK);
    }

    /**
     * Build and send the usage snapshot, throttled to once per interval.
     *
     * @return void
     */
    public function run()
    {
        $interval = (int) apply_filters('mec_posthog_snapshot_interval', WEEK_IN_SECONDS);
        $last     = (int) get_option(self::LAST_RUN_OPTION, 0);
        if ($last && (time() - $last) < $interval) return;

        // No consent or no project key: nothing would be sent, so skip the
        // heavy queries and check again next interval.
        $posthog = new PostHog();
        if (!PostHog::is_allowed() || !$posthog->is_configured())
        {
            update_option(self::LAST_RUN_OPTION, time(), false);
            return;
        }

        $collector = new Collector();

        $flags = $collector->feature_flags();
        $env   = $collector->environment();

        $properties = array_merge($flags, $env, array(
            'module_count'     => $collector->module_count(),
            'enabled_gateways' => $collector->enabled_gateways(),
            'sms_provider'     => $collector->sms_provider(),
            'integrations'     => $collector->integrations(),
        ), $collector->behavior(), $this->delivery_context($last));

        // Person properties: current config state so each install is segmentable.
        $set = array_merge($flags, $env, array(
            'module_count'     => $collector->module_count(),
            'enabled_gateways' => $collector->enabled_gateways(),
            'integrations'     => $collector->integrations(),
        ));

        $sent = $posthog->capture('mec_usage_snapshot', $properties, $set);

        // B9: a delivered snapshot starts the next interval. A failed one is
        // retried on the next daily cron run, up to MAX_DAILY_RETRIES times
        // in a row; after that the site falls back to the normal interval,
        // so a host that blocks outbound HTTP does not run the heavy queries
        // every day forever. The counter keeps growing until a delivery
        // succeeds and is reported then (failed_attempts_since_last).
        if ($sent)
        {
            update_option(self::LAST_RUN_OPTION, time(), false);
            delete_option(self::FAILED_ATTEMPTS_OPTION);
            return;
        }

        $failed = (int) get_option(self::FAILED_ATTEMPTS_OPTION, 0) + 1;
        update_option(self::FAILED_ATTEMPTS_OPTION, $failed, false);

        if ($failed % self::MAX_DAILY_RETRIES === 0) update_option(self::LAST_RUN_OPTION, time(), false);
    }

    /**
     * Snapshot metadata that explains freshness (F1 plan, B2 and B9).
     *
     * @param int $last Unix time of the previous delivered snapshot (0 = none).
     * @return array
     */
    protected function delivery_context($last)
    {
        $consent_time = get_option('mec_posthog_consent_time');
        $consent_ts   = $consent_time ? strtotime($consent_time) : false;
        $now_local    = function_exists('current_time') ? (int) current_time('timestamp') : time();

        return array(
            'generated_at'               => gmdate('c'),
            'wp_cron_disabled'           => (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) ? 1 : 0,
            'consent_age_days_bucket'    => $consent_ts ? Util::days_bucket(($now_local - $consent_ts) / DAY_IN_SECONDS) : null,
            'days_since_last_snapshot_bucket' => $last ? Util::days_bucket((time() - $last) / DAY_IN_SECONDS) : 'first',
            'failed_attempts_since_last' => (int) get_option(self::FAILED_ATTEMPTS_OPTION, 0),
        );
    }
}
