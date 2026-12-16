<?php

namespace MEC\Tracking;

/**
 * Small shared helpers for the tracking events.
 */
class Util
{
    /**
     * Option holding today's per-site send counters (see daily_allowance()).
     */
    const DAILY_COUNTS_OPTION = 'mec_posthog_daily_counts';

    /**
     * Per-site daily send cap for high-volume events.
     *
     * The PostHog project has a monthly volume quota shared by every install.
     * A few sites that re-save thousands of events a day (syncs, imports)
     * used to exhaust it within days, after which ALL sites' data was dropped
     * until the next cycle. Capping per site per UTC day keeps one site from
     * consuming the shared quota while still answering "was there activity
     * today?".
     *
     * Checks and consumes one unit of today's allowance for $key. Returns
     * true when the caller may send, false when today's cap is reached.
     * Writes the option only when a unit is consumed (at most $cap times a
     * day per key), so a capped site pays one cached option read per call.
     *
     * The cap is approximate: this is a read-modify-write without a lock, so
     * requests running at the same moment can each pass and exceed it by a
     * few. That is acceptable here — the goal is to stop thousands of events
     * a day, not to enforce an exact number.
     *
     * @param string $key Counter name, e.g. 'event_updated'.
     * @param int    $cap Max sends per UTC day; <= 0 blocks all sends.
     * @return bool
     */
    public static function daily_allowance($key, $cap)
    {
        $cap = (int) $cap;
        if ($cap <= 0) return false;

        $today = gmdate('Y-m-d');
        $state = get_option(self::DAILY_COUNTS_OPTION, array());

        if (!is_array($state) || !isset($state['day']) || $state['day'] !== $today || !isset($state['counts']) || !is_array($state['counts']))
        {
            $state = array('day' => $today, 'counts' => array());
        }

        $used = isset($state['counts'][$key]) ? (int) $state['counts'][$key] : 0;
        if ($used >= $cap) return false;

        $state['counts'][$key] = $used + 1;
        update_option(self::DAILY_COUNTS_OPTION, $state, false);

        return true;
    }

    /**
     * Whether today's allowance for $key is already used up, WITHOUT
     * consuming a unit. Lets callers skip expensive work early.
     *
     * @param string $key
     * @param int    $cap
     * @return bool
     */
    public static function daily_cap_reached($key, $cap)
    {
        $cap = (int) $cap;
        if ($cap <= 0) return true;

        $state = get_option(self::DAILY_COUNTS_OPTION, array());
        if (!is_array($state) || !isset($state['day']) || $state['day'] !== gmdate('Y-m-d')) return false;

        $used = isset($state['counts'][$key]) ? (int) $state['counts'][$key] : 0;

        return $used >= $cap;
    }

    /**
     * Bucket a count into the fixed vocabulary used by all *_bucket properties,
     * so no raw counts ever leave the install.
     *
     * @param int $n
     * @return string
     */
    public static function bucket($n)
    {
        $n = (int) $n;
        if ($n <= 0) return '0';
        if ($n <= 4) return '1_4';
        if ($n <= 20) return '5_20';
        if ($n <= 100) return '21_100';
        return '101_plus';
    }

    /**
     * Bucket an age in days into the fixed vocabulary used by all
     * *_days_bucket properties.
     *
     * @param float|int $days
     * @return string
     */
    public static function days_bucket($days)
    {
        $days = (float) $days;
        if ($days <= 1) return '0_1';
        if ($days <= 7) return '2_7';
        if ($days <= 30) return '8_30';
        if ($days <= 90) return '31_90';
        if ($days <= 365) return '91_365';
        return '365_plus';
    }

    /**
     * Bucket a share (part of total) into percentage ranges. Null when the
     * total is zero (share undefined).
     *
     * @param int $part
     * @param int $total
     * @return string|null
     */
    public static function share_bucket($part, $total)
    {
        $part  = (int) $part;
        $total = (int) $total;
        if ($total <= 0) return null;
        if ($part <= 0) return '0';
        if ($part >= $total) return '100';

        $pct = 100 * $part / $total;
        if ($pct < 25) return '1_24';
        if ($pct < 50) return '25_49';
        if ($pct < 75) return '50_74';
        return '75_99';
    }

    /**
     * Price bucket (used by mec_booking_completed value_bucket).
     *
     * @param float $value
     * @return string
     */
    public static function price_bucket($value)
    {
        $value = (float) $value;
        if ($value <= 0) return '0';
        if ($value < 20) return '1_19';
        if ($value < 100) return '20_99';
        if ($value < 500) return '100_499';
        if ($value < 1000) return '500_999';
        return '1000_plus';
    }
}
