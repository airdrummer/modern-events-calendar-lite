<?php
/** no direct access **/
defined('MECEXEC') or die();

$tasks = $this->get_ai_tasks();
$status = $this->get_ai_task_status();
$icons = $this->get_ai_category_icons();
$taxonomy_tasks = array_intersect_key($this->get_ai_taxonomy_tasks(), $tasks);

$default_task = array_key_exists('create_category', $tasks) ? 'create_category' : (string) array_key_first($tasks);

$ai_lead = $status['requirements_met']
    ? esc_html__('Create events and taxonomy terms from a short brief and review suggestions before saving. Powered by your WordPress AI providers.', 'modern-events-calendar-lite')
    : esc_html__('Connect a WordPress AI provider to create events and taxonomy terms from a short brief.', 'modern-events-calendar-lite');
// License status for the unified page header (render only, same as settings).
$mec_license_token = ($this->isProBuild() and class_exists('MEC_license')) ? MEC_license::instance()->licensed() : false;
$mec_partner = ($this->isProBuild() and class_exists('MEC_license')) ? MEC_license::instance()->partner_licence() : null;
$mec_license_active = ($mec_license_token or is_array($mec_partner));
?>
<div class="wrap" id="mec-wrap">
<div class="mec-ds mec-ai mec-ai-page mec-ai-v2 mec-ai-runner" id="mecAi">

        <div class="mec-page-head">
            <span class="mec-page-eyebrow"><?php esc_html_e('Modern Events Calendar', 'modern-events-calendar-lite'); ?></span>
            <h1><span class="mec-page-mark" aria-hidden="true"><i class="mec-sl-energy"></i></span><?php esc_html_e('MEC AI', 'modern-events-calendar-lite'); ?></h1>
            <p class="mec-page-lead"><?php echo $ai_lead; ?></p>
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
                <?php if ($status['requirements_met']): ?>
                    <span class="mec-tag ok"><span class="d"></span><?php esc_html_e('Text generation ready', 'modern-events-calendar-lite'); ?></span>
                    <span class="mec-tag<?php echo $status['image_available'] ? ' ok' : ''; ?>"><span class="d"></span><?php echo esc_html($status['image_available'] ? __('Image generation ready', 'modern-events-calendar-lite') : __('Image generation off', 'modern-events-calendar-lite')); ?></span>
                <?php else: ?>
                    <span class="mec-tag warn"><span class="d"></span><?php esc_html_e('AI provider needed', 'modern-events-calendar-lite'); ?></span>
                <?php endif; ?>
                <a class="lk mec-ai-connectors-link" href="<?php echo esc_url($status['connectors_url']); ?>"><?php esc_html_e('WordPress Connectors', 'modern-events-calendar-lite'); ?> <i class="mec-sl-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
        <hr class="wp-header-end" />
    <?php if (!$status['requirements_met']):
        if ($status['ai_plugin_available'] && !$status['ai_plugin_features_enabled']):
            $setup_title = esc_html__('Enable AI in WordPress first', 'modern-events-calendar-lite');
            $setup_text = esc_html__('The WordPress AI plugin is installed, but its site-wide Enable AI setting is off. Enable it before using MEC AI tasks.', 'modern-events-calendar-lite');
            $setup_url = $status['ai_plugin_url'];
            $setup_action = esc_html__('Open WordPress AI settings', 'modern-events-calendar-lite');
            $setup_steps = [
                [esc_html__('Open WordPress AI settings', 'modern-events-calendar-lite'), esc_html__('Go to Settings → AI in your WordPress admin.', 'modern-events-calendar-lite')],
                [esc_html__('Turn on Enable AI', 'modern-events-calendar-lite'), esc_html__('Use the site-wide switch at the top of the page to allow WordPress AI features.', 'modern-events-calendar-lite')],
                [esc_html__('Return to MEC AI', 'modern-events-calendar-lite'), esc_html__('The AI tasks will be available when the other AI requirements are ready.', 'modern-events-calendar-lite')],
            ];
        elseif ($status['approval_required']):
            $setup_title = esc_html__('Approve MEC to use your AI provider', 'modern-events-calendar-lite');
            $setup_text = esc_html__('A configured provider is available, but WordPress Connector Approval is blocking MEC from using it. Grant Modern Events Calendar access to the connector before continuing.', 'modern-events-calendar-lite');
            $setup_url = $status['approval_url'];
            $setup_action = esc_html__('Review Connector Approvals', 'modern-events-calendar-lite');
            $setup_steps = [
                [esc_html__('Review Connector Approvals', 'modern-events-calendar-lite'), esc_html__('WordPress has recorded MEC’s request to use an AI connector.', 'modern-events-calendar-lite')],
                [esc_html__('Grant Modern Events Calendar access', 'modern-events-calendar-lite'), esc_html__('Approve MEC for the connector you want it to use. This permission is managed by WordPress.', 'modern-events-calendar-lite')],
                [esc_html__('Return to MEC AI', 'modern-events-calendar-lite'), esc_html__('After approval, the AI tasks will be ready here.', 'modern-events-calendar-lite')],
            ];
        else:
            $setup_title = esc_html__('Set up a text AI provider first', 'modern-events-calendar-lite');
            $setup_text = esc_html__('WordPress includes the AI Client API, but it does not include an AI connection or credentials. MEC needs a configured text-generation provider before it can generate suggestions.', 'modern-events-calendar-lite');
            $setup_url = $status['connectors_url'];
            $setup_action = esc_html__('Open WordPress Connectors', 'modern-events-calendar-lite');
            $setup_steps = [
                [esc_html__('Open WordPress Connectors', 'modern-events-calendar-lite'), esc_html__('Install a provider connector that supports text generation, such as OpenAI, Anthropic, or Google.', 'modern-events-calendar-lite')],
                [esc_html__('Connect and configure the provider', 'modern-events-calendar-lite'), esc_html__('Add its credentials and choose a text-generation model. Credentials are managed by WordPress, not MEC.', 'modern-events-calendar-lite')],
                [esc_html__('Return to MEC AI', 'modern-events-calendar-lite'), esc_html__('Once WordPress reports text generation as available, the AI tasks will appear here.', 'modern-events-calendar-lite')],
            ];
        endif;
    ?>
        <div class="banner warn mec-ai-setup-guide">
            <div class="bt"><b><?php echo $setup_title; ?></b><span><?php echo $setup_text; ?></span></div>
            <div class="acts"><a class="btn btn-pri" href="<?php echo esc_url($setup_url); ?>"><?php echo $setup_action; ?></a></div>
        </div>

        <section class="sec">
            <div class="sec-h"><h2><?php esc_html_e('How to connect an AI provider', 'modern-events-calendar-lite'); ?></h2></div>
            <ol class="g3 mec-ai-setup-steps">
                <?php foreach ($setup_steps as $i => $step): ?>
                    <li class="ds-card"><span class="num"><?php echo (int) $i + 1; ?></span><h3><?php echo $step[0]; ?></h3><p><?php echo $step[1]; ?></p></li>
                <?php endforeach; ?>
            </ol>
            <p class="hint mec-ai-setup-note"><?php esc_html_e('MEC uses the AI configuration managed by WordPress. It never asks for an API key.', 'modern-events-calendar-lite'); ?></p>
        </section>
    <?php else:
        $task_icons = [
            'create_event' => 'mec-sl-calendar', 'create_category' => 'mec-sl-folder', 'create_tag' => 'mec-sl-tag', 'create_label' => 'mec-sl-flag',
            'create_location' => 'mec-sl-location-pin', 'create_organizer' => 'mec-sl-people', 'create_speaker' => 'mec-sl-microphone', 'create_sponsor' => 'mec-sl-briefcase',
        ];
        $task_groups = [
            'core' => ['label' => __('Events & categories', 'modern-events-calendar-lite'), 'items' => []],
            'data' => ['label' => __('Event data', 'modern-events-calendar-lite'), 'items' => []],
        ];
        foreach ($tasks as $task_id => $task) $task_groups[in_array($task_id, ['create_event', 'create_category'], true) ? 'core' : 'data']['items'][$task_id] = $task;
    ?>
        <form id="mec-ai-task-form" class="mec-ai-task-form" novalidate>
            <section class="sec mec-ai-sec-tasks">
                <div class="sec-h"><h2><span class="num">1</span><?php esc_html_e('Choose a task', 'modern-events-calendar-lite'); ?></h2><span class="hint"><?php esc_html_e('Nothing is created until you review the preview.', 'modern-events-calendar-lite'); ?></span></div>
                <?php foreach ($task_groups as $task_group): if (!$task_group['items']) continue; ?>
                    <div class="mec-ai-task-group">
                        <h3><?php echo esc_html($task_group['label']); ?></h3>
                        <div class="mec-ai-task-cards">
                            <?php foreach ($task_group['items'] as $task_id => $task): ?>
                                <?php $task_status = $task['status'] ?? 'coming_soon'; ?>
                                <label class="mec-ai-task-choice<?php echo $task_id === $default_task ? ' is-active' : ''; ?><?php echo $task_status !== 'generate_preview' ? ' is-soon' : ''; ?>">
                                    <input type="radio" name="mec_ai_task[type]" value="<?php echo esc_attr($task_id); ?>" data-description="<?php echo esc_attr($task['description'] ?? ''); ?>" data-status="<?php echo esc_attr($task_status); ?>" data-action-label="<?php echo esc_attr($task['action_label'] ?? __('Coming soon', 'modern-events-calendar-lite')); ?>" <?php checked($task_id, $default_task); ?>>
                                    <span class="ic" aria-hidden="true"><i class="<?php echo esc_attr($task_icons[$task_id] ?? 'mec-sl-energy'); ?>"></i></span>
                                    <span class="mec-ai-task-body">
                                        <strong><?php echo esc_html($task['label'] ?? $task_id); ?></strong>
                                        <small><?php echo esc_html($task['description'] ?? ''); ?></small>
                                        <?php if ($task_status !== 'generate_preview'): ?>
                                            <span class="tag"><?php esc_html_e('Coming soon', 'modern-events-calendar-lite'); ?></span>
                                        <?php endif; ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <p id="mec-ai-task-description" class="mec-ai-task-note sr"><?php echo esc_html($tasks[$default_task]['description'] ?? ''); ?></p>
            </section>

            <section class="sec mec-ai-sec-brief">
                <div class="sec-h"><h2><span class="num">2</span><?php esc_html_e('Describe what you need', 'modern-events-calendar-lite'); ?></h2></div>
                <div class="ds-card mec-ai-brief">
                    <?php if (isset($tasks['create_category'])): ?>
                        <div class="mec-ai-task-panel" data-task="create_category">
                            <div class="mec-ai-prompt-row">
                                <div class="mec-ai-prompt-content">
                                    <label for="mec_ai_category_prompt"><?php esc_html_e('Category brief', 'modern-events-calendar-lite'); ?><span class="mec-ai-required">*</span></label>
                                    <textarea id="mec_ai_category_prompt" name="mec_ai_task[prompt]" rows="8" required placeholder="<?php esc_attr_e('For example: Create categories for a community arts centre with classes, workshops, performances, family activities, and seasonal events.', 'modern-events-calendar-lite'); ?>"></textarea>
                                </div>
                                <div class="mec-ai-prompt-help">
                                    <strong><?php esc_html_e('A useful category brief includes:', 'modern-events-calendar-lite'); ?></strong>
                                    <ul>
                                        <li><?php esc_html_e('the kinds of events or audiences the categories should cover', 'modern-events-calendar-lite'); ?></li>
                                        <li><?php esc_html_e('how many categories you need, or examples you want included', 'modern-events-calendar-lite'); ?></li>
                                        <li><?php esc_html_e('the tone or level of detail for category descriptions', 'modern-events-calendar-lite'); ?></li>
                                        <li><?php esc_html_e('any naming conventions or existing categories MEC should avoid duplicating', 'modern-events-calendar-lite'); ?></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($tasks['create_event'])): ?>
                        <?php $ai_context = 'page'; $event_only = false; include MEC::import('app.features.mec.ai_event_task', true, true); ?>
                    <?php endif; ?>

                    <?php foreach ($taxonomy_tasks as $task_id => $config): ?>
                        <div class="mec-ai-task-panel" data-task="<?php echo esc_attr($task_id); ?>" hidden>
                            <div class="mec-ai-prompt-row">
                                <div class="mec-ai-prompt-content">
                                    <label for="mec_ai_<?php echo esc_attr($task_id); ?>_prompt"><?php echo esc_html(sprintf(__('%s brief', 'modern-events-calendar-lite'), $config['name'])); ?><span class="mec-ai-required">*</span></label>
                                    <textarea id="mec_ai_<?php echo esc_attr($task_id); ?>_prompt" name="mec_ai_task[prompt]" rows="6" required placeholder="<?php esc_attr_e('Describe what you need: how many, for which events or audience, and any names to include or avoid.', 'modern-events-calendar-lite'); ?>"></textarea>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php do_action('mec_ai_task_fields', $tasks, $status); ?>

                    <div class="mec-ai-submit-row">
                        <div><strong id="mec-ai-submit-title" class="mec-ai-submit-title"><?php esc_html_e('Ready to generate a category preview?', 'modern-events-calendar-lite'); ?></strong><span id="mec-ai-submit-copy" class="mec-ai-submit-copy"><?php esc_html_e('MEC will send your brief and existing category context to the WordPress AI provider. No categories are created yet.', 'modern-events-calendar-lite'); ?></span></div>
                        <button type="submit" class="btn btn-pri mec-ai-submit mec-ai-generate-preview"><?php esc_html_e('Generate category preview', 'modern-events-calendar-lite'); ?> <i class="mec-sl-arrow-right" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div id="mec-ai-request-notice" class="mec-ai-request-notice" role="status" aria-live="polite"></div>
            </section>
        </form>

        <div id="mec-ai-category-result" class="mec-ai-category-result" role="status" aria-live="polite"></div>

        <section id="mec-ai-category-preview" class="sec mec-ai-category-preview mec-ai-category-preview-main" hidden>
            <div class="sec-h"><h2><span class="num">3</span><?php esc_html_e('Review category suggestions', 'modern-events-calendar-lite'); ?></h2><span class="hint"><?php esc_html_e('Click a name or description to edit it. Untick anything you do not want.', 'modern-events-calendar-lite'); ?></span></div>
            <div id="mec-ai-category-preview-list" class="mec-ai-category-preview-list"></div>
            <div class="mec-ai-submit-row mec-ai-apply-row">
                <div><strong><?php esc_html_e('Create selected categories', 'modern-events-calendar-lite'); ?></strong><span><?php esc_html_e('Existing category names are skipped and never changed.', 'modern-events-calendar-lite'); ?></span></div>
                <div class="mec-ai-apply-actions"><button type="button" class="btn btn-sec mec-ai-discard"><?php esc_html_e('Discard', 'modern-events-calendar-lite'); ?></button><button type="button" class="btn btn-sec mec-ai-regenerate"><?php esc_html_e('Regenerate', 'modern-events-calendar-lite'); ?></button><button type="button" id="mec-ai-create-categories" class="btn mec-ai-submit mec-ai-create-categories"><?php esc_html_e('Create selected categories', 'modern-events-calendar-lite'); ?> <i class="mec-sl-arrow-right" aria-hidden="true"></i></button></div>
            </div>
            <div class="mec-ai-apply-notice" role="status" aria-live="polite"></div>
        </section>

        <section id="mec-ai-taxonomy-preview" class="sec mec-ai-category-preview" hidden>
            <div class="sec-h"><h2><span class="num">3</span><?php esc_html_e('Review suggestions', 'modern-events-calendar-lite'); ?></h2><span class="hint"><?php esc_html_e('Click a name or description to edit it. Untick anything you do not want.', 'modern-events-calendar-lite'); ?></span></div>
            <div id="mec-ai-taxonomy-preview-list" class="mec-ai-category-preview-list mec-ai-taxonomy-preview-list"></div>
            <div class="mec-ai-submit-row mec-ai-apply-row">
                <div><strong><?php esc_html_e('Create selected', 'modern-events-calendar-lite'); ?></strong><span><?php esc_html_e('Existing names are skipped and never changed.', 'modern-events-calendar-lite'); ?></span></div>
                <div class="mec-ai-apply-actions"><button type="button" class="btn btn-sec mec-ai-discard"><?php esc_html_e('Discard', 'modern-events-calendar-lite'); ?></button><button type="button" class="btn btn-sec mec-ai-regenerate"><?php esc_html_e('Regenerate', 'modern-events-calendar-lite'); ?></button><button type="button" id="mec-ai-create-terms" class="btn mec-ai-submit mec-ai-create-terms"><?php esc_html_e('Create selected', 'modern-events-calendar-lite'); ?> <i class="mec-sl-arrow-right" aria-hidden="true"></i></button></div>
            </div>
            <div class="mec-ai-apply-notice" role="status" aria-live="polite"></div>
        </section>

        <?php include MEC::import('app.features.mec.ai_event_preview', true, true); ?>

        <script type="text/html" id="mec-ai-icon-picker-template" class="mec-ai-icon-picker-template">
            <div class="mec-ds mec-ai-icon-picker" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('Choose a category icon', 'modern-events-calendar-lite'); ?>">
                <div class="mec-ai-icon-picker-dialog">
                    <div class="mec-ai-icon-picker-heading"><strong><?php esc_html_e('Choose an MEC icon', 'modern-events-calendar-lite'); ?></strong><button type="button" class="button-link mec-ai-close-icon-picker" aria-label="<?php esc_attr_e('Close icon picker', 'modern-events-calendar-lite'); ?>">×</button></div>
                    <input type="search" class="mec-ai-icon-search" placeholder="<?php esc_attr_e('Search icon class', 'modern-events-calendar-lite'); ?>">
                    <div class="mec-ai-icon-grid">
                        <?php foreach ($icons as $icon): ?>
                            <button type="button" class="mec-ai-icon-choice" data-icon="<?php echo esc_attr($icon); ?>" title="<?php echo esc_attr($icon); ?>"><i class="<?php echo esc_attr($icon); ?>"></i><span class="screen-reader-text"><?php echo esc_html($icon); ?></span></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </script>
    <?php endif; ?>
</div>
</div>

<?php
// Icon hydration for the .mec-ds header on this screen.
$this->getFactory()->params('footer', function () {
?>
<script>
(function () {
    var P = {
        sparkles: '<path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3z"/><path d="M5 3v4M3 5h4M19 17v4M17 19h4"/>',
        plus: '<path d="M12 5v14M5 12h14"/>',
        refresh: '<path d="M20 11a8 8 0 0 0-14.9-3M4 4v4h4M4 13a8 8 0 0 0 14.9 3M20 20v-4h-4"/>'
    };

    var els = document.querySelectorAll('span[data-i]:not([data-done])');
    for (var i = 0; i < els.length; i++) {
        var name = els[i].getAttribute('data-i');
        if (!P[name]) continue;
        els[i].innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + P[name] + '</svg>';
        els[i].setAttribute('data-done', '1');
    }
})();
</script>
<?php });
