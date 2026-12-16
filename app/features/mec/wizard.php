<?php
/** no direct access **/
defined('MECEXEC') or die();

wp_enqueue_style('mec-font-icons');
wp_enqueue_style('wp-color-picker');
wp_enqueue_script('wp-color-picker');

$settings = $this->main->get_settings();
$archive_skins = $this->main->get_archive_skins();
?>
<style>

html.wp-toolbar:has(.m-e-calendar_page_MEC-wizard) {
    padding: 0;
}

#mec_popup_settings_form {
    height: calc(100% - 37px);
}

/* Settings Wizard */
.m-e-calendar_page_MEC-wizard .mec-wizard-content {
    box-shadow: 0 3px 20px 0 rgb(91 188 190 / 55%);
    border-radius: 10px;
    height: 100%;
    overflow: hidden;
}
.mec-setup-wizard-wrap {
    box-shadow: 0 3px 20px 0 rgb(204 204 204 / 55%)
    border-radius: 10px;
    max-width: 930px;
    height: 100%;
    margin: 0 auto;
}
.mec-wizard-content {
    background: #fff;
    overflow: hidden;
    display: flex;
    width: 100%;
    border-radius: 10px;
    height: 100%;
}
.mec-steps-container ul li {
    height: 46px;
}
.mec-wizard-content .mec-steps-container ul li:first-of-type {
    height: 34px;
}
.mec-wizard-content .mec-steps-container ul li:after, .mec-wizard-content .mec-steps-container ul li:before {
    height: 12px;
}
.mec-wizard-content .mec-steps-container ul {
    margin-top: 42px;
}
.mec-hide-button,.mec-step-wizard-content {
    display: none;
}
.mec-step-wizard-content {
    height: 100%;
}
.mec-step-wizard-content.mec-active-step {
    display: block;
}
.mec-step-wizard-content .mec-form-row {
    padding: 0;
}
.wp-picker-holder {
    position: absolute;
    z-index: 9999;
}
.mec-box label {
    width: 116px !important;
    display: inline-block;
    line-height: 28px;
}
div#mec_related_events_container_toggle label ,#mec_next_previous_events_container_toggle label{
    display: inline-block;
    padding-top:0;
}
ul#mec_export_module_options {
    margin: 0;
    padding: 0;
}

@media(max-width: 480px) {
    .mec-steps-panel {
        overflow-y: scroll;
        padding: 20px;
    }
    .mec-steps-panel .mec-step-wizard-content.mec-active-step {
        background-image: unset;
    }
    .mec-steps-panel .mec-next-previous-buttons button {
        display: block;
        margin: 12px 5px;
        width: calc(50% - 10px);
    }
    .mec-steps-panel .mec-next-previous-buttons .mec-button-prev {
        display: block;
        margin: 12px 5px;
        width: calc(100% - 10px);
    }
}
.mec-steps-panel .mec-form-row input[type=checkbox], .mec-steps-panel .mec-form-row input[type=radio] {
    background: #fff;
}
.mec-steps-panel .mec-form-row .mec-box input[type=checkbox], .mec-box .mec-steps-panel .mec-form-row input[type=radio] {
    background: #f7f8f9;
}
.mec-steps-panel .mec-form-row .mec-box input[type=checkbox]:checked, .mec-steps-panel .mec-form-row .mec-box input[type=radio]:checked {
    background: #fff;
}
.mec-steps-header {
    display: flex;
    background: #fff;
    border-radius: 5px;
    box-shadow: 0 3px 22px 0 rgb(11 121 125 / 1%);
    padding: 12px 22px;
    margin: -15px -15px 45px;
}
.mec-add-event-popup button.lity-close:hover, .mec-add-shortcode-popup button.lity-close:hover {
    background: #ff6262;
    color: #fff;
    box-shadow: 0 3px 8px 0 rgb(249 162 162 / 55%);
}
.mec-steps-header-userinfo span.mec-steps-header-name {
    font-size: 14px;
    color: #778182;
    font-weight: 600;
    text-transform: capitalize;
}
.mec-steps-container img {
    margin-top: 30px;
}
.mec-steps-container ul li span {
    border-radius: 50px;
    background-color: rgba(26,175,251,.16);
    width: 22px;
    height: 22px;
    display: inline-block;
    padding-top: 2px;
    font-size: 11px;
    font-weight: 700;
    color: #1aaffb;
    box-sizing: border-box;
}
.mec-wizard-loading {
    background: #ffffff54;
    width: 100%;
    height: 100%;
    position: absolute;
    left: 0px;
    bottom: 0;
    top: 0;
    border-radius: 22px;
    display: none;
    z-index: 99;
}
.mec-loader {
    top: calc(50% - 25px);
    left: calc(50% - 25px);
}
.lity.mec-settings {
    background-color: #b7e4e3;
}
.mec-settings button.lity-close {
    right: -52px;
    top: 0px;
    border-radius: 50%;
    width: 37px;
    height: 37px;
    background: #fff;
    color: #a2afbc;
    text-shadow: none;
    padding-top: 1px;
    transition: all .2s ease;
    position: absolute;
    box-shadow: 0 3px 8px 0 rgb(91 188 190 / 55%);
}
.mec-settings button.lity-close:hover {
    background: #ff6262;
    color: #fff;
    box-shadow: 0 3px 8px 0 rgb(249 162 162 / 55%);
}
.m-e-calendar_page_MEC-wizard #adminmenumain, .m-e-calendar_page_MEC-wizard .error, .m-e-calendar_page_MEC-wizard .notice, .m-e-calendar_page_MEC-wizard .update-nag, .m-e-calendar_page_MEC-wizard .updated ,.m-e-calendar_page_MEC-wizard div#wpadminbar,.m-e-calendar_page_MEC-wizard div#wpfooter
{
    display: none;
}

.m-e-calendar_page_MEC-wizard #wpwrap {
    top: 0;
}

.m-e-calendar_page_MEC-wizard #wpcontent, .m-e-calendar_page_MEC-wizard #wpbody-content {
    overflow-x: inherit!important;
}

.m-e-calendar_page_MEC-wizard #wpcontent {
    margin-left: 0!important;
}

.m-e-calendar_page_MEC-wizard #wpcontent, .m-e-calendar_page_MEC-wizard #wpbody-content {
    padding: 0;
    overflow-x: hidden!important;
    min-height: 100vh;
}

.m-e-calendar_page_MEC-wizard #wpbody-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    box-sizing: border-box;
}
.mec-steps-header-dashboard a:hover,.mec-steps-header-settings a:hover{
    color: #1aaffb;
}
</style>
<div class="mec-wizard-wrap" id="mecWizard">
    <div class="mec-wizard-loading"><div class="mec-loader"></div></div>

    <a href="<?php echo esc_url(admin_url('/admin.php?page=mec-intro')); ?>" title="<?php esc_attr_e('Close', 'modern-events-calendar-lite'); ?>" aria-label="<?php esc_attr_e('Close the setup wizard', 'modern-events-calendar-lite'); ?>" class="mec-wizard-close-button"><span class="mw-ico" data-i="x"></span></a>

    <header class="mw-head">
        <span class="mw-mark" aria-hidden="true"><span class="mw-ico" data-i="rocket"></span></span>
        <span class="mw-eyebrow"><?php esc_html_e('Modern Events Calendar', 'modern-events-calendar-lite'); ?></span>
        <h1><?php esc_html_e('Set up your calendar', 'modern-events-calendar-lite'); ?></h1>
        <p><?php esc_html_e('Watch the quick walkthrough, add some sample content if you like, then let a wizard guide you.', 'modern-events-calendar-lite'); ?></p>
    </header>

    <div class="mec-wizard-starter-video">
        <a href="https://www.youtube.com/embed/FV_X341oyiw" class="mw-card mw-video">
            <span class="mw-ic"><span class="mw-ico" data-i="play"></span></span>
            <span class="mw-txt"><b><?php esc_html_e('Getting Started Video', 'modern-events-calendar-lite'); ?></b><small><?php esc_html_e('A short walkthrough of MEC', 'modern-events-calendar-lite'); ?></small></span>
            <span class="mw-go"><span class="mw-ico" data-i="arrow"></span></span>
        </a>
    </div>

    <h2 class="mw-sec"><?php esc_html_e('Sample content', 'modern-events-calendar-lite'); ?></h2>
    <div class="mec-wizard-import-dummy mw-grid mw-grid--2">
        <div class="mec-wizard-import-events">
            <button type="button" class="mec-wizard-import-box mec-button-import-events mw-card">
                <span class="mw-ic"><span class="mw-ico" data-i="download"></span></span>
                <span class="mw-txt"><b><?php esc_html_e('Import Dummy Events', 'modern-events-calendar-lite'); ?></b></span>
            </button>
        </div>
        <div class="mec-wizard-import-shortcodes">
            <button type="button" class="mec-wizard-import-box mec-button-import-shortcodes mw-card">
                <span class="mw-ic"><span class="mw-ico" data-i="download"></span></span>
                <span class="mw-txt"><b><?php esc_html_e('Import Dummy Shortcodes', 'modern-events-calendar-lite'); ?></b></span>
            </button>
        </div>
    </div>

    <h2 class="mw-sec"><?php esc_html_e('Guided setup', 'modern-events-calendar-lite'); ?></h2>
    <div class="mec-wizard-open-popup-box mw-grid mw-grid--3">
        <button type="button" class="mec-wizard-open-popup add-event mw-card mw-tile">
            <span class="mw-ic"><span class="mw-ico" data-i="calendar"></span></span>
            <span class="mw-txt"><b><?php esc_html_e('Add Event', 'modern-events-calendar-lite'); ?></b><small class="wizard-notification-text"><?php esc_html_e('Wizard', 'modern-events-calendar-lite'); ?></small></span>
        </button>
        <button type="button" class="mec-wizard-open-popup add-shortcode mw-card mw-tile">
            <span class="mw-ic"><span class="mw-ico" data-i="layout"></span></span>
            <span class="mw-txt"><b><?php esc_html_e('Add Shortcode', 'modern-events-calendar-lite'); ?></b><small class="wizard-notification-text"><?php esc_html_e('Wizard', 'modern-events-calendar-lite'); ?></small></span>
        </button>
        <button type="button" class="mec-wizard-open-popup mec-settings mw-card mw-tile">
            <span class="mw-ic"><span class="mw-ico" data-i="gear"></span></span>
            <span class="mw-txt"><b><?php esc_html_e('Settings', 'modern-events-calendar-lite'); ?></b><small class="wizard-notification-text"><?php esc_html_e('Wizard', 'modern-events-calendar-lite'); ?></small></span>
        </button>
    </div>

    <div class="mec-wizard-back-box">
        <button type="button" class="mec-wizard-back-button">
            <span class="mw-ico" data-i="back"></span>
            <span><?php esc_html_e('Back to WordPress Dashboard', 'modern-events-calendar-lite'); ?></span>
        </button>
    </div>
</div>

<?php
// The Add Event / Add Shortcode wizards are rendered by display_wizard()
// after this template, outside the kses pass (inline SVG + JSON config).
include MEC::import('app.features.popup.settings', true, true);
?>
<script>
(function () {
    /* Self-contained icon set (same style as the Support / Go Pro pages). */
    var P = {
        x: '<path d="M6 6l12 12M18 6 6 18"/>',
        rocket: '<path d="M5 15c-1.5 1.5-2 5-2 5s3.5-.5 5-2M9 12l3 3M14.5 4.5c2.5-1 5-1 5.5-.5.5.5.5 3-.5 5.5L13 16l-5-5z"/><circle cx="15" cy="9" r="1.5"/>',
        play: '<circle cx="12" cy="12" r="9"/><path d="m10 8.5 5 3.5-5 3.5z"/>',
        arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>',
        back: '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        download: '<path d="M12 4v11M7 11l5 5 5-5M4 20h16"/>',
        calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        layout: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11"/>',
        gear: '<circle cx="12" cy="12" r="3"/><path d="M12 2.5v3M12 18.5v3M4.2 7l2.6 1.5M17.2 15.5 19.8 17M4.2 17l2.6-1.5M17.2 8.5 19.8 7"/>'
    };
    var els = document.querySelectorAll('#mecWizard span[data-i]:not([data-done])');
    for (var i = 0; i < els.length; i++) {
        var n = els[i].getAttribute('data-i');
        if (!P[n]) continue;
        els[i].innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + P[n] + '</svg>';
        els[i].setAttribute('data-done', '1');
    }
})();
</script>
<script>
jQuery(document).on('lity:close', function(event, instance)
{
    jQuery("body").css("overflow", "auto")
});

jQuery('.mec-wizard-back-button').on('click', function(e)
{
    window.location.replace('<?php echo admin_url('/admin.php?page=mec-intro'); ?>')
});
</script>