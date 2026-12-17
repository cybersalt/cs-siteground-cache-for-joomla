<?php

/**
 * @package     Cybersalt.Plugin.System.SgCache
 * @copyright   Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Cybersalt\Plugin\System\SgCache\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Cybersalt\Plugin\System\SgCache\AdminAssets;
use Cybersalt\Plugin\System\SgCache\LogViewer;
use Cybersalt\Plugin\System\SgCache\SiteToolsClient;
use Cybersalt\Plugin\System\SgCache\SupportHelper;

class StatusdashboardField extends FormField
{
    protected $type = 'Statusdashboard';

    protected function getInput(): string
    {
        $token   = Session::getFormToken();
        $testUrl = Uri::base() . 'index.php?option=com_ajax&plugin=sgcache&group=system&format=raw&' . $token . '=1&action=test';
        // Defense-in-depth: encode the URL via json_encode() for safe JS-string-context
        // interpolation (matches the v2.1.0 tmpl/viewer.php hardening pattern).
        $testUrlJs = json_encode($testUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
        $jsFlags   = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;
        $ajaxBase  = Uri::base() . 'index.php?option=com_ajax&plugin=sgcache&group=system&format=raw&' . $token . '=1&action=';
        $selfTestUrlJs  = json_encode($ajaxBase . 'selftest', $jsFlags);
        $decisionsUrlJs = json_encode($ajaxBase . 'decisions', $jsFlags);
        $stringsJs      = json_encode([
            'running'  => html_entity_decode(Text::_('PLG_SYSTEM_SGCACHE_STATUS_SELFTEST_RUNNING'), ENT_QUOTES, 'UTF-8'),
            'home'     => Text::_('PLG_SYSTEM_SGCACHE_STATUS_SELFTEST_HOME'),
            'article'  => Text::_('PLG_SYSTEM_SGCACHE_STATUS_SELFTEST_ARTICLE'),
            'details'  => Text::_('PLG_SYSTEM_SGCACHE_STATUS_SELFTEST_DETAILS'),
            'none'     => Text::_('PLG_SYSTEM_SGCACHE_STATUS_RECENT_NONE'),
            'recent'   => Text::_('PLG_SYSTEM_SGCACHE_STATUS_RECENT_VALUE'),
            'failed'   => Text::_('PLG_SYSTEM_SGCACHE_STATUS_SELFTEST_FAILED') . ' ' . SupportHelper::getContactSentence(),
            'testing'      => Text::_('PLG_SYSTEM_SGCACHE_STATUS_TESTING'),
            'reachable'    => Text::_('PLG_SYSTEM_SGCACHE_STATUS_REACHABLE'),
            'notReachable' => Text::_('PLG_SYSTEM_SGCACHE_STATUS_NOT_REACHABLE'),
            'notOnSg'      => Text::_('PLG_SYSTEM_SGCACHE_STATUS_NOT_ON_SG'),
            'testFailed'   => Text::_('PLG_SYSTEM_SGCACHE_STATUS_TEST_FAILED'),
            'stripping'    => Text::_('PLG_SYSTEM_SGCACHE_STATUS_STRIPPING'),
            'notStripping' => Text::_('PLG_SYSTEM_SGCACHE_STATUS_NOT_STRIPPING'),
            'strippingDef' => Text::_('PLG_SYSTEM_SGCACHE_STATUS_STRIPPING_DEFAULT'),
        ], $jsFlags);
        $selfTestBtn = Text::_('PLG_SYSTEM_SGCACHE_STATUS_SELFTEST_BTN');
        $labelRecent = Text::_('PLG_SYSTEM_SGCACHE_STATUS_LABEL_RECENT');
        $logoUrl = htmlspecialchars(LogViewer::mediaUrl('images/logo.svg'), ENT_QUOTES, 'UTF-8');
        $assets  = AdminAssets::useInForm();

        $isSiteGround = SiteToolsClient::isSiteGround();
        $sgStatusText = $isSiteGround
            ? Text::_('PLG_SYSTEM_SGCACHE_STATUS_SG_DETECTED')
            : Text::_('PLG_SYSTEM_SGCACHE_STATUS_SG_NOT_DETECTED');
        $sgStatusClass = $isSiteGround ? 'ok' : 'warn';

        $title    = Text::_('PLG_SYSTEM_SGCACHE_STATUS_TITLE');
        $subtitle = Text::_('PLG_SYSTEM_SGCACHE_STATUS_SUBTITLE');
        $testBtn  = Text::_('PLG_SYSTEM_SGCACHE_STATUS_TEST_BTN');

        $labelSG       = Text::_('PLG_SYSTEM_SGCACHE_STATUS_LABEL_SG');
        $labelSocket   = Text::_('PLG_SYSTEM_SGCACHE_STATUS_LABEL_SOCKET');
        $labelCookie   = Text::_('PLG_SYSTEM_SGCACHE_STATUS_LABEL_COOKIE');
        $labelLastTest = Text::_('PLG_SYSTEM_SGCACHE_STATUS_LABEL_LAST_TEST');
        $checking      = Text::_('PLG_SYSTEM_SGCACHE_STATUS_CHECKING');
        $never         = Text::_('PLG_SYSTEM_SGCACHE_STATUS_NEVER');

        return <<<HTML
        {$assets}
        <div class="sgstatus">

        <div class="sgstatus-card">
            <div class="sgstatus-card-logo">
                <img src="{$logoUrl}" alt="Cybersalt SiteGround Cache">
            </div>
            <div class="sgstatus-card-title">
                <h3>{$title}</h3>
                <p>{$subtitle}</p>
            </div>
            <div class="sgstatus-card-actions">
                <button type="button" class="btn btn-sm btn-primary" onclick="sgstatusRunTest()">{$testBtn}</button>
                <button type="button" class="btn btn-sm btn-secondary" id="sgstatus-selftest-btn" onclick="sgstatusSelfTest()">{$selfTestBtn}</button>
            </div>
        </div>

        <div id="sgstatus-warning"></div>
        <div id="sgstatus-selftest"></div>

        <div class="sgstatus-grid" id="sgstatus-grid">
            <div class="sgstatus-tile {$sgStatusClass}">
                <div class="sgstatus-tile-label">{$labelSG}</div>
                <div class="sgstatus-tile-value"><span class="sgstatus-tile-dot"></span>{$sgStatusText}</div>
            </div>
            <div class="sgstatus-tile" id="sgstatus-tile-socket">
                <div class="sgstatus-tile-label">{$labelSocket}</div>
                <div class="sgstatus-tile-value"><span class="sgstatus-tile-dot"></span>{$checking}</div>
            </div>
            <div class="sgstatus-tile" id="sgstatus-tile-cookie">
                <div class="sgstatus-tile-label">{$labelCookie}</div>
                <div class="sgstatus-tile-value"><span class="sgstatus-tile-dot"></span>{$checking}</div>
            </div>
            <div class="sgstatus-tile" id="sgstatus-tile-recent">
                <div class="sgstatus-tile-label">{$labelRecent}</div>
                <div class="sgstatus-tile-value"><span class="sgstatus-tile-dot"></span>{$checking}</div>
            </div>
            <div class="sgstatus-tile" id="sgstatus-tile-lasttest">
                <div class="sgstatus-tile-label">{$labelLastTest}</div>
                <div class="sgstatus-tile-value">{$never}</div>
            </div>
        </div>
        </div>

        <script>
        (function() {
            var TEST_URL = {$testUrlJs};
            var SELFTEST_URL = {$selfTestUrlJs};
            var DECISIONS_URL = {$decisionsUrlJs};
            var S = {$stringsJs};

            function el(tag, cls, text) {
                var e = document.createElement(tag);
                if (cls) e.className = cls;
                if (text !== undefined) e.textContent = text;
                return e;
            }

            function showDecisions(d) {
                var tile = document.getElementById('sgstatus-tile-recent');
                var warn = document.getElementById('sgstatus-warning');
                if (!tile || !d) return;
                var v = tile.querySelector('.sgstatus-tile-value');
                tile.classList.remove('ok', 'warn', 'fail');
                v.textContent = '';
                v.appendChild(el('span', 'sgstatus-tile-dot'));
                if (!d.total) {
                    v.appendChild(document.createTextNode(S.none));
                } else {
                    tile.classList.add(d.warning ? 'warn' : 'ok');
                    v.appendChild(document.createTextNode(S.recent.replace('%1\$d', d.cached).replace('%2\$d', d.total)));
                }
                warn.textContent = '';
                if (d.warning) warn.appendChild(el('div', 'alert alert-warning', d.warning));
            }

            window.sgstatusSelfTest = function() {
                var box = document.getElementById('sgstatus-selftest');
                var btn = document.getElementById('sgstatus-selftest-btn');
                box.textContent = '';
                box.appendChild(el('div', 'alert alert-info', S.running));
                btn.disabled = true;
                fetch(SELFTEST_URL).then(function(r) { return r.json(); }).then(function(d) {
                    btn.disabled = false;
                    box.textContent = '';
                    if (!d.success) { box.appendChild(el('div', 'alert alert-warning', d.message || S.failed)); return; }
                    (d.rows || []).forEach(function(row) {
                        var cls = row.status === 'ok' ? 'alert-success' : (row.status === 'fail' ? 'alert-danger' : 'alert-warning');
                        var a = el('div', 'alert sgstatus-result ' + cls);
                        var head = el('div');
                        head.appendChild(el('strong', '', (row.kind === 'home' ? S.home : S.article) + ': '));
                        head.appendChild(document.createTextNode(row.message));
                        a.appendChild(head);
                        a.appendChild(el('div', 'sgstatus-result-url', row.url));
                        var det = el('details');
                        det.appendChild(el('summary', '', S.details));
                        det.appendChild(el('pre', '', JSON.stringify({ first: row.first, second: row.second }, null, 2)));
                        a.appendChild(det);
                        box.appendChild(a);
                    });
                    showDecisions(d.decisions);
                }).catch(function() {
                    btn.disabled = false;
                    box.textContent = '';
                    box.appendChild(el('div', 'alert alert-danger', S.failed));
                });
            };

            function loadDecisions() {
                fetch(DECISIONS_URL).then(function(r) { return r.json(); }).then(function(d) { showDecisions(d.decisions); }).catch(function() {});
            }

            function setTile(id, cls, text) {
                var el = document.getElementById(id);
                if (!el) return;
                el.classList.remove('ok', 'warn', 'fail');
                if (cls) el.classList.add(cls);
                var v = el.querySelector('.sgstatus-tile-value');
                if (!v) return;
                v.textContent = '';
                var dot = document.createElement('span');
                dot.className = 'sgstatus-tile-dot';
                v.appendChild(dot);
                v.appendChild(document.createTextNode(text));
            }

            function setLastTest(text) {
                var el = document.getElementById('sgstatus-tile-lasttest');
                if (!el) return;
                var v = el.querySelector('.sgstatus-tile-value');
                if (v) v.textContent = text;
            }

            window.sgstatusRunTest = function() {
                setTile('sgstatus-tile-socket', '', S.testing);
                fetch(TEST_URL).then(function(r) { return r.json(); }).then(function(d) {
                    if (d.siteground && d.daemon) {
                        setTile('sgstatus-tile-socket', 'ok', S.reachable);
                    } else if (d.siteground) {
                        setTile('sgstatus-tile-socket', 'fail', S.notReachable);
                    } else {
                        setTile('sgstatus-tile-socket', 'warn', S.notOnSg);
                    }
                    setLastTest(new Date().toLocaleString());
                }).catch(function() {
                    setTile('sgstatus-tile-socket', 'fail', S.testFailed);
                    setLastTest(new Date().toLocaleString());
                });
            };

            function readSuppressSetting() {
                var input = document.querySelector('input[name="jform[params][suppress_session_cookie]"]:checked');
                if (input) {
                    if (input.value === '1') setTile('sgstatus-tile-cookie', 'ok', S.stripping);
                    else                    setTile('sgstatus-tile-cookie', 'warn', S.notStripping);
                } else {
                    setTile('sgstatus-tile-cookie', 'ok', S.strippingDef);
                }
            }

            function init() {
                readSuppressSetting();
                sgstatusRunTest();
                loadDecisions();
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', init);
            } else {
                init();
            }
        })();
        </script>
HTML;
    }

    protected function getLabel(): string
    {
        return '';
    }
}
