<?php
/** no direct access **/
defined('MECEXEC') or die();

/**
 * Add Event wizard.
 *
 * Rendered on the Setup Wizard page and, when "Add events in a popup" is on
 * (settings: event_as_popup), on the events list where it takes over the
 * "Add New" button. Saves through the existing wp_ajax_mec_popup_event
 * endpoint (MEC_feature_popup::event_save) with the same field names.
 *
 * @var MEC_feature_popup|MEC_feature_mec $this
 */

include_once __DIR__ . '/wizard-kit.php';

$settings = $this->main->get_settings();
$wizard_page = isset($_REQUEST['page']) ? sanitize_text_field($_REQUEST['page']) : '';
$on_wizard_page = ($wizard_page === 'MEC-wizard');

// On the events list the wizard only replaces "Add New" when the setting allows it.
if (!$on_wizard_page && isset($settings['event_as_popup']) && $settings['event_as_popup'] != '1') return;

mec_wz_enqueue($this->main);
wp_enqueue_media();

$is_pro = $this->getPRO();
$organizers_enabled = (!isset($settings['organizers_status']) || $settings['organizers_status']);
$time_format = (isset($settings['time_format']) && $settings['time_format'] == 24) ? 24 : 12;

$locations = get_terms(['taxonomy' => 'mec_location', 'hide_empty' => false, 'orderby' => 'name']);
$locations = is_array($locations) ? $locations : [];
$organizers = $organizers_enabled ? get_terms(['taxonomy' => 'mec_organizer', 'hide_empty' => false, 'orderby' => 'name']) : [];
$organizers = is_array($organizers) ? $organizers : [];
$categories = get_terms(['taxonomy' => 'mec_category', 'hide_empty' => false, 'orderby' => 'name']);
$categories = is_array($categories) ? $categories : [];
$colors = (array) $this->main->get_available_colors();

$tomorrow = date('Y-m-d', strtotime('tomorrow', current_time('timestamp')));
$post_type = $this->main->get_main_post_type();

$config = [
    'action' => 'mec_popup_event',
    'nonce' => wp_create_nonce('mec_event_popup'),
    'ajaxurl' => admin_url('admin-ajax.php'),
    'timeFormat' => $time_format,
    'editUrl' => admin_url('post.php?action=edit&post='),
    'reloadOnClose' => !$on_wizard_page,
    'triggers' => $on_wizard_page ? ['.mec-wizard-open-popup.add-event'] : ['.wrap .page-title-action'],
    'checkIcon' => mec_wz_icon('check'),
    'i18n' => [
        'stepOf' => __('Step %1$s of %2$s', 'modern-events-calendar-lite'),
        'next' => __('Continue', 'modern-events-calendar-lite'),
        'create' => __('Create event', 'modern-events-calendar-lite'),
        'done' => __('Done', 'modern-events-calendar-lite'),
        'failed' => __('The event could not be created. Please try again.', 'modern-events-calendar-lite'),
        'network' => __('The request failed. Check your connection and try again.', 'modern-events-calendar-lite'),
        'nameRequired' => __('Give your event a name.', 'modern-events-calendar-lite'),
        'dateRequired' => __('Choose a start date.', 'modern-events-calendar-lite'),
        'endBeforeStart' => __('The event ends before it starts.', 'modern-events-calendar-lite'),
        'locationRequired' => __('Enter a name or an address for the new location.', 'modern-events-calendar-lite'),
        'pickLocation' => __('Choose a location.', 'modern-events-calendar-lite'),
        'organizerRequired' => __('Enter a name for the new organizer.', 'modern-events-calendar-lite'),
        'pickOrganizer' => __('Choose an organizer.', 'modern-events-calendar-lite'),
        'notSet' => __('Not set', 'modern-events-calendar-lite'),
        'allDay' => __('All day', 'modern-events-calendar-lite'),
        'newItem' => __('new', 'modern-events-calendar-lite'),
        'imageSet' => __('Selected', 'modern-events-calendar-lite'),
        'imageTitle' => __('Featured image', 'modern-events-calendar-lite'),
        'imageButton' => __('Use this image', 'modern-events-calendar-lite'),
    ],
];

$steps = [
    'details' => [__('Details', 'modern-events-calendar-lite'), __('Name, description, colour', 'modern-events-calendar-lite')],
    'when' => [__('Date & time', 'modern-events-calendar-lite'), __('When it happens', 'modern-events-calendar-lite')],
    'where' => [__('Location', 'modern-events-calendar-lite'), __('Where it happens', 'modern-events-calendar-lite')],
];
if ($organizers_enabled) $steps['who'] = [__('Organizer', 'modern-events-calendar-lite'), __('Who runs it', 'modern-events-calendar-lite')];
$steps['extras'] = [__('Categories & image', 'modern-events-calendar-lite'), __('Help people find it', 'modern-events-calendar-lite')];
$steps['review'] = [__('Review', 'modern-events-calendar-lite'), __('Check and create', 'modern-events-calendar-lite')];

$location_mode = count($locations) ? 'saved' : 'none';
$organizer_mode = count($organizers) ? 'saved' : 'none';
?>
<div class="mec-wz" id="mec_wizard_event" data-wizard="event" aria-hidden="true">
    <script type="application/json" class="mec-wz-config"><?php echo wp_json_encode($config); ?></script>
    <div class="mec-wz__backdrop" data-wz-close></div>

    <div class="mec-wz__dialog" role="dialog" aria-modal="true" aria-labelledby="mec_wz_event_title" tabindex="-1">
        <aside class="mec-wz__side">
            <div class="mec-wz__brand">
                <span class="mec-wz__mark"><?php echo mec_wz_icon('calendar-plus'); ?></span>
                <div>
                    <strong id="mec_wz_event_title"><?php esc_html_e('New event', 'modern-events-calendar-lite'); ?></strong>
                    <small><?php esc_html_e('Modern Events Calendar', 'modern-events-calendar-lite'); ?></small>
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
                <a href="<?php echo esc_url(admin_url('post-new.php?post_type=' . $post_type)); ?>"><?php echo mec_wz_icon('external'); ?><?php esc_html_e('Open the full editor', 'modern-events-calendar-lite'); ?></a>
                <p class="mec-wz__hint"><?php printf(esc_html__('Press %s to continue', 'modern-events-calendar-lite'), '<span class="mec-wz__kbd">Enter</span>'); ?></p>
            </div>
        </aside>

        <div class="mec-wz__main">
            <header class="mec-wz__head">
                <span class="mec-wz__eyebrow" data-wz-counter></span>
                <button type="button" class="mec-wz__close" data-wz-close aria-label="<?php esc_attr_e('Close', 'modern-events-calendar-lite'); ?>"><?php echo mec_wz_icon('x'); ?></button>
            </header>

            <div class="mec-wz__body">
                <?php /* ---------- 1. Details ---------- */ ?>
                <section class="mec-wz__step" data-wz-step="details">
                    <h2 class="mec-wz__title"><?php esc_html_e('What is the event called?', 'modern-events-calendar-lite'); ?></h2>
                    <p class="mec-wz__lead"><?php esc_html_e('A clear name and a short description help people decide to come. You can add everything else later.', 'modern-events-calendar-lite'); ?></p>

                    <div class="mec-wz-field" data-wz-field="name">
                        <label class="mec-wz-label" for="mec_wz_event_name"><?php esc_html_e('Event name', 'modern-events-calendar-lite'); ?><span class="mec-wz-req" aria-hidden="true">*</span></label>
                        <input type="text" class="mec-wz-input mec-wz-input--lg" id="mec_wz_event_name" name="mec[title]" placeholder="<?php esc_attr_e('e.g. Spring Design Meetup', 'modern-events-calendar-lite'); ?>" autocomplete="off" required>
                        <p class="mec-wz-error" role="alert"></p>
                    </div>

                    <div class="mec-wz-field">
                        <label class="mec-wz-label" for="mec_wz_event_content"><?php esc_html_e('Description', 'modern-events-calendar-lite'); ?><span class="mec-wz-opt"><?php esc_html_e('optional', 'modern-events-calendar-lite'); ?></span></label>
                        <textarea class="mec-wz-textarea" id="mec_wz_event_content" name="mec[content]" rows="5" placeholder="<?php esc_attr_e('What will happen, who is it for, what to bring…', 'modern-events-calendar-lite'); ?>"></textarea>
                    </div>

                    <div class="mec-wz-field">
                        <span class="mec-wz-label"><?php esc_html_e('Colour', 'modern-events-calendar-lite'); ?><span class="mec-wz-opt"><?php esc_html_e('shown on calendars', 'modern-events-calendar-lite'); ?></span></span>
                        <div class="mec-wz-swatches" role="radiogroup" aria-label="<?php esc_attr_e('Colour', 'modern-events-calendar-lite'); ?>">
                            <label class="mec-wz-swatch mec-wz-swatch--none" title="<?php esc_attr_e('No colour', 'modern-events-calendar-lite'); ?>">
                                <input type="radio" name="mec[color]" value="" checked><span></span>
                            </label>
                            <?php foreach ($colors as $color): $color = ltrim((string) $color, '#'); if (!$color) continue; ?>
                            <label class="mec-wz-swatch" title="#<?php echo esc_attr($color); ?>">
                                <input type="radio" name="mec[color]" value="<?php echo esc_attr($color); ?>"><span style="background:#<?php echo esc_attr($color); ?>"></span>
                            </label>
                            <?php endforeach; ?>
                            <label class="mec-wz-swatch mec-wz-swatch--custom" title="<?php esc_attr_e('Custom colour', 'modern-events-calendar-lite'); ?>">
                                <input type="radio" name="mec[color]" value="" id="mec_wz_color_custom_radio"><span data-wz-custom-dot></span>
                                <input type="color" id="mec_wz_color_custom" value="#00BEEB" aria-label="<?php esc_attr_e('Custom colour', 'modern-events-calendar-lite'); ?>">
                            </label>
                        </div>
                    </div>
                </section>

                <?php /* ---------- 2. Date & time ---------- */ ?>
                <section class="mec-wz__step" data-wz-step="when">
                    <h2 class="mec-wz__title"><?php esc_html_e('When does it happen?', 'modern-events-calendar-lite'); ?></h2>
                    <p class="mec-wz__lead"><?php esc_html_e('Set when the event starts and ends. Repeats, timezones and more are in the full editor.', 'modern-events-calendar-lite'); ?></p>

                    <div class="mec-wz-grid mec-wz-grid--date">
                        <div class="mec-wz-field" data-wz-field="start">
                            <label class="mec-wz-label" for="mec_wz_start_date"><?php esc_html_e('Starts', 'modern-events-calendar-lite'); ?></label>
                            <input type="date" class="mec-wz-input" id="mec_wz_start_date" name="mec[date][start][date]" value="<?php echo esc_attr($tomorrow); ?>" required>
                            <p class="mec-wz-error" role="alert"></p>
                        </div>
                        <div class="mec-wz-field" data-wz-time>
                            <label class="mec-wz-label" for="mec_wz_start_time"><?php esc_html_e('Start time', 'modern-events-calendar-lite'); ?></label>
                            <input type="time" class="mec-wz-input" id="mec_wz_start_time" value="08:00" step="300">
                        </div>
                    </div>

                    <div class="mec-wz-grid mec-wz-grid--date">
                        <div class="mec-wz-field" data-wz-field="end">
                            <label class="mec-wz-label" for="mec_wz_end_date"><?php esc_html_e('Ends', 'modern-events-calendar-lite'); ?></label>
                            <input type="date" class="mec-wz-input" id="mec_wz_end_date" name="mec[date][end][date]" value="<?php echo esc_attr($tomorrow); ?>">
                            <p class="mec-wz-error" role="alert"></p>
                        </div>
                        <div class="mec-wz-field" data-wz-time>
                            <label class="mec-wz-label" for="mec_wz_end_time"><?php esc_html_e('End time', 'modern-events-calendar-lite'); ?></label>
                            <input type="time" class="mec-wz-input" id="mec_wz_end_time" value="18:00" step="300">
                        </div>
                    </div>

                    <div class="mec-wz-field" style="margin-top:20px">
                        <label class="mec-wz-checkrow">
                            <input type="checkbox" class="mec-wz-check" id="mec_wz_allday" name="mec[date][allday]" value="1">
                            <span><b><?php esc_html_e('All-day event', 'modern-events-calendar-lite'); ?></b><small><?php esc_html_e('No start or end time is shown.', 'modern-events-calendar-lite'); ?></small></span>
                        </label>
                    </div>

                    <?php foreach (['start', 'end'] as $which): ?>
                    <input type="hidden" id="mec_wz_<?php echo esc_attr($which); ?>_hour" name="mec[date][<?php echo esc_attr($which); ?>][hour]" value="">
                    <input type="hidden" id="mec_wz_<?php echo esc_attr($which); ?>_minutes" name="mec[date][<?php echo esc_attr($which); ?>][minutes]" value="">
                    <input type="hidden" id="mec_wz_<?php echo esc_attr($which); ?>_ampm" name="mec[date][<?php echo esc_attr($which); ?>][ampm]" value="">
                    <?php endforeach; ?>
                </section>

                <?php /* ---------- 3. Location ---------- */ ?>
                <section class="mec-wz__step" data-wz-step="where">
                    <h2 class="mec-wz__title"><?php esc_html_e('Where is it?', 'modern-events-calendar-lite'); ?></h2>
                    <p class="mec-wz__lead"><?php esc_html_e('Pick one of your saved locations or add a new one. Online events can skip this.', 'modern-events-calendar-lite'); ?></p>

                    <div class="mec-wz-seg" data-wz-seg="location" role="radiogroup" aria-label="<?php esc_attr_e('Location', 'modern-events-calendar-lite'); ?>">
                        <label><input type="radio" name="mec_wz_location_mode" value="saved" <?php checked($location_mode, 'saved'); ?> <?php disabled(!count($locations)); ?>><span><?php echo mec_wz_icon('pin'); ?><?php esc_html_e('Saved location', 'modern-events-calendar-lite'); ?></span></label>
                        <label><input type="radio" name="mec_wz_location_mode" value="new"><span><?php echo mec_wz_icon('plus'); ?><?php esc_html_e('New location', 'modern-events-calendar-lite'); ?></span></label>
                        <label><input type="radio" name="mec_wz_location_mode" value="none" <?php checked($location_mode, 'none'); ?>><span><?php esc_html_e('No location', 'modern-events-calendar-lite'); ?></span></label>
                    </div>

                    <div class="mec-wz-pane" data-wz-pane-of="location" data-wz-pane="saved">
                        <div class="mec-wz-field" data-wz-field="location_saved">
                            <label class="mec-wz-label" for="mec_wz_location_id"><?php esc_html_e('Location', 'modern-events-calendar-lite'); ?></label>
                            <select class="mec-wz-select" id="mec_wz_location_id">
                                <?php foreach ($locations as $location): ?>
                                <option value="<?php echo esc_attr($location->term_id); ?>"><?php echo esc_html($location->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="mec-wz-error" role="alert"></p>
                        </div>
                    </div>

                    <div class="mec-wz-pane" data-wz-pane-of="location" data-wz-pane="new">
                        <div class="mec-wz-panel">
                            <div class="mec-wz-field" data-wz-field="location_name">
                                <label class="mec-wz-label" for="mec_wz_location_name"><?php esc_html_e('Location name', 'modern-events-calendar-lite'); ?></label>
                                <input type="text" class="mec-wz-input" id="mec_wz_location_name" name="mec[location][name]" placeholder="<?php esc_attr_e('e.g. City Hall', 'modern-events-calendar-lite'); ?>" autocomplete="off">
                                <p class="mec-wz-error" role="alert"></p>
                            </div>
                            <div class="mec-wz-field">
                                <label class="mec-wz-label" for="mec_wz_location_address"><?php esc_html_e('Address', 'modern-events-calendar-lite'); ?></label>
                                <input type="text" class="mec-wz-input" id="mec_wz_location_address" name="mec[location][address]" placeholder="<?php esc_attr_e('e.g. City Hall, Manhattan, New York', 'modern-events-calendar-lite'); ?>" autocomplete="off">
                                <p class="mec-wz-help"><?php esc_html_e('MEC finds the map position from the address.', 'modern-events-calendar-lite'); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="mec-wz-pane" data-wz-pane-of="location" data-wz-pane="none">
                        <div class="mec-wz-empty"><?php echo mec_wz_icon('pin'); ?><span><?php esc_html_e('No location will be shown for this event.', 'modern-events-calendar-lite'); ?></span></div>
                    </div>

                    <?php if ($is_pro): ?>
                    <div class="mec-wz-field" style="margin-top:18px">
                        <input type="hidden" name="mec[dont_show_map]" value="0">
                        <label class="mec-wz-inline-check"><input type="checkbox" class="mec-wz-check" name="mec[dont_show_map]" value="1"><?php esc_html_e('Hide the map on the event page', 'modern-events-calendar-lite'); ?></label>
                    </div>
                    <?php endif; ?>

                    <input type="hidden" id="mec_wz_location_id_field" name="mec[location_id]" value="1">
                </section>

                <?php /* ---------- 4. Organizer ---------- */ ?>
                <?php if ($organizers_enabled): ?>
                <section class="mec-wz__step" data-wz-step="who">
                    <h2 class="mec-wz__title"><?php esc_html_e('Who organizes it?', 'modern-events-calendar-lite'); ?></h2>
                    <p class="mec-wz__lead"><?php esc_html_e('Visitors see the organizer and how to contact them.', 'modern-events-calendar-lite'); ?></p>

                    <div class="mec-wz-seg" data-wz-seg="organizer" role="radiogroup" aria-label="<?php esc_attr_e('Organizer', 'modern-events-calendar-lite'); ?>">
                        <label><input type="radio" name="mec_wz_organizer_mode" value="saved" <?php checked($organizer_mode, 'saved'); ?> <?php disabled(!count($organizers)); ?>><span><?php echo mec_wz_icon('user'); ?><?php esc_html_e('Saved organizer', 'modern-events-calendar-lite'); ?></span></label>
                        <label><input type="radio" name="mec_wz_organizer_mode" value="new"><span><?php echo mec_wz_icon('plus'); ?><?php esc_html_e('New organizer', 'modern-events-calendar-lite'); ?></span></label>
                        <label><input type="radio" name="mec_wz_organizer_mode" value="none" <?php checked($organizer_mode, 'none'); ?>><span><?php esc_html_e('No organizer', 'modern-events-calendar-lite'); ?></span></label>
                    </div>

                    <div class="mec-wz-pane" data-wz-pane-of="organizer" data-wz-pane="saved">
                        <div class="mec-wz-field" data-wz-field="organizer_saved">
                            <label class="mec-wz-label" for="mec_wz_organizer_id"><?php esc_html_e('Organizer', 'modern-events-calendar-lite'); ?></label>
                            <select class="mec-wz-select" id="mec_wz_organizer_id">
                                <?php foreach ($organizers as $organizer): ?>
                                <option value="<?php echo esc_attr($organizer->term_id); ?>"><?php echo esc_html($organizer->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="mec-wz-error" role="alert"></p>
                        </div>
                    </div>

                    <div class="mec-wz-pane" data-wz-pane-of="organizer" data-wz-pane="new">
                        <div class="mec-wz-panel">
                            <div class="mec-wz-field" data-wz-field="organizer_name">
                                <label class="mec-wz-label" for="mec_wz_organizer_name"><?php esc_html_e('Name', 'modern-events-calendar-lite'); ?></label>
                                <input type="text" class="mec-wz-input" id="mec_wz_organizer_name" name="mec[organizer][name]" placeholder="<?php esc_attr_e('e.g. John Smith', 'modern-events-calendar-lite'); ?>" autocomplete="off">
                                <p class="mec-wz-error" role="alert"></p>
                            </div>
                            <div class="mec-wz-grid">
                                <div class="mec-wz-field">
                                    <label class="mec-wz-label" for="mec_wz_organizer_email"><?php esc_html_e('Email', 'modern-events-calendar-lite'); ?><span class="mec-wz-opt"><?php esc_html_e('optional', 'modern-events-calendar-lite'); ?></span></label>
                                    <input type="email" class="mec-wz-input" id="mec_wz_organizer_email" name="mec[organizer][email]" placeholder="name@example.com" autocomplete="off">
                                </div>
                                <div class="mec-wz-field">
                                    <label class="mec-wz-label" for="mec_wz_organizer_tel"><?php esc_html_e('Phone', 'modern-events-calendar-lite'); ?><span class="mec-wz-opt"><?php esc_html_e('optional', 'modern-events-calendar-lite'); ?></span></label>
                                    <input type="text" class="mec-wz-input" id="mec_wz_organizer_tel" name="mec[organizer][tel]" placeholder="+1 234 5678" autocomplete="off">
                                </div>
                            </div>
                            <div class="mec-wz-field" style="margin-top:20px">
                                <label class="mec-wz-label" for="mec_wz_organizer_url"><?php esc_html_e('Website', 'modern-events-calendar-lite'); ?><span class="mec-wz-opt"><?php esc_html_e('optional', 'modern-events-calendar-lite'); ?></span></label>
                                <input type="url" class="mec-wz-input" id="mec_wz_organizer_url" name="mec[organizer][url]" placeholder="https://" autocomplete="off">
                            </div>
                        </div>
                    </div>

                    <div class="mec-wz-pane" data-wz-pane-of="organizer" data-wz-pane="none">
                        <div class="mec-wz-empty"><?php echo mec_wz_icon('user'); ?><span><?php esc_html_e('No organizer will be shown for this event.', 'modern-events-calendar-lite'); ?></span></div>
                    </div>

                    <input type="hidden" id="mec_wz_organizer_id_field" name="mec[organizer_id]" value="1">
                </section>
                <?php endif; ?>

                <?php /* ---------- 5. Categories & image ---------- */ ?>
                <section class="mec-wz__step" data-wz-step="extras">
                    <h2 class="mec-wz__title"><?php esc_html_e('Help people find it', 'modern-events-calendar-lite'); ?></h2>
                    <p class="mec-wz__lead"><?php esc_html_e('Categories power the calendar filters, and a good image makes the event stand out. Both are optional.', 'modern-events-calendar-lite'); ?></p>

                    <div class="mec-wz-field">
                        <span class="mec-wz-label"><?php esc_html_e('Categories', 'modern-events-calendar-lite'); ?></span>
                        <div class="mec-wz-chips" data-wz-chips>
                            <?php foreach ($categories as $category): ?>
                            <label class="mec-wz-chip"><input type="checkbox" name="tax_input[mec_category][]" value="<?php echo esc_attr($category->term_id); ?>"><span><?php echo mec_wz_icon('check'); ?><?php echo esc_html($category->name); ?></span></label>
                            <?php endforeach; ?>
                        </div>
                        <?php if (!count($categories)): ?>
                        <p class="mec-wz-help" data-wz-chips-empty><?php esc_html_e('No categories yet. Add your first one below.', 'modern-events-calendar-lite'); ?></p>
                        <?php endif; ?>
                        <div class="mec-wz-addrow">
                            <input type="text" class="mec-wz-input" id="mec_wz_new_category" placeholder="<?php esc_attr_e('New category', 'modern-events-calendar-lite'); ?>" autocomplete="off" data-wz-noenter>
                            <button type="button" class="mec-wz-btn" data-wz-add-category><?php echo mec_wz_icon('plus'); ?><?php esc_html_e('Add', 'modern-events-calendar-lite'); ?></button>
                        </div>
                    </div>

                    <div class="mec-wz-field">
                        <span class="mec-wz-label"><?php esc_html_e('Featured image', 'modern-events-calendar-lite'); ?></span>
                        <div class="mec-wz-image">
                            <div class="mec-wz-image__preview" data-wz-image-preview><?php echo mec_wz_icon('image'); ?></div>
                            <div>
                                <div class="mec-wz-image__actions">
                                    <button type="button" class="mec-wz-btn" data-wz-image-pick><?php echo mec_wz_icon('image'); ?><?php esc_html_e('Choose image', 'modern-events-calendar-lite'); ?></button>
                                    <button type="button" class="mec-wz-btn mec-wz-btn--ghost is-hidden" data-wz-image-remove><?php echo mec_wz_icon('trash'); ?><?php esc_html_e('Remove', 'modern-events-calendar-lite'); ?></button>
                                </div>
                                <p class="mec-wz-help"><?php esc_html_e('A wide image (around 1200 × 630) works best.', 'modern-events-calendar-lite'); ?></p>
                            </div>
                        </div>
                        <input type="hidden" id="mec_wz_featured_image" name="mec[featured_image]" value="">
                    </div>
                </section>

                <?php /* ---------- 6. Review ---------- */ ?>
                <section class="mec-wz__step" data-wz-step="review">
                    <h2 class="mec-wz__title"><?php esc_html_e('Ready to create it?', 'modern-events-calendar-lite'); ?></h2>
                    <p class="mec-wz__lead"><?php esc_html_e('Check the details. You can change anything now, or later in the full editor.', 'modern-events-calendar-lite'); ?></p>

                    <ul class="mec-wz-review">
                        <?php
                        $rows = [
                            ['name', 'pen', __('Name', 'modern-events-calendar-lite'), 'details'],
                            ['when', 'clock', __('Date & time', 'modern-events-calendar-lite'), 'when'],
                            ['where', 'pin', __('Location', 'modern-events-calendar-lite'), 'where'],
                        ];
                        if ($organizers_enabled) $rows[] = ['who', 'user', __('Organizer', 'modern-events-calendar-lite'), 'who'];
                        $rows[] = ['categories', 'tag', __('Categories', 'modern-events-calendar-lite'), 'extras'];
                        $rows[] = ['image', 'image', __('Image', 'modern-events-calendar-lite'), 'extras'];
                        foreach ($rows as $row):
                        ?>
                        <li>
                            <span class="mec-wz-review__ico"><?php echo mec_wz_icon($row[1]); ?></span>
                            <span class="mec-wz-review__key"><?php echo esc_html($row[2]); ?></span>
                            <span class="mec-wz-review__val" data-wz-review="<?php echo esc_attr($row[0]); ?>"></span>
                            <button type="button" class="mec-wz-review__edit" data-wz-goto="<?php echo esc_attr($row[3]); ?>"><?php esc_html_e('Edit', 'modern-events-calendar-lite'); ?></button>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="mec-wz-help"><?php echo esc_html(current_user_can('publish_posts') ? __('The event is published right away.', 'modern-events-calendar-lite') : __('The event is saved for review before it is published.', 'modern-events-calendar-lite')); ?></p>
                </section>

                <?php /* ---------- Done ---------- */ ?>
                <section class="mec-wz__step mec-wz__step--done" data-wz-step="done" aria-live="polite">
                    <span class="mec-wz-done__icon"><?php echo mec_wz_icon('check'); ?></span>
                    <h2 class="mec-wz__title"><?php esc_html_e('Your event is ready', 'modern-events-calendar-lite'); ?></h2>
                    <p class="mec-wz__lead"><strong data-wz-done-name></strong> <?php esc_html_e('has been created. Add tickets, repeats and more in the full editor.', 'modern-events-calendar-lite'); ?></p>
                    <div class="mec-wz-done__actions">
                        <a class="mec-wz-btn mec-wz-btn--primary" href="#" data-wz-edit><?php echo mec_wz_icon('pen'); ?><?php esc_html_e('Open in editor', 'modern-events-calendar-lite'); ?></a>
                        <a class="mec-wz-btn" href="#" target="_blank" rel="noopener" data-wz-view><?php echo mec_wz_icon('eye'); ?><?php esc_html_e('View event', 'modern-events-calendar-lite'); ?></a>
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
