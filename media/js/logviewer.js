/**
 * Cybersalt SiteGround Cache: the log viewer (Joomla-Brain "Standard Log
 * Viewer"), used on the Logs tab and on the full-page viewer.
 *
 * Every element with data-sglog-config is one viewer. Entries are built with
 * textContent only, so nothing in a log entry is ever read as HTML.
 * Clear All needs admin.js (SgCache.confirm / SgCache.lock / SgCache.post).
 *
 * @copyright   Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */
(function () {
    'use strict';

    var PAGE = 25;

    var el = function (tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) { e.className = cls; }
        if (text !== undefined && text !== null) { e.textContent = String(text); }
        return e;
    };

    var fmt = function (s) {
        var args = Array.prototype.slice.call(arguments, 1);
        var i = 0;
        return String(s)
            .replace(/%(\d+)\$[sd]/g, function (m, n) { return args[parseInt(n, 10) - 1]; })
            .replace(/%[sd]/g, function () { return args[i++]; });
    };

    var init = function (root) {
        if (root.dataset.sglogReady) { return; }
        root.dataset.sglogReady = '1';

        var cfg;
        try { cfg = JSON.parse(root.getAttribute('data-sglog-config')); } catch (e) { return; }
        var T = cfg.strings || {};
        var q = function (name) { return root.querySelector('[data-sglog="' + name + '"]'); };
        var limit = PAGE;

        var base = function (action) {
            return cfg.endpoint + '&' + encodeURIComponent(cfg.token) + '=1&action=' + action;
        };

        var filters = function () {
            return {
                search: q('search').value.trim(),
                level: q('level').value,
                event: q('event').value,
                range: q('range').value,
                purges: q('show').value === 'purges' ? '1' : '',
                request_id: q('request').value.trim()
            };
        };

        var withFilters = function (url) {
            var f = filters();
            Object.keys(f).forEach(function (k) { if (f[k]) { url += '&' + k + '=' + encodeURIComponent(f[k]); } });
            return url;
        };

        var alertBox = q('alert');
        var showAlert = function (type, text) {
            alertBox.textContent = '';
            var a = el('div', 'alert alert-' + type + ' mb-0', text);
            alertBox.appendChild(a);
            alertBox.hidden = false;
            clearTimeout(showAlert.t);
            showAlert.t = setTimeout(function () { alertBox.hidden = true; }, 8000);
        };

        var getJson = function (url) {
            return fetch(url, { credentials: 'same-origin' }).then(function (r) {
                if (!r.ok) { throw new Error('HTTP ' + r.status); }
                return r.json();
            });
        };

        var markActiveCard = function () {
            var f = filters();
            root.querySelectorAll('[data-sglog-card]').forEach(function (card) {
                var k = card.getAttribute('data-sglog-card');
                var on = (k === 'all' && !f.search && !f.level && !f.event && !f.range && !f.purges && !f.request_id)
                    || (k === '24h' && f.range === '24h' && !f.level && !f.purges)
                    || (k === 'purges' && f.purges && !f.level)
                    || (k === 'warning' && f.level === 'warning')
                    || (k === 'error' && f.level === 'error');
                card.classList.toggle('active', on);
                card.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
        };

        var loadStats = function () {
            getJson(base('stats')).then(function (data) {
                if (!data.success) { return; }
                var s = data.stats || {};
                q('n-all').textContent = s.entry_count || 0;
                q('n-requests').textContent = fmt(T.requests, s.request_count || 0);
                q('n-24h').textContent = s.last_24h || 0;
                q('n-purges').textContent = s.purge_count || 0;
                q('n-warning').textContent = s.warnings || 0;
                q('n-error').textContent = s.errors || 0;
                q('n-size').textContent = s.file_size_human || '0 B';

                var sel = q('event');
                var current = sel.value;
                while (sel.options.length > 1) { sel.remove(1); }
                Object.keys(s.events || {}).sort().forEach(function (name) {
                    var o = el('option', '', name + ' (' + s.events[name] + ')');
                    o.value = name;
                    if (name === current) { o.selected = true; }
                    sel.appendChild(o);
                });
            }).catch(function () { /* the list shows the error */ });
        };

        var render = function (data) {
            var list = q('entries');
            var foot = q('footer');
            list.textContent = '';
            var entries = data.entries || [];

            if (!entries.length) {
                var f = filters();
                var filtered = f.search || f.level || f.event || f.range || f.purges || f.request_id;
                list.appendChild(el('div', 'alert alert-info m-3', filtered ? T.noMatch : T.noEntries));
                foot.hidden = true;
                return;
            }

            entries.forEach(function (entry) {
                var level = ['info', 'warning', 'error', 'debug'].indexOf(entry.level) >= 0 ? entry.level : 'info';
                var d = el('details', 'sglog-entry sglog-level-' + level);
                var sum = el('summary', 'sglog-entry-head');
                sum.appendChild(el('span', 'sglog-time', entry.timestamp || ''));
                sum.appendChild(el('span', 'sglog-rid', entry.request_id || ''));
                sum.appendChild(el('span', 'sglog-badge sglog-badge-' + level, T['level_' + level] || level));
                sum.appendChild(el('span', 'sglog-event', entry.event || ''));
                sum.appendChild(el('span', 'sglog-elapsed', (parseInt(entry.elapsed_ms, 10) || 0) + ' ms'));
                d.appendChild(sum);
                d.appendChild(el('pre', 'sglog-data', JSON.stringify(entry.data || {}, null, 2)));
                list.appendChild(d);
            });

            q('showing').textContent = fmt(T.showing, entries.length, data.total || entries.length);
            q('more').hidden = entries.length >= (data.total || 0);
            foot.hidden = false;
        };

        var loadEntries = function () {
            var list = q('entries');
            list.setAttribute('aria-busy', 'true');
            getJson(withFilters(base('view') + '&lines=' + limit + '&offset=0')).then(function (data) {
                list.removeAttribute('aria-busy');
                if (!data.success) { throw new Error(data.error || ''); }
                render(data);
            }).catch(function (e) {
                list.removeAttribute('aria-busy');
                list.textContent = '';
                list.appendChild(el('div', 'alert alert-danger m-3', T.loadFailed + (e.message ? ' (' + e.message + ')' : '')));
                q('footer').hidden = true;
            });
        };

        var refresh = function () {
            limit = PAGE;
            markActiveCard();
            loadStats();
            loadEntries();
        };

        var setFilters = function (values) {
            q('search').value = values.search || '';
            q('level').value = values.level || '';
            q('event').value = values.event || '';
            q('range').value = values.range || '';
            q('show').value = values.show || '';
            q('request').value = values.request || '';
            refresh();
        };

        // Stat cards filter the list.
        root.querySelectorAll('[data-sglog-card]').forEach(function (card) {
            card.addEventListener('click', function () {
                var k = card.getAttribute('data-sglog-card');
                if (k === 'all') { setFilters({}); }
                else if (k === '24h') { setFilters({ range: '24h' }); }
                else if (k === 'purges') { setFilters({ show: 'purges' }); }
                else { setFilters({ level: k }); }
            });
        });

        ['level', 'event', 'range', 'show'].forEach(function (n) { q(n).addEventListener('change', refresh); });
        ['search', 'request'].forEach(function (n) {
            q(n).addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter') { ev.preventDefault(); refresh(); }
            });
            q(n).addEventListener('change', refresh);
        });

        q('reset').addEventListener('click', function () { setFilters({}); });
        q('refresh').addEventListener('click', refresh);
        q('more').addEventListener('click', function () { limit += PAGE; loadEntries(); });
        q('dump').addEventListener('click', function () { window.open(withFilters(base('dump')), '_blank', 'noopener'); });
        q('csv').addEventListener('click', function () { window.location.href = withFilters(base('csv')); });
        q('download').addEventListener('click', function () { window.location.href = base('download'); });

        var full = q('full');
        if (full) {
            full.addEventListener('click', function () {
                var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark'
                    || document.documentElement.getAttribute('data-color-scheme') === 'dark';
                window.open(base('viewer') + '&theme=' + (dark ? 'dark' : 'light'), '_blank', 'noopener');
            });
        }

        q('test').addEventListener('click', function () {
            getJson(base('test')).then(function (data) {
                if (data.success) {
                    showAlert('success', fmt(T.testPassed, data.bytes_written || 0));
                    refresh();
                } else {
                    showAlert('danger', fmt(T.testFailed, (data.errors || []).join(' ')));
                }
            }).catch(function (e) { showAlert('danger', fmt(T.testFailed, e.message)); });
        });

        q('clear').addEventListener('click', function () {
            if (!window.SgCache) { return; }
            window.SgCache.confirm(T.clearTitle, T.clearConfirm, T.clearAll).then(function (yes) {
                if (!yes) { return; }
                var l = window.SgCache.lock(T.clearTitle, T.clearing);
                window.SgCache.post('clear').then(function (data) {
                    if (data && data.success) {
                        l.done();
                        showAlert('success', T.cleared);
                        refresh();
                    } else {
                        l.fail(T.clearFailed);
                    }
                }).catch(function (e) { l.fail(T.clearFailed + ' (' + e.message + ')'); });
            });
        });

        refresh();
    };

    var start = function () {
        document.querySelectorAll('[data-sglog-config]').forEach(init);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
