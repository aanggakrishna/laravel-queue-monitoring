/*
 * Queue Monitor: confirm dialogs, live refresh, dark mode, bulk selection, copy buttons.
 * Plain JavaScript, no dependencies.
 */
(function () {
    'use strict';

    var root = document.querySelector('.qm-root');
    if (!root) return;

    /* ---------- Dark mode ---------- */

    function applyDark(isDark) {
        var html = document.documentElement;
        html.setAttribute('data-qm-dark', isDark ? '1' : '0');
        if (root.classList.contains('qm-embedded')) return;
        html.setAttribute('data-bs-theme', isDark ? 'dark' : 'light');
        html.classList.toggle('dark', isDark);
    }

    document.addEventListener('click', function (event) {
        var toggle = event.target.closest('[data-qm-dark-toggle]');
        if (!toggle) return;
        var isDark = document.documentElement.getAttribute('data-qm-dark') !== '1';
        try { localStorage.setItem('qm.dark', isDark ? '1' : '0'); } catch (error) {}
        applyDark(isDark);
    });

    /* ---------- Confirm dialog ---------- */

    // A form, or the submit button that was clicked, may carry data-qm-confirm="message",
    // plus optional data-qm-confirm-title, data-qm-confirm-button and data-qm-confirm-input
    // (text the user must type; it is sent as the "confirm" field).
    var dialog = document.getElementById('qm-confirm');
    var pending = null;

    function submitConfirmed(form, submitter) {
        form.dataset.qmConfirmed = '1';
        if (submitter && typeof form.requestSubmit === 'function') {
            form.requestSubmit(submitter);
        } else {
            HTMLFormElement.prototype.submit.call(form);
        }
    }

    function openConfirm(form, source, submitter) {
        if (!dialog || typeof dialog.showModal !== 'function') {
            if (window.confirm(source.dataset.qmConfirm)) submitConfirmed(form, submitter);
            return;
        }

        var expected = source.dataset.qmConfirmInput || '';
        var input = dialog.querySelector('[data-qm-confirm-field]');
        var ok = dialog.querySelector('[data-qm-confirm-ok]');

        dialog.querySelector('[data-qm-confirm-title]').textContent = source.dataset.qmConfirmTitle || 'Please confirm';
        dialog.querySelector('[data-qm-confirm-message]').textContent = source.dataset.qmConfirm;
        dialog.querySelector('[data-qm-confirm-expected]').textContent = expected;
        dialog.querySelector('[data-qm-confirm-input-wrap]').hidden = expected === '';
        ok.textContent = source.dataset.qmConfirmButton || 'Confirm';
        input.value = '';
        ok.disabled = expected !== '';

        pending = { form: form, submitter: submitter, expected: expected };
        dialog.showModal();
        (expected ? input : ok).focus();
    }

    if (dialog) {
        var field = dialog.querySelector('[data-qm-confirm-field]');
        var okButton = dialog.querySelector('[data-qm-confirm-ok]');

        field.addEventListener('input', function () {
            okButton.disabled = !pending || field.value !== pending.expected;
        });

        field.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                if (!okButton.disabled) okButton.click();
            }
        });

        dialog.querySelector('[data-qm-confirm-cancel]').addEventListener('click', function () {
            pending = null;
            dialog.close();
        });

        dialog.addEventListener('close', function () { pending = null; });

        okButton.addEventListener('click', function () {
            if (!pending) return;
            var current = pending;

            if (current.expected) {
                var hidden = current.form.querySelector('input[name="confirm"]');
                if (!hidden) {
                    hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'confirm';
                    current.form.appendChild(hidden);
                }
                hidden.value = field.value;
            }

            okButton.disabled = true;
            dialog.close();
            submitConfirmed(current.form, current.submitter);
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        var submitter = event.submitter || null;
        var source = submitter && submitter.dataset && submitter.dataset.qmConfirm
            ? submitter
            : (form.hasAttribute('data-qm-confirm') ? form : null);

        if (!source) return;

        if (form.dataset.qmConfirmed === '1') {
            delete form.dataset.qmConfirmed;
            return;
        }

        event.preventDefault();
        openConfirm(form, source, submitter);
    }, true);

    /* ---------- Bulk selection ---------- */

    document.addEventListener('change', function (event) {
        var all = event.target.closest('[data-qm-check-all]');
        if (all) {
            document.querySelectorAll('input[data-qm-check]').forEach(function (box) { box.checked = all.checked; });
        }

        if (all || event.target.matches('input[data-qm-check]')) {
            var count = document.querySelectorAll('input[data-qm-check]:checked').length;
            document.querySelectorAll('[data-qm-selected-count]').forEach(function (el) { el.textContent = count; });
            document.querySelectorAll('[data-qm-needs-selection]').forEach(function (el) { el.disabled = count === 0; });
        }
    });

    /* ---------- Copy to clipboard ---------- */

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-qm-copy]');
        if (!button) return;
        var target = document.getElementById(button.dataset.qmCopy);
        if (!target || !navigator.clipboard) return;
        navigator.clipboard.writeText(target.textContent).then(function () {
            var label = button.textContent;
            button.textContent = 'Copied';
            setTimeout(function () { button.textContent = label; }, 1500);
        });
    });

    /* ---------- Live refresh ---------- */

    var interval = parseInt(root.dataset.qmPoll || '0', 10);
    var liveToggle = document.querySelector('[data-qm-live-toggle]');
    var regions = document.querySelectorAll('[data-qm-live]');
    var livePaused = false;
    var busy = false;

    try { livePaused = localStorage.getItem('qm.live') === '0'; } catch (error) {}

    function renderLiveState() {
        if (!liveToggle) return;
        liveToggle.classList.toggle('is-paused', livePaused);
        liveToggle.querySelector('[data-qm-live-label]').textContent = livePaused ? 'Paused' : 'Live';
        liveToggle.setAttribute('aria-pressed', livePaused ? 'false' : 'true');
    }

    function userIsInteracting() {
        if (dialog && dialog.open) return true;
        var active = document.activeElement;
        if (active && active.closest('[data-qm-live]') && /INPUT|SELECT|TEXTAREA/.test(active.tagName)) return true;
        return document.querySelector('[data-qm-live] input[type=checkbox]:checked') !== null;
    }

    function refresh() {
        if (busy || livePaused || document.hidden || userIsInteracting()) return;
        busy = true;
        if (liveToggle) liveToggle.classList.add('is-loading');

        fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Queue-Monitor-Poll': '1' }, credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.text();
            })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                regions.forEach(function (region) {
                    var fresh = region.id && doc.getElementById(region.id);
                    if (fresh) region.innerHTML = fresh.innerHTML;
                });
            })
            .catch(function () {})
            .finally(function () {
                busy = false;
                if (liveToggle) liveToggle.classList.remove('is-loading');
            });
    }

    if (liveToggle) {
        if (interval <= 0 || regions.length === 0) {
            liveToggle.hidden = true;
        } else {
            renderLiveState();
            liveToggle.addEventListener('click', function () {
                livePaused = !livePaused;
                try { localStorage.setItem('qm.live', livePaused ? '0' : '1'); } catch (error) {}
                renderLiveState();
                if (!livePaused) refresh();
            });
            setInterval(refresh, interval * 1000);
        }
    }
})();
