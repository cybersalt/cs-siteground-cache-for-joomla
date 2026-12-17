/**
 * Cybersalt SiteGround Cache: admin helpers shared by the header Purge
 * button, the Purge button on the Advanced tab and the log viewer.
 *
 * - SgCache.lock(title, text): Joomla-Brain "lock-out modal". Covers the
 *   window while a request runs; the backdrop and Esc can't close it. Close
 *   it with .done() on success, or .fail(message) to show the error in the
 *   same modal with a Close button.
 * - SgCache.confirm(title, text, okLabel): a Bootstrap modal confirm that
 *   resolves to true or false (instead of window.confirm()).
 * - SgCache.post(action, data): POST to the plugin's com_ajax endpoint with
 *   the form token, resolves to the decoded JSON answer.
 * - SgCache.purge(path): purge everything ('' or 'all') or one path,
 *   behind the lock-out modal. Resolves to the JSON answer.
 *
 * Needs window.SgCacheConfig = {endpoint, token, strings}, printed by the
 * page next to this script. Built without Bootstrap's JavaScript, so it
 * works on every admin page (Atum styles the modal markup).
 *
 * @copyright   Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */
(function () {
    'use strict';

    if (window.SgCache) {
        return;
    }

    var cfg = function () {
        return window.SgCacheConfig || { endpoint: '', token: '', strings: {} };
    };

    var str = function (key, fallback) {
        var s = cfg().strings || {};
        return Object.prototype.hasOwnProperty.call(s, key) ? s[key] : fallback;
    };

    var el = function (tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) { e.className = cls; }
        if (text !== undefined && text !== null) { e.textContent = text; }
        return e;
    };

    var counter = 0;

    /**
     * Builds a static modal: returns {root, body, footer, close()}.
     */
    var buildModal = function (title) {
        counter += 1;
        var id = 'sgcache-modal-' + counter;

        var root = el('div', 'modal fade show sgcache-modal');
        root.setAttribute('role', 'dialog');
        root.setAttribute('aria-modal', 'true');
        root.setAttribute('aria-labelledby', id + '-title');
        root.setAttribute('tabindex', '-1');
        root.style.display = 'block';

        var dialog  = el('div', 'modal-dialog modal-dialog-centered');
        var content = el('div', 'modal-content');
        var header  = el('div', 'modal-header px-3');
        var h       = el('h2', 'modal-title h5', title);
        h.id = id + '-title';
        header.appendChild(h);

        var body   = el('div', 'modal-body p-3');
        var footer = el('div', 'modal-footer px-3');

        content.appendChild(header);
        content.appendChild(body);
        content.appendChild(footer);
        dialog.appendChild(content);
        root.appendChild(dialog);

        var backdrop = el('div', 'modal-backdrop fade show');
        var previous = document.activeElement;

        document.body.appendChild(backdrop);
        document.body.appendChild(root);
        document.body.classList.add('modal-open');

        // Keep keyboard focus inside the modal while it is open.
        var trap = function (ev) {
            if (ev.key === 'Escape') {
                ev.preventDefault();
                ev.stopPropagation();
                return;
            }
            if (ev.key !== 'Tab') { return; }
            var items = root.querySelectorAll('button:not([disabled]), [href], input, select, textarea');
            if (!items.length) { ev.preventDefault(); root.focus(); return; }
            var first = items[0];
            var last  = items[items.length - 1];
            if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
            else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
        };
        document.addEventListener('keydown', trap, true);
        root.focus();

        return {
            root: root,
            body: body,
            footer: footer,
            close: function () {
                document.removeEventListener('keydown', trap, true);
                root.remove();
                backdrop.remove();
                if (!document.querySelector('.sgcache-modal')) {
                    document.body.classList.remove('modal-open');
                }
                if (previous && typeof previous.focus === 'function') {
                    try { previous.focus(); } catch (e) { /* element gone */ }
                }
            }
        };
    };

    var lock = function (title, text) {
        var m = buildModal(title);
        var row = el('div', 'd-flex align-items-center gap-3');
        var spinner = el('span', 'spinner-border flex-shrink-0');
        spinner.setAttribute('role', 'status');
        spinner.setAttribute('aria-hidden', 'true');
        row.appendChild(spinner);
        row.appendChild(el('span', '', text));
        row.setAttribute('aria-live', 'polite');
        m.body.appendChild(row);
        m.footer.classList.add('d-none');

        return {
            done: function () { m.close(); },
            fail: function (message) {
                m.body.textContent = '';
                var box = el('div', 'alert alert-danger mb-0', message);
                box.setAttribute('role', 'alert');
                m.body.appendChild(box);
                var contact = str('contact', '');
                if (contact) { m.body.appendChild(el('p', 'small mt-3 mb-0', contact)); }
                m.footer.classList.remove('d-none');
                var close = el('button', 'btn btn-primary', str('close', 'Close'));
                close.type = 'button';
                close.addEventListener('click', function () { m.close(); });
                m.footer.textContent = '';
                m.footer.appendChild(close);
                close.focus();
            }
        };
    };

    var confirmModal = function (title, text, okLabel) {
        return new Promise(function (resolve) {
            var m = buildModal(title);
            m.body.appendChild(el('p', 'mb-0', text));
            var cancel = el('button', 'btn btn-secondary', str('cancel', 'Cancel'));
            var ok     = el('button', 'btn btn-danger', okLabel);
            cancel.type = 'button';
            ok.type = 'button';
            cancel.addEventListener('click', function () { m.close(); resolve(false); });
            ok.addEventListener('click', function () { m.close(); resolve(true); });
            m.footer.appendChild(cancel);
            m.footer.appendChild(ok);
            cancel.focus();
        });
    };

    var post = function (action, data) {
        var c = cfg();
        var body = new FormData();
        body.append('action', action);
        Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); });
        body.append(c.token, '1');

        return fetch(c.endpoint, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) {
                if (!r.ok) { throw new Error('HTTP ' + r.status); }
                return r.json();
            });
    };

    var purge = function (path) {
        var one = path && path !== 'all';
        var l = lock(
            str('purgeTitle', 'Purging the SiteGround cache'),
            one ? str('purgingPath', 'Asking SiteGround to purge %s…').replace('%s', path)
                : str('purgingAll', 'Asking SiteGround to purge every cached page…')
        );

        return post('purge', one ? { purge_path: path } : {})
            .then(function (data) {
                if (data && data.success) {
                    l.done();
                } else {
                    l.fail((data && (data.message || data.error)) || str('failed', 'The purge failed.'));
                }
                return data || {};
            })
            .catch(function (e) {
                var msg = str('failed', 'The purge failed.') + ' (' + e.message + ')';
                l.fail(msg);
                return { success: false, message: msg };
            });
    };

    window.SgCache = { lock: lock, confirm: confirmModal, post: post, purge: purge };
})();
