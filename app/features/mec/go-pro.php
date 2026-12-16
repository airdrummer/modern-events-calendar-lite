<?php
/** no direct access **/
defined('MECEXEC') or die();

/**
 * Go Pro (Lite only), on the .mec-ds design system like Support and Addons:
 * page head + hero + feature groups + closing banner. Icons are hydrated
 * client-side (data-i), as on the Support page, because MEC_kses::full
 * (applied to this page's output) strips stroke attributes from inline SVG.
 *
 * @var MEC_feature_mec $this
 */

$pro_url = $this->main->get_pro_link();
$features_url = 'https://webnus.net/modern-events-calendar/features/?ref=17';

/* Pro features, grouped by what they help you do. Every item is Pro-gated in
   the code (booking/gateways/modules settings, licensegate's Pro feature map)
   and appears on webnus.net/modern-events-calendar/features. Add-ons that are
   sold separately are deliberately not listed here. */
$groups = [
    ['t' => esc_html__('Bookings & tickets', 'modern-events-calendar-lite'), 'i' => 'ticket', 's' => 'background:#F0EEFF;color:#6E62F0', 'l' => [
        esc_html__('Booking System', 'modern-events-calendar-lite'),
        esc_html__('Custom booking form fields', 'modern-events-calendar-lite'),
        esc_html__('Ticket Variations & Options', 'modern-events-calendar-lite'),
        esc_html__('Taxes / Fees', 'modern-events-calendar-lite'),
        esc_html__('Coupons / Discounts', 'modern-events-calendar-lite'),
        esc_html__('QR Code', 'modern-events-calendar-lite'),
    ]],
    ['t' => esc_html__('Payments', 'modern-events-calendar-lite'), 'i' => 'card', 's' => 'background:#E8F7F4;color:#00A88F', 'l' => [
        esc_html__('Stripe', 'modern-events-calendar-lite'),
        esc_html__('PayPal', 'modern-events-calendar-lite'),
        esc_html__('WooCommerce integration', 'modern-events-calendar-lite'),
        esc_html__('MEC Cart & Checkout', 'modern-events-calendar-lite'),
        esc_html__('Organizer Payment (Commission System)', 'modern-events-calendar-lite'),
    ]],
    ['t' => esc_html__('Views & event pages', 'modern-events-calendar-lite'), 'i' => 'calendar', 's' => 'background:#EEF6FF;color:#00BEEB', 'l' => [
        esc_html__('Timetable View', 'modern-events-calendar-lite'),
        esc_html__('Map view + Directions', 'modern-events-calendar-lite'),
        esc_html__('Weather module', 'modern-events-calendar-lite'),
        esc_html__('Event Gallery', 'modern-events-calendar-lite'),
        esc_html__('Related Events', 'modern-events-calendar-lite'),
        esc_html__('Event Banner', 'modern-events-calendar-lite'),
        esc_html__('Hourly Schedule', 'modern-events-calendar-lite'),
        esc_html__('Downloadable files', 'modern-events-calendar-lite'),
        esc_html__('Trailer video', 'modern-events-calendar-lite'),
    ]],
    ['t' => esc_html__('Notifications, reports & integrations', 'modern-events-calendar-lite'), 'i' => 'chart', 's' => 'background:#FFF8EB;color:#DC6803', 'l' => [
        esc_html__('Customizable notification emails', 'modern-events-calendar-lite'),
        esc_html__('Reporting Dashboard', 'modern-events-calendar-lite'),
        esc_html__('Webhooks', 'modern-events-calendar-lite'),
        esc_html__('Import from Google Calendar, Meetup & Facebook', 'modern-events-calendar-lite'),
        esc_html__('Automatic updates', 'modern-events-calendar-lite'),
    ]],
];

?>
<div class="wrap" id="mec-wrap">
<div id="webnus-dashboard" class="mec-gopro-page">
    <div class="mec-ds mec-gopro" id="mecGoPro">

        <div class="mec-page-head mec-page-head--split">
            <div class="mec-page-head__main">
                <span class="mec-page-eyebrow"><?php esc_html_e('Modern Events Calendar', 'modern-events-calendar-lite'); ?></span>
                <h1><span class="mec-page-mark" aria-hidden="true"><i class="mec-sl-rocket"></i></span><?php esc_html_e('Go Pro', 'modern-events-calendar-lite'); ?></h1>
                <p class="mec-page-lead"><?php esc_html_e('Booking, payments, more calendar views and reports - everything to run events and sell tickets, in one plugin.', 'modern-events-calendar-lite'); ?></p>
                <div class="ms-meta">
                    <span class="tag">MEC <?php echo esc_html(MEC_VERSION); ?></span>
                    <span class="tag"><?php esc_html_e('Lite (free)', 'modern-events-calendar-lite'); ?></span>
                </div>
            </div>
            <div class="mec-page-head__actions ms-actions">
                <a class="btn btn-sec" href="<?php echo esc_url($features_url); ?>" target="_blank" rel="noopener"><span class="ico" data-i="ext"></span><?php esc_html_e('Find out more', 'modern-events-calendar-lite'); ?></a>
                <a class="btn btn-pri" href="<?php echo esc_url($pro_url); ?>" target="_blank" rel="noopener"><span class="ico" data-i="rocket"></span><?php esc_html_e('Upgrade to Pro', 'modern-events-calendar-lite'); ?></a>
            </div>
        </div>
        <hr class="wp-header-end" />

        <!-- Hero -->
        <section class="ds-card gp-hero">
            <div class="gp-hero__copy">
                <span class="tag pro"><?php esc_html_e('Pro', 'modern-events-calendar-lite'); ?></span>
                <h2><?php esc_html_e('Modern Events Calendar Pro', 'modern-events-calendar-lite'); ?></h2>
                <p><?php echo sprintf(esc_html__("You're using the %s version of Modern Events Calendar. Upgrade to Pro for the advanced booking system and modern skins like Agenda, Timetable, Masonry, Yearly View, Available Spots and more.", 'modern-events-calendar-lite'), '<strong>' . esc_html__('Lite', 'modern-events-calendar-lite') . '</strong>'); ?></p>
                <div class="gp-hero__cta">
                    <a class="btn btn-pri" href="<?php echo esc_url($pro_url); ?>" target="_blank" rel="noopener"><span class="ico" data-i="rocket"></span><?php esc_html_e('Go Premium', 'modern-events-calendar-lite'); ?></a>
                    <a class="btn btn-sec" href="<?php echo esc_url($features_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('See all features', 'modern-events-calendar-lite'); ?><span class="ico" data-i="arrow"></span></a>
                </div>
            </div>
        </section>

        <!-- What you get -->
        <section class="sec">
            <div class="sec-h"><h2><?php esc_html_e('What you get with Pro', 'modern-events-calendar-lite'); ?></h2><a class="lk" href="<?php echo esc_url($features_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('Full feature list', 'modern-events-calendar-lite'); ?> <span class="ico" data-i="arrow"></span></a></div>
            <div class="g4">
                <?php foreach ($groups as $g): ?>
                <div class="ds-card topic gp-group">
                    <h3><span class="ic" style="<?php echo esc_attr($g['s']); ?>"><span class="ico" data-i="<?php echo esc_attr($g['i']); ?>"></span></span><?php echo $g['t']; // phpcs:ignore ?></h3>
                    <ul>
                        <?php foreach ($g['l'] as $item): ?>
                        <li><span class="ico" data-i="check"></span><?php echo $item; // phpcs:ignore ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Closing call to action -->
        <div class="banner ok gp-cta">
            <div class="bt"><b><?php esc_html_e('Ready to unlock everything?', 'modern-events-calendar-lite'); ?></b><span><?php esc_html_e('Booking, payments, reports and more are one upgrade away.', 'modern-events-calendar-lite'); ?></span></div>
            <div class="acts">
                <a class="btn btn-sec" href="<?php echo esc_url($features_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('Find out more', 'modern-events-calendar-lite'); ?></a>
                <a class="btn btn-pri" href="<?php echo esc_url($pro_url); ?>" target="_blank" rel="noopener"><span class="ico" data-i="rocket"></span><?php esc_html_e('Upgrade to Pro', 'modern-events-calendar-lite'); ?></a>
            </div>
        </div>

    </div>
</div>
</div>
<?php
$this->factory->params('footer', function () {
?>
<script>
(function () {
    /* Self-contained icon set (same style as the Support page). */
    var P = {
        arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>',
        ext: '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
        rocket: '<path d="M5 15c-1.5 1.5-2 5-2 5s3.5-.5 5-2M9 12l3 3M14.5 4.5c2.5-1 5-1 5.5-.5.5.5.5 3-.5 5.5L13 16l-5-5z"/><circle cx="15" cy="9" r="1.5"/>',
        card: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h3"/>',
        ticket: '<path d="M3 8a2 2 0 0 0 0 4 2 2 0 0 1 0 4v2h18v-2a2 2 0 0 1 0-4 2 2 0 0 1 0-4V6H3z"/><path d="M14 6v12" stroke-dasharray="2 2"/>',
        calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        check: '<path d="m5 12.5 4.5 4.5L19 7.5"/>'
    };
    var els = document.querySelectorAll('#mecGoPro span[data-i]:not([data-done])');
    for (var i = 0; i < els.length; i++) {
        var name = els[i].getAttribute('data-i');
        if (!P[name]) continue;
        els[i].innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + P[name] + '</svg>';
        els[i].setAttribute('data-done', '1');
    }
})();
</script>
<?php
});
