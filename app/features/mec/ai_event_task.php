<?php
/** no direct access **/
defined('MECEXEC') or die();

$ai_context = isset($ai_context) ? sanitize_key($ai_context) : 'page';
$event_only = !empty($event_only);
$event_prompt_id = 'mec_ai_' . $ai_context . '_event_prompt';
$compact = ($ai_context === 'modal');
$event_task_type = !empty($editing_event) ? 'edit_event' : 'create_event';
?>
<div class="mec-ai-task-panel" data-task="<?php echo esc_attr($event_task_type); ?>"<?php echo $event_only ? '' : ' hidden'; ?>>
    <div class="mec-ai-prompt-row">
        <div class="mec-ai-prompt-content">
            <label for="<?php echo esc_attr($event_prompt_id); ?>"><?php esc_html_e('Event brief', 'modern-events-calendar-lite'); ?><span class="mec-ai-required">*</span></label>
            <textarea id="<?php echo esc_attr($event_prompt_id); ?>" class="mec-ai-event-prompt" name="mec_ai_task[prompt]" rows="<?php echo $compact ? 5 : 8; ?>" required placeholder="<?php echo esc_attr(!empty($editing_event) ? __('For example: Move this event to September 12 at 10 AM and make its description more welcoming. Keep everything else unchanged.', 'modern-events-calendar-lite') : __('For example: Generate an event for a math class in Coquitlam on August 18, 2026, repeating every two weeks. Include three ticket types and a friendly, professional description.', 'modern-events-calendar-lite')); ?>"></textarea>
        </div>
            <<?php echo $compact ? 'details' : 'div'; ?> class="mec-ai-prompt-help">
                <<?php echo $compact ? 'summary' : 'strong'; ?>><?php esc_html_e('A useful event brief includes:', 'modern-events-calendar-lite'); ?></<?php echo $compact ? 'summary' : 'strong'; ?>>
                <ul>
                    <li><?php esc_html_e('event title, purpose, audience, description, and preferred writing tone', 'modern-events-calendar-lite'); ?></li>
                    <li><?php esc_html_e('venue, organizer, date, start and end time, and whether it repeats', 'modern-events-calendar-lite'); ?></li>
                    <li><?php esc_html_e('existing or new categories, labels, tags, location, and organizer details', 'modern-events-calendar-lite'); ?></li>
                    <li><?php esc_html_e('hourly agenda items and ticket names, prices, and capacity limits', 'modern-events-calendar-lite'); ?></li>
                    <li><?php echo esc_html(!empty($editing_event) ? __('The existing image is kept unless you request a replacement or removal.', 'modern-events-calendar-lite') : __('say “do not generate an image” when you do not want a featured image', 'modern-events-calendar-lite')); ?></li>
                </ul>
            </<?php echo $compact ? 'details' : 'div'; ?>>
    </div>
</div>
