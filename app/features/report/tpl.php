<?php
/** no direct access **/
defined('MECEXEC') or die();

/** @var MEC_feature_report $this */

$tab = $_GET['tab'] ?? 'selective';
$current_event_id = isset($_GET['event_id']) ? (int) $_GET['event_id'] : 0;
if($current_event_id) $current_event_id = (int) $this->main->get_original_event($current_event_id);

$events = $this->main->get_events(-1, ['pending', 'draft', 'future', 'publish']);
$date_format = get_option('date_format');

// License status for the unified page header (render only, same as settings).
$mec_license_token = ($this->isProBuild() and class_exists('MEC_license')) ? MEC_license::instance()->licensed() : false;
$mec_partner = ($this->isProBuild() and class_exists('MEC_license')) ? MEC_license::instance()->partner_licence() : null;
$mec_license_active = ($mec_license_token or is_array($mec_partner));

$mec_report_tabs = [
    'selective' => ['label' => esc_html__('Selective Email', 'modern-events-calendar-lite'), 'icon' => 'mec-sl-envelope'],
    'mass' => ['label' => esc_html__('Mass Email', 'modern-events-calendar-lite'), 'icon' => 'mec-sl-paper-plane'],
    'export_purge' => ['label' => esc_html__('Export & Purge', 'modern-events-calendar-lite'), 'icon' => 'mec-sl-drawer'],
];
?>
<div class="wrap" id="mec-wrap">
    <div class="mec-page-head">
        <span class="mec-page-eyebrow"><?php esc_html_e('Modern Events Calendar', 'modern-events-calendar-lite'); ?></span>
        <h1><span class="mec-page-mark" aria-hidden="true"><i class="mec-sl-chart"></i></span><?php esc_html_e('Booking Report', 'modern-events-calendar-lite'); ?></h1>
        <p class="mec-page-lead"><?php esc_html_e('Track bookings and attendees, email them selectively or in bulk, and export or purge historical bookings.', 'modern-events-calendar-lite'); ?></p>
        <div class="mec-settings-meta">
            <span class="mec-tag">MEC <?php echo esc_html(MEC_VERSION); ?></span>
            <?php if($this->isProBuild()): ?>
                <?php if($mec_license_active): ?>
                    <span class="mec-tag ok"><span class="d"></span><?php esc_html_e('License active', 'modern-events-calendar-lite'); ?></span>
                <?php else: ?>
                    <span class="mec-tag warn"><span class="d"></span><?php esc_html_e('License not activated', 'modern-events-calendar-lite'); ?></span>
                <?php endif; ?>
            <?php else: ?>
                <span class="mec-tag"><?php esc_html_e('Lite (free)', 'modern-events-calendar-lite'); ?></span>
            <?php endif; ?>
        </div>
    </div>
    <hr class="wp-header-end" />
    <nav class="mec-tabbar" aria-label="<?php esc_attr_e('Booking report tools', 'modern-events-calendar-lite'); ?>">
        <?php foreach($mec_report_tabs as $slug => $report_tab): ?>
            <a href="<?php echo esc_url($this->main->add_qs_var('tab', $slug)); ?>" class="mec-tabbar__tab<?php echo $tab === $slug ? ' mec-tabbar__tab--active' : ''; ?>"<?php echo $tab === $slug ? ' aria-current="page"' : ''; ?>>
                <i class="<?php echo esc_attr($report_tab['icon']); ?>" aria-hidden="true"></i>
                <span><?php echo esc_html($report_tab['label']); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="wns-be-container mec-full">
        <div class="wns-be-main">
            <div id="wns-be-content">
                <div class="wns-be-group-tab">
                    <div class="mec-container booking-report-container mec-report">
                        <?php if($tab === 'mass'): ?>
                        <h2 class="mec-form-subtitle mec-page-section"><?php esc_html_e('Mass Email', 'modern-events-calendar-lite'); ?></h2>
                        <p class="mec-report-lead"><?php esc_html_e('Invite everyone who booked one or more of your events to another event.', 'modern-events-calendar-lite'); ?></p>
                        <?php if(count($events)): ?>
                        <form method="post" id="mec_report_mass_action_form" data-error="<?php esc_attr_e('An error occurred. Please try again.', 'modern-events-calendar-lite'); ?>" data-sending="<?php esc_attr_e('Sending...', 'modern-events-calendar-lite'); ?>">
                            <div class="mec-report-card">
                                <div class="mec-report-toolbar">
                                    <div class="mec-report-summary">
                                        <strong><?php esc_html_e('Send to the attendees of', 'modern-events-calendar-lite'); ?></strong>
                                        <span class="mec-report-selected" aria-live="polite"><?php echo sprintf(esc_html__('%s selected', 'modern-events-calendar-lite'), '<span>0</span>'); ?></span>
                                    </div>
                                    <input type="search" class="mec-report-events-search" placeholder="<?php esc_attr_e('Search events', 'modern-events-calendar-lite'); ?>" aria-label="<?php esc_attr_e('Search events', 'modern-events-calendar-lite'); ?>">
                                </div>
                                <ul class="mec-checklist mec-report-events-list">
                                    <?php
                                        $listed = [];
                                        foreach($events as $event)
                                        {
                                            $id = $event->ID;
                                            if($this->main->get_original_event($id) !== $id) $id = $this->main->get_original_event($id);

                                            // Translations share the bookings of the original event
                                            if(isset($listed[$id])) continue;
                                            $listed[$id] = true;

                                            $sold_tickets = (int) $this->getBook()->get_all_sold_tickets($id);
                                            echo '<li><label class="mec-check"><input type="checkbox" name="events[]" value="'.esc_attr($id).'" class="mec-report-events"><span class="mec-report-event-title">'.esc_html($event->post_title).'</span><span class="mec-report-event-count'.($sold_tickets ? '' : ' is-empty').'">'.esc_html(sprintf(_n('%s sold ticket', '%s sold tickets', $sold_tickets, 'modern-events-calendar-lite'), number_format_i18n($sold_tickets))).'</span></label></li>';
                                        }
                                    ?>
                                </ul>
                            </div>
                            <div class="mec-report-card">
                                <div class="mec-report-field">
                                    <label for="mec_new_event"><?php esc_html_e('Event to suggest', 'modern-events-calendar-lite'); ?></label>
                                    <select name="new_event" id="mec_new_event">
                                        <option value=""><?php esc_html_e('Select event', 'modern-events-calendar-lite'); ?></option>
                                        <?php foreach($events as $event): ?>
                                            <option value="<?php echo esc_attr($event->ID); ?>"><?php echo esc_html($event->post_title); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="mec-report-help"><?php esc_html_e('Each email address receives one email, even if it booked several of the selected events.', 'modern-events-calendar-lite'); ?></p>
                                </div>
                                <div class="mec-report-footer">
                                    <?php wp_nonce_field('mec_report_mass'); ?>
                                    <input type="hidden" name="action" value="mec_report_mass">
                                    <input type="hidden" name="task" value="suggest">
                                    <button class="button button-primary" type="submit" disabled><?php esc_html_e('Send', 'modern-events-calendar-lite'); ?></button>
                                </div>
                                <div id="mec_report_mass_message" class="mec-report-mass-message" aria-live="polite"></div>
                            </div>
                        </form>
                        <?php else: ?>
                        <div class="mec-report-empty"><p><?php esc_html_e('You do not have any events yet.', 'modern-events-calendar-lite'); ?></p></div>
                        <?php endif; ?>
                        <?php elseif($tab === 'selective'): ?>
                        <?php
                            // The class names are read by the Invoice and Waiting List addons:
                            // ".w-row .w-col-sm-12" are the places where the AJAX responses go.
                        ?>
                        <h2 class="mec-form-subtitle mec-page-section"><?php esc_html_e('Selective Email', 'modern-events-calendar-lite'); ?></h2>
                        <p class="mec-report-lead"><?php esc_html_e('Choose an event and a date, select the attendees, then send them an email.', 'modern-events-calendar-lite'); ?></p>
                        <div class="mec-report-card mec-report-select-event-wrap" id="mec-report-selective">
                            <div class="mec-report-fields">
                                <div class="mec-report-field">
                                    <label for="mec-report-event-id"><?php esc_html_e('Event', 'modern-events-calendar-lite'); ?></label>
                                    <select name="mec-report-event-id" id="mec-report-event-id" class="mec-reports-selectbox mec-reports-selectbox-event">
                                        <option value="none"><?php echo esc_html__( 'Select event' , 'modern-events-calendar-lite'); ?></option>
                                        <?php
                                            foreach($events as $event)
                                            {
                                                $id = $event->ID;
                                                if($this->main->get_original_event($id) !== $id) $id = $this->main->get_original_event($id);

                                                $start_date = get_post_meta($id, 'mec_start_date', true);
                                                $start_time = $start_date ? strtotime($start_date) : 0;

                                                echo '<option value="'.esc_attr($id).'" '.(($current_event_id == $id) ? 'selected' : '').'>' . esc_html($start_time ? sprintf(__('%s (from %s)', 'modern-events-calendar-lite'), $event->post_title, date_i18n($date_format, $start_time)) : $event->post_title) . '</option>';
                                            }
                                        ?>
                                    </select>
                                </div>
                                <div class="mec-report-field mec-report-date-field">
                                    <span class="mec-report-label"><?php esc_html_e('Date', 'modern-events-calendar-lite'); ?></span>
                                    <div class="w-row"><div class="w-col-sm-12"><select class="mec-report-date-placeholder" aria-label="<?php esc_attr_e('Date', 'modern-events-calendar-lite'); ?>" disabled><option><?php esc_html_e('Select Date', 'modern-events-calendar-lite'); ?></option></select></div></div>
                                </div>
                            </div>
                        </div>
                        <div class="mec-report-empty" aria-live="polite"
                            data-event="<?php esc_attr_e('Select an event to see its attendees.', 'modern-events-calendar-lite'); ?>"
                            data-date="<?php esc_attr_e('Now select a date to see the attendees.', 'modern-events-calendar-lite'); ?>"
                            data-loading="<?php esc_attr_e('Loading...', 'modern-events-calendar-lite'); ?>"
                            data-error="<?php esc_attr_e('An error occurred. Please try again.', 'modern-events-calendar-lite'); ?>">
                            <i class="mec-sl-people" aria-hidden="true"></i>
                            <p><?php esc_html_e('Select an event to see its attendees.', 'modern-events-calendar-lite'); ?></p>
                        </div>
                        <div class="mec-report-list">
                            <div class="mec-report-sendmail-wrap"><div class="w-row"><div class="w-col-sm-12"></div></div></div>
                            <div class="mec-report-selected-event-attendees-wrap"><div class="w-row"><div class="w-col-sm-12"></div></div></div>
                            <p class="mec-report-no-match"><?php esc_html_e('No attendees match your search.', 'modern-events-calendar-lite'); ?></p>
                        </div>
                        <div class="mec-report-backtoselect-wrap"><button type="button" class="button"><?php echo esc_html__('Back to list', 'modern-events-calendar-lite'); ?></button></div>
                        <div class="mec-report-card mec-report-sendmail-form-wrap">
                            <?php $send_email_label = esc_html__('Send Email', 'modern-events-calendar-lite'); ?>
                            <div class="mec-send-email-form-wrap">
                                <div class="mec-report-compose-head">
                                    <strong><?php echo esc_html__('Bulk Email', 'modern-events-calendar-lite'); ?></strong>
                                    <span class="mec-send-email-count"><?php echo sprintf(esc_html__('Recipients: %s', 'modern-events-calendar-lite'), '<span>0</span>'); ?></span>
                                </div>
                                <div class="mec-report-field">
                                    <label for="mec-send-email-subject"><?php esc_html_e('Email Subject', 'modern-events-calendar-lite'); ?></label>
                                    <input type="text" id="mec-send-email-subject">
                                </div>
                                <div class="mec-report-field">
                                    <span class="mec-report-label"><?php esc_html_e('Message', 'modern-events-calendar-lite'); ?></span>
                                    <div id="mec-send-email-editor-wrap"></div>
                                    <p class="mec-report-help"><?php echo esc_html__('Click to add to the message:', 'modern-events-calendar-lite'); ?>
                                        <button type="button" class="mec-report-placeholder" data-placeholder="%%name%%"><code>%%name%%</code> <?php echo esc_html__('Attendee Name', 'modern-events-calendar-lite'); ?></button>
                                    </p>
                                </div>
                                <div class="mec-report-footer">
                                    <button type="button" class="button button-primary mec-send-email-button"><?php echo esc_html($send_email_label); ?></button>
                                    <label class="mec-check"><input type="checkbox" id="mec-send-admin-copy" value="1"><span><?php echo esc_html__('Send a copy to admin', 'modern-events-calendar-lite'); ?></span></label>
                                </div>
                                <div id="mec-send-email-message" class="mec-util-hidden mec-error" role="status"></div>
                                <input type="hidden" id="mec-send-email-label" value="<?php echo esc_attr($send_email_label); ?>" />
                                <input type="hidden" id="mec-send-email-label-loading" value="<?php echo esc_attr__('Sending...', 'modern-events-calendar-lite'); ?>" />
                                <input type="hidden" id="mec-send-email-success" value="<?php echo esc_attr__('Emails successfully sent', 'modern-events-calendar-lite'); ?>" />
                                <input type="hidden" id="mec-send-email-no-user-selected" value="<?php echo esc_attr__('No user selected!', 'modern-events-calendar-lite'); ?>" />
                                <input type="hidden" id="mec-send-email-empty-subject" value="<?php echo esc_attr__('Email subject cannot be empty!', 'modern-events-calendar-lite'); ?>" />
                                <input type="hidden" id="mec-send-email-empty-content" value="<?php echo esc_attr__('Email content cannot be empty!', 'modern-events-calendar-lite'); ?>" />
                                <input type="hidden" id="mec-send-email-error" value="<?php echo esc_attr__('An error occurred. Please try again.', 'modern-events-calendar-lite'); ?>" />
                            </div>
                            <?php wp_enqueue_editor(); ?>
                        </div>
                        <?php else: ?>
                        <h2 class="mec-form-subtitle mec-page-section"><?php esc_html_e('Export & Purge', 'modern-events-calendar-lite'); ?></h2>
                        <p class="mec-report-lead"><?php esc_html_e('Save old bookings to a CSV file, then delete them from your website.', 'modern-events-calendar-lite'); ?></p>
                        <?php if(isset($_GET['mec_export_purge_done'])): ?>
                            <?php
                                $cnt = isset($_GET['mec_export_purge_count']) ? intval($_GET['mec_export_purge_count']) : 0;
                                $url = isset($_GET['mec_export_purge_url']) ? esc_url_raw($_GET['mec_export_purge_url']) : '';
                                $url = $url ? esc_url_raw(urldecode($url)) : '';
                            ?>
                            <div class="mec-success mec-report-notice">
                                <p>
                                    <?php echo $cnt ? sprintf(esc_html__('%d rows exported. File saved and purge completed.', 'modern-events-calendar-lite'), $cnt) : esc_html__('No bookings were found up to this date. Nothing was deleted.', 'modern-events-calendar-lite'); ?>
                                    <?php if($url): ?>
                                        <br><?php echo sprintf(esc_html__('Download: %s', 'modern-events-calendar-lite'), '<a href="'.esc_url($url).'" target="_blank">'.esc_html($url).'</a>'); ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php endif; ?>
                        <form method="post" id="mec-export-purge-form" class="mec-report-card mec-export-purge-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-confirm="<?php esc_attr_e('Bookings up to this date will be permanently deleted after the export. Continue?', 'modern-events-calendar-lite'); ?>">
                            <?php wp_nonce_field('mec_export_purge'); ?>
                            <input type="hidden" name="action" value="mec_export_purge" />
                            <div class="mec-report-fields">
                                <div class="mec-report-field">
                                    <label for="mec_export_purge_cutoff"><?php esc_html_e('Cutoff Date', 'modern-events-calendar-lite'); ?></label>
                                    <input type="date" id="mec_export_purge_cutoff" name="mec_export_purge_cutoff" required />
                                    <p class="mec-report-help"><?php esc_html_e('Bookings with a start date up to and including this date are included.', 'modern-events-calendar-lite'); ?></p>
                                </div>
                                <div class="mec-report-field">
                                    <label for="mec_export_purge_emails"><?php esc_html_e('Email Recipients', 'modern-events-calendar-lite'); ?> <span class="mec-report-optional"><?php esc_html_e('(optional)', 'modern-events-calendar-lite'); ?></span></label>
                                    <input type="text" id="mec_export_purge_emails" name="mec_export_purge_emails" placeholder="admin@example.com, ops@example.com" />
                                    <p class="mec-report-help"><?php esc_html_e('Comma or semicolon separated email addresses to receive the CSV.', 'modern-events-calendar-lite'); ?></p>
                                </div>
                            </div>
                            <p class="mec-report-warning"><?php esc_html_e('The exported bookings are permanently deleted and cannot be restored. WooCommerce orders will remain untouched.', 'modern-events-calendar-lite'); ?></p>
                            <div class="mec-report-footer">
                                <button type="submit" class="button button-primary"><?php esc_html_e('Export and Purge', 'modern-events-calendar-lite'); ?></button>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
