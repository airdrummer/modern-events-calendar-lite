/**
 * MEC creation wizards (Add Event / Add Shortcode).
 *
 * A small step engine shared by both wizards. Each wizard is a
 * `.mec-wz[data-wizard]` element rendered by app/features/popup/*.php with a
 * JSON config (<script type="application/json" class="mec-wz-config">).
 * The engine handles opening/closing, step navigation (incl. skipped steps),
 * validation hooks, the review step, the AJAX submit and the done screen.
 * The server endpoints and field names are the existing ones
 * (mec_popup_event / mec_popup_shortcode), so saving is unchanged.
 */
(function ($) {
    'use strict';

    function qs(root, sel) { return root.querySelector(sel); }
    function qsa(root, sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); }
    function txt(s) { return s == null ? '' : String(s); }

    var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

    /* ------------------------------------------------------------------ */
    function Wizard(root, hooks) {
        // Out of whatever it was printed in (on list pages that is the posts
        // filter <form>, whose submit would otherwise carry these fields).
        if (root.parentNode !== document.body) document.body.appendChild(root);

        this.root = root;
        this.hooks = hooks || {};
        this.cfg = {};

        var cfgEl = qs(root, 'script.mec-wz-config');
        if (cfgEl) {
            try { this.cfg = JSON.parse(cfgEl.textContent || '{}'); } catch (e) { this.cfg = {}; }
        }

        this.i18n = this.cfg.i18n || {};
        this.dialog = qs(root, '.mec-wz__dialog');
        this.body = qs(root, '.mec-wz__body');
        this.steps = qsa(root, '.mec-wz__step[data-wz-step]:not(.mec-wz__step--done)');
        this.doneStep = qs(root, '.mec-wz__step--done');
        this.navItems = qsa(root, '.mec-wz__steps li[data-wz-nav]');
        this.btnNext = qs(root, '[data-wz-next]');
        this.btnBack = qs(root, '[data-wz-back]');
        this.foot = qs(root, '.mec-wz__foot');
        this.counter = qs(root, '[data-wz-counter]');
        this.bar = qs(root, '.mec-wz__progress i');
        this.alert = qs(root, '.mec-wz__alert');

        this.current = null;
        this.reached = 0;
        this.finished = false;
        this.lastTrigger = null;

        this.bind();
        if (this.hooks.init) this.hooks.init(this);
    }

    Wizard.prototype.visible = function () {
        var self = this;
        return this.steps.filter(function (s) {
            return !(self.hooks.skip && self.hooks.skip(s.getAttribute('data-wz-step'), self));
        });
    };

    Wizard.prototype.bind = function () {
        var self = this;

        qsa(this.root, '[data-wz-close]').forEach(function (el) {
            el.addEventListener('click', function (e) { e.preventDefault(); self.close(); });
        });

        if (this.btnNext) this.btnNext.addEventListener('click', function (e) { e.preventDefault(); self.next(); });
        if (this.btnBack) this.btnBack.addEventListener('click', function (e) { e.preventDefault(); self.back(); });

        this.navItems.forEach(function (li) {
            var btn = qs(li, 'button');
            if (!btn) return;
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                if (li.classList.contains('is-done')) self.goTo(li.getAttribute('data-wz-nav'));
            });
        });

        qsa(this.root, '[data-wz-goto]').forEach(function (btn) {
            btn.addEventListener('click', function (e) { e.preventDefault(); self.goTo(btn.getAttribute('data-wz-goto')); });
        });

        // Segmented controls switch their panes.
        qsa(this.root, '[data-wz-seg]').forEach(function (seg) {
            var name = seg.getAttribute('data-wz-seg');
            qsa(seg, 'input[type="radio"]').forEach(function (r) {
                r.addEventListener('change', function () { self.syncPanes(name); });
            });
            self.syncPanes(name);
        });

        // Clear an error as soon as the field changes.
        this.root.addEventListener('input', function (e) {
            var f = e.target.closest ? e.target.closest('.mec-wz-field') : null;
            if (f) f.classList.remove('has-error');
        });

        this.root.addEventListener('keydown', function (e) {
            if (!self.root.classList.contains('is-open')) return;

            if (e.key === 'Escape') { e.preventDefault(); self.close(); return; }

            if (e.key === 'Enter' && !e.shiftKey && !self.finished) {
                var t = e.target;
                var tag = t.tagName;
                if (tag === 'TEXTAREA' || tag === 'BUTTON' || tag === 'A' || t.getAttribute('data-wz-noenter') !== null) return;
                e.preventDefault();
                self.next();
                return;
            }

            if (e.key === 'Tab') self.trapFocus(e);
        });
    };

    Wizard.prototype.syncPanes = function (name) {
        var checked = qs(this.root, '[data-wz-seg="' + name + '"] input:checked');
        var value = checked ? checked.value : '';
        qsa(this.root, '[data-wz-pane-of="' + name + '"]').forEach(function (p) {
            p.classList.toggle('is-active', p.getAttribute('data-wz-pane') === value);
        });
    };

    Wizard.prototype.trapFocus = function (e) {
        var items = qsa(this.dialog, FOCUSABLE).filter(function (el) { return el.offsetParent !== null; });
        if (!items.length) return;
        var first = items[0], last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    };

    Wizard.prototype.open = function (trigger) {
        if (this.root.parentNode !== document.body) document.body.appendChild(this.root);
        if (this.finished) this.reset();

        this.lastTrigger = trigger || null;
        this.root.classList.add('is-open');
        this.root.setAttribute('aria-hidden', 'false');
        document.body.classList.add('mec-wz-lock');

        if (!this.current) this.show(0);
        else this.show(this.indexOf(this.current));
    };

    Wizard.prototype.close = function () {
        this.root.classList.remove('is-open');
        this.root.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('mec-wz-lock');

        if (this.hooks.close) this.hooks.close(this);
        if (this.lastTrigger && this.lastTrigger.focus) this.lastTrigger.focus();

        // A list page shows the new item only after a reload.
        if (this.created && this.cfg.reloadOnClose) window.location.reload();
    };

    Wizard.prototype.indexOf = function (id) {
        var vis = this.visible();
        for (var i = 0; i < vis.length; i++) if (vis[i].getAttribute('data-wz-step') === id) return i;
        return 0;
    };

    Wizard.prototype.show = function (i) {
        var vis = this.visible();
        if (i < 0) i = 0;
        if (i > vis.length - 1) i = vis.length - 1;

        var step = vis[i];
        var id = step.getAttribute('data-wz-step');
        var self = this;

        this.current = id;
        this.reached = Math.max(this.reached, i);
        this.clearAlert();

        this.steps.forEach(function (s) { s.classList.toggle('is-active', s === step); });
        if (this.doneStep) this.doneStep.classList.remove('is-active');
        if (this.foot) this.foot.classList.remove('is-hidden');

        var visIds = vis.map(function (s) { return s.getAttribute('data-wz-step'); });
        this.navItems.forEach(function (li) {
            var nid = li.getAttribute('data-wz-nav');
            var idx = visIds.indexOf(nid);
            li.classList.toggle('is-skipped', idx === -1);
            li.classList.toggle('is-current', idx === i);
            li.classList.toggle('is-done', idx !== -1 && idx < i);
            li.classList.toggle('is-reachable', idx !== -1 && idx <= self.reached);
            var btn = qs(li, 'button');
            if (btn) {
                if (idx === i) btn.setAttribute('aria-current', 'step'); else btn.removeAttribute('aria-current');
            }
        });

        // Steps the user already passed stay clickable even when they are
        // "ahead" of the current one after going back.
        this.navItems.forEach(function (li) {
            var idx = visIds.indexOf(li.getAttribute('data-wz-nav'));
            if (idx !== -1 && idx > i && idx <= self.reached) li.classList.add('is-done');
        });

        if (this.counter) this.counter.textContent = txt(this.i18n.stepOf || 'Step %1$s of %2$s').replace('%1$s', i + 1).replace('%2$s', vis.length);
        if (this.bar) this.bar.style.width = Math.round(((i + 1) / vis.length) * 100) + '%';

        if (this.btnBack) this.btnBack.classList.toggle('is-hidden', i === 0);

        var last = (i === vis.length - 1);
        if (this.btnNext) {
            this.btnNext.classList.toggle('mec-wz-btn--create', last);
            this.btnNext.classList.toggle('mec-wz-btn--primary', !last);
            var label = qs(this.btnNext, '[data-wz-next-label]');
            if (label) label.textContent = last ? txt(this.i18n.create || 'Create') : txt(this.i18n.next || 'Continue');
        }

        if (this.hooks.enter) this.hooks.enter(id, this);

        if (this.body) this.body.scrollTop = 0;

        // Focus the first field of the step (not the buttons).
        window.setTimeout(function () {
            var f = qs(step, 'input:not([type="hidden"]):not([type="radio"]):not([type="checkbox"]):not([disabled]), select:not([disabled]), textarea:not([disabled])');
            if (f && f.offsetParent !== null) f.focus({ preventScroll: true });
            else if (self.dialog) self.dialog.focus({ preventScroll: true });
        }, 30);
    };

    Wizard.prototype.next = function () {
        if (this.finished) return;

        var vis = this.visible();
        var i = this.indexOf(this.current);

        this.clearErrors();
        if (this.hooks.validate && this.hooks.validate(this.current, this) === false) return;

        if (i >= vis.length - 1) return this.submit();
        this.show(i + 1);
    };

    Wizard.prototype.back = function () {
        var i = this.indexOf(this.current);
        if (i > 0) this.show(i - 1);
    };

    Wizard.prototype.goTo = function (id) {
        var i = this.indexOf(id);
        if (i <= this.reached) this.show(i);
    };

    /* field helpers ----------------------------------------------------- */
    Wizard.prototype.field = function (name) {
        return qs(this.root, '[data-wz-field="' + name + '"]');
    };

    Wizard.prototype.fail = function (name, message) {
        var f = this.field(name);
        if (!f) return false;
        f.classList.add('has-error');
        var err = qs(f, '.mec-wz-error');
        if (err && message) err.textContent = message;
        var input = qs(f, 'input, select, textarea');
        if (input) input.focus();
        return false;
    };

    Wizard.prototype.clearErrors = function () {
        qsa(this.root, '.mec-wz-field.has-error').forEach(function (f) { f.classList.remove('has-error'); });
    };

    Wizard.prototype.showAlert = function (message) {
        if (!this.alert) return;
        this.alert.textContent = message;
        this.alert.classList.add('is-visible');
    };

    Wizard.prototype.clearAlert = function () {
        if (!this.alert) return;
        this.alert.textContent = '';
        this.alert.classList.remove('is-visible');
    };

    Wizard.prototype.value = function (sel) {
        var el = qs(this.root, sel);
        if (!el) return '';
        if ((el.type === 'radio' || el.type === 'checkbox')) {
            var c = qs(this.root, sel + ':checked');
            return c ? c.value : '';
        }
        return el.value;
    };

    /* submit ------------------------------------------------------------- */
    Wizard.prototype.collect = function () {
        var fd = new FormData();
        qsa(this.root, 'input[name], select[name], textarea[name]').forEach(function (el) {
            if (el.disabled) return;
            if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) return;
            if (el.tagName === 'SELECT' && el.multiple) {
                qsa(el, 'option').forEach(function (o) { if (o.selected) fd.append(el.name, o.value); });
                return;
            }
            fd.append(el.name, el.value);
        });
        return fd;
    };

    Wizard.prototype.submit = function () {
        var self = this;
        if (this.busy) return;

        if (this.hooks.beforeSubmit) this.hooks.beforeSubmit(this);

        var fd = this.collect();
        fd.append('action', this.cfg.action);
        fd.append('_mecnonce', this.cfg.nonce);

        this.busy = true;
        if (this.btnNext) this.btnNext.classList.add('is-busy');
        this.clearAlert();

        window.fetch(this.cfg.ajaxurl, { method: 'POST', credentials: 'same-origin', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && (res.success === 1 || res.success === true)) {
                    self.finished = true;
                    self.created = true;
                    if (self.hooks.success) self.hooks.success(res, self);
                    self.showDone();
                } else {
                    var code = res && res.code ? ' (' + res.code + ')' : '';
                    self.showAlert(txt(self.i18n.failed || 'Could not save. Please try again.') + code);
                }
            })
            ['catch'](function () {
                self.showAlert(txt(self.i18n.network || 'The request failed. Check your connection and try again.'));
            })
            .then(function () {
                self.busy = false;
                if (self.btnNext) self.btnNext.classList.remove('is-busy');
            });
    };

    Wizard.prototype.showDone = function () {
        this.steps.forEach(function (s) { s.classList.remove('is-active'); });
        if (this.doneStep) this.doneStep.classList.add('is-active');
        if (this.foot) this.foot.classList.add('is-hidden');
        this.navItems.forEach(function (li) {
            if (!li.classList.contains('is-skipped')) { li.classList.add('is-done'); li.classList.remove('is-current'); }
        });
        if (this.counter) this.counter.textContent = txt(this.i18n.done || 'Done');
        if (this.bar) this.bar.style.width = '100%';
        var first = this.doneStep ? qs(this.doneStep, 'a, button') : null;
        if (first) first.focus({ preventScroll: true });
    };

    Wizard.prototype.reset = function () {
        qsa(this.root, 'input, select, textarea').forEach(function (el) {
            if (el.type === 'checkbox' || el.type === 'radio') el.checked = el.defaultChecked;
            else if (el.tagName === 'SELECT') qsa(el, 'option').forEach(function (o) { o.selected = o.defaultSelected; });
            else if (el.type !== 'hidden' || el.hasAttribute('data-wz-reset')) el.value = el.defaultValue;
        });
        var self = this;
        qsa(this.root, '[data-wz-seg]').forEach(function (seg) { self.syncPanes(seg.getAttribute('data-wz-seg')); });

        this.finished = false;
        this.current = null;
        this.reached = 0;
        this.clearErrors();
        this.clearAlert();
        if (this.hooks.reset) this.hooks.reset(this);
    };

    /* ================================================================== */
    /* Add Event                                                           */
    /* ================================================================== */
    var EventHooks = {
        init: function (wz) {
            var root = wz.root;

            // all-day hides the time inputs
            var allday = qs(root, '#mec_wz_allday');
            var syncAllday = function () {
                qsa(root, '[data-wz-time]').forEach(function (el) { el.classList.toggle('is-hidden', allday && allday.checked); });
            };
            if (allday) { allday.addEventListener('change', syncAllday); syncAllday(); }
            wz._syncAllday = syncAllday;

            // keep the end on or after the start
            var sd = qs(root, '#mec_wz_start_date'), ed = qs(root, '#mec_wz_end_date');
            if (sd && ed) sd.addEventListener('change', function () { if (!ed.value || ed.value < sd.value) ed.value = sd.value; });

            // custom colour
            var custom = qs(root, '#mec_wz_color_custom');
            var customRadio = qs(root, '#mec_wz_color_custom_radio');
            if (custom && customRadio) {
                custom.addEventListener('input', function () {
                    customRadio.value = custom.value.replace('#', '');
                    customRadio.checked = true;
                    var dot = qs(root, '[data-wz-custom-dot]');
                    if (dot) dot.style.background = custom.value;
                });
            }

            // new category
            var addBtn = qs(root, '[data-wz-add-category]');
            var addInput = qs(root, '#mec_wz_new_category');
            var addCategory = function () {
                var name = addInput ? addInput.value.trim() : '';
                if (!name) { if (addInput) addInput.focus(); return; }

                var fd = new FormData();
                fd.append('action', 'mec_popup_event_category');
                fd.append('category', name);
                fd.append('_mecnonce', wz.cfg.nonce);
                addBtn.classList.add('is-busy');

                window.fetch(wz.cfg.ajaxurl, { method: 'POST', credentials: 'same-origin', body: fd })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (!res || !res.success) return;
                        var chips = qs(root, '[data-wz-chips]');
                        var label = document.createElement('label');
                        label.className = 'mec-wz-chip';
                        var input = document.createElement('input');
                        input.type = 'checkbox';
                        input.name = 'tax_input[mec_category][]';
                        input.value = res.id;
                        input.checked = true;
                        var span = document.createElement('span');
                        span.innerHTML = wz.cfg.checkIcon || '';
                        span.appendChild(document.createTextNode(res.name));
                        label.appendChild(input);
                        label.appendChild(span);
                        if (chips) chips.insertBefore(label, chips.firstChild);
                        var empty = qs(root, '[data-wz-chips-empty]');
                        if (empty) empty.classList.add('is-hidden');
                        addInput.value = '';
                    })
                    .then(function () { addBtn.classList.remove('is-busy'); });
            };
            if (addBtn) addBtn.addEventListener('click', function (e) { e.preventDefault(); addCategory(); });
            if (addInput) addInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); addCategory(); }
            });

            // featured image (WordPress media library)
            var pick = qs(root, '[data-wz-image-pick]');
            var remove = qs(root, '[data-wz-image-remove]');
            var hidden = qs(root, '#mec_wz_featured_image');
            var preview = qs(root, '[data-wz-image-preview]');
            var placeholder = preview ? preview.innerHTML : '';
            var frame = null;

            if (pick) pick.addEventListener('click', function (e) {
                e.preventDefault();
                if (!window.wp || !wp.media) return;
                if (!frame) {
                    frame = wp.media({ title: wz.i18n.imageTitle || 'Featured image', button: { text: wz.i18n.imageButton || 'Use this image' }, multiple: false, library: { type: 'image' } });
                    frame.on('select', function () {
                        var a = frame.state().get('selection').first().toJSON();
                        var url = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
                        hidden.value = a.id;
                        preview.innerHTML = '';
                        var img = document.createElement('img');
                        img.src = url;
                        img.alt = '';
                        preview.appendChild(img);
                        if (remove) remove.classList.remove('is-hidden');
                        wz._imageName = a.filename || a.title || '';
                    });
                }
                frame.open();
            });

            if (remove) remove.addEventListener('click', function (e) {
                e.preventDefault();
                hidden.value = '';
                preview.innerHTML = placeholder;
                remove.classList.add('is-hidden');
                wz._imageName = '';
            });

            wz._resetImage = function () {
                if (hidden) hidden.value = '';
                if (preview) preview.innerHTML = placeholder;
                if (remove) remove.classList.add('is-hidden');
                wz._imageName = '';
            };
        },

        validate: function (id, wz) {
            var root = wz.root;

            if (id === 'details') {
                if (!wz.value('#mec_wz_event_name').trim()) return wz.fail('name', wz.i18n.nameRequired);
            }

            if (id === 'when') {
                var sd = qs(root, '#mec_wz_start_date'), ed = qs(root, '#mec_wz_end_date');
                if (!sd.value) return wz.fail('start', wz.i18n.dateRequired);
                if (!ed.value || ed.value < sd.value) ed.value = sd.value;

                var allday = qs(root, '#mec_wz_allday');
                if (!(allday && allday.checked) && ed.value === sd.value) {
                    var st = qs(root, '#mec_wz_start_time').value, et = qs(root, '#mec_wz_end_time').value;
                    if (st && et && et < st) return wz.fail('end', wz.i18n.endBeforeStart);
                }
            }

            if (id === 'where' && wz.value('[name="mec_wz_location_mode"]') === 'new') {
                if (!wz.value('#mec_wz_location_name').trim() && !wz.value('#mec_wz_location_address').trim()) return wz.fail('location_name', wz.i18n.locationRequired);
            }

            if (id === 'where' && wz.value('[name="mec_wz_location_mode"]') === 'saved' && !wz.value('#mec_wz_location_id')) {
                return wz.fail('location_saved', wz.i18n.pickLocation);
            }

            if (id === 'who' && wz.value('[name="mec_wz_organizer_mode"]') === 'new') {
                if (!wz.value('#mec_wz_organizer_name').trim()) return wz.fail('organizer_name', wz.i18n.organizerRequired);
            }

            if (id === 'who' && wz.value('[name="mec_wz_organizer_mode"]') === 'saved' && !wz.value('#mec_wz_organizer_id')) {
                return wz.fail('organizer_saved', wz.i18n.pickOrganizer);
            }

            return true;
        },

        enter: function (id, wz) {
            if (id !== 'review') return;
            var root = wz.root;
            var set = function (key, value) {
                var el = qs(root, '[data-wz-review="' + key + '"]');
                if (!el) return;
                el.textContent = value || (wz.i18n.notSet || 'Not set');
                el.classList.toggle('is-empty', !value);
            };

            set('name', wz.value('#mec_wz_event_name').trim());

            // date & time, in the site's own words
            var sd = wz.value('#mec_wz_start_date'), ed = wz.value('#mec_wz_end_date');
            var allday = qs(root, '#mec_wz_allday');
            var fmt = function (d) {
                if (!d) return '';
                try { return new Date(d + 'T00:00:00').toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }); }
                catch (e) { return d; }
            };
            var when = fmt(sd);
            if (allday && allday.checked) when += (ed && ed !== sd ? ' – ' + fmt(ed) : '') + ' · ' + (wz.i18n.allDay || 'All day');
            else {
                when += ', ' + wz.value('#mec_wz_start_time');
                when += ' – ' + (ed && ed !== sd ? fmt(ed) + ', ' : '') + wz.value('#mec_wz_end_time');
            }
            set('when', when);

            var lm = wz.value('[name="mec_wz_location_mode"]');
            if (lm === 'saved') { var ls = qs(root, '#mec_wz_location_id'); set('where', ls && ls.selectedIndex > -1 ? ls.options[ls.selectedIndex].text : ''); }
            else if (lm === 'new') set('where', [wz.value('#mec_wz_location_name').trim(), wz.value('#mec_wz_location_address').trim()].filter(Boolean).join(' · ') + ' (' + (wz.i18n.newItem || 'new') + ')');
            else set('where', '');

            var om = wz.value('[name="mec_wz_organizer_mode"]');
            if (om === 'saved') { var os = qs(root, '#mec_wz_organizer_id'); set('who', os && os.selectedIndex > -1 ? os.options[os.selectedIndex].text : ''); }
            else if (om === 'new') set('who', wz.value('#mec_wz_organizer_name').trim() + ' (' + (wz.i18n.newItem || 'new') + ')');
            else set('who', '');

            var cats = qsa(root, '[name="tax_input[mec_category][]"]:checked').map(function (c) { return c.parentNode.textContent.trim(); });
            set('categories', cats.join(', '));
            set('image', wz._imageName || (wz.value('#mec_wz_featured_image') ? (wz.i18n.imageSet || 'Selected') : ''));
        },

        beforeSubmit: function (wz) {
            var root = wz.root;
            var h24 = String(wz.cfg.timeFormat) === '24';

            var setTime = function (which, value) {
                var parts = (value || '').split(':');
                var h = parseInt(parts[0] || (which === 'start' ? '8' : '18'), 10);
                var m = parseInt(parts[1] || '0', 10);
                var hour = qs(root, '#mec_wz_' + which + '_hour');
                var min = qs(root, '#mec_wz_' + which + '_minutes');
                var ampm = qs(root, '#mec_wz_' + which + '_ampm');

                if (h24) {
                    hour.value = h;
                    ampm.disabled = true;
                } else {
                    hour.value = (h % 12) === 0 ? 12 : (h % 12);
                    ampm.value = h < 12 ? 'AM' : 'PM';
                    ampm.disabled = false;
                }
                min.value = (m < 10 ? '0' : '') + m;
            };

            setTime('start', wz.value('#mec_wz_start_time'));
            setTime('end', wz.value('#mec_wz_end_time'));

            var lm = wz.value('[name="mec_wz_location_mode"]');
            qs(root, '#mec_wz_location_id_field').value = lm === 'saved' ? wz.value('#mec_wz_location_id') : (lm === 'new' ? '0' : '1');

            var orgField = qs(root, '#mec_wz_organizer_id_field');
            if (orgField) {
                var om = wz.value('[name="mec_wz_organizer_mode"]');
                orgField.value = om === 'saved' ? wz.value('#mec_wz_organizer_id') : (om === 'new' ? '0' : '1');
            }
        },

        success: function (res, wz) {
            var root = wz.root;
            var view = qs(root, '[data-wz-view]');
            var edit = qs(root, '[data-wz-edit]');
            if (view) view.href = res.link || '#';
            if (edit) edit.href = (wz.cfg.editUrl || '') + res.id;
            var title = qs(root, '[data-wz-done-name]');
            if (title) title.textContent = wz.value('#mec_wz_event_name').trim();
        },

        reset: function (wz) {
            if (wz._resetImage) wz._resetImage();
            if (wz._syncAllday) wz._syncAllday();
        }
    };

    /* ================================================================== */
    /* Add Shortcode                                                       */
    /* ================================================================== */
    var SINGLE_SKINS = ['cover', 'countdown', 'available_spot'];
    var NO_SED_SKINS = ['map', 'carousel', 'slider'];

    function skinOf(wz) { return wz.value('[name="shortcode[skin]"]') || ''; }

    function stylesFor(wz, skin) {
        return qsa(wz.root, '[data-wz-styles="' + skin + '"] input[name="shortcode[style]"]');
    }

    var ShortcodeHooks = {
        init: function (wz) {
            qsa(wz.root, '[name="shortcode[skin]"]').forEach(function (r) {
                r.addEventListener('change', function () { ShortcodeHooks.applySkin(wz); });
            });
            ShortcodeHooks.applySkin(wz);

            var copy = qs(wz.root, '[data-wz-copy]');
            if (copy) copy.addEventListener('click', function (e) {
                e.preventDefault();
                var code = qs(wz.root, '[data-wz-code]').textContent;
                var done = function () {
                    var label = qs(copy, '[data-wz-copy-label]');
                    if (!label) return;
                    var original = label.textContent;
                    label.textContent = wz.i18n.copied || 'Copied';
                    window.setTimeout(function () { label.textContent = original; }, 1800);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(code).then(done, done);
                else {
                    var ta = document.createElement('textarea');
                    ta.value = code;
                    document.body.appendChild(ta);
                    ta.select();
                    try { document.execCommand('copy'); } catch (err) {}
                    document.body.removeChild(ta);
                    done();
                }
            });
        },

        // Show the style group of the chosen skin and the options that apply.
        applySkin: function (wz) {
            var skin = skinOf(wz);
            var root = wz.root;

            qsa(root, '[data-wz-styles]').forEach(function (g) {
                var on = g.getAttribute('data-wz-styles') === skin;
                g.classList.toggle('is-hidden', !on);
                qsa(g, 'input, select').forEach(function (el) { el.disabled = !on; });
            });

            var styles = stylesFor(wz, skin);
            if (styles.length && !styles.some(function (s) { return s.checked; })) styles[0].checked = true;

            var single = SINGLE_SKINS.indexOf(skin) !== -1;
            var toggle = function (sel, on) {
                qsa(root, sel).forEach(function (el) {
                    el.classList.toggle('is-hidden', !on);
                    qsa(el, 'input, select').forEach(function (i) { i.disabled = !on; });
                });
            };

            toggle('[data-wz-opt="event"]', single);
            toggle('[data-wz-opt="sed"]', !single && NO_SED_SKINS.indexOf(skin) === -1);
            toggle('[data-wz-opt="filters"]', !single);
            toggle('[data-wz-opt="only-past"]', !single && skin !== 'map');
            toggle('[data-wz-opt="ongoing"]', skin === 'list' || skin === 'grid');
        },

        skip: function (id, wz) {
            if (id !== 'style') return false;
            var skin = skinOf(wz);
            var group = qs(wz.root, '[data-wz-styles="' + skin + '"]');
            if (!group) return true;
            // Nothing to choose from: one style (or none) for this skin.
            return qsa(group, 'input[name="shortcode[style]"], select').length <= 1 && !qs(group, 'select');
        },

        validate: function (id, wz) {
            if (id === 'name' && !wz.value('#mec_wz_shortcode_name').trim()) return wz.fail('name', wz.i18n.nameRequired);
            if (id === 'skin' && !skinOf(wz)) return wz.fail('skin', wz.i18n.skinRequired);
            if (id === 'options' && SINGLE_SKINS.indexOf(skinOf(wz)) !== -1 && !wz.value('#mec_wz_shortcode_event')) return wz.fail('event', wz.i18n.eventRequired);
            return true;
        },

        enter: function (id, wz) {
            if (id === 'style' || id === 'options') ShortcodeHooks.applySkin(wz);
            if (id !== 'review') return;

            var root = wz.root;
            var set = function (key, value) {
                var el = qs(root, '[data-wz-review="' + key + '"]');
                if (!el) return;
                el.textContent = value || (wz.i18n.notSet || 'Not set');
                el.classList.toggle('is-empty', !value);
                var li = el.closest('li');
                if (li && el.hasAttribute('data-wz-optional')) li.classList.toggle('is-skipped', !value);
            };
            var labelOf = function (input) {
                if (!input) return '';
                var l = input.closest('label');
                var t = l ? qs(l, '[data-wz-label]') : null;
                return t ? t.textContent.trim() : input.value;
            };

            set('name', wz.value('#mec_wz_shortcode_name').trim());
            set('skin', labelOf(qs(root, '[name="shortcode[skin]"]:checked')));

            var skin = skinOf(wz);
            var styleInput = qs(root, '[data-wz-styles="' + skin + '"] input[name="shortcode[style]"]:checked');
            var styleSelect = qs(root, '[data-wz-styles="' + skin + '"] select');
            set('style', styleInput ? labelOf(styleInput) : (styleSelect && styleSelect.selectedIndex > -1 ? styleSelect.options[styleSelect.selectedIndex].text : ''));

            var parts = [];
            if (SINGLE_SKINS.indexOf(skin) !== -1) {
                var ev = qs(root, '#mec_wz_shortcode_event');
                if (ev && ev.selectedIndex > -1) parts.push(ev.options[ev.selectedIndex].text);
            } else {
                var sed = qs(root, '[name="shortcode[sed]"]:checked');
                if (sed && !sed.disabled) parts.push(labelOf(sed));
                qsa(root, '[data-wz-opt] input[type="checkbox"]:checked').forEach(function (c) {
                    if (!c.disabled) parts.push(labelOf(c));
                });
            }
            set('options', parts.join(' · '));
        },

        success: function (res, wz) {
            var code = '[MEC id="' + res.id + '"]';
            var c = qs(wz.root, '[data-wz-code]');
            if (c) c.textContent = code;
            var edit = qs(wz.root, '[data-wz-edit]');
            if (edit) edit.href = (wz.cfg.editUrl || '') + res.id;
        },

        reset: function (wz) { ShortcodeHooks.applySkin(wz); }
    };

    /* ================================================================== */
    function boot() {
        qsa(document, '.mec-wz[data-wizard]').forEach(function (root) {
            if (root._mecWizard) return;
            var type = root.getAttribute('data-wizard');
            var wz = new Wizard(root, type === 'shortcode' ? ShortcodeHooks : EventHooks);
            root._mecWizard = wz;

            var triggers = (wz.cfg.triggers || []).join(',');
            if (!triggers) return;

            $(document).on('click', triggers, function (e) {
                e.preventDefault();
                $('.mec-wizard-open-popup, .mec-wizard-starter-video a').removeClass('active');
                if (this.classList && this.classList.contains('mec-wizard-open-popup')) this.classList.add('active');
                wz.open(this);
            });
        });
    }

    window.MECWizard = Wizard;

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();

    // Re-usable "new" action from the done screen.
    $(document).on('click', '.mec-wz [data-wz-again]', function (e) {
        e.preventDefault();
        var root = $(this).closest('.mec-wz')[0];
        if (!root || !root._mecWizard) return;
        root._mecWizard.reset();
        root._mecWizard.show(0);
    });
})(jQuery);
