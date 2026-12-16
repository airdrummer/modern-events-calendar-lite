<?php
/** no direct access **/
defined('MECEXEC') or die();

/**
 * Add Shortcode wizard.
 *
 * Rendered on the Setup Wizard page and, when "Add shortcodes in a popup" is
 * on (settings: sh_as_popup), on the shortcodes list where it takes over the
 * "Add New" button. Saves through the existing wp_ajax_mec_popup_shortcode
 * endpoint (MEC_feature_popup::shortcode_save) with the same field names.
 *
 * @var MEC_feature_popup|MEC_feature_mec $this
 */

include_once __DIR__ . '/wizard-kit.php';

$settings = $this->main->get_settings();
$wizard_page = isset($_REQUEST['page']) ? sanitize_text_field($_REQUEST['page']) : '';
$on_wizard_page = ($wizard_page === 'MEC-wizard');

if (!$on_wizard_page && isset($settings['sh_as_popup']) && $settings['sh_as_popup'] != '1') return;

mec_wz_enqueue($this->main);

if (!function_exists('is_plugin_active')) include_once ABSPATH . 'wp-admin/includes/plugin.php';
$fluent = is_plugin_active('mec-fluent-layouts/mec-fluent-layouts.php');

$skins = $this->main->get_skins();
$events = $this->main->get_events();
$designs = get_posts(['post_type' => 'mec_designer', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'date', 'order' => 'DESC']);

$img = plugin_dir_url(__FILE__) . '../../../assets/img/skins/';
$shot = $img . 'popup/';

/* Styles per skin: [value, label, screenshot, needs Fluent-view Layouts] */
$styles = [
    'list' => [['classic', __('Classic', 'modern-events-calendar-lite'), 'list-classic.jpg', 0], ['minimal', __('Minimal', 'modern-events-calendar-lite'), 'list-minimal.jpg', 0], ['modern', __('Modern', 'modern-events-calendar-lite'), 'list-modern.jpg', 0], ['standard', __('Standard', 'modern-events-calendar-lite'), 'list-standard.jpg', 0], ['accordion', __('Toggle', 'modern-events-calendar-lite'), 'list-toggle.jpg', 0], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'list-fluent.jpg', 1]],
    'grid' => [['classic', __('Classic', 'modern-events-calendar-lite'), 'grid-classic.jpg', 0], ['clean', __('Clean', 'modern-events-calendar-lite'), 'grid-clean.jpg', 0], ['minimal', __('Minimal', 'modern-events-calendar-lite'), 'grid-minimal.jpg', 0], ['modern', __('Modern', 'modern-events-calendar-lite'), 'grid-modern.jpg', 0], ['simple', __('Simple', 'modern-events-calendar-lite'), 'grid-simple.jpg', 0], ['colorful', __('Colorful', 'modern-events-calendar-lite'), 'grid-colorful.jpg', 0], ['novel', __('Novel', 'modern-events-calendar-lite'), 'grid-novel.jpg', 0], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'grid-fluent.jpg', 1]],
    'agenda' => [['clean', __('Clean', 'modern-events-calendar-lite'), 'agenda-clean.jpg', 0], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'agenda-fluent.jpg', 1]],
    'full_calendar' => [['clean', __('Clean', 'modern-events-calendar-lite'), 'monthly-clean.jpg', 0], ['novel', __('Novel', 'modern-events-calendar-lite'), 'monthly-novel.jpg', 0], ['simple', __('Simple', 'modern-events-calendar-lite'), 'monthly-simple.jpg', 0], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'monthly-fluent.jpg', 1]],
    'yearly_view' => [['modern', __('Modern', 'modern-events-calendar-lite'), 'yearly-modern.jpg', 0], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'yearly-fluent.jpg', 1]],
    'monthly_view' => [['classic', __('Classic', 'modern-events-calendar-lite'), 'monthly-classic.jpg', 0], ['clean', __('Clean', 'modern-events-calendar-lite'), 'monthly-clean.jpg', 0], ['modern', __('Modern', 'modern-events-calendar-lite'), 'monthly-modern.jpg', 0], ['novel', __('Novel', 'modern-events-calendar-lite'), 'monthly-novel.jpg', 0], ['simple', __('Simple', 'modern-events-calendar-lite'), 'monthly-simple.jpg', 0], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'monthly-fluent.jpg', 1]],
    'daily_view' => [['classic', __('Classic', 'modern-events-calendar-lite'), 'daily-classic.jpg', 1], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'daily-fluent.jpg', 1]],
    'weekly_view' => [['classic', __('Classic', 'modern-events-calendar-lite'), 'weekly-classic.jpg', 1], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'weekly-fluent.jpg', 1]],
    'timetable' => [['modern', __('Modern', 'modern-events-calendar-lite'), 'timetable-modern.jpg', 0], ['clean', __('Clean', 'modern-events-calendar-lite'), 'timetable-clean.jpg', 0], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'timetable-fluent.jpg', 1]],
    'masonry' => [['classic', __('Classic', 'modern-events-calendar-lite'), 'masonry-classic.jpg', 1], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'masonry-fluent.jpg', 1]],
    'cover' => [['classic', __('Classic', 'modern-events-calendar-lite'), 'cover-classic.jpg', 0], ['clean', __('Clean', 'modern-events-calendar-lite'), 'cover-clean.jpg', 0], ['modern', __('Modern', 'modern-events-calendar-lite'), 'cover-modern.jpg', 0], ['fluent-type1', __('Fluent Type 1', 'modern-events-calendar-lite'), 'cover-fluent-type1.jpg', 1], ['fluent-type2', __('Fluent Type 2', 'modern-events-calendar-lite'), 'cover-fluent-type2.jpg', 1], ['fluent-type3', __('Fluent Type 3', 'modern-events-calendar-lite'), 'cover-fluent-type3.jpg', 1], ['fluent-type4', __('Fluent Type 4', 'modern-events-calendar-lite'), 'cover-fluent-type4.jpg', 1]],
    'countdown' => [['style1', __('Style 1', 'modern-events-calendar-lite'), 'countdown-type1.jpg', 0], ['style2', __('Style 2', 'modern-events-calendar-lite'), 'countdown-type2.jpg', 0], ['style3', __('Style 3', 'modern-events-calendar-lite'), 'countdown-type3.jpg', 0], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'countdown-fluent.jpg', 1]],
    'available_spot' => [['classic', __('Classic', 'modern-events-calendar-lite'), 'available-spot-classic.jpg', 1], ['fluent-type1', __('Fluent Type 1', 'modern-events-calendar-lite'), 'available-spot-fluent-type1.jpg', 1], ['fluent-type2', __('Fluent Type 2', 'modern-events-calendar-lite'), 'available-spot-fluent-type2.jpg', 1]],
    'carousel' => [['type1', __('Type 1', 'modern-events-calendar-lite'), 'carousel-type1.jpg', 0], ['type2', __('Type 2', 'modern-events-calendar-lite'), 'carousel-type2.jpg', 0], ['type3', __('Type 3', 'modern-events-calendar-lite'), 'carousel-type3.jpg', 0], ['type4', __('Type 4', 'modern-events-calendar-lite'), 'carousel-type4.jpg', 0], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'carousel-fluent.jpg', 1]],
    'slider' => [['t1', __('Type 1', 'modern-events-calendar-lite'), 'slider-type1.jpg', 0], ['t2', __('Type 2', 'modern-events-calendar-lite'), 'slider-type2.jpg', 0], ['t3', __('Type 3', 'modern-events-calendar-lite'), 'slider-type3.jpg', 0], ['t4', __('Type 4', 'modern-events-calendar-lite'), 'slider-type4.jpg', 0], ['t5', __('Type 5', 'modern-events-calendar-lite'), 'slider-type5.jpg', 0], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'slider-fluent.jpg', 1]],
    'tile' => [['classic', __('Classic', 'modern-events-calendar-lite'), 'tile-classic.jpg', 1], ['fluent', __('Fluent', 'modern-events-calendar-lite'), 'tile-fluent.jpg', 1]],
];

$first_skin = key($skins);

$config = [
    'action' => 'mec_popup_shortcode',
    'nonce' => wp_create_nonce('mec_shortcode_popup'),
    'ajaxurl' => admin_url('admin-ajax.php'),
    'editUrl' => admin_url('post.php?action=edit&post='),
    'reloadOnClose' => !$on_wizard_page,
    'triggers' => $on_wizard_page ? ['.mec-wizard-open-popup.add-shortcode'] : ['.wrap .page-title-action'],
    'i18n' => [
        'stepOf' => __('Step %1$s of %2$s', 'modern-events-calendar-lite'),
        'next' => __('Continue', 'modern-events-calendar-lite'),
        'create' => __('Create shortcode', 'modern-events-calendar-lite'),
        'done' => __('Done', 'modern-events-calendar-lite'),
        'failed' => __('The shortcode could not be created. Please try again.', 'modern-events-calendar-lite'),
        'network' => __('The request failed. Check your connection and try again.', 'modern-events-calendar-lite'),
        'nameRequired' => __('Give your shortcode a name.', 'modern-events-calendar-lite'),
        'skinRequired' => __('Choose a skin.', 'modern-events-calendar-lite'),
        'eventRequired' => __('Choose the event to show.', 'modern-events-calendar-lite'),
        'notSet' => __('Not set', 'modern-events-calendar-lite'),
        'copied' => __('Copied', 'modern-events-calendar-lite'),
    ],
];

$steps = [
    'name' => [__('Name', 'modern-events-calendar-lite'), __('For your own list', 'modern-events-calendar-lite')],
    'skin' => [__('Skin', 'modern-events-calendar-lite'), __('How events are shown', 'modern-events-calendar-lite')],
    'style' => [__('Style', 'modern-events-calendar-lite'), __('The look of the skin', 'modern-events-calendar-lite')],
    'options' => [__('Options', 'modern-events-calendar-lite'), __('What and how it opens', 'modern-events-calendar-lite')],
    'review' => [__('Review', 'modern-events-calendar-lite'), __('Check and create', 'modern-events-calendar-lite')],
];
?>
<div class="mec-wz" id="mec_wizard_shortcode" data-wizard="shortcode" aria-hidden="true">
    <script type="application/json" class="mec-wz-config"><?php echo wp_json_encode($config); ?></script>
    <div class="mec-wz__backdrop" data-wz-close></div>

    <div class="mec-wz__dialog" role="dialog" aria-modal="true" aria-labelledby="mec_wz_shortcode_title" tabindex="-1">
        <aside class="mec-wz__side">
            <div class="mec-wz__brand">
                <span class="mec-wz__mark"><?php echo mec_wz_icon('layout'); ?></span>
                <div>
                    <strong id="mec_wz_shortcode_title"><?php esc_html_e('New shortcode', 'modern-events-calendar-lite'); ?></strong>
                    <small><?php esc_html_e('A calendar for any page', 'modern-events-calendar-lite'); ?></small>
                </div>
            </div>

            <ol class="mec-wz__steps">
                <?php $n = 1; foreach ($steps as $key => $step): ?>
                <li data-wz-nav="<?php echo esc_attr($key); ?>">
                    <button type="button" class="mec-wz__nav">
                        <span class="mec-wz__num"><span><?php echo (int) $n++; ?></span><?php echo mec_wz_icon('check'); ?></span>
                        <span><b><?php echo esc_html($step[0]); ?></b><small><?php echo esc_html($step[1]); ?></small></span>
                    </button>
                </li>
                <?php endforeach; ?>
            </ol>

            <div class="mec-wz__side-foot">
                <a href="<?php echo esc_url(admin_url('post-new.php?post_type=mec_calendars')); ?>"><?php echo mec_wz_icon('external'); ?><?php esc_html_e('Open the full editor', 'modern-events-calendar-lite'); ?></a>
                <p class="mec-wz__hint"><?php printf(esc_html__('Press %s to continue', 'modern-events-calendar-lite'), '<span class="mec-wz__kbd">Enter</span>'); ?></p>
            </div>
        </aside>

        <div class="mec-wz__main">
            <header class="mec-wz__head">
                <span class="mec-wz__eyebrow" data-wz-counter></span>
                <button type="button" class="mec-wz__close" data-wz-close aria-label="<?php esc_attr_e('Close', 'modern-events-calendar-lite'); ?>"><?php echo mec_wz_icon('x'); ?></button>
            </header>

            <div class="mec-wz__body">
                <?php /* ---------- 1. Name ---------- */ ?>
                <section class="mec-wz__step" data-wz-step="name">
                    <h2 class="mec-wz__title"><?php esc_html_e('Name your shortcode', 'modern-events-calendar-lite'); ?></h2>
                    <p class="mec-wz__lead"><?php esc_html_e('Only you see this name, in the Shortcodes list. Pick something that says where it goes.', 'modern-events-calendar-lite'); ?></p>

                    <div class="mec-wz-field" data-wz-field="name">
                        <label class="mec-wz-label" for="mec_wz_shortcode_name"><?php esc_html_e('Shortcode name', 'modern-events-calendar-lite'); ?><span class="mec-wz-req" aria-hidden="true">*</span></label>
                        <input type="text" class="mec-wz-input mec-wz-input--lg" id="mec_wz_shortcode_name" name="shortcode[name]" placeholder="<?php esc_attr_e('e.g. Homepage upcoming events', 'modern-events-calendar-lite'); ?>" autocomplete="off" required>
                        <p class="mec-wz-error" role="alert"></p>
                    </div>
                </section>

                <?php /* ---------- 2. Skin ---------- */ ?>
                <section class="mec-wz__step" data-wz-step="skin">
                    <h2 class="mec-wz__title"><?php esc_html_e('How should events be shown?', 'modern-events-calendar-lite'); ?></h2>
                    <p class="mec-wz__lead"><?php esc_html_e('Choose a skin. You can switch it later without losing the shortcode.', 'modern-events-calendar-lite'); ?></p>

                    <div class="mec-wz-field" data-wz-field="skin">
                        <div class="mec-wz-cards" role="radiogroup" aria-label="<?php esc_attr_e('Skin', 'modern-events-calendar-lite'); ?>">
                            <?php foreach ($skins as $skin => $name): ?>
                            <label class="mec-wz-card">
                                <input type="radio" name="shortcode[skin]" value="<?php echo esc_attr($skin); ?>" <?php checked($skin, $first_skin); ?>>
                                <span class="mec-wz-card__media"><img src="<?php echo esc_url($img . str_replace('_view', '', $skin) . '.svg'); ?>" alt="" loading="lazy"></span>
                                <span class="mec-wz-card__label"><span data-wz-label><?php echo esc_html($name); ?></span><span class="mec-wz-card__tick"><?php echo mec_wz_icon('check'); ?></span></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="mec-wz-error" role="alert"></p>
                    </div>
                </section>

                <?php /* ---------- 3. Style ---------- */ ?>
                <section class="mec-wz__step" data-wz-step="style">
                    <h2 class="mec-wz__title"><?php esc_html_e('Pick a style', 'modern-events-calendar-lite'); ?></h2>
                    <p class="mec-wz__lead"><?php esc_html_e('Every skin comes in a few looks. Colours follow your Styling settings.', 'modern-events-calendar-lite'); ?></p>

                    <?php foreach ($styles as $skin => $list): ?>
                    <div class="mec-wz-cards mec-wz-cards--wide is-hidden" data-wz-styles="<?php echo esc_attr($skin); ?>" role="radiogroup">
                        <?php foreach ($list as $style): if ($style[3] && !$fluent) continue; ?>
                        <label class="mec-wz-card">
                            <input type="radio" name="shortcode[style]" value="<?php echo esc_attr($style[0]); ?>" disabled>
                            <span class="mec-wz-card__media mec-wz-card__media--shot"><img src="<?php echo esc_url($shot . $style[2]); ?>" alt="" loading="lazy"></span>
                            <span class="mec-wz-card__label"><span data-wz-label><?php echo esc_html($style[1]); ?></span><span class="mec-wz-card__tick"><?php echo mec_wz_icon('check'); ?></span></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>

                    <?php if (count($designs)): ?>
                    <div class="is-hidden" data-wz-styles="custom">
                        <div class="mec-wz-field">
                            <label class="mec-wz-label" for="mec_wz_custom_style"><?php esc_html_e('Design', 'modern-events-calendar-lite'); ?></label>
                            <select class="mec-wz-select" id="mec_wz_custom_style" name="shortcode[custom_style]" disabled>
                                <?php foreach ($designs as $design): ?>
                                <option value="<?php echo esc_attr($design->ID); ?>"><?php echo esc_html($design->post_title); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="mec-wz-help"><?php esc_html_e('Designs are built with the Shortcode Designer add-on.', 'modern-events-calendar-lite'); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </section>

                <?php /* ---------- 4. Options ---------- */ ?>
                <section class="mec-wz__step" data-wz-step="options">
                    <h2 class="mec-wz__title"><?php esc_html_e('A few options', 'modern-events-calendar-lite'); ?></h2>
                    <p class="mec-wz__lead"><?php esc_html_e('Sensible defaults are already set. Filters, sorting and more are in the full editor.', 'modern-events-calendar-lite'); ?></p>

                    <div class="mec-wz-field is-hidden" data-wz-opt="event" data-wz-field="event">
                        <label class="mec-wz-label" for="mec_wz_shortcode_event"><?php esc_html_e('Event to show', 'modern-events-calendar-lite'); ?></label>
                        <select class="mec-wz-select" id="mec_wz_shortcode_event" name="shortcode[event]" disabled>
                            <?php foreach ((array) $events as $event): if (!isset($event->ID)) continue; ?>
                            <option value="<?php echo esc_attr($event->ID); ?>"><?php echo esc_html($event->post_title); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!count((array) $events)): ?>
                        <p class="mec-wz-help"><?php esc_html_e('You have no published events yet. Create one first.', 'modern-events-calendar-lite'); ?></p>
                        <?php endif; ?>
                        <p class="mec-wz-error" role="alert"></p>
                    </div>

                    <div class="mec-wz-field" data-wz-opt="sed">
                        <span class="mec-wz-label"><?php esc_html_e('When someone clicks an event', 'modern-events-calendar-lite'); ?></span>
                        <div class="mec-wz-cards mec-wz-cards--wide" role="radiogroup">
                            <label class="mec-wz-card mec-wz-card--row">
                                <input type="radio" name="shortcode[sed]" value="0" checked>
                                <span class="mec-wz-card__icon"><?php echo mec_wz_icon('arrow-right'); ?></span>
                                <span><b data-wz-label><?php esc_html_e('Same tab', 'modern-events-calendar-lite'); ?></b><small><?php esc_html_e('Open the event page', 'modern-events-calendar-lite'); ?></small></span>
                                <span class="mec-wz-card__tick"><?php echo mec_wz_icon('check'); ?></span>
                            </label>
                            <label class="mec-wz-card mec-wz-card--row">
                                <input type="radio" name="shortcode[sed]" value="new">
                                <span class="mec-wz-card__icon"><?php echo mec_wz_icon('external'); ?></span>
                                <span><b data-wz-label><?php esc_html_e('New tab', 'modern-events-calendar-lite'); ?></b><small><?php esc_html_e('Keep the calendar open', 'modern-events-calendar-lite'); ?></small></span>
                                <span class="mec-wz-card__tick"><?php echo mec_wz_icon('check'); ?></span>
                            </label>
                            <label class="mec-wz-card mec-wz-card--row">
                                <input type="radio" name="shortcode[sed]" value="m1">
                                <span class="mec-wz-card__icon"><?php echo mec_wz_icon('layout'); ?></span>
                                <span><b data-wz-label><?php esc_html_e('Popup', 'modern-events-calendar-lite'); ?></b><small><?php esc_html_e('Show it in a modal', 'modern-events-calendar-lite'); ?></small></span>
                                <span class="mec-wz-card__tick"><?php echo mec_wz_icon('check'); ?></span>
                            </label>
                        </div>
                    </div>

                    <div class="mec-wz-field" data-wz-opt="filters">
                        <span class="mec-wz-label"><?php esc_html_e('Which events', 'modern-events-calendar-lite'); ?></span>

                        <input type="hidden" name="shortcode[show_past_events]" value="0">
                        <label class="mec-wz-checkrow">
                            <input type="checkbox" class="mec-wz-check" name="shortcode[show_past_events]" value="1" checked>
                            <span><b data-wz-label><?php esc_html_e('Include past events', 'modern-events-calendar-lite'); ?></b><small><?php esc_html_e('Show events that have ended as well as upcoming ones.', 'modern-events-calendar-lite'); ?></small></span>
                        </label>

                        <div data-wz-opt="only-past">
                            <input type="hidden" name="shortcode[show_only_past_events]" value="0">
                            <label class="mec-wz-checkrow">
                                <input type="checkbox" class="mec-wz-check" name="shortcode[show_only_past_events]" value="1">
                                <span><b data-wz-label><?php esc_html_e('Only past events', 'modern-events-calendar-lite'); ?></b><small><?php esc_html_e('An archive of events that have ended.', 'modern-events-calendar-lite'); ?></small></span>
                            </label>
                        </div>

                        <div data-wz-opt="ongoing" class="is-hidden">
                            <input type="hidden" name="shortcode[show_only_ongoing_events]" value="0">
                            <label class="mec-wz-checkrow">
                                <input type="checkbox" class="mec-wz-check" name="shortcode[show_only_ongoing_events]" value="1">
                                <span><b data-wz-label><?php esc_html_e('Only ongoing events', 'modern-events-calendar-lite'); ?></b><small><?php esc_html_e('Events happening right now (List and Grid only).', 'modern-events-calendar-lite'); ?></small></span>
                            </label>
                        </div>
                    </div>
                </section>

                <?php /* ---------- 5. Review ---------- */ ?>
                <section class="mec-wz__step" data-wz-step="review">
                    <h2 class="mec-wz__title"><?php esc_html_e('Ready to create it?', 'modern-events-calendar-lite'); ?></h2>
                    <p class="mec-wz__lead"><?php esc_html_e('You get a shortcode to paste into any page or post.', 'modern-events-calendar-lite'); ?></p>

                    <ul class="mec-wz-review">
                        <?php
                        $rows = [
                            ['name', 'pen', __('Name', 'modern-events-calendar-lite'), 'name', false],
                            ['skin', 'layout', __('Skin', 'modern-events-calendar-lite'), 'skin', false],
                            ['style', 'palette', __('Style', 'modern-events-calendar-lite'), 'style', true],
                            ['options', 'sliders', __('Options', 'modern-events-calendar-lite'), 'options', false],
                        ];
                        foreach ($rows as $row):
                        ?>
                        <li>
                            <span class="mec-wz-review__ico"><?php echo mec_wz_icon($row[1]); ?></span>
                            <span class="mec-wz-review__key"><?php echo esc_html($row[2]); ?></span>
                            <span class="mec-wz-review__val" data-wz-review="<?php echo esc_attr($row[0]); ?>" <?php echo $row[4] ? 'data-wz-optional' : ''; ?>></span>
                            <button type="button" class="mec-wz-review__edit" data-wz-goto="<?php echo esc_attr($row[3]); ?>"><?php esc_html_e('Edit', 'modern-events-calendar-lite'); ?></button>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </section>

                <?php /* ---------- Done ---------- */ ?>
                <section class="mec-wz__step mec-wz__step--done" data-wz-step="done" aria-live="polite">
                    <span class="mec-wz-done__icon"><?php echo mec_wz_icon('check'); ?></span>
                    <h2 class="mec-wz__title"><?php esc_html_e('Your shortcode is ready', 'modern-events-calendar-lite'); ?></h2>
                    <p class="mec-wz__lead"><?php esc_html_e('Paste it into any page, post or widget to show the calendar.', 'modern-events-calendar-lite'); ?></p>
                    <div class="mec-wz-code">
                        <code data-wz-code></code>
                        <button type="button" class="mec-wz-btn mec-wz-btn--primary" data-wz-copy><?php echo mec_wz_icon('copy'); ?><span data-wz-copy-label><?php esc_html_e('Copy', 'modern-events-calendar-lite'); ?></span></button>
                    </div>
                    <div class="mec-wz-done__actions">
                        <a class="mec-wz-btn" href="#" data-wz-edit><?php echo mec_wz_icon('sliders'); ?><?php esc_html_e('More options', 'modern-events-calendar-lite'); ?></a>
                        <button type="button" class="mec-wz-btn mec-wz-btn--ghost" data-wz-again><?php echo mec_wz_icon('plus'); ?><?php esc_html_e('Create another', 'modern-events-calendar-lite'); ?></button>
                    </div>
                </section>
            </div>

            <div class="mec-wz__alert" role="alert"></div>

            <footer class="mec-wz__foot">
                <span class="mec-wz__progress" aria-hidden="true"><i></i></span>
                <button type="button" class="mec-wz-btn mec-wz-btn--ghost" data-wz-back><?php echo mec_wz_icon('arrow-left'); ?><?php esc_html_e('Back', 'modern-events-calendar-lite'); ?></button>
                <span class="mec-wz__spacer"></span>
                <button type="button" class="mec-wz-btn mec-wz-btn--primary" data-wz-next><span data-wz-next-label><?php esc_html_e('Continue', 'modern-events-calendar-lite'); ?></span><?php echo mec_wz_icon('arrow-right'); ?></button>
            </footer>
        </div>
    </div>
</div>
