<?php

/** no direct access **/
defined('MECEXEC') or die();

/**
 * License banners: the dashboard reuses the .banner component of the Support
 * screen (.mec-ds .banner.ok|warn|bad) for every activation notice, so a
 * license message looks the same wherever it appears. Replaces the legacy
 * .mec-notice cards and the .mec-licensebar strip.
 */
if (!function_exists('mec_license_banner'))
{
    /**
     * @param string $kind     ok | warn | bad
     * @param string $icon     '' (none, the default look) | shield | key | alert | clock | users | server
     * @param string $title    plain text (escaped here)
     * @param string $desc_html already-escaped HTML (may contain <strong>)
     * @return string
     */
    function mec_license_banner($kind, $icon, $title, $desc_html = '')
    {
        $icons = array(
            'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"></path><path d="m9 12 2 2 4-4"></path>',
            'key' => '<circle cx="8" cy="15" r="4"></circle><path d="m11 12 9-9M16 7l3 3M14 9l2 2"></path>',
            'alert' => '<path d="M12 3 2 20h20z"></path><path d="M12 10v5M12 18h.01"></path>',
            'clock' => '<circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>',
            'users' => '<path d="M16 20v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1"></path><circle cx="9.5" cy="8" r="3.5"></circle><path d="M21 20v-1a4 4 0 0 0-3-3.9M16 4.2a3.5 3.5 0 0 1 0 7.6"></path>',
            'server' => '<rect x="3" y="4" width="18" height="7" rx="2"></rect><rect x="3" y="13" width="18" height="7" rx="2"></rect><path d="M7 7.5h.01M7 16.5h.01"></path>',
        );

        $kind = in_array($kind, array('ok', 'warn', 'bad'), true) ? $kind : 'ok';
        $path = isset($icons[$icon]) ? $icons[$icon] : '';
        $role = $kind === 'ok' ? 'status' : 'alert';

        return '<div class="banner ' . esc_attr($kind) . '" role="' . $role . '">'
            . ($path !== '' ? '<span class="bi"><span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg></span></span>' : '')
            . '<div class="bt"><b>' . esc_html($title) . '</b>' . ($desc_html !== '' ? '<span>' . $desc_html . '</span>' : '') . '</div>'
            . '</div>';
    }
}
