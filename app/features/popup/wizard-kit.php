<?php
/** no direct access **/
defined('MECEXEC') or die();

/**
 * Wizard kit: shared helpers for the creation wizards (Add Event, Add
 * Shortcode). The wizards are self-contained dialogs (no lity, no legacy
 * popup CSS) styled by assets/css/mec-wizard.css and driven by
 * assets/js/mec-wizard.js. Each wizard template includes this file.
 */

if (!function_exists('mec_wz_icon'))
{
    /**
     * Inline stroke icon (24x24 grid, 1.8 stroke, currentColor).
     * @param string $name
     * @return string
     */
    function mec_wz_icon($name)
    {
        static $paths = [
            'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
            'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
            'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
            'calendar-plus' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M12 13v5M9.5 15.5h5"/>',
            'pen' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'pin' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
            'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
            'tag' => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
            'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
            'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
            'layout' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11"/>',
            'palette' => '<path d="M12 3a9 9 0 1 0 0 18c1.2 0 1.8-.9 1.4-1.9-.5-1.2.3-2.6 1.7-2.6H17a4 4 0 0 0 4-4c0-5-4-9.5-9-9.5z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10" cy="7" r="1"/><circle cx="15" cy="7.5" r="1"/>',
            'sliders' => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
            'code' => '<path d="m8 8-4 4 4 4M16 8l4 4-4 4M13.5 5l-3 14"/>',
            'copy' => '<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'arrow-left' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
            'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
            'sparkle' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
            'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
            'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        ];

        $path = isset($paths[$name]) ? $paths[$name] : $paths['sparkle'];

        return '<svg class="mec-wz-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $path . '</svg>';
    }
}

if (!function_exists('mec_wz_enqueue'))
{
    /**
     * Enqueue the wizard stylesheet and script once. Called from the wizard
     * templates, which render inside the page body; WordPress prints these
     * late-enqueued assets in the admin footer.
     * @param MEC_main $main
     * @return void
     */
    function mec_wz_enqueue($main)
    {
        wp_enqueue_style('mec-wizard', $main->asset('css/mec-wizard.css'), [], MEC_VERSION);
        wp_enqueue_script('mec-wizard', $main->asset('js/mec-wizard.js'), ['jquery'], MEC_VERSION, true);
    }
}
