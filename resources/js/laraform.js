/**
 * LaraForm — keyboard-first form fields for Laravel. Vanilla, framework-free, no build step.
 *
 * What: Discovers `[data-lf]` controls, wires each to its widget (date resolve, number
 *       format, combobox, multi-select chips, case transform), and runs the form-level
 *       Enter-advance flow on `[data-lf-form]`. One document-level MutationObserver owns
 *       the lifecycle: fields that ARRIVE later (a Livewire morph, a fetched modal) are
 *       wired, fields that LEAVE are destroyed. The public API is `window.LaraForm`.
 *
 * Why:  The engine is deliberately framework-free so script order never matters and plain
 *       Blade pages are first-class — the laragrid boot model. The date parser below is a
 *       VERBATIM port of laragrid's shared/date.js: the two packages MUST resolve typed
 *       dates identically (one fuzzy parser for the whole stack, no drift).
 *
 * When: Loaded deferred via @laraformScripts or the response auto-injection; boots on
 *       DOMContentLoaded and keeps watching the DOM until unload.
 */
(function () {
    'use strict';

    // =====================================================================================
    // Utilities
    // =====================================================================================

    /** Create an element with a class. */
    function el(tag, className) {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        return node;
    }

    /** Trailing-edge debounce. */
    function debounce(fn, wait) {
        let timer = null;
        return function (...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), wait);
        };
    }

    /** The one polite live region — combobox result counts, resolve announcements. */
    let liveRegion = null;
    function announce(text) {
        if (!liveRegion) {
            liveRegion = el('div', 'lf-sr-only');
            liveRegion.setAttribute('aria-live', 'polite');
            liveRegion.setAttribute('aria-atomic', 'true');
            document.body.appendChild(liveRegion);
        }
        liveRegion.textContent = '';
        requestAnimationFrame(() => {
            liveRegion.textContent = text;
        });
    }

    /**
     * Timestamp of the last pointerdown — distinguishes keyboard focus (auto-open pickers)
     * from pointer focus (the browser opens them natively; a second open would fight it).
     */
    let lastPointerDown = 0;
    document.addEventListener('pointerdown', () => {
        lastPointerDown = Date.now();
    }, true);

    /**
     * Select an input's editable text whenever it receives focus. The delegated listener
     * covers every LaraForm input type, including controls created later by a widget or
     * Livewire morph. Browsers ignore `select()` for non-text inputs; the try/catch keeps
     * those native controls on the same harmless path without maintaining a type allowlist.
     */
    function selectFocusedInput(event) {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || input.type === 'hidden' || !input.closest('[data-lf]')) {
            return;
        }

        requestAnimationFrame(() => {
            if (document.activeElement !== input) {
                return;
            }
            try {
                input.select();
            } catch (e) {
                /* This input type has no selectable text. */
            }
        });
    }

    document.addEventListener('focus', selectFocusedInput, true);

    /**
     * Announce a committed hidden-input value to the outside world. BOTH events fire:
     * `input` is what Livewire's wire:model listens for, `change` is the classic form
     * signal — the Livewire-bridge seam the larafin migration assessment asked for.
     */
    function notifyCommit(hidden) {
        hidden.dispatchEvent(new Event('input', { bubbles: true }));
        hidden.dispatchEvent(new Event('change', { bubbles: true }));
    }

    /**
     * App-supplied combobox search adapters: name → (query) => list|Promise<list> of
     * {value, label}. The transport seam that keeps tenant scoping and permission
     * gating inside the host (e.g. a $wire-backed adapter) instead of forcing JSON
     * endpoints. Registered via LaraForm.registerSearch() or the pending queue.
     */
    const searchAdapters = {};
    function registerSearch(name, handler) {
        searchAdapters[name] = handler;
    }

    /** Mark/unmark the wrapper invalid state (mirror of the server-rendered error state). */
    function setInvalid(control, invalid) {
        const wrapper = control.closest('.lf-field');
        if (wrapper) {
            wrapper.classList.toggle('lf-field--invalid', invalid);
        }
        if (invalid) {
            control.setAttribute('aria-invalid', 'true');
        } else {
            control.removeAttribute('aria-invalid');
        }
    }

    /**
     * Outside-click dismissal, shared. Every popup widget (combobox, multi select) used to
     * attach its OWN document mousedown listener, so a 20-combobox form installed 20
     * document-wide handlers. Widgets now register their root + close callback here and one
     * listener serves them all — attached on the first registration, removed on the last.
     */
    const dismissables = new Map();

    function onDocumentMousedown(event) {
        dismissables.forEach((close, root) => {
            if (!root.contains(event.target)) {
                close();
            }
        });
    }

    function registerDismiss(root, close) {
        if (dismissables.size === 0) {
            document.addEventListener('mousedown', onDocumentMousedown);
        }
        dismissables.set(root, close);
    }

    function unregisterDismiss(root) {
        dismissables.delete(root);
        if (dismissables.size === 0) {
            document.removeEventListener('mousedown', onDocumentMousedown);
        }
    }

    /**
     * Panel-host event routing, shared. Each <dialog> host used to bind `lf:panel` and
     * `lgrid:panel` on the document itself (two listeners per panel); they now register
     * here and two listeners dispatch to every host. Hosts keep their own name filter, so
     * duplicate names behave exactly as before.
     */
    const panelHosts = new Set();

    function onAnyLfPanel(event) {
        panelHosts.forEach((host) => host.onLfPanel(event));
    }

    function onAnyGridPanel(event) {
        panelHosts.forEach((host) => host.onGridPanel(event));
    }

    function registerPanelHost(host) {
        if (panelHosts.size === 0) {
            document.addEventListener('lf:panel', onAnyLfPanel);
            document.addEventListener('lgrid:panel', onAnyGridPanel);
        }
        panelHosts.add(host);
    }

    function unregisterPanelHost(host) {
        panelHosts.delete(host);
        if (panelHosts.size === 0) {
            document.removeEventListener('lf:panel', onAnyLfPanel);
            document.removeEventListener('lgrid:panel', onAnyGridPanel);
        }
    }

    // =====================================================================================
    // Shared date module — a port of laragrid resources/js/shared/date.js, extended with
    // pattern-token ORDER: the display pattern ('d-m-Y', 'm/d/Y', 'Y-m-d') decides how
    // typed tokens are read, so the operator always types what they see. Same freeform
    // rules otherwise: any separator, compact digits, 2-digit years, FY inference.
    // =====================================================================================

    /** Days in a given 1-indexed month of a given year (handles leap Februaries). */
    function daysInMonth(month, year) {
        return new Date(year, month, 0).getDate();
    }

    /** Zero-pad a number to two digits. */
    function pad2(value) {
        return String(value).padStart(2, '0');
    }

    /**
     * Parse arbitrary user date text into {d, m, y}, or null when unparseable.
     * Accepts `31/12`, `31.12.26`, `31-12-2026`, `31 12`, `3112`, `311226`, `31122026`.
     * `order` is the display pattern's token order (default ['d','m','Y']): under
     * 'm/d/Y' the same keystrokes read month-first (`1231` = Dec 31).
     */
    function parseFreeform(raw, fyStartMonth, fyStartYear, order) {
        const text = String(raw ?? '').trim();
        if (text === '') {
            return null;
        }

        const tokens = Array.isArray(order) && order.length === 3 ? order : ['d', 'm', 'Y'];
        const dateTokens = tokens.filter((token) => token !== 'Y'); // d/m in typed order

        const fields = {};

        if (/\D/.test(text)) {
            // Contains separators: split on runs of any non-digit, drop empties.
            const parts = text.split(/\D+/).filter((token) => token !== '');
            if (parts.length < 2 || parts.length > 3) {
                return null;
            }
            if (parts.some((token) => !/^\d+$/.test(token))) {
                return null;
            }

            if (parts.length === 3) {
                for (let i = 0; i < 3; i++) {
                    if (tokens[i] === 'Y') {
                        fields.Y = normalizeYear(parts[i]);
                        if (fields.Y === null) {
                            return null;
                        }
                    } else {
                        fields[tokens[i]] = Number(parts[i]);
                    }
                }
            } else {
                fields[dateTokens[0]] = Number(parts[0]);
                fields[dateTokens[1]] = Number(parts[1]);
            }
        } else {
            // Pure digits: field widths per the pattern order (Y = 4 or 2, d/m = 2).
            if (text.length === 8 || text.length === 6) {
                const yearWidth = text.length === 8 ? 4 : 2;
                let cursor = 0;
                for (const token of tokens) {
                    const width = token === 'Y' ? yearWidth : 2;
                    const chunk = text.slice(cursor, cursor + width);
                    cursor += width;
                    if (token === 'Y') {
                        fields.Y = normalizeYear(chunk);
                        if (fields.Y === null) {
                            return null;
                        }
                    } else {
                        fields[token] = Number(chunk);
                    }
                }
            } else if (text.length === 4) {
                // The two date tokens, year inferred.
                fields[dateTokens[0]] = Number(text.slice(0, 2));
                fields[dateTokens[1]] = Number(text.slice(2, 4));
            } else {
                // Too short/long to be an unambiguous compact date.
                return null;
            }
        }

        const day = fields.d;
        const month = fields.m;
        let year = fields.Y === undefined ? null : fields.Y;

        // Infer the year from the financial year window when none was supplied.
        if (year === null) {
            if (!Number.isInteger(month) || month < 1 || month > 12) {
                return null;
            }
            year = month >= fyStartMonth ? fyStartYear : fyStartYear + 1;
        }

        return validateParts(day, month, year);
    }

    /** Expand a raw year token to a 4-digit year (2-digit → 2000+), or null if unusable. */
    function normalizeYear(token) {
        if (token.length === 2) {
            return 2000 + Number(token);
        }
        if (token.length === 4) {
            return Number(token);
        }
        return null;
    }

    /** Validate day/month/year ranges → {d, m, y} or null. */
    function validateParts(day, month, year) {
        if (!Number.isInteger(day) || !Number.isInteger(month) || !Number.isInteger(year)) {
            return null;
        }
        if (month < 1 || month > 12) {
            return null;
        }
        if (day < 1 || day > daysInMonth(month, year)) {
            return null;
        }
        return { d: day, m: month, y: year };
    }

    /** Split an ISO `Y-m-d` (or an already-`d-m-Y`) string into parts, or null. */
    function partsFromValue(value) {
        const text = String(value ?? '').trim();
        if (text === '') {
            return null;
        }

        const isoMatch = text.match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (isoMatch) {
            return validateParts(Number(isoMatch[3]), Number(isoMatch[2]), Number(isoMatch[1]));
        }

        const dmyMatch = text.match(/^(\d{2})-(\d{2})-(\d{4})$/);
        if (dmyMatch) {
            return validateParts(Number(dmyMatch[1]), Number(dmyMatch[2]), Number(dmyMatch[3]));
        }

        return null;
    }

    /** ISO-only canonical check — the safe shortcut when the display order isn't day-first. */
    function isoParts(value) {
        const match = String(value ?? '').trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
        return match ? validateParts(Number(match[3]), Number(match[2]), Number(match[1])) : null;
    }

    const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    /** Render {d, m, y} through a display pattern (PHP date() tokens d, m, Y, M). */
    function renderPattern(parts, pattern) {
        return String(pattern).replace(/[dmMY]/g, (token) => {
            switch (token) {
                case 'd':
                    return pad2(parts.d);
                case 'm':
                    return pad2(parts.m);
                case 'M':
                    return MONTHS[parts.m - 1] || '';
                case 'Y':
                    return String(parts.y).padStart(4, '0');
                default:
                    return token;
            }
        });
    }

    /** Render {d, m, y} to the canonical posted value — ISO or d-m-Y, else the pattern. */
    function formatCanonical(parts, valueFormat) {
        if (valueFormat === 'd-m-Y') {
            return pad2(parts.d) + '-' + pad2(parts.m) + '-' + String(parts.y).padStart(4, '0');
        }
        if (valueFormat === 'Y-m-d') {
            return String(parts.y).padStart(4, '0') + '-' + pad2(parts.m) + '-' + pad2(parts.d);
        }
        return renderPattern(parts, valueFormat);
    }

    // =====================================================================================
    // Shared number module — mirrors laragrid's parse.js grouping-strip + half-up rounding
    // and the PHP FormatsNumbers concern ('plain' 1,234,567 / 'indian' 12,34,567).
    // =====================================================================================

    /** Strip grouping commas and spaces from a numeric string. */
    function stripGrouping(raw) {
        return String(raw == null ? '' : raw).replace(/[,\s]/g, '');
    }

    /** Round half-up at `scale` decimals (mirrors PHP round(..., HALF_UP)). */
    function roundHalfUp(value, scale) {
        if (!Number.isFinite(value)) {
            return 0;
        }
        const factor = Math.pow(10, scale);
        const shifted = value * factor;
        const rounded = Math.sign(shifted) * Math.round(Math.abs(shifted) + 1e-9);
        return rounded / factor;
    }

    /** Parse to a fixed-scale decimal STRING (half-up at scale). Blank/invalid → ''/0. */
    function parseFixed(raw, scale) {
        const normalised = stripGrouping(raw);
        if (normalised === '') {
            return '';
        }
        const number = Number.isNaN(Number(normalised)) ? 0 : Number(normalised);
        return roundHalfUp(number, scale).toFixed(scale);
    }

    /** Group a fixed-scale plain string: 'plain' 1,234,567 or 'indian' 12,34,567. */
    function groupNumber(fixed, style) {
        if (fixed === '') {
            return '';
        }
        const negative = fixed.startsWith('-');
        const abs = negative ? fixed.slice(1) : fixed;
        const dot = abs.indexOf('.');
        let int = dot === -1 ? abs : abs.slice(0, dot);
        const frac = dot === -1 ? '' : abs.slice(dot + 1);

        if (style === 'indian') {
            if (int.length > 3) {
                const head = int.slice(0, -3);
                const tail = int.slice(-3);
                int = head.replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + tail;
            }
        } else {
            int = int.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        }

        return (negative ? '-' : '') + int + (frac !== '' ? '.' + frac : '');
    }

    // =====================================================================================
    // Enter-advance flow — the serpentine data-entry keymap at FORM scope.
    //
    // Enter commits the current field and moves to the next (Shift+Enter back; Ctrl+Enter
    // inside a textarea). Before moving, an `lf:commit` cancelable event fires on the
    // control — a widget that refuses (unparseable date) preventDefault()s it and focus
    // STAYS: forced-entry discipline. On the last field Enter submits or stays per
    // data-lf-enter-last.
    // =====================================================================================

    /**
     * The focusable form controls of a SCOPE (the form, or one open panel dialog), in
     * DOM order, radio/checkbox groups collapsed. Grid internals ([data-lgrid]) are
     * never stops — a datagrid owns its own keyboard world and hands back via
     * lgrid:complete — and panel-dialog fields belong to the DIALOG scope only.
     */
    function focusStops(scope) {
        const selector = 'input:not([type=hidden]):not([disabled]), select:not([disabled]), textarea:not([disabled])';
        const isDialogScope = !!scope.matches && scope.matches('dialog[data-lf-panel-host]');
        const controls = Array.from(scope.querySelectorAll(selector)).filter((node) => {
            if (node.closest('[hidden]') || node.classList.contains('lf-hidden-native')) {
                return false;
            }
            if (node.closest('[data-lgrid]')) {
                return false; // the grid is not a stop (laragrid keyboard guard)
            }
            if (!isDialogScope && node.closest('dialog[data-lf-panel-host]')) {
                return false; // panel fields are the dialog scope's stops, never the form's
            }
            // A radio/checkbox GROUP is one stop: keep only the first control per group wrapper.
            const group = node.closest('[data-lf="group"]');
            if (group) {
                const first = group.querySelector(selector);
                return first === node;
            }
            return true;
        });
        return controls;
    }

    /** The stop index for a control (maps any group member to its group's stop). */
    function stopIndexOf(stops, control) {
        const group = control.closest('[data-lf="group"]');
        return stops.findIndex((stop) => (group ? group.contains(stop) : stop === control));
    }

    /** Focus a stop: a group focuses its checked member (else first). */
    function focusStop(stop) {
        const group = stop.closest('[data-lf="group"]');
        let target = stop;
        if (group) {
            target = group.querySelector('input:checked:not([disabled])') || stop;
        }
        target.focus();
    }

    /**
     * Whether a stop is a REQUIRED field with no committed value — the client half of
     * ->required(). Groups need one checked member, multi selects one picked option,
     * canonical widgets (date/number/yesno/search-select) a non-empty hidden value,
     * checkboxes/toggles a checked state, everything else non-blank text. Full rule
     * validation stays server-side; this gates only presence, at Enter speed.
     */
    function requiredEmpty(control) {
        const group = control.closest('[data-lf="group"]');
        if (group) {
            const needs = group.hasAttribute('data-lf-required') || group.querySelector('input[required]');
            return !!needs && !group.querySelector('input:checked');
        }

        const multi = control.closest('[data-lf="multi-select"]');
        if (multi) {
            const native = multi.querySelector('select');
            return !!(native && native.required) && native.selectedOptions.length === 0;
        }

        if (!control.required) {
            return false;
        }

        if (control.type === 'checkbox') {
            return !control.checked;
        }

        const widget = control.closest('[data-lf="date"], [data-lf="number"], [data-lf="yesno"], [data-lf="search-select"]');
        if (widget) {
            const hidden = widget.querySelector('[data-lf-ref="value"]');
            return !!hidden && hidden.value === '';
        }

        return String(control.value || '').trim() === '';
    }

    /** Client-message defaults — overridden per key by config laraform.messages. */
    const DEFAULT_MESSAGES = {
        required: 'This field is required',
        min: 'Must be at least :min',
        max: 'Must be at most :max',
        between: 'Must be between :min and :max',
        min_length: 'Must be at least :min characters',
        email: 'Enter a valid email address',
    };

    /** The form's message map (data-lf-messages JSON over the defaults). */
    function formMessages(form) {
        let custom = {};
        try {
            custom = JSON.parse(form.dataset.lfMessages || '{}') || {};
        } catch (e) {
            custom = {};
        }
        return Object.assign({}, DEFAULT_MESSAGES, custom);
    }

    /** Substitute :placeholders in a message template. */
    function formatMessage(template, values) {
        return String(template).replace(/:(\w+)/g, (all, key) => (key in values ? String(values[key]) : all));
    }

    /**
     * Refuse the move: mark the field invalid, show a client-side message under it,
     * announce it, and clear everything as soon as the field's value changes to
     * something acceptable.
     */
    function flagField(form, control, text, recheck) {
        setInvalid(control, true);

        const wrapper = control.closest('.lf-field');
        let message = wrapper && wrapper.querySelector('.lf-error--client');
        if (wrapper && !message) {
            message = el('p', 'lf-error lf-error--client');
            message.setAttribute('role', 'alert');
            wrapper.appendChild(message);
        }
        if (message) {
            message.textContent = text;
        }

        announce(text);

        const listenOn = control.closest('[data-lf="group"], [data-lf="multi-select"], [data-lf="date"], [data-lf="number"], [data-lf="yesno"], [data-lf="search-select"]') || control;
        const clear = () => {
            if (recheck && recheck()) {
                return; // still failing — keep the message
            }
            setInvalid(control, false);
            const current = wrapper && wrapper.querySelector('.lf-error--client');
            if (current) {
                current.remove();
            }
            listenOn.removeEventListener('input', clear);
            listenOn.removeEventListener('change', clear);
        };
        listenOn.addEventListener('input', clear);
        listenOn.addEventListener('change', clear);
    }

    function refuseRequired(form, control) {
        flagField(form, control, formMessages(form).required, () => requiredEmpty(control));
    }

    /**
     * The Enter-speed rule checks beyond presence: ->min()/->max() numeric bounds
     * (read from the number widget's resolved hidden value), ->minLength(), and email
     * shape. Returns the message to show, or null when the field passes. Everything
     * richer stays server-side via Form::rules().
     */
    function ruleViolation(form, control) {
        const messages = formMessages(form);

        const num = control.closest('[data-lf="number"]');
        if (num) {
            const hidden = num.querySelector('[data-lf-ref="value"]');
            if (!hidden || hidden.value === '') {
                return null;
            }
            const value = Number(hidden.value);
            const min = num.dataset.lfMin === undefined ? null : Number(num.dataset.lfMin);
            const max = num.dataset.lfMax === undefined ? null : Number(num.dataset.lfMax);
            if (min !== null && max !== null && (value < min || value > max)) {
                return formatMessage(messages.between, { min, max });
            }
            if (min !== null && value < min) {
                return formatMessage(messages.min, { min });
            }
            if (max !== null && value > max) {
                return formatMessage(messages.max, { max });
            }
            return null;
        }

        const value = String(control.value || '').trim();
        if (value === '') {
            return null;
        }

        if (typeof control.minLength === 'number' && control.minLength > 0 && value.length < control.minLength) {
            return formatMessage(messages.min_length, { min: control.minLength });
        }

        if (control.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            return messages.email;
        }

        return null;
    }

    /** The flow scope a node lives in: its OPEN panel dialog, else the form. */
    function scopeOf(form, node) {
        const dialog = node.closest('dialog[data-lf-panel-host]');
        return dialog && dialog.open ? dialog : form;
    }

    /**
     * End-of-scope gesture: a panel dialog CLOSES (resume fires on close); a form
     * submits/stays. Either way an Enter-driven exit first sweeps the scope for an
     * empty required field and lands there instead — Esc and pointer clicks remain
     * the explicit escape hatches, and the server always re-validates.
     */
    function endOfScope(form, scope) {
        for (const stop of focusStops(scope)) {
            if (requiredEmpty(stop)) {
                focusStop(stop);
                refuseRequired(form, stop);
                return;
            }
            const violation = ruleViolation(form, stop);
            if (violation) {
                focusStop(stop);
                flagField(form, stop, violation, () => ruleViolation(form, stop));
                return;
            }
        }

        if (scope !== form) {
            if (scope.open) {
                scope.close('done');
            }
            return;
        }
        if (form.dataset.lfEnterLast === 'submit') {
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        }
        // 'stay'
    }

    /** Move focus from `control` by `direction` stops within its scope (recomputed live). */
    function advanceFrom(form, control, direction) {
        const scope = scopeOf(form, control);
        const stops = focusStops(scope);
        const index = stopIndexOf(stops, control);
        if (index === -1) {
            return;
        }

        const nextIndex = index + direction;

        if (nextIndex < 0) {
            return; // Shift+Enter on the first field: stay.
        }

        if (nextIndex >= stops.length) {
            endOfScope(form, scope);
            return;
        }

        focusStop(stops[nextIndex]);
    }

    /**
     * The panel handoff (the laragrid Column::opensPanel contract at form scope): a
     * forward Enter commit on a `data-lf-panel` field dispatches a bubbling `lf:panel`
     * event INSTEAD of advancing. The host opens its modal and, when done, either calls
     * `event.detail.resume()` or dispatches `lf:panel-done` (detail.panel matching, or
     * no detail) — the deferred advance then runs, exactly once.
     */
    function openPanel(form, control, panelName) {
        let done = false;

        const onDone = (event) => {
            const detail = (event && event.detail) || {};
            if (!detail.panel || detail.panel === panelName) {
                resume();
            }
        };

        const resume = () => {
            if (done) {
                return;
            }
            done = true;
            document.removeEventListener('lf:panel-done', onDone);
            advanceFrom(form, control, 1);
        };

        document.addEventListener('lf:panel-done', onDone);

        control.dispatchEvent(new CustomEvent('lf:panel', {
            bubbles: true,
            detail: { panel: panelName, name: control.name || '', control, resume },
        }));
    }

    function initFlow(form) {
        if (form.dataset.lfFlowReady === '1' || form.dataset.lfEnter !== '1') {
            return;
        }
        form.dataset.lfFlowReady = '1';

        form.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' || event.defaultPrevented) {
                return;
            }

            const target = event.target;
            if (!target || !(target instanceof HTMLElement)) {
                return;
            }

            // Buttons and links keep their native Enter behaviour.
            if (target.matches('button, [type=submit], [type=button], [type=reset], a')) {
                return;
            }

            // Textareas keep Enter for newlines — Ctrl+Enter is the advance gesture.
            if (target.matches('textarea') && !event.ctrlKey) {
                return;
            }

            // Guard: a datagrid owns its entire keyboard world — never intercept.
            if (target.closest('[data-lgrid]')) {
                return;
            }

            event.preventDefault();

            // The commit gate: the field's widget resolves NOW and may refuse the move.
            const committed = target.dispatchEvent(new CustomEvent('lf:commit', { bubbles: true, cancelable: true }));
            if (!committed) {
                return;
            }

            const direction = event.shiftKey ? -1 : 1;

            // Required gate: a forward Enter refuses to LEAVE an empty required field
            // (Shift+Enter back stays free — going back to fix things is never blocked).
            if (direction === 1 && requiredEmpty(target)) {
                refuseRequired(form, target);
                return;
            }

            // Rule gate: min/max bounds, minLength, email shape — the cheap checks,
            // at Enter speed. The server re-validates everything via Form::rules().
            const violation = direction === 1 ? ruleViolation(form, target) : null;
            if (violation) {
                flagField(form, target, violation, () => ruleViolation(form, target));
                return;
            }

            // A FORWARD commit on a panel field (at form scope — nested panels are not
            // supported) hands off to the host instead of moving.
            const panelHost = direction === 1 && scopeOf(form, target) === form
                ? target.closest('[data-lf-panel]')
                : null;
            if (panelHost) {
                openPanel(form, target, panelHost.getAttribute('data-lf-panel'));
                return;
            }

            advanceFrom(form, target, direction);
        });

        // Bridge: a datagrid inside the form (or one of its panels) firing lgrid:complete
        // (laragrid's Busy End-of-List exit — "I'm done adding lines") hands the keyboard
        // back: focus the first stop after the grid, or run the end-of-scope gesture.
        form.addEventListener('lgrid:complete', (event) => {
            const origin = event.target instanceof Element ? event.target : null;
            if (!origin) {
                return;
            }
            const grid = origin.closest('[data-lgrid]') || origin;
            const scope = scopeOf(form, grid);
            const next = focusStops(scope).find(
                (stop) => grid.compareDocumentPosition(stop) & Node.DOCUMENT_POSITION_FOLLOWING,
            );
            if (next) {
                focusStop(next);
            } else {
                endOfScope(form, scope);
            }
        });
    }

    // =====================================================================================
    // Widget: text case transform (data-lf-transform="upper|lower") — Busy forced-case.
    // =====================================================================================

    function initText(input) {
        const transform = input.dataset.lfTransform;
        if (!transform) {
            return null;
        }

        const onInput = () => {
            const start = input.selectionStart;
            const end = input.selectionEnd;
            const next = transform === 'upper' ? input.value.toUpperCase() : input.value.toLowerCase();
            if (next !== input.value) {
                input.value = next;
                try {
                    input.setSelectionRange(start, end);
                } catch (e) {
                    /* non-text types have no selection */
                }
            }
        };

        input.addEventListener('input', onInput);
        return { destroy: () => input.removeEventListener('input', onInput) };
    }

    // =====================================================================================
    // Widget: date — freeform typing, resolve on Enter/blur, snap display, hidden canonical.
    // =====================================================================================

    function initDate(root) {
        const input = root.querySelector('[data-lf-ref="input"]');
        const hidden = root.querySelector('[data-lf-ref="value"]');
        if (!input || !hidden) {
            return null;
        }

        const display = root.dataset.lfDisplay || 'd-m-Y';
        const valueFormat = root.dataset.lfValueFormat || 'Y-m-d';
        const fyMonth = Number(root.dataset.lfFyMonth) || 1;
        const fyYear = Number(root.dataset.lfFyYear) || new Date().getFullYear();

        // The display pattern's token order drives typed-input parsing (m/d/Y reads
        // month-first). Month-name (M) counts as the month slot; broken patterns fall
        // back to day-first.
        const orderTokens = (display.match(/[dmMY]/g) || [])
            .map((token) => (token === 'M' ? 'm' : token))
            .filter((token, index, all) => all.indexOf(token) === index);
        const order = orderTokens.length === 3 ? orderTokens : ['d', 'm', 'Y'];

        let dirty = false;

        // Input hygiene: only digits + the accepted separators can be typed.
        const onBeforeInput = (event) => {
            if (event.data == null) {
                return; // deletions/compositions
            }
            if (!/^[0-9/.\- ]+$/.test(event.data)) {
                event.preventDefault();
            }
        };

        const onInput = () => {
            dirty = true;
        };

        /** Resolve the typed text → true when the field is committable (valid or blank). */
        const resolve = () => {
            const text = input.value.trim();
            const before = hidden.value;

            if (text === '') {
                hidden.value = '';
                setInvalid(input, false);
                dirty = false;
                if (before !== '') {
                    notifyCommit(hidden);
                }
                return true;
            }

            if (!dirty && hidden.value !== '') {
                return true; // Untouched since the last successful resolve.
            }

            // Day-first patterns may take the d-m-Y canonical shortcut; any other order
            // only shortcuts on unambiguous ISO — everything else parses per the pattern.
            const parts = (order[0] === 'd' ? partsFromValue(text) : isoParts(text))
                || parseFreeform(text, fyMonth, fyYear, order);

            if (!parts) {
                hidden.value = '';
                setInvalid(input, true);
                return false; // Refuse the commit — forced-entry discipline.
            }

            input.value = renderPattern(parts, display);
            hidden.value = formatCanonical(parts, valueFormat);
            setInvalid(input, false);
            dirty = false;
            if (hidden.value !== before) {
                notifyCommit(hidden);
            }
            return true;
        };

        const onCommit = (event) => {
            if (!resolve()) {
                event.preventDefault();
                announce('Invalid date');
            }
        };

        const onBlur = () => {
            resolve();
        };

        input.addEventListener('beforeinput', onBeforeInput);
        input.addEventListener('input', onInput);
        input.addEventListener('lf:commit', onCommit);
        input.addEventListener('blur', onBlur);

        return {
            /** Server→client repaint seam: set the canonical value, snap the display. */
            setValue(value) {
                const canonical = value == null ? '' : String(value).trim();
                if (canonical === '') {
                    hidden.value = '';
                    input.value = '';
                } else {
                    const parts = partsFromValue(canonical) || isoParts(canonical);
                    hidden.value = parts ? formatCanonical(parts, valueFormat) : canonical;
                    input.value = parts ? renderPattern(parts, display) : canonical;
                }
                dirty = false;
                setInvalid(input, false);
            },
            destroy() {
                input.removeEventListener('beforeinput', onBeforeInput);
                input.removeEventListener('input', onInput);
                input.removeEventListener('lf:commit', onCommit);
                input.removeEventListener('blur', onBlur);
            },
        };
    }

    // =====================================================================================
    // Widget: number — masked amount/quantity entry, grouped display, hidden raw value.
    // =====================================================================================

    function initNumber(root) {
        const input = root.querySelector('[data-lf-ref="input"]');
        const hidden = root.querySelector('[data-lf-ref="value"]');
        if (!input || !hidden) {
            return null;
        }

        const scale = Math.max(0, Number(root.dataset.lfScale) || 0);
        const grouping = root.dataset.lfGrouping === 'indian' ? 'indian' : 'plain';
        const allowNegative = root.dataset.lfNegative !== '0';

        const accept = allowNegative ? /^[0-9.,\-]+$/ : /^[0-9.,]+$/;

        const onBeforeInput = (event) => {
            if (event.data == null) {
                return;
            }
            if (!accept.test(event.data)) {
                event.preventDefault();
            }
        };

        /** Resolve typed text: blank stays blank; anything else casts (invalid → 0). */
        const resolve = () => {
            const before = hidden.value;
            const fixed = parseFixed(input.value, scale);
            hidden.value = fixed;
            input.value = groupNumber(fixed, grouping);
            if (hidden.value !== before) {
                notifyCommit(hidden);
            }
            return true;
        };

        const onCommit = () => {
            resolve();
        };

        const onBlur = () => {
            resolve();
        };

        input.addEventListener('beforeinput', onBeforeInput);
        input.addEventListener('lf:commit', onCommit);
        input.addEventListener('blur', onBlur);

        return {
            /** Server→client repaint seam: set the raw value, snap the grouped display. */
            setValue(value) {
                const fixed = value == null || value === '' ? '' : parseFixed(String(value), scale);
                hidden.value = fixed;
                input.value = groupNumber(fixed, grouping);
                setInvalid(input, false);
            },
            destroy() {
                input.removeEventListener('beforeinput', onBeforeInput);
                input.removeEventListener('lf:commit', onCommit);
                input.removeEventListener('blur', onBlur);
            },
        };
    }

    // =====================================================================================
    // Widget: native select — focus arriving from the KEYBOARD auto-opens the picker
    // (showPicker, transient-activation safe); pointer focus lets the browser handle it.
    // =====================================================================================

    function initSelect(select) {
        const onFocus = () => {
            if (Date.now() - lastPointerDown < 300) {
                return; // Pointer focus: the click itself opens the native picker.
            }
            if (typeof select.showPicker === 'function') {
                try {
                    select.showPicker();
                } catch (e) {
                    /* No transient activation (e.g. autofocus at load) — stay closed. */
                }
            }
        };

        select.addEventListener('focus', onFocus);
        return { destroy: () => select.removeEventListener('focus', onFocus) };
    }

    // =====================================================================================
    // Widget: Y/N — one-character Busy-style boolean. y/n/1/0 fill it, Space and
    // Up/Down toggle, hidden input posts '1'/'0' ('' when unanswered).
    // =====================================================================================

    function initYesNo(root) {
        const input = root.querySelector('[data-lf-ref="input"]');
        const hidden = root.querySelector('[data-lf-ref="value"]');
        if (!input || !hidden) {
            return null;
        }

        const apply = (yes) => {
            const before = hidden.value;
            input.value = yes ? 'Y' : 'N';
            hidden.value = yes ? '1' : '0';
            setInvalid(input, false);
            if (hidden.value !== before) {
                notifyCommit(hidden);
            }
        };

        const onBeforeInput = (event) => {
            if (event.data == null) {
                return;
            }
            if (!/^[yYnN10]$/.test(event.data)) {
                event.preventDefault();
            }
        };

        const onInput = () => {
            const text = input.value.trim();
            if (text === '') {
                if (hidden.value !== '') {
                    hidden.value = '';
                    notifyCommit(hidden);
                }
                return;
            }
            const last = text[text.length - 1].toLowerCase();
            apply(last === 'y' || last === '1');
        };

        const onKeydown = (event) => {
            if (event.key === ' ' || event.key === 'ArrowUp' || event.key === 'ArrowDown') {
                event.preventDefault();
                apply(hidden.value !== '1');
            }
        };

        input.addEventListener('beforeinput', onBeforeInput);
        input.addEventListener('input', onInput);
        input.addEventListener('keydown', onKeydown);

        return {
            /** Server→client repaint seam. Accepts the YnCast truthy set; ''/null clears. */
            setValue(value) {
                const text = value == null ? '' : String(value).trim().toLowerCase();
                if (text === '') {
                    hidden.value = '';
                    input.value = '';
                } else {
                    const yes = ['y', 'yes', '1', 'true', 'on'].includes(text);
                    input.value = yes ? 'Y' : 'N';
                    hidden.value = yes ? '1' : '0';
                }
                setInvalid(input, false);
            },
            destroy() {
                input.removeEventListener('beforeinput', onBeforeInput);
                input.removeEventListener('input', onInput);
                input.removeEventListener('keydown', onKeydown);
            },
        };
    }

    // =====================================================================================
    // Widget: panel host — the package-rendered <dialog> behind Panel::make(). Opens on
    // lf:panel (a LaraForm field handing off) AND lgrid:panel (a laragrid column doing
    // the same); Done/×/Esc close it; closing fires the deferred resume exactly once —
    // detail.resume() for lf, a bubbling lgrid:panel-done for the grid.
    // =====================================================================================

    let errorPanelOpened = false;

    function initPanelHost(dialog) {
        const name = dialog.dataset.lfPanelHost || '';
        let pendingResume = null;

        const focusFirst = () => {
            const stops = focusStops(dialog);
            if (stops.length > 0) {
                focusStop(stops[0]);
            }
        };

        const openWith = (resume) => {
            pendingResume = resume;
            dialog.showModal();
            focusFirst();
        };

        const onLfPanel = (event) => {
            if (!event.detail || event.detail.panel !== name || dialog.open) {
                return;
            }
            openWith(typeof event.detail.resume === 'function' ? event.detail.resume : null);
        };

        const onGridPanel = (event) => {
            if (!event.detail || event.detail.panel !== name || dialog.open) {
                return;
            }
            const origin = event.target instanceof Element ? event.target : document;
            const detail = { panel: name, rowKey: event.detail.rowKey };
            openWith(() => {
                origin.dispatchEvent(new CustomEvent('lgrid:panel-done', { bubbles: true, detail }));
            });
        };

        const onClose = () => {
            const resume = pendingResume;
            pendingResume = null;
            if (resume) {
                resume();
            }
        };

        const onClick = (event) => {
            if (event.target.closest('[data-lf-panel-done]') || event.target.closest('[data-lf-panel-close]')) {
                dialog.close('done');
            }
        };

        const hostEntry = { onLfPanel, onGridPanel };
        registerPanelHost(hostEntry);
        dialog.addEventListener('close', onClose);
        dialog.addEventListener('click', onClick);

        // A server-side validation error inside a CLOSED panel must not stay hidden:
        // the first errored panel opens itself on load (no resume pending — closing it
        // simply returns to the form).
        if (!errorPanelOpened && dialog.querySelector('.lf-error')) {
            errorPanelOpened = true;
            requestAnimationFrame(() => {
                if (!dialog.open && dialog.isConnected) {
                    dialog.showModal();
                    focusFirst();
                }
            });
        }

        return {
            destroy() {
                unregisterPanelHost(hostEntry);
                dialog.removeEventListener('close', onClose);
                dialog.removeEventListener('click', onClick);
            },
        };
    }

    // =====================================================================================
    // Widget: search select (combobox) — opens on focus, type to filter embedded options
    // or fetch remote ones (?q=), arrows move the active option, Enter picks (and the
    // flow advances), Esc reverts. The hidden input carries the VALUE; the visible box
    // only the label.
    // =====================================================================================

    function initSearchSelect(root) {
        const input = root.querySelector('[data-lf-ref="input"]');
        const hidden = root.querySelector('[data-lf-ref="value"]');
        const listbox = root.querySelector('[data-lf-ref="listbox"]');
        if (!input || !hidden || !listbox) {
            return null;
        }

        const url = root.dataset.lfUrl || null;
        const via = root.dataset.lfSearch || null; // app-registered adapter name
        const wait = Number(root.dataset.lfDebounce) || 250;
        const minChars = Number(root.dataset.lfMinChars) || 0;
        const noResults = root.dataset.lfNoResults || 'No results found';

        /**
         * Stamp an option with its lowercased label ONCE. Filtering and blur-resolve both
         * match case-insensitively on every keystroke; without this the same label is
         * lowercased again for every option on every key.
         */
        const prep = (option) => {
            option.lc = String(option.label).toLowerCase();
            return option;
        };

        const embeddedScript = root.querySelector('script[data-lf-options]');
        let embedded = [];
        if (embeddedScript) {
            try {
                const parsed = JSON.parse(embeddedScript.textContent || '[]');
                embedded = Array.isArray(parsed) ? parsed.map(prep) : [];
            } catch (e) {
                embedded = [];
            }
        }

        let shown = [];          // options currently rendered
        let known = embedded.slice(); // every option seen (blur-resolve lookup)
        // Values present in `known` — membership test for remember() without a scan.
        const knownValues = new Set(known.map((option) => String(option.value)));
        let active = -1;
        let open = false;
        let dirty = false;
        let seq = 0;             // stale remote response guard

        const optionId = (index) => input.id + '-opt-' + index;

        function render(list) {
            shown = list;
            listbox.textContent = '';

            if (list.length === 0) {
                const empty = el('li', 'lf-option lf-option--empty');
                empty.textContent = noResults;
                listbox.appendChild(empty);
            }

            // Build off-document: one reflow for the whole list instead of one per option.
            const fragment = document.createDocumentFragment();
            list.forEach((option, index) => {
                const item = el('li', 'lf-option');
                item.id = optionId(index);
                item.setAttribute('role', 'option');
                item.textContent = option.label;
                if (String(option.value) === hidden.value && hidden.value !== '') {
                    item.setAttribute('aria-selected', 'true');
                }
                fragment.appendChild(item);
            });
            listbox.appendChild(fragment);

            setActive(list.length > 0 ? 0 : -1);
        }

        // Option pointer handling is delegated to the listbox — two listeners for the
        // widget's lifetime rather than two per option on every re-render.
        const onListMousedown = (event) => {
            // mousedown would blur the input — keep focus, select on click.
            if (event.target.closest('.lf-option')) {
                event.preventDefault();
            }
        };

        const onListClick = (event) => {
            const item = event.target.closest('.lf-option');
            if (!item || !listbox.contains(item)) {
                return;
            }
            const option = shown[Array.prototype.indexOf.call(listbox.children, item)];
            if (option) {
                select(option);
                input.focus();
            }
        };

        listbox.addEventListener('mousedown', onListMousedown);
        listbox.addEventListener('click', onListClick);

        function setActive(index) {
            // Touch only the two nodes whose state changes — arrow keys used to re-toggle
            // the class on every option in the list for each keypress.
            const previous = listbox.children[active];
            if (previous) {
                previous.classList.remove('lf-option--active');
            }
            active = index;
            const node = index >= 0 ? listbox.children[index] : null;
            if (node) {
                node.classList.add('lf-option--active');
                input.setAttribute('aria-activedescendant', optionId(index));
                if (typeof node.scrollIntoView === 'function') {
                    node.scrollIntoView({ block: 'nearest' });
                }
            } else {
                input.removeAttribute('aria-activedescendant');
            }
        }

        function openList() {
            if (!open) {
                open = true;
                listbox.hidden = false;
                input.setAttribute('aria-expanded', 'true');
                root.classList.add('lf-combo--open');
            }
        }

        function closeList() {
            if (open) {
                open = false;
                listbox.hidden = true;
                input.setAttribute('aria-expanded', 'false');
                input.removeAttribute('aria-activedescendant');
                root.classList.remove('lf-combo--open');
            }
        }

        function remember(list) {
            list.forEach((option) => {
                const value = String(option.value);
                if (!knownValues.has(value)) {
                    knownValues.add(value);
                    known.push(option);
                }
            });
        }

        let suppressFocusOpen = 0;

        function select(option) {
            hidden.value = String(option.value);
            input.value = option.label;
            dirty = false;
            setInvalid(input, false);
            closeList();
            suppressFocusOpen = Date.now(); // a click-select refocuses — don't reopen
            notifyCommit(hidden);
        }

        function clearSelection() {
            const before = hidden.value;
            hidden.value = '';
            dirty = false;
            setInvalid(input, false);
            if (before !== '') {
                notifyCommit(hidden);
            }
        }

        const filterEmbedded = (query) => {
            const needle = query.toLowerCase();
            return embedded.filter((option) => option.lc.includes(needle));
        };

        const fetchRemote = debounce((query) => {
            const current = ++seq;

            let source;
            if (via) {
                const handler = searchAdapters[via];
                source = handler ? Promise.resolve().then(() => handler(query)) : Promise.resolve([]);
            } else {
                const glue = url.includes('?') ? '&' : '?';
                source = fetch(url + glue + 'q=' + encodeURIComponent(query), { headers: { Accept: 'application/json' } })
                    .then((response) => (response.ok ? response.json() : []));
            }

            source
                .then((list) => {
                    if (current !== seq) {
                        return; // A newer query is in flight — drop this stale response.
                    }
                    const options = Array.isArray(list) ? list.map(prep) : [];
                    remember(options);
                    render(options);
                    openList();
                    announce(options.length + (options.length === 1 ? ' result' : ' results'));
                })
                .catch(() => {
                    if (current === seq) {
                        render([]);
                        openList();
                    }
                });
        }, wait);

        function showFor(query, all) {
            if (url || via) {
                if (query.length >= minChars) {
                    fetchRemote(query);
                }
                return;
            }
            const list = all ? embedded : filterEmbedded(query);
            render(list);
            openList();
        }

        /** Blur/commit resolve: blank clears; label match selects; else refuse. */
        function resolve() {
            const text = input.value.trim();

            if (text === '') {
                clearSelection();
                return true;
            }

            if (!dirty && hidden.value !== '') {
                return true;
            }

            const needle = text.toLowerCase();
            const exact = known.find((option) => option.lc === needle);
            if (exact) {
                select(exact);
                return true;
            }

            const candidates = url || via
                ? shown.filter((option) => option.lc.includes(needle))
                : filterEmbedded(text);
            if (candidates.length === 1) {
                select(candidates[0]);
                return true;
            }

            hidden.value = '';
            setInvalid(input, true);
            return false;
        }

        const onInput = () => {
            dirty = true;
            if (input.value.trim() === '') {
                clearSelection();
                if (!url && !via) {
                    showFor('', true);
                }
                return;
            }
            showFor(input.value.trim(), false);
        };

        const onKeydown = (event) => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (!open) {
                    showFor(dirty ? input.value.trim() : '', !dirty);
                    return;
                }
                if (shown.length > 0) {
                    const delta = event.key === 'ArrowDown' ? 1 : -1;
                    setActive(Math.min(shown.length - 1, Math.max(0, active + delta)));
                }
                return;
            }

            if (event.key === 'Enter' && open) {
                if (active >= 0 && shown[active]) {
                    select(shown[active]);
                    // Inside an Enter-advance form the flow moves on (Busy commit-move);
                    // elsewhere swallow the Enter so the browser doesn't submit.
                    if (!(input.form && input.form.dataset.lfEnter === '1')) {
                        event.preventDefault();
                    }
                }
                return;
            }

            if (event.key === 'Escape' && open) {
                event.preventDefault();
                event.stopPropagation();
                closeList();
                const current = known.find((option) => String(option.value) === hidden.value);
                input.value = current ? current.label : '';
                dirty = false;
            }
        };

        const onCommit = (event) => {
            if (!resolve()) {
                event.preventDefault();
                announce('No matching option');
            }
            closeList();
        };

        const onBlur = () => {
            resolve();
            closeList();
        };

        const onFocus = () => {
            if (open || Date.now() - suppressFocusOpen < 300 || input.disabled || input.readOnly) {
                return;
            }
            // Busy-style: landing on the field shows the options immediately.
            showFor(dirty ? input.value.trim() : '', !dirty);
        };

        input.addEventListener('input', onInput);
        input.addEventListener('keydown', onKeydown);
        input.addEventListener('lf:commit', onCommit);
        input.addEventListener('blur', onBlur);
        input.addEventListener('focus', onFocus);
        registerDismiss(root, closeList);

        return {
            /** Server→client repaint seam: set value (+ label for options not yet seen). */
            setValue(value, label) {
                const canonical = value == null ? '' : String(value);
                hidden.value = canonical;
                if (canonical === '') {
                    input.value = '';
                } else {
                    const knownOption = known.find((option) => String(option.value) === canonical);
                    input.value = label != null ? String(label) : (knownOption ? knownOption.label : canonical);
                    if (label != null && !knownOption) {
                        known.push(prep({ value: canonical, label: String(label) }));
                        knownValues.add(canonical);
                    }
                }
                dirty = false;
                setInvalid(input, false);
                closeList();
            },
            destroy() {
                input.removeEventListener('input', onInput);
                input.removeEventListener('keydown', onKeydown);
                input.removeEventListener('lf:commit', onCommit);
                input.removeEventListener('blur', onBlur);
                input.removeEventListener('focus', onFocus);
                listbox.removeEventListener('mousedown', onListMousedown);
                listbox.removeEventListener('click', onListClick);
                unregisterDismiss(root);
            },
        };
    }

    // =====================================================================================
    // Widget: multi select — the native <select multiple> stays the posted control; the
    // UI is chips + a filter box + a multiselectable listbox. Enter toggles the active
    // option (popup stays open for more picks); Enter with the popup CLOSED advances;
    // Backspace in the empty box removes the last chip.
    // =====================================================================================

    function initMultiSelect(root) {
        const native = root.querySelector('[data-lf-ref="select"]');
        if (!native) {
            return null;
        }

        const max = Number(root.dataset.lfMax) || null;
        const noResults = root.dataset.lfNoResults || 'No results found';

        const options = Array.from(native.options).map((node) => {
            const label = node.textContent || node.value;

            // `lc` is the lowercased label, stamped once: the filter runs on every
            // keystroke and would otherwise re-lowercase every label each time.
            return { value: node.value, label, lc: label.toLowerCase(), el: node };
        });

        // Hide the native control (it keeps posting); build the visible UI.
        native.classList.add('lf-hidden-native');
        native.setAttribute('tabindex', '-1');
        native.setAttribute('aria-hidden', 'true');

        const box = el('div', 'lf-multi-box');
        const chips = el('span', 'lf-chips');
        const input = el('input', 'lf-control lf-multi-input');
        input.type = 'text';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('autocomplete', 'off');
        input.id = native.id + '-input';
        if (native.disabled) {
            input.disabled = true;
        }

        const listbox = el('ul', 'lf-popup');
        listbox.id = native.id + '-listbox';
        listbox.setAttribute('role', 'listbox');
        listbox.setAttribute('aria-multiselectable', 'true');
        listbox.hidden = true;
        input.setAttribute('aria-controls', listbox.id);

        box.appendChild(chips);
        box.appendChild(input);
        root.appendChild(box);
        root.appendChild(listbox);

        // The field label points at the (now hidden) native select — retarget it.
        const wrapper = root.closest('.lf-field');
        const label = wrapper ? wrapper.querySelector('label[for="' + native.id + '"]') : null;
        if (label) {
            label.htmlFor = input.id;
        }

        let shown = [];
        let active = -1;
        let open = false;

        const selected = () => options.filter((option) => option.el.selected);
        const optionId = (index) => native.id + '-opt-' + index;

        function renderChips() {
            chips.textContent = '';

            // One fragment, and no per-chip listeners — the chip strip delegates below.
            const fragment = document.createDocumentFragment();
            selected().forEach((option) => {
                const chip = el('span', 'lf-chip');
                const text = el('span', 'lf-chip-label');
                text.textContent = option.label;
                const remove = el('button', 'lf-chip-x');
                remove.type = 'button';
                remove.tabIndex = -1;
                remove.setAttribute('aria-label', 'Remove ' + option.label);
                remove.dataset.lfValue = option.value;
                remove.textContent = '×';
                chip.appendChild(text);
                chip.appendChild(remove);
                fragment.appendChild(chip);
            });
            chips.appendChild(fragment);
        }

        const onChipsMousedown = (event) => {
            if (event.target.closest('.lf-chip-x')) {
                event.preventDefault(); // keep focus in the input
            }
        };

        const onChipsClick = (event) => {
            const button = event.target.closest('.lf-chip-x');
            if (!button) {
                return;
            }
            const option = options.find((candidate) => candidate.value === button.dataset.lfValue);
            if (option) {
                toggle(option);
                input.focus();
            }
        };

        chips.addEventListener('mousedown', onChipsMousedown);
        chips.addEventListener('click', onChipsClick);

        function render(list) {
            shown = list;
            listbox.textContent = '';

            if (list.length === 0) {
                const empty = el('li', 'lf-option lf-option--empty');
                empty.textContent = noResults;
                listbox.appendChild(empty);
            }

            // Build off-document: one reflow for the whole list instead of one per option.
            const fragment = document.createDocumentFragment();
            list.forEach((option, index) => {
                const item = el('li', 'lf-option lf-option--check');
                item.id = optionId(index);
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', option.el.selected ? 'true' : 'false');
                item.textContent = option.label;
                fragment.appendChild(item);
            });
            listbox.appendChild(fragment);

            setActive(list.length > 0 ? 0 : -1);
        }

        // Delegated to the listbox: two listeners for the widget's lifetime rather than
        // two per option rebuilt on every keystroke.
        const onListMousedown = (event) => {
            if (event.target.closest('.lf-option')) {
                event.preventDefault(); // keep focus in the input
            }
        };

        const onListClick = (event) => {
            const item = event.target.closest('.lf-option');
            if (!item || !listbox.contains(item)) {
                return;
            }
            const option = shown[Array.prototype.indexOf.call(listbox.children, item)];
            if (option) {
                toggle(option);
                input.focus();
            }
        };

        listbox.addEventListener('mousedown', onListMousedown);
        listbox.addEventListener('click', onListClick);

        function setActive(index) {
            // Touch only the two nodes whose state changes — arrow keys used to re-toggle
            // the class on every option in the list for each keypress.
            const previous = listbox.children[active];
            if (previous) {
                previous.classList.remove('lf-option--active');
            }
            active = index;
            const node = index >= 0 ? listbox.children[index] : null;
            if (node) {
                node.classList.add('lf-option--active');
                input.setAttribute('aria-activedescendant', optionId(index));
                if (typeof node.scrollIntoView === 'function') {
                    node.scrollIntoView({ block: 'nearest' });
                }
            } else {
                input.removeAttribute('aria-activedescendant');
            }
        }

        function openList() {
            if (!open) {
                open = true;
                listbox.hidden = false;
                input.setAttribute('aria-expanded', 'true');
                root.classList.add('lf-multi--open');
            }
        }

        function closeList() {
            if (open) {
                open = false;
                listbox.hidden = true;
                input.setAttribute('aria-expanded', 'false');
                input.removeAttribute('aria-activedescendant');
                root.classList.remove('lf-multi--open');
            }
        }

        function toggle(option) {
            if (!option.el.selected && max !== null && selected().length >= max) {
                announce('Maximum ' + max + ' selected');
                return;
            }
            option.el.selected = !option.el.selected;
            notifyCommit(native);
            renderChips();

            const activeBefore = active;
            render(filter(input.value.trim()));
            setActive(Math.min(activeBefore, Math.max(0, shown.length - 1)));
        }

        const filter = (query) => {
            if (query === '') {
                return options;
            }
            const needle = query.toLowerCase();

            return options.filter((option) => option.lc.includes(needle));
        };

        const onInput = () => {
            render(filter(input.value.trim()));
            openList();
        };

        const onFocus = () => {
            render(filter(input.value.trim()));
            openList();
        };

        const onKeydown = (event) => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (!open) {
                    render(filter(input.value.trim()));
                    openList();
                    return;
                }
                if (shown.length > 0) {
                    const delta = event.key === 'ArrowDown' ? 1 : -1;
                    setActive(Math.min(shown.length - 1, Math.max(0, active + delta)));
                }
                return;
            }

            if (event.key === 'Enter' && open) {
                event.preventDefault(); // Multi-pick: toggle and KEEP the popup open.
                if (active >= 0 && shown[active]) {
                    toggle(shown[active]);
                }
                return;
            }

            if (event.key === 'Escape' && open) {
                event.preventDefault();
                event.stopPropagation();
                input.value = '';
                closeList();
                return;
            }

            if (event.key === 'Backspace' && input.value === '') {
                const picked = selected();
                if (picked.length > 0) {
                    toggle(picked[picked.length - 1]);
                }
            }
        };

        const onBlur = () => {
            input.value = '';
            closeList();
        };

        const onBoxMousedown = (event) => {
            if (event.target === box || event.target === chips) {
                event.preventDefault();
                input.focus();
            }
        };

        input.addEventListener('input', onInput);
        input.addEventListener('focus', onFocus);
        input.addEventListener('keydown', onKeydown);
        input.addEventListener('blur', onBlur);
        box.addEventListener('mousedown', onBoxMousedown);
        registerDismiss(root, closeList);

        renderChips();

        return {
            /** Server→client repaint seam: replace the selection (array of values). */
            setValue(values) {
                const list = Array.isArray(values)
                    ? values.map(String)
                    : (values == null || values === '' ? [] : [String(values)]);
                options.forEach((option) => {
                    option.el.selected = list.includes(String(option.value));
                });
                renderChips();
                if (open) {
                    render(filter(input.value.trim()));
                }
            },
            destroy() {
                input.removeEventListener('input', onInput);
                input.removeEventListener('focus', onFocus);
                input.removeEventListener('keydown', onKeydown);
                input.removeEventListener('blur', onBlur);
                box.removeEventListener('mousedown', onBoxMousedown);
                chips.removeEventListener('mousedown', onChipsMousedown);
                chips.removeEventListener('click', onChipsClick);
                listbox.removeEventListener('mousedown', onListMousedown);
                listbox.removeEventListener('click', onListClick);
                unregisterDismiss(root);
                box.remove();
                listbox.remove();
                native.classList.remove('lf-hidden-native');
                native.removeAttribute('tabindex');
                native.removeAttribute('aria-hidden');
            },
        };
    }

    // =====================================================================================
    // Boot — scan, wire, observe. The laragrid lifecycle model.
    // =====================================================================================

    /** data-lf type → widget factory. Types with no client behaviour map to null. */
    const registry = {
        'text': initText,
        'date': initDate,
        'number': initNumber,
        'select': initSelect,
        'yesno': initYesNo,
        'panel': initPanelHost,
        'search-select': initSearchSelect,
        'multi-select': initMultiSelect,
    };

    /** Every live widget: element → instance (for destroy on DOM removal). */
    const instances = new Map();

    function initIn(scope) {
        const roots = [];
        if (scope instanceof Element) {
            if (scope.matches('[data-lf]')) {
                roots.push(scope);
            }
            roots.push(...scope.querySelectorAll('[data-lf]'));
            if (scope.matches('[data-lf-form]')) {
                initFlow(scope);
            }
            scope.querySelectorAll('[data-lf-form]').forEach(initFlow);
        } else {
            roots.push(...document.querySelectorAll('[data-lf]'));
            document.querySelectorAll('[data-lf-form]').forEach(initFlow);
        }

        roots.forEach((node) => {
            if (node.dataset.lfReady === '1') {
                return;
            }
            const factory = registry[node.dataset.lf];
            if (!factory) {
                node.dataset.lfReady = '1';
                return;
            }
            const instance = factory(node);
            node.dataset.lfReady = '1';
            if (instance) {
                instances.set(node, instance);
            }
        });
    }

    /**
     * Tear down every widget inside a removed subtree. Looks the candidates up from the
     * subtree itself rather than scanning the whole instance Map — a Livewire morph that
     * drops k nodes on a page with n live widgets costs O(k), not O(k·n).
     */
    function destroyIn(node) {
        if (!(node instanceof Element) || instances.size === 0) {
            return;
        }

        const destroy = (element) => {
            const instance = instances.get(element);
            if (instance) {
                instance.destroy();
                instances.delete(element);
            }
        };

        if (node.matches('[data-lf]')) {
            destroy(node);
        }
        node.querySelectorAll('[data-lf]').forEach(destroy);
    }

    let observer = null;

    function boot() {
        initIn(document);

        observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach((node) => {
                    // A node added and then dropped again within the same batch (morph
                    // churn) never needs wiring.
                    if (node instanceof Element && node.isConnected) {
                        initIn(node);
                    }
                });
                mutation.removedNodes.forEach((node) => {
                    destroyIn(node);
                });
            });
        });

        observer.observe(document.documentElement, { childList: true, subtree: true });
    }

    /**
     * Programmatically set a field's value and repaint its display — the server→client
     * half of a Livewire bridge ($wire.$watch(...) → LaraForm.setValue(...)). Accepts
     * the [data-lf] root, any node inside it, or a selector; canonical values in, no
     * input/change echo out (server-originated changes must not loop back).
     */
    function setFieldValue(target, value, label) {
        const node = typeof target === 'string' ? document.querySelector(target) : target;
        if (!node || !(node instanceof Element)) {
            return false;
        }
        const root = node.matches('[data-lf]') ? node : node.closest('[data-lf]');
        const instance = root ? instances.get(root) : null;
        if (instance && typeof instance.setValue === 'function') {
            instance.setValue(value, label);
            return true;
        }
        if ('value' in node) {
            node.value = value == null ? '' : String(value);
            return true;
        }
        return false;
    }

    // Public API — merged, never replaced, so pre-seeded consumer state survives.
    window.LaraForm = Object.assign(window.LaraForm || {}, {
        version: '0.6.0',
        init: initIn,
        parseDate: parseFreeform,
        formatNumber: (value, scale, style) => groupNumber(parseFixed(value, scale), style || 'plain'),
        setValue: setFieldValue,
        registerSearch,
    });

    // Drain the pre-seeded registration queue (the laragrid boot-order contract): a
    // consumer script that ran BEFORE this bundle pushes callbacks onto
    // window.LaraForm.pending; each runs now with the live API, and late pushes run
    // immediately via the replacement shim.
    (function drainPending() {
        const queued = Array.isArray(window.LaraForm.pending) ? window.LaraForm.pending.splice(0) : [];
        window.LaraForm.pending = {
            push(fn) {
                try {
                    fn(window.LaraForm);
                } catch (e) {
                    /* consumer error — never break the form kit */
                }
            },
        };
        queued.forEach((fn) => {
            try {
                fn(window.LaraForm);
            } catch (e) {
                /* consumer error */
            }
        });
    })();

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
    // LaraForm v0.6.0 — end of bundle.
})();
