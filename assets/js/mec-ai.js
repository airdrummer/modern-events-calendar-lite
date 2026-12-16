(function ($) {
    'use strict';

    $(function () {
        if (typeof mec_ai_task_runner === 'undefined') return;

        $('.mec-ai-runner').each(function () {
        var $root = $(this);
        var editingEvent = parseInt($root.data('eventId'), 10) || 0;
        var $form = $root.find('.mec-ai-task-form');
        if (!$form.length) return;
        var $tasks = $form.find('input[name="mec_ai_task[type]"]');
        var $notice = $root.find('.mec-ai-request-notice');
        var $submit = $form.find('.mec-ai-submit');
        var $submitTitle = $root.find('.mec-ai-submit-title');
        var $submitCopy = $root.find('.mec-ai-submit-copy');
        var $categoryPreview = $root.find('.mec-ai-category-preview-main');
        var $categoryList = $root.find('.mec-ai-category-preview-list').first();
        var $eventPreview = $root.find('.mec-ai-event-preview');
        var $eventContent = $root.find('.mec-ai-event-preview-content');
        var $result = $root.find('.mec-ai-category-result');
        var $createCategories = $root.find('.mec-ai-create-categories');
        var $createEvent = $root.find('.mec-ai-create-event');
        var activeTask = null;
        var eventPreviewToken = '';
        var eventPreviewPayload = null;
        var defaultSubmitHtml = $submit.html();
        var defaultCategoryHtml = $createCategories.html();
        var defaultEventHtml = $createEvent.html();
        var taxonomyTasks = mec_ai_task_runner.taxonomy_tasks || {};
        var $termPreview = $root.find('#mec-ai-taxonomy-preview');
        var $termList = $root.find('.mec-ai-taxonomy-preview-list');
        var $createTerms = $root.find('.mec-ai-create-terms');
        var termPreviewToken = '';
        var previewVersion = 0;
        var generationPending = false;
        var imagePending = false;
        var termsPending = false;

        function option() { return $tasks.filter(':checked, [type="hidden"]').first(); }

        var $applyNotices = $root.find('.mec-ai-apply-notice');

        // Messages go to the request notice under the brief, or - for errors
        // raised by a Create button - to the notice right under that button.
        function setNotice(type, message, $target) {
            $notice.add($applyNotices).removeClass('is-error is-success is-progress').text('');
            ($target && $target.length ? $target : $notice).addClass(type ? 'is-' + type : '').text(message || '');
        }

        function applyError($section, message) { setNotice('error', message || mec_ai_task_runner.error, $section.find('.mec-ai-apply-notice')); }

        function resetPanel($panel) {
            $panel.find(':input').each(function () {
                if (this.type === 'checkbox' || this.type === 'radio') this.checked = this.defaultChecked;
                else if (this.tagName === 'SELECT') this.selectedIndex = 0;
                else this.value = '';
            });
        }

        function setPanelState($panel, active) {
            $panel.toggleClass('is-active', active).prop('hidden', !active);
            $panel.find(':input').each(function () {
                var $field = $(this);
                if ($field.data('mecAiDisabled') === undefined) $field.data('mecAiDisabled', this.disabled);
                this.disabled = !active || $field.data('mecAiDisabled');
            });
        }

        function clearPreviews(clearResults) {
            previewVersion++;
            termPreviewToken = '';
            $termPreview.prop('hidden', true);
            $termList.empty();
            $categoryPreview.prop('hidden', true);
            $categoryList.empty();
            $eventPreview.prop('hidden', true);
            $eventContent.empty();
            eventPreviewToken = '';
            eventPreviewPayload = null;
            if (clearResults) $result.empty().removeClass('is-success is-error');
        }

        function showTask() {
            var $selected = option();
            var task = $selected.val() || '';
            var status = $selected.data('status') || 'coming_soon';
            var $panels = $form.find('.mec-ai-task-panel');
            $tasks.each(function () { $(this).closest('.mec-ai-task-choice').toggleClass('is-active', this.checked); });
            if (activeTask && activeTask !== task) resetPanel($panels.filter('[data-task="' + activeTask + '"]'));
            if (activeTask !== task) clearPreviews(true);
            $panels.each(function () { setPanelState($(this), $(this).data('task') === task); });
            activeTask = task;
            $root.find('#mec-ai-task-description').text($selected.data('description') || '');
            $submit.html(($selected.data('actionLabel') || mec_ai_task_runner.coming_soon) + ' <i class="mec-sl-arrow-right" aria-hidden="true"></i>').prop('disabled', status !== 'generate_preview' || generationPending || termsPending);
            if (status === 'generate_preview') {
                $submitTitle.text(taxonomyTasks[task] ? mec_ai_task_runner.taxonomy_preview_title : (/^(create|edit)_event$/.test(task) ? mec_ai_task_runner.event_preview_title : mec_ai_task_runner.preview_title));
                $submitCopy.text(editingEvent ? mec_ai_task_runner.edit_event_preview_copy : (taxonomyTasks[task] ? mec_ai_task_runner.taxonomy_preview_copy : (task === 'create_event' ? mec_ai_task_runner.event_preview_copy : mec_ai_task_runner.preview_copy)));
            } else {
                $submitTitle.text(mec_ai_task_runner.coming_soon);
                $submitCopy.text(mec_ai_task_runner.coming_soon_copy);
            }
        }

        function normalizeColor(value) {
            var color = $.trim(value || '');
            if (/^#[0-9a-f]{3}$/i.test(color)) color = '#' + color.charAt(1) + color.charAt(1) + color.charAt(2) + color.charAt(2) + color.charAt(3) + color.charAt(3);
            return /^#[0-9a-f]{6}$/i.test(color) ? color.toUpperCase() : color;
        }

        // The swatch shows the hex code instead of "Select Color", so the
        // reviewer sees the value without opening the picker.
        function showSwatchValue($color, value) {
            $color.closest('.wp-picker-container').find('.wp-color-result-text').text(value ? String(value).toUpperCase() : (mec_ai_task_runner.no_color || '—'));
        }

        function initializeColorPicker($color) {
            if (!$.fn.wpColorPicker) return;
            $color.wpColorPicker({
                change: function (event, ui) { if (ui && ui.color) { $(event.target).val(ui.color.toString()).trigger('change'); showSwatchValue($(event.target), ui.color.toString()); } },
                clear: function (event) { var $input = $(event.target).closest('.wp-picker-container').find('input.wp-color-picker'); $input.trigger('change'); showSwatchValue($input, ''); }
            });
            showSwatchValue($color, $color.val());
        }

        function categoryPayload() {
            var categories = [];
            $categoryList.find('.mec-ai-category-row').each(function () {
                var $row = $(this);
                if (!$row.find('.mec-ai-category-enabled').prop('checked')) return;
                categories.push({name: $.trim($row.find('.mec-ai-category-name').val() || ''), description: $.trim($row.find('.mec-ai-category-description').val() || ''), icon: $.trim($row.find('.mec-ai-category-icon').val() || ''), color: normalizeColor($row.find('.mec-ai-category-color').val() || '')});
            });
            return {task_type: 'create_category', schema_version: 1, categories: categories};
        }

        function addCategoryRow(category, duplicateNames) {
            var duplicate = duplicateNames.indexOf(category.name) !== -1;
            var $row = $('<article>', {'class': 'mec-ai-category-row'}).toggleClass('is-duplicate', duplicate);
            var $heading = $('<div>', {'class': 'mec-ai-category-row-heading'});
            var $toggle = $('<label>', {'class': 'mec-ai-category-select'});
            var $checkbox = $('<input>', {type: 'checkbox', 'class': 'mec-ai-category-enabled'}).prop({checked: !duplicate, disabled: duplicate});
            $toggle.append($checkbox).append($('<span>').text(duplicate ? mec_ai_task_runner.duplicate : mec_ai_task_runner.include));
            $heading.append($toggle);
            if (duplicate) $heading.append($('<span>', {'class': 'mec-ai-duplicate-note'}).text(mec_ai_task_runner.duplicate_note));
            $row.append($heading);
            var $fields = $('<div>', {'class': 'mec-ai-category-fields'});
            var $name = $('<input>', {type: 'text', 'class': 'mec-ai-category-name mec-ai-inline-title', maxlength: 200, required: true}).val(category.name).prop('disabled', duplicate);
            var $description = $('<textarea>', {'class': 'mec-ai-category-description mec-ai-inline-text', rows: 2}).val(category.description).prop('disabled', duplicate);
            var $icon = $('<input>', {type: 'hidden', 'class': 'mec-ai-category-icon'}).val(category.icon);
            var $iconButton = $('<button>', {type: 'button', 'class': 'button mec-ai-category-icon-picker', disabled: duplicate}).append($('<i>', {'class': 'mec-ai-icon-preview ' + category.icon})).append($('<span>', {'class': 'mec-ai-icon-class'}).text(category.icon));
            var $color = $('<input>', {type: 'text', 'class': 'mec-ai-category-color mec-color-picker', maxlength: 7, placeholder: '#5B6CFF'}).val(category.color).prop('disabled', duplicate);
            $fields.append($('<label>', {'class': 'mec-ai-category-generated'}).append($('<span>').text(mec_ai_task_runner.name)).append($name));
            $fields.append($('<label>', {'class': 'mec-ai-category-generated mec-ai-description-field'}).append($('<span>').text(mec_ai_task_runner.description)).append($description));
            var $tools = $('<div>', {'class': 'mec-ai-category-tool-row'});
            $tools.append($('<label>').append($('<span>').text(mec_ai_task_runner.icon)).append($icon).append($iconButton));
            $tools.append($('<div>', {'class': 'mec-ai-color-field'}).append($('<span>').text(mec_ai_task_runner.color)).append($color));
            $fields.append($tools);
            $row.append($fields);
            $categoryList.append($row);
            if (!duplicate) initializeColorPicker($color);
        }

        function renderCategoryPreview(payload, duplicateNames) {
            $categoryList.empty();
            $.each(payload.categories || [], function (_, category) { addCategoryRow(category, duplicateNames || []); });
            $categoryPreview.prop('hidden', false)[0].scrollIntoView({behavior: 'smooth', block: 'start'});
        }

        function updateTermButtons() {
            $createTerms.prop('disabled', imagePending || termsPending);
            $termList.find('.mec-ai-generate-image, .mec-ai-remove-image').prop('disabled', imagePending || termsPending);
        }

        function renderTermPreview(response) {
            var config = taxonomyTasks[response.payload.task_type];
            if (!config) return;
            termPreviewToken = response.preview_token;
            $termList.empty();
            $.each(response.payload.items, function (_, item) {
                var duplicate = (response.duplicate_names || []).indexOf(item.name) !== -1;
                var $row = $('<article>', {'class': 'mec-ai-category-row'}).data('item', item).toggleClass('is-duplicate', duplicate);
                var $check = $('<input>', {type: 'checkbox', 'class': 'mec-ai-term-enabled'}).prop({checked: !duplicate, disabled: duplicate});
                $row.append($('<div>', {'class': 'mec-ai-category-row-heading'}).append($('<label>', {'class': 'mec-ai-category-select'}).append($check).append($('<span>').text(duplicate ? mec_ai_task_runner.duplicate_note : mec_ai_task_runner.include))));
                var $fields = $('<div>', {'class': 'mec-ai-category-fields'});
                $fields.append($('<label>', {'class': 'mec-ai-category-generated'}).append($('<span>').text(mec_ai_task_runner.name)).append($('<input>', {type: 'text', 'class': 'mec-ai-inline-title', 'data-term-field': 'name', maxlength: 200, required: true}).val(item.name).prop('disabled', duplicate)));
                $fields.append($('<label>', {'class': 'mec-ai-category-generated'}).append($('<span>').text(mec_ai_task_runner.description)).append($('<textarea>', {'class': 'mec-ai-inline-text', 'data-term-field': 'description', rows: 2}).val(item.description).prop('disabled', duplicate)));
                var $grid = $('<div>', {'class': 'mec-ai-taxonomy-field-grid'});
                $.each(config.fields, function (key, field) {
                    var $input;
                    if (field.type === 'select') {
                        $input = $('<select>');
                        $.each(field.options, function (value, label) { $input.append($('<option>', {value: value}).text(label)); });
                    } else {
                        $input = $('<input>', {type: field.type === 'color' ? 'text' : field.type});
                        if (field.type === 'number') $input.attr({min: field.min, max: field.max, step: 'any'});
                    }
                    $input.attr('data-term-field', key).addClass('mec-ai-event-editor-input').val(item[key]).prop('disabled', duplicate);
                    if (field.type === 'color') $input.addClass('mec-ai-category-color');
                    var $field = field.type === 'color' ? $('<div>', {'class': 'mec-ai-color-field'}) : $('<label>');
                    $grid.append($field.append($('<span>').text(field.label)).append($input));
                });
                $fields.append($grid);
                if (config.image_meta && !duplicate) {
                    var $image = $('<div>', {'class': 'mec-ai-taxonomy-image'});
                    if (mec_ai_task_runner.taxonomy_images_available) {
                        $image.append($('<label>').append($('<span>').text(mec_ai_task_runner.image_prompt)).append($('<input>', {type: 'text', maxlength: 2000, 'class': 'mec-ai-image-prompt mec-ai-event-editor-input'})));
                        $image.append($('<img>', {alt: item.name, hidden: true}));
                        $image.append($('<button>', {type: 'button', 'class': 'button mec-ai-generate-image'}).text(mec_ai_task_runner.generate_image));
                        $image.append($('<button>', {type: 'button', 'class': 'button mec-ai-remove-image', hidden: true}).text(mec_ai_task_runner.remove_image));
                        $image.append($('<p>', {'class': 'mec-ai-image-status', role: 'status', 'aria-live': 'polite'}));
                    } else $image.append($('<p>').text(mec_ai_task_runner.taxonomy_image_unavailable));
                    $fields.append($image);
                }
                $row.append($fields);
                $termList.append($row);
                if (!duplicate) $row.find('[data-term-field="color"]').each(function () { initializeColorPicker($(this)); });
            });
            updateTermButtons();
            $termPreview.prop('hidden', false)[0].scrollIntoView({behavior: 'smooth', block: 'start'});
        }

        $termList.on('click', '.mec-ai-generate-image', function () {
            if (imagePending || termsPending || !termPreviewToken) return;
            var $row = $(this).closest('.mec-ai-category-row');
            var item = $row.data('item');
            var version = previewVersion;
            imagePending = true;
            updateTermButtons();
            $row.find('.mec-ai-image-status').addClass('is-progress').text(mec_ai_task_runner.generating_image || '');
            $(this).addClass('is-loading');
            $.post(mec_ai_task_runner.ajax_url, {
                action: 'mec_ai_generate_taxonomy_image', nonce: mec_ai_task_runner.nonce, task_type: activeTask,
                preview_token: termPreviewToken, item_id: item.id, image_prompt: $row.find('.mec-ai-image-prompt').val()
            }).done(function (response) {
                if (version !== previewVersion) return;
                if (!response || !response.success || !response.image) { $row.find('.mec-ai-image-status').removeClass('is-progress').text((response && response.message) || mec_ai_task_runner.error); return; }
                $row.find('.mec-ai-image-status').removeClass('is-progress').empty();
                $row.data('hasImage', true).find('img').attr({src: response.image.url, alt: response.image.alt_text}).prop('hidden', false);
                $row.find('.mec-ai-generate-image').text(mec_ai_task_runner.regenerate_image);
                $row.find('.mec-ai-remove-image').prop('hidden', false);
            }).fail(function () {
                if (version === previewVersion) $row.find('.mec-ai-image-status').removeClass('is-progress').text(mec_ai_task_runner.error);
            }).always(function () {
                var $status = $row.find('.mec-ai-image-status');
                if ($status.hasClass('is-progress')) $status.removeClass('is-progress').empty();
                imagePending = false;
                $row.find('.mec-ai-generate-image').removeClass('is-loading');
                updateTermButtons();
            });
        });

        $termList.on('click', '.mec-ai-remove-image', function () {
            if (imagePending || termsPending) return;
            var $row = $(this).closest('.mec-ai-category-row');
            $row.data('hasImage', false).find('img').removeAttr('src').prop('hidden', true);
            $row.find('.mec-ai-generate-image').text(mec_ai_task_runner.generate_image);
            $(this).prop('hidden', true);
        });

        $createTerms.on('click', function () {
            if (imagePending || termsPending || !termPreviewToken) return;
            var items = [];
            $termList.find('.mec-ai-category-row').each(function () {
                var $row = $(this);
                if (!$row.find('.mec-ai-term-enabled').prop('checked')) return;
                var item = $.extend({}, $row.data('item'), {include_image: !!$row.data('hasImage')});
                $row.find('[data-term-field]').each(function () { item[$(this).data('termField')] = $(this).val(); });
                items.push(item);
            });
            if (!items.length) { applyError($termPreview, mec_ai_task_runner.select_terms); return; }
            var version = previewVersion;
            termsPending = true;
            updateTermButtons();
            $submit.prop('disabled', true);
            $createTerms.addClass('is-loading');
            $.post(mec_ai_task_runner.ajax_url, {
                action: 'mec_ai_apply_task_preview', nonce: mec_ai_task_runner.nonce, task_type: activeTask,
                preview_token: termPreviewToken, payload: JSON.stringify({task_type: activeTask, schema_version: 1, items: items})
            }).done(function (response) {
                if (version !== previewVersion) return;
                if (!response || !response.success) { applyError($termPreview, response && response.message); return; }
                setNotice('', '');
                renderCategoryResults(response);
                var completed = $.map(response.created || [], function (item) { return item.id; });
                $termList.find('.mec-ai-category-row').each(function () {
                    var item = $(this).data('item');
                    var name = $.trim($(this).find('[data-term-field="name"]').val() || item.name);
                    if (completed.indexOf(item.id) !== -1 || (response.skipped || []).indexOf(name) !== -1) $(this).remove();
                });
                if (!$termList.find('.mec-ai-category-row').length) $termPreview.prop('hidden', true);
            }).fail(function () {
                if (version === previewVersion) applyError($termPreview);
            }).always(function () {
                termsPending = false;
                $createTerms.removeClass('is-loading');
                updateTermButtons();
                showTask();
            });
        });

        var L = mec_ai_task_runner;
        var eventImageIncluded = true;

        function eventEditorField(label, $input, hint, extraClass) {
            var $field = $('<label>', {'class': 'mec-ai-event-editor-field' + (extraClass ? ' ' + extraClass : '')}).append($('<span>').text(label)).append($input);
            if (hint) $field.append($('<small>').text(hint));
            return $field;
        }

        function eventGroup(label, $content, extraClass) {
            return $('<div>', {'class': 'mec-ai-event-editor-field' + (extraClass ? ' ' + extraClass : ''), role: 'group', 'aria-label': label}).append($('<span>').text(label)).append($content);
        }

        function eventTermsInput(field, values) {
            return $('<input>', {type: 'text', 'class': 'mec-ai-event-editor-input', 'data-event-term': field}).val((values || []).join(', '));
        }

        // A field bound to a nested path of the event, e.g. "location.name".
        function eventPathInput(path, value, attrs) {
            return $('<input>', $.extend({type: 'text', 'class': 'mec-ai-event-editor-input', 'data-event-path': path}, attrs || {})).val(value || '');
        }

        // MEC's own pickers: the jQuery UI datepicker (styled on every MEC admin
        // screen) and the time combobox of the event editor (events.js wires any
        // .mec-hourly-time it finds, including ones added later).
        function dateInput(attrs, value) {
            // autocomplete is set with attr(): as a creation prop jQuery would call the jQuery UI autocomplete widget
            return $('<input>', $.extend({type: 'text', 'class': 'mec-ai-date', placeholder: 'YYYY-MM-DD'}, attrs)).attr('autocomplete', 'off').val(value || '');
        }

        function timeLabel(value) {
            var m = /^(\d{1,2}):(\d{2})$/.exec($.trim(value || ''));
            if (!m) return value || '';
            var h = parseInt(m[1], 10), pad = function (n) { return (n < 10 ? '0' : '') + n; };
            if (parseInt(L.time_format, 10) === 24) return pad(h) + ':' + m[2];
            var h12 = h % 12; if (h12 === 0) h12 = 12;
            return pad(h12) + ':' + m[2] + ' ' + (h < 12 ? 'AM' : 'PM');
        }

        function timeInput(attrs, value) {
            var $input = $('<input>', $.extend({type: 'text', 'class': 'mec-hourly-time', 'data-format': parseInt(L.time_format, 10) === 24 ? 24 : 12}, attrs)).attr('autocomplete', 'off').val(timeLabel(value));
            return $('<span>', {'class': 'mec-hourly-time-wrap mec-ai-time-wrap'}).append($input).append($('<span>', {'class': 'mec-time-clear', role: 'button', tabindex: -1, 'aria-label': L.clear || 'Clear'}).text('×'));
        }

        function initPickers($scope) {
            if (!$.fn.datepicker) return;
            $scope.find('input.mec-ai-date').each(function () {
                if ($(this).hasClass('hasDatepicker')) return;
                $(this).datepicker({dateFormat: 'yy-mm-dd', changeMonth: true, changeYear: true, gotoCurrent: true, yearRange: '-5:+10'});
            });
        }

        function priceInput(ticket, index) {
            var $input = $('<input>', {type: 'number', min: 0, step: '0.01', 'data-ticket-field': 'price', 'data-ticket-index': index}).val(ticket.price || '0');
            if (!L.currency_sign) return $input;
            var $wrap = $('<span>', {'class': 'mec-ai-money' + (L.currency_position === 'after' ? ' is-after' : '')}).append($('<i>', {'aria-hidden': 'true'}).text(L.currency_sign)).append($input);
            return $wrap;
        }

        function recurrenceEditor(recurrence) {
            var r = $.extend({type: 'none', interval: 1, end_type: 'never', end_date: '', occurrences: 0, weekdays: []}, recurrence || {});
            var $box = $('<div>', {'class': 'mec-ai-repeat'});

            var $type = $('<select>', {'data-repeat': 'type'});
            $.each([['none', L.repeat_none], ['daily', L.repeat_daily], ['weekly', L.repeat_weekly], ['monthly', L.repeat_monthly], ['yearly', L.repeat_yearly]], function (_, o) { $type.append($('<option>', {value: o[0]}).text(o[1])); });
            $type.val(r.type);

            var $interval = $('<input>', {type: 'number', min: 1, max: 365, step: 1, 'data-repeat': 'interval'}).val(r.interval || 1);
            var $unit = $('<span>', {'class': 'mec-ai-repeat-unit'});
            var $every = $('<span>', {'class': 'mec-ai-repeat-every'}).append($('<span>').text(L.repeat_every)).append($interval).append($unit);

            var $days = $('<div>', {'class': 'mec-ai-repeat-days'});
            $.each(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'], function (i, day) {
                var $check = $('<input>', {type: 'checkbox', value: day, 'data-repeat-day': day}).prop('checked', r.weekdays.indexOf(day) !== -1);
                $days.append($('<label>', {'class': 'mec-ai-repeat-day'}).append($check).append($('<span>').text((L.weekdays_short || [])[i] || day.slice(0, 3))));
            });

            var $endType = $('<select>', {'data-repeat': 'end_type'});
            $.each([['never', L.repeat_end_never], ['date', L.repeat_end_date], ['occurrences', L.repeat_end_count]], function (_, o) { $endType.append($('<option>', {value: o[0]}).text(o[1])); });
            $endType.val(r.end_type);
            var $endDate = dateInput({'data-repeat': 'end_date', 'aria-label': L.repeat_end_date}, r.end_date);
            var $count = $('<input>', {type: 'number', min: 1, max: 500, step: 1, 'data-repeat': 'occurrences'}).val(r.occurrences || '');
            var $countWrap = $('<span>', {'class': 'mec-ai-repeat-count'}).append($count).append($('<span>').text(L.repeat_occurrences));

            var $row = $('<div>', {'class': 'mec-ai-repeat-row'}).append($type).append($every);
            var $end = $('<div>', {'class': 'mec-ai-repeat-row mec-ai-repeat-end'}).append($('<span>').text(L.repeat_ends)).append($endType).append($endDate).append($countWrap);
            $box.append($row).append($days).append($end);

            function sync() {
                var type = $type.val();
                var units = {daily: L.repeat_unit_days, weekly: L.repeat_unit_weeks, monthly: L.repeat_unit_months, yearly: L.repeat_unit_years};
                $unit.text(units[type] || '');
                $every.prop('hidden', type === 'none');
                $days.prop('hidden', type !== 'weekly');
                $end.prop('hidden', type === 'none');
                $endDate.prop('hidden', $endType.val() !== 'date');
                $countWrap.prop('hidden', $endType.val() !== 'occurrences');
            }
            $type.add($endType).on('change', sync);
            sync();

            return $box;
        }

        function scheduleEditor(items) {
            var $list = $('<div>', {'class': 'mec-ai-schedule'});
            $.each(items || [], function (index, item) {
                var $row = $('<div>', {'class': 'mec-ai-schedule-row', 'data-schedule-index': index});
                $row.append($('<div>', {'class': 'mec-ai-schedule-time'})
                    .append(timeInput({'data-schedule-field': 'start_time', 'aria-label': L.start}, item.start_time))
                    .append($('<span>', {'aria-hidden': 'true'}).text('–'))
                    .append(timeInput({'data-schedule-field': 'end_time', 'aria-label': L.end}, item.end_time)));
                $row.append($('<div>', {'class': 'mec-ai-schedule-text'})
                    .append($('<input>', {type: 'text', 'data-schedule-field': 'title', 'aria-label': L.title}).val(item.title || ''))
                    .append($('<input>', {type: 'text', 'data-schedule-field': 'description', 'aria-label': L.description, placeholder: L.description}).val(item.description || '')));
                $row.append($('<button>', {type: 'button', 'class': 'mec-ai-schedule-remove', 'aria-label': L.remove_item, title: L.remove_item}).html('&times;'));
                $list.append($row);
            });
            return $list;
        }

        function renderEventEditor(event, section) {
            var $editor = $('<section>', {'class': 'mec-ai-event-editor'});
            if (!section) $editor.append($('<h3>').text(L.event_details || L.quick_edits));

            var $details = $('<div>', {'class': 'mec-ai-event-editor-grid'});
            function add(key, $field) { if (!section || section === key) $details.append($field); }
            add('title', eventEditorField(L.title, $('<input>', {type: 'text', 'class': 'mec-ai-event-editor-input', 'data-event-field': 'title'}).val(event.title || ''), '', 'is-full'));

            var $starts = $('<div>', {'class': 'mec-ai-event-editor-date'}).append(dateInput({'data-event-field': 'start_date', 'aria-label': L.starts}, event.start_date)).append(timeInput({'class': 'mec-hourly-time mec-ai-time', 'data-event-field': 'start_time', 'aria-label': L.starts}, event.start_time));
            var $ends = $('<div>', {'class': 'mec-ai-event-editor-date'}).append(dateInput({'data-event-field': 'end_date', 'aria-label': L.ends}, event.end_date)).append(timeInput({'class': 'mec-hourly-time mec-ai-time', 'data-event-field': 'end_time', 'aria-label': L.ends}, event.end_time));
            add('date_time', eventGroup(L.starts || L.start, $starts));
            add('date_time', eventGroup(L.ends || L.end, $ends));

            var $allDay = $('<input>', {type: 'checkbox', 'data-event-flag': 'all_day'}).prop('checked', !!event.all_day);
            add('date_time', $('<label>', {'class': 'mec-ai-event-check is-full'}).append($allDay).append($('<span>').text(L.all_day)));
            $allDay.on('change', function () { $details.find('.mec-ai-time').closest('.mec-ai-time-wrap').prop('hidden', this.checked); }).trigger('change');

            if (!section || section === 'recurrence') add('recurrence', eventGroup(L.repeats, recurrenceEditor(event.recurrence), 'is-full'));

            var $content = $('<div>', {'class': 'mec-ai-richtext', contenteditable: 'true', role: 'textbox', 'aria-multiline': 'true', 'aria-label': L.description, 'data-event-html': 'content'}).html(event.content || '');
            add('content', eventGroup(L.description, $content, 'is-full'));

            var location = event.location || {}, organizer = event.organizer || {};
            add('location', eventEditorField(L.location, eventPathInput('location.name', location.name, {placeholder: L.venue_name})));
            add('location', eventEditorField(L.address, eventPathInput('location.address', location.address)));
            add('organizer', eventEditorField(L.organizer, eventPathInput('organizer.name', organizer.name, {placeholder: L.organizer_name})));
            add('organizer', eventEditorField(L.email, eventPathInput('organizer.email', organizer.email, {type: 'email'})));
            if (section) {
                add('location', eventEditorField(L.latitude, eventPathInput('location.latitude', location.latitude, {type: 'number', step: 'any', min: -90, max: 90})));
                add('location', eventEditorField(L.longitude, eventPathInput('location.longitude', location.longitude, {type: 'number', step: 'any', min: -180, max: 180})));
                add('organizer', eventEditorField(L.phone, eventPathInput('organizer.tel', organizer.tel)));
                add('organizer', eventEditorField(L.website, eventPathInput('organizer.url', organizer.url, {type: 'url'})));
            }

            var $terms = $('<div>', {'class': 'mec-ai-event-terms is-full'});
            $.each(['categories', 'tags', 'labels'], function (_, key) { if (!section || section === key) $terms.append(eventEditorField(L[key], eventTermsInput(key, event[key]), L.terms_hint)); });
            if ($terms.children().length) $details.append($terms);
            $editor.append($details);

            if ((!section || section === 'tickets') && (event.tickets || []).length) {
                var $tickets = $('<div>', {'class': 'mec-ai-event-editor-tickets'}).append($('<h4>').text(L.tickets));
                var $table = $('<div>', {'class': 'mec-ai-event-ticket-grid'});
                $.each(event.tickets, function (index, ticket) {
                    var $row = $('<div>', {'class': 'mec-ai-event-ticket-row'});
                    if (section) $row.append(eventEditorField(L.title, $('<input>', {type: 'text', 'data-ticket-field': 'name', 'data-ticket-index': index}).val(ticket.name || '')));
                    else $row.append($('<strong>').text(ticket.name || ''));
                    $row.append(eventEditorField(L.price, priceInput(ticket, index)));
                    $row.append(eventEditorField(L.capacity, $('<input>', {type: 'number', min: 0, step: 1, 'data-ticket-field': 'limit', 'data-ticket-index': index}).val(ticket.limit || '0'), section ? '' : L.capacity_hint));
                    $table.append($row);
                });
                $tickets.append($table);
                $editor.append($tickets);
            }

            return $editor;
        }

        function splitEventTerms(value) {
            return $.map(String(value || '').split(','), function (term) { term = $.trim(term); return term || null; });
        }

        function reviewedEventPayload() {
            if (!eventPreviewPayload || !eventPreviewPayload.event) return null;
            var payload = $.extend(true, {}, eventPreviewPayload);
            var event = payload.event;
            $eventContent.find('[data-event-field]').each(function () { event[$(this).data('eventField')] = $.trim($(this).val() || ''); });
            $eventContent.find('[data-event-term]').each(function () { event[$(this).data('eventTerm')] = splitEventTerms($(this).val()); });
            $eventContent.find('[data-event-flag]').each(function () { event[$(this).data('eventFlag')] = this.checked; });
            $eventContent.find('[data-event-html]').each(function () { event[$(this).data('eventHtml')] = $(this).html(); });
            $eventContent.find('[data-event-path]').each(function () {
                var parts = String($(this).data('eventPath')).split('.');
                if (!event[parts[0]] || typeof event[parts[0]] !== 'object') event[parts[0]] = {};
                event[parts[0]][parts[1]] = $.trim($(this).val() || '');
            });
            $eventContent.find('[data-ticket-field]').each(function () {
                var $field = $(this);
                var ticket = event.tickets[parseInt($field.data('ticketIndex'), 10)];
                if (ticket) ticket[$field.data('ticketField')] = $.trim($field.val() || '');
            });

            var $repeat = $eventContent.find('.mec-ai-repeat');
            if ($repeat.length) {
                var type = $repeat.find('[data-repeat="type"]').val();
                event.recurrence = type === 'none' ? {type: 'none'} : {
                    type: type,
                    interval: parseInt($repeat.find('[data-repeat="interval"]').val(), 10) || 1,
                    end_type: $repeat.find('[data-repeat="end_type"]').val(),
                    end_date: $repeat.find('[data-repeat="end_date"]').val() || '',
                    occurrences: parseInt($repeat.find('[data-repeat="occurrences"]').val(), 10) || 0,
                    weekdays: type === 'weekly' ? $repeat.find('[data-repeat-day]:checked').map(function () { return this.value; }).get() : []
                };
            }

            if ($eventContent.find('.mec-ai-schedule').length) {
                event.hourly_schedule = $eventContent.find('.mec-ai-schedule-row').map(function () {
                    var $row = $(this), item = {};
                    $row.find('[data-schedule-field]').each(function () { item[$(this).data('scheduleField')] = $.trim($(this).val() || ''); });
                    return item;
                }).get();
            }

            payload.include_image = eventImageIncluded;
            if (editingEvent) {
                payload.changes = {};
                $eventContent.find('[data-edit-section]:checked').each(function () {
                    var section = $(this).data('editSection');
                    if (section === 'date_time') {
                        payload.changes[section] = {};
                        $.each(['start_date', 'start_time', 'end_date', 'end_time', 'all_day'], function (_, key) { payload.changes[section][key] = event[key]; });
                    } else if (section === 'featured_image') payload.changes[section] = eventPreviewPayload.changes[section];
                    else payload.changes[section] = event[section];
                });
            }
            return payload;
        }

        // Plain text of saved HTML, one line per block. DOMParser never runs
        // scripts or loads images, so the saved markup stays inert.
        function htmlText(html) {
            var doc = new window.DOMParser().parseFromString(String(html || '').replace(/<\/(p|div|li|h[1-6]|blockquote|tr)>|<br\s*\/?>/gi, '$&\n'), 'text/html');
            return $.trim((doc.body.textContent || '').replace(/[ \t]*\n\s*/g, '\n'));
        }

        function labelled(pairs) {
            return $.map(pairs, function (pair) {
                if (pair[1] === '' || pair[1] === null || pair[1] === undefined) return null;
                return (pair[0] ? pair[0] + ': ' : '') + pair[1];
            });
        }

        function recurrenceText(r) {
            if (!r || r.type === 'none') return L.repeat_none;
            var types = {daily: L.repeat_daily, weekly: L.repeat_weekly, monthly: L.repeat_monthly, yearly: L.repeat_yearly};
            var units = {daily: L.repeat_unit_days, weekly: L.repeat_unit_weeks, monthly: L.repeat_unit_months, yearly: L.repeat_unit_years};
            if (!types[r.type]) return r.type;
            var lines = [types[r.type]];
            if (r.interval > 1) lines.push(L.repeat_every + ' ' + r.interval + ' ' + units[r.type]);
            if (r.end_type === 'date') lines.push(L.repeat_ends + ': ' + r.end_date);
            else if (r.end_type === 'occurrences') lines.push(L.repeat_ends + ': ' + r.occurrences + ' ' + L.repeat_occurrences);
            else lines.push(L.repeat_ends + ': ' + L.repeat_end_never);
            return lines.join('\n');
        }

        // The saved value of one section, as text a person can compare.
        function currentText(section, current) {
            var value = current[section];
            if (section === 'content') return htmlText(value);
            if (section === 'date_time') {
                var side = function (key) { return $.trim((current[key + '_date'] || '') + (current.all_day ? '' : ' ' + timeLabel(current[key + '_time']))); };
                return labelled([[L.starts, side('start')], [L.ends, side('end')], ['', current.all_day ? L.all_day : '']]).join('\n');
            }
            if (section === 'recurrence') return recurrenceText(value);
            if (section === 'location') return labelled([['', value.name], [L.address, value.address], [L.latitude, value.latitude], [L.longitude, value.longitude]]).join('\n');
            if (section === 'organizer') return labelled([['', value.name], [L.email, value.email], [L.phone, value.tel], [L.website, value.url]]).join('\n');
            if (section === 'hourly_schedule') return $.map(value || [], function (item) {
                return timeLabel(item.start_time) + ' – ' + timeLabel(item.end_time) + '  ' + item.title + (item.description ? ' — ' + item.description : '');
            }).join('\n');
            if (section === 'tickets') return $.map(value || [], function (ticket) {
                var price = L.currency_sign ? (L.currency_position === 'after' ? ticket.price + ' ' + L.currency_sign : L.currency_sign + ticket.price) : ticket.price;
                return [ticket.name].concat(labelled([[L.price, price], [L.capacity, ticket.limit]])).join(' · ');
            }).join('\n');
            return value === null || value === undefined ? '' : String(value);
        }

        function currentValue(section, current) {
            var value = current[section];
            var $box = $('<div>', {'class': 'mec-ai-edit-value'});
            if (section === 'featured_image' && value) return $box.append($('<img>', {src: value, alt: L.featured_image}));
            if (/^(categories|tags|labels)$/.test(section) && (value || []).length) {
                $.each(value, function (_, term) { $box.append($('<span>', {'class': 'mec-ai-edit-term'}).text(term)); });
                return $box.addClass('is-terms');
            }
            var text = section === 'featured_image' || /^(categories|tags|labels)$/.test(section) ? '' : currentText(section, current);
            return $box.text(text || L.not_set).toggleClass('is-empty', !text);
        }

        function renderEventChanges(payload, current, image, warnings) {
            var event = payload.event;
            $eventContent.empty();
            $.each(payload.changes, function (section, change) {
                var label = ({content: L.description, date_time: L.date_time, recurrence: L.repeats})[section] || L[section];
                var $section = $('<section>', {'class': 'mec-ai-edit-section', 'data-section': section});
                var $check = $('<input>', {type: 'checkbox', 'data-edit-section': section, checked: true});
                var $state = $('<span>', {'class': 'mec-ai-edit-state', 'aria-live': 'polite'}).text(L.change_selected);
                $section.append($('<div>', {'class': 'mec-ai-edit-head'}).append($('<h3>').append($('<label>').append($check).append($('<span>').text(label)))).append($state));
                $section.append($('<div>', {'class': 'mec-ai-edit-current'}).append($('<span>', {'class': 'mec-ai-edit-label'}).text(L.current_value)).append(currentValue(section, current)));
                var $proposed = $('<div>', {'class': 'mec-ai-edit-proposed'}).append($('<span>', {'class': 'mec-ai-edit-label'}).text(L.proposed_value));
                if (section === 'featured_image') {
                    if (change.action === 'remove') $proposed.append($('<p>').text(L.remove_featured_image));
                    else if (image.url) $proposed.append($('<img>', {src: image.url, alt: image.alt_text || event.title}));
                    else $proposed.append($('<p>').text(L.keep_existing_image));
                } else if (section === 'hourly_schedule') $proposed.append(scheduleEditor(event.hourly_schedule));
                else $proposed.append(renderEventEditor(event, section));
                $section.append($proposed);
                $check.on('change', function () {
                    $section.toggleClass('is-deselected', !this.checked);
                    $state.text(this.checked ? L.change_selected : L.change_skipped);
                    $proposed.find(':input').prop('disabled', !this.checked);
                    $proposed.find('[contenteditable]').attr('contenteditable', this.checked ? 'true' : 'false');
                });
                $eventContent.append($section);
            });
            if ((warnings || []).length) {
                var $warnings = $('<div>', {'class': 'mec-ai-event-warnings'});
                $.each(warnings, function (_, warning) { $warnings.append($('<p>').text(warning)); });
                $eventContent.append($warnings);
            }
            initPickers($eventContent);
            $eventPreview.prop('hidden', false)[0].scrollIntoView({behavior: 'smooth', block: 'start'});
        }

        function renderEventPreview(payload, image, warnings) {
            var event = payload.event || {};
            eventImageIncluded = !!(image && image.url);
            $eventContent.empty();
            $eventContent.append(renderEventEditor(event));

            if (image && image.url) {
                var $image = $('<section>', {'class': 'mec-ai-event-image-panel'}).append($('<h3>').text(L.featured_image));
                var $figure = $('<figure>', {'class': 'mec-ai-event-image'}).append($('<img>', {src: image.url, alt: image.alt_text || event.title || ''}));
                var $removed = $('<p>', {'class': 'mec-ai-event-image-removed', hidden: true}).text(L.image_removed);
                var $toggle = $('<button>', {type: 'button', 'class': 'button mec-ai-event-image-toggle'}).text(L.remove_image);
                $toggle.on('click', function () {
                    eventImageIncluded = !eventImageIncluded;
                    $figure.prop('hidden', !eventImageIncluded);
                    $removed.prop('hidden', eventImageIncluded);
                    $toggle.text(eventImageIncluded ? L.remove_image : L.keep_image);
                });
                $image.append($figure).append($removed).append($toggle);
                $eventContent.append($image);
            }

            if ((event.hourly_schedule || []).length) {
                $eventContent.append($('<section>', {'class': 'mec-ai-event-list'}).append($('<h3>').text(L.hourly_schedule)).append(scheduleEditor(event.hourly_schedule)));
            }
            if ((warnings || []).length) {
                var $warnings = $('<div>', {'class': 'mec-ai-event-warnings'});
                $.each(warnings, function (_, warning) { $warnings.append($('<p>').text(warning)); });
                $eventContent.append($warnings);
            }
            initPickers($eventContent);
            $eventPreview.prop('hidden', false)[0].scrollIntoView({behavior: 'smooth', block: 'start'});
        }

        $eventContent.on('input', 'input.is-invalid', function () { $(this).removeClass('is-invalid').removeAttr('aria-invalid'); });

        $eventContent.on('click', '.mec-ai-schedule-remove', function () {
            var $list = $(this).closest('.mec-ai-schedule');
            $(this).closest('.mec-ai-schedule-row').remove();
            if (!$list.children().length) $list.append($('<p>', {'class': 'mec-ai-schedule-empty'}).text(L.schedule_empty));
        });

        function setButtonLoading($button, loading, html) { $button.prop('disabled', loading).toggleClass('is-loading', loading); if (!loading && html) $button.html(html); }

        function renderCategoryResults(response) {
            var $wrap = $('<div>');
            var created = response.created || [];
            var skipped = response.skipped || [];
            var failed = response.failed || [];
            if (created.length) {
                var $created = $('<p>').append($('<strong>').text(mec_ai_task_runner.created + ' (' + created.length + '): '));
                $.each(created, function (index, item) { if (index) $created.append(document.createTextNode(', ')); $created.append($('<a>', {href: item.edit_url}).text(item.name)); });
                $wrap.append($created);
            }
            if (skipped.length) $wrap.append($('<p>').append($('<strong>').text(mec_ai_task_runner.skipped + ' (' + skipped.length + '): ')).append(document.createTextNode(skipped.join(', '))));
            if (failed.length) $wrap.append($('<p>').append($('<strong>').text(mec_ai_task_runner.failed + ' (' + failed.length + '): ')).append(document.createTextNode($.map(failed, function (item) { return item.name + ': ' + item.message; }).join('; '))));
            $.each(response.warnings || [], function (_, warning) { $wrap.append($('<p>').text(warning)); });
            $result.empty().append($wrap).removeClass('is-success is-error').addClass(failed.length ? 'is-error' : 'is-success');
        }

        function renderEventResult(response) {
            var $wrap = $('<p>');
            if (response.event && response.event.edit_url) $wrap.append($('<strong>').text(response.message || '')).append(' ').append($('<a>', {href: response.event.edit_url}).text(response.event.title));
            else $wrap.text(response.message || mec_ai_task_runner.error);
            $.each(response.warnings || [], function (_, warning) { $wrap.append($('<br>')).append(document.createTextNode(warning)); });
            $result.empty().append($wrap).removeClass('is-error').addClass('is-success');
        }

        function hasPreview() {
            return (!$categoryPreview.prop('hidden') && $categoryList.children().length > 0)
                || (!$termPreview.prop('hidden') && $termList.children().length > 0)
                || (!$eventPreview.prop('hidden') && $eventContent.children().length > 0);
        }

        function busy() {
            return generationPending || termsPending || imagePending || $createCategories.hasClass('is-loading') || $createEvent.hasClass('is-loading');
        }

        $tasks.on('change', function () {
            var next = option().val();
            if (activeTask && next !== activeTask && hasPreview() && !window.confirm(mec_ai_task_runner.discard_preview_confirm || 'Switching the task discards the current preview. Continue?')) {
                $tasks.filter('[value="' + activeTask + '"]').prop('checked', true);
                return;
            }
            showTask();
        });
        showTask();

        var generationRequest = 0;
        var activeRequest = null;
        var progressTimer = null;

        function stopProgress() {
            if (progressTimer) window.clearInterval(progressTimer);
            progressTimer = null;
            activeRequest = null;
            $notice.removeClass('is-progress');
        }

        // While the AI works: what is happening, how long it has taken, and a
        // way out. Long briefs and image generation can take a minute or more.
        function startProgress(request) {
            var started = Date.now();
            activeRequest = request;
            $notice.removeClass('is-error is-success').addClass('is-progress').empty()
                .append($('<span>', {'class': 'mec-ai-progress-text'}).text(mec_ai_task_runner.generating))
                .append($('<span>', {'class': 'mec-ai-progress-time', 'aria-hidden': 'true'}).text('0s'))
                .append($('<button>', {type: 'button', 'class': 'mec-ai-progress-cancel'}).text(mec_ai_task_runner.cancel));
            progressTimer = window.setInterval(function () {
                var seconds = Math.round((Date.now() - started) / 1000);
                $notice.find('.mec-ai-progress-time').text(seconds + 's');
                if (seconds === 20) $notice.find('.mec-ai-progress-text').text(mec_ai_task_runner.generating_slow);
            }, 1000);
        }

        function endGeneration() {
            stopProgress();
            generationPending = false;
            $submit.prop('disabled', false).removeClass('is-loading').html(defaultSubmitHtml);
            showTask();
        }

        $root.on('click', '.mec-ai-progress-cancel', function () {
            if (!generationPending) return;
            var request = activeRequest;
            generationRequest++;
            previewVersion++;
            endGeneration();
            if (request && request.abort) request.abort();
            setNotice('', mec_ai_task_runner.generation_canceled);
        });

        function generatePreview(event) {
            event.preventDefault();
            if (generationPending || termsPending || (option().data('status') || '') !== 'generate_preview') return;
            var currentTask = option().val();
            var $prompt = taxonomyTasks[currentTask] ? $root.find('#mec_ai_' + currentTask + '_prompt') : (/^(create|edit)_event$/.test(currentTask) ? $root.find('.mec-ai-event-prompt') : $root.find('#mec_ai_category_prompt'));
            if (!$prompt.length || !$.trim($prompt.val() || '')) { setNotice('error', taxonomyTasks[currentTask] ? mec_ai_task_runner.taxonomy_prompt_required : (currentTask === 'create_event' ? mec_ai_task_runner.event_prompt_required : mec_ai_task_runner.prompt_required)); $prompt.trigger('focus'); return; }
            clearPreviews(true);
            var version = previewVersion;
            generationPending = true;
            setNotice('', '');
            $submit.prop('disabled', true).addClass('is-loading');
            var formData = $form.is('form') ? $form.serialize() : $form.find(':input').serialize();
            var requestId = ++generationRequest;
            var request = $.post(mec_ai_task_runner.ajax_url, formData + '&action=mec_ai_generate_task_preview&nonce=' + encodeURIComponent(mec_ai_task_runner.nonce));
            startProgress(request);
            request.done(function (response) {
                if (version !== previewVersion) return;
                if (!response || !response.success || !response.payload) { setNotice('error', (response && response.message) || mec_ai_task_runner.error); return; }
                if (/^(create|edit)_event$/.test(currentTask)) {
                    eventPreviewToken = response.preview_token || ''; eventPreviewPayload = response.payload;
                    if (editingEvent) renderEventChanges(response.payload, response.current, response.image || {}, response.warnings || []);
                    else renderEventPreview(response.payload, response.image || {}, response.warnings || []);
                }
                else if (taxonomyTasks[currentTask]) renderTermPreview(response);
                else renderCategoryPreview(response.payload, response.duplicate_names || []);
                setNotice('success', response.message || mec_ai_task_runner.preview_ready);
            }).fail(function () { if (version === previewVersion) setNotice('error', mec_ai_task_runner.error); }).always(function () { if (requestId === generationRequest) endGeneration(); });
        }

        $form.on('submit', generatePreview);

        $root.on('click', '.mec-ai-regenerate', function () {
            if (busy()) return;
            $submit.first().trigger('click');
        });

        $root.on('click', '.mec-ai-discard', function () {
            if (busy()) return;
            clearPreviews(true);
            setNotice('', '');
            showTask();
            var $panel = $form.find('.mec-ai-task-panel.is-active');
            var target = $panel.find('textarea').get(0);
            if (target && target.focus) target.focus({preventScroll: true});
            ($panel.closest('.sec').get(0) || $form.get(0)).scrollIntoView({behavior: 'smooth', block: 'start'});
        });
        $form.on('click', '.mec-ai-generate-preview', generatePreview);

        $createCategories.on('click', function () {
            var payload = categoryPayload();
            if (!payload.categories.length) { applyError($categoryPreview, mec_ai_task_runner.select_category); return; }
            setNotice('', '');
            $result.empty().removeClass('is-success is-error');
            setButtonLoading($createCategories, true);
            $.post(mec_ai_task_runner.ajax_url, {action: 'mec_ai_apply_task_preview', nonce: mec_ai_task_runner.nonce, task_type: 'create_category', payload: JSON.stringify(payload)}).done(function (response) {
                if (response && response.success) { renderCategoryResults(response); $categoryPreview.prop('hidden', true); $categoryList.empty(); }
                else applyError($categoryPreview, response && response.message);
            }).fail(function () { applyError($categoryPreview); }).always(function () { setButtonLoading($createCategories, false, defaultCategoryHtml); });
        });

        $createEvent.on('click', function () {
            if (!eventPreviewToken) { applyError($eventPreview, mec_ai_task_runner.event_preview_required); return; }
            // An invalid email would be dropped silently by the server: stop here and say so.
            var $invalid = $eventContent.find('input[type="email"]:enabled').filter(function () { var v = $.trim(this.value); return v !== '' && (!this.checkValidity() || !/^[^\s@]+@[^\s@]+\.[a-z0-9-]{2,}$/i.test(v)); }).first();
            if ($invalid.length) {
                $invalid.addClass('is-invalid').attr('aria-invalid', 'true').trigger('focus');
                applyError($eventPreview, mec_ai_task_runner.invalid_email);
                return;
            }
            var payload = reviewedEventPayload();
            if (!payload) { applyError($eventPreview, mec_ai_task_runner.event_preview_required); return; }
            if (editingEvent && !Object.keys(payload.changes).length) { applyError($eventPreview, mec_ai_task_runner.select_event_changes); return; }
            var version = previewVersion;
            setNotice('', '');
            $result.empty().removeClass('is-success is-error');
            setButtonLoading($createEvent, true);
            $.post(mec_ai_task_runner.ajax_url, {action: 'mec_ai_apply_task_preview', nonce: mec_ai_task_runner.nonce, task_type: editingEvent ? 'edit_event' : 'create_event', event_id: editingEvent, preview_token: eventPreviewToken, payload: JSON.stringify(payload)}).done(function (response) {
                if (version !== previewVersion) return;
                if (response && response.success) {
                    if (editingEvent && response.event && response.event.edit_url) $root.data('mecAiSavedUrl', response.event.edit_url);
                    if (editingEvent && window.mecEventEditorDirty && window.mecEventEditorDirty.clear) window.mecEventEditorDirty.clear();
                    if ($root.data('redirectOnCreate') && !(response.warnings || []).length && response.event && response.event.edit_url) {
                        window.location.assign(response.event.edit_url);
                        return;
                    }

                    renderEventResult(response);
                    $eventPreview.prop('hidden', true);
                    $eventContent.empty();
                    eventPreviewToken = '';
                    eventPreviewPayload = null;
                }
                else applyError($eventPreview, response && response.message);
            }).fail(function () { if (version === previewVersion) applyError($eventPreview); }).always(function () { if (version === previewVersion) setButtonLoading($createEvent, false, defaultEventHtml); });
        });

        $root.on('click', '.mec-ai-category-icon-picker', function () {
            var $button = $(this);
            var $target = $button.closest('.mec-ai-category-fields').find('.mec-ai-category-icon');
            var template = $root.find('.mec-ai-icon-picker-template').html();
            if (!template) return;
            var $picker = $(template);
            $('body').append($picker);
            function closePicker() { $picker.remove(); $button.trigger('focus'); }
            $picker.find('.mec-ai-icon-choice').on('click', function () { var icon = $(this).data('icon'); $target.val(icon).trigger('change'); $button.find('.mec-ai-icon-preview').attr('class', 'mec-ai-icon-preview ' + icon); $button.find('.mec-ai-icon-class').text(icon); closePicker(); });
            $picker.find('.mec-ai-close-icon-picker').on('click', closePicker);
            $picker.on('click', function (event) { if (event.target === this) closePicker(); });
            $picker.on('keydown', function (event) {
                if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); closePicker(); return; }
                if (event.key !== 'Tab') return;
                var $focusable = $picker.find('button, input').filter(':visible');
                if (!$focusable.length) return;
                var first = $focusable.get(0), last = $focusable.get($focusable.length - 1);
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
            });
            $picker.find('.mec-ai-icon-search').on('input', function () { var query = String($(this).val() || '').toLowerCase(); $picker.find('.mec-ai-icon-choice').each(function () { $(this).toggle(!query || String($(this).data('icon')).toLowerCase().indexOf(query) !== -1); }); }).trigger('focus');
        });

        $root.data('mecAiReset', function () {
            if ($form.is('form')) $form[0].reset();
            else $form.find('textarea').val('');
            clearPreviews(true);
            setButtonLoading($createEvent, false, defaultEventHtml);
            setNotice('', '');
            showTask();
        });
        });

        $('.mec-ai-event-modal').each(function () {
            var $modal = $(this);
            var modalId = $modal.attr('id');
            var $trigger = $('[data-mec-ai-modal="' + modalId + '"]');
            if (!$.fn.dialog || !$trigger.length) return;
            var $notice = $();

            $modal.dialog({
                autoOpen: false,
                modal: true,
                width: 720,
                maxHeight: Math.round(window.innerHeight * 0.88),
                position: {my: 'center top', at: 'center top+5%', of: window, collision: 'fit'},
                dialogClass: 'mec-ai-dialog mec-ds mec-ai-v2',
                classes: {'ui-dialog': 'mec-ai-dialog mec-ds mec-ai-v2'},
                // the overlay is not the dialog's next sibling on the event editor (TinyMCE adds nodes), so it is tagged here
                open: function () { $('.ui-widget-overlay').last().addClass('mec-ai-overlay'); },
                close: function () {
                    var $runner = $modal.find('.mec-ai-runner');
                    if ($runner.data('mecAiSavedUrl')) { window.location.assign($runner.data('mecAiSavedUrl')); return; }
                    var reset = $runner.data('mecAiReset');
                    if (reset) reset();
                },
                beforeClose: function () { return !$modal.find('.mec-ai-create-event').hasClass('is-loading'); },
            });
            $trigger.on('click', function () {
                if ($modal.find('.mec-ai-runner').data('eventId') && (!window.mecEventEditorDirty || window.mecEventEditorDirty.isDirty())) {
                    // role="alert" is read out again each time the node is re-added
                    $notice.remove();
                    $notice = $('<p>', {'class': 'mec-ai-save-first', role: 'alert'}).text(mec_ai_task_runner.save_event_first).insertAfter($trigger);
                    return;
                }
                $notice.remove();
                $modal.dialog('option', 'maxHeight', Math.round(window.innerHeight * 0.88));
                $modal.dialog('open');
            });
            var resizeTimer = null;
            $(window).on('resize', function () {
                window.clearTimeout(resizeTimer);
                resizeTimer = window.setTimeout(function () {
                    if (!$modal.dialog('isOpen')) return;
                    $modal.dialog('option', 'maxHeight', Math.round(window.innerHeight * 0.88));
                    $modal.dialog('option', 'position', {my: 'center top', at: 'center top+5%', of: window, collision: 'fit'});
                }, 150);
            });
        });
    });
}(jQuery));
