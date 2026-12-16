<?php
/** no direct access **/
defined('MECEXEC') or die();
?>
<section class="sec mec-ai-event-preview" hidden>
    <div class="sec-h"><h2><span class="num">3</span><?php esc_html_e('Review event preview', 'modern-events-calendar-lite'); ?></h2><span class="hint"><?php echo esc_html(!empty($editing_event) ? __('Review and select the changes to save.', 'modern-events-calendar-lite') : __('Fine-tune the details, then create an editable draft.', 'modern-events-calendar-lite')); ?></span></div>
    <div class="mec-ai-event-preview-content"></div>
    <div class="mec-ai-submit-row mec-ai-apply-row">
        <div><strong><?php echo esc_html(!empty($editing_event) ? __('Apply changes', 'modern-events-calendar-lite') : __('Create event draft', 'modern-events-calendar-lite')); ?></strong><span><?php echo esc_html(!empty($editing_event) ? __('Only selected changes will be saved. The event keeps its current publication status.', 'modern-events-calendar-lite') : __('MEC will save this event as a draft and attach the previewed image when one is available.', 'modern-events-calendar-lite')); ?></span></div>
        <div class="mec-ai-apply-actions"><button type="button" class="btn btn-sec mec-ai-discard"><?php esc_html_e('Discard', 'modern-events-calendar-lite'); ?></button><button type="button" class="btn btn-sec mec-ai-regenerate"><?php esc_html_e('Regenerate', 'modern-events-calendar-lite'); ?></button><button type="button" class="btn mec-ai-submit mec-ai-create-event"><?php echo esc_html(!empty($editing_event) ? __('Apply changes', 'modern-events-calendar-lite') : __('Create event draft', 'modern-events-calendar-lite')); ?> <i class="mec-sl-arrow-right" aria-hidden="true"></i></button></div>
    </div>
    <div class="mec-ai-apply-notice" role="status" aria-live="polite"></div>
</section>
