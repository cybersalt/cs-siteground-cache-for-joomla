<?php

/**
 * @package     Cybersalt.Plugin.System.SgCache
 * @copyright   Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Cybersalt\Plugin\System\SgCache;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

/**
 * The log viewer's markup (Joomla-Brain "Standard Log Viewer"), shared by the
 * Logs tab (LogviewerbuttonField) and the full-page viewer (tmpl/viewer.php).
 * Behaviour is in media/plg_system_sgcache/js/logviewer.js, colours in
 * media/plg_system_sgcache/css/admin.css.
 */
final class LogViewer
{
    /** URL of a file in the plugin's media folder, cache-busted by its mtime. */
    public static function mediaUrl(string $path, bool $absolute = false): string
    {
        $file    = JPATH_ROOT . '/media/plg_system_sgcache/' . $path;
        $version = is_file($file) ? (string) filemtime($file) : '1';

        return ($absolute ? rtrim(Uri::root(), '/') : Uri::root(true)) . '/media/plg_system_sgcache/' . $path . '?v=' . $version;
    }

    /**
     * @param string $id    Unique element id.
     * @param bool   $full  true on the full-page viewer (no "Open full viewer").
     */
    public static function render(string $id, bool $full = false): string
    {
        $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $t = static fn (string $k): string => htmlspecialchars(Text::_('PLG_SYSTEM_SGCACHE_' . $k), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $config = json_encode([
            'endpoint' => AdminAssets::endpoint(),
            'token'    => Session::getFormToken(),
            'strings'  => [
                'requests'     => Text::_('PLG_SYSTEM_SGCACHE_LOG_STAT_REQUESTS'),
                'showing'      => Text::_('PLG_SYSTEM_SGCACHE_LOG_SHOWING'),
                'noEntries'    => Text::_('PLG_SYSTEM_SGCACHE_LOG_NO_ENTRIES'),
                'noMatch'      => Text::_('PLG_SYSTEM_SGCACHE_LOG_NO_MATCH'),
                'loadFailed'   => Text::_('PLG_SYSTEM_SGCACHE_LOG_LOAD_FAILED'),
                'testPassed'   => Text::_('PLG_SYSTEM_SGCACHE_LOG_TEST_PASSED'),
                'testFailed'   => Text::_('PLG_SYSTEM_SGCACHE_LOG_TEST_FAILED'),
                'clearTitle'   => Text::_('PLG_SYSTEM_SGCACHE_LOG_CLEAR_TITLE'),
                'clearConfirm' => Text::_('PLG_SYSTEM_SGCACHE_LOG_CLEAR_CONFIRM'),
                'clearAll'     => Text::_('PLG_SYSTEM_SGCACHE_LOG_CLEAR_ALL'),
                'clearing'     => Text::_('PLG_SYSTEM_SGCACHE_LOG_CLEARING'),
                'cleared'      => Text::_('PLG_SYSTEM_SGCACHE_LOG_CLEARED'),
                'clearFailed'  => Text::_('PLG_SYSTEM_SGCACHE_LOG_CLEAR_FAILED') . ' ' . SupportHelper::getContactSentence(),
                'level_info'    => Text::_('PLG_SYSTEM_SGCACHE_LOG_LEVEL_INFO'),
                'level_warning' => Text::_('PLG_SYSTEM_SGCACHE_LOG_LEVEL_WARNING'),
                'level_error'   => Text::_('PLG_SYSTEM_SGCACHE_LOG_LEVEL_ERROR'),
                'level_debug'   => Text::_('PLG_SYSTEM_SGCACHE_LOG_LEVEL_DEBUG'),
            ],
        ], AdminAssets::JSON_FLAGS);

        $logFile  = Logger::getLogFile();
        $writable = is_file($logFile) ? is_writable($logFile) : is_writable(\dirname($logFile));
        $sg       = SiteToolsClient::isSiteGround();
        $sgText   = Text::_($sg ? 'PLG_SYSTEM_SGCACHE_STATUS_SG_DETECTED' : 'PLG_SYSTEM_SGCACHE_STATUS_SG_NOT_DETECTED');
        $fullBtn  = $full ? '' : '<button type="button" class="btn btn-sm btn-secondary" data-sglog="full"><span class="icon-out-2" aria-hidden="true"></span> ' . $t('LOG_VIEW_FULL') . '</button>';
        $cls      = $full ? 'sglog sglog-full' : 'sglog';

        $card = static fn (string $key, string $num, string $label, string $tone = '', string $sub = ''): string =>
            '<button type="button" class="sglog-card ' . $tone . '" data-sglog-card="' . $key . '" aria-pressed="false" title="' . $t('LOG_CARD_HINT') . '">'
            . '<span class="sglog-card-value" data-sglog="n-' . $num . '">-</span>'
            . '<span class="sglog-card-label">' . $label . '</span>' . $sub . '</button>';

        $ranges = '';
        foreach (['1h' => 'LOG_FILTER_1H', '24h' => 'LOG_STAT_24H', '7d' => 'LOG_FILTER_7D', '30d' => 'LOG_FILTER_30D'] as $v => $k) {
            $ranges .= '<option value="' . $v . '">' . $t($k) . '</option>';
        }

        $levels = '';
        foreach (['info', 'warning', 'error', 'debug'] as $lv) {
            $levels .= '<option value="' . $lv . '">' . $t('LOG_LEVEL_' . strtoupper($lv)) . '</option>';
        }

        return '<div class="' . $cls . '" id="' . $e($id) . '" data-sglog-config="' . $e((string) $config) . '">'
            . '<div class="sglog-stats">'
            . $card('all', 'all', $t('LOG_STAT_TOTAL'), '', '<span class="sglog-card-sub" data-sglog="n-requests"></span>')
            . $card('24h', '24h', $t('LOG_STAT_24H'))
            . $card('purges', 'purges', $t('LOG_STAT_PURGES'), 'ok')
            . $card('warning', 'warning', $t('LOG_STAT_WARNINGS'), 'warn')
            . $card('error', 'error', $t('LOG_STAT_ERRORS'), 'fail')
            . '<div class="sglog-card"><span class="sglog-card-value" data-sglog="n-size">-</span><span class="sglog-card-label">' . $t('LOG_STAT_SIZE') . '</span>'
            . '<span class="sglog-card-sub">' . $t('STATUS_LABEL_SG') . ': ' . $e($sgText) . '</span></div>'
            . '</div>'
            . '<div class="sglog-toolbar">'
            . '<button type="button" class="btn btn-sm btn-primary" data-sglog="refresh"><span class="icon-loop" aria-hidden="true"></span> ' . $t('LOG_REFRESH') . '</button>'
            . '<button type="button" class="btn btn-sm btn-secondary" data-sglog="dump" title="' . $t('LOG_DUMP_DESC') . '"><span class="icon-file-alt" aria-hidden="true"></span> ' . $t('LOG_DUMP') . '</button>'
            . '<button type="button" class="btn btn-sm btn-secondary" data-sglog="csv"><span class="icon-download" aria-hidden="true"></span> ' . $t('LOG_CSV') . '</button>'
            . '<button type="button" class="btn btn-sm btn-secondary" data-sglog="download"><span class="icon-download" aria-hidden="true"></span> ' . $t('LOG_DOWNLOAD') . '</button>'
            . '<button type="button" class="btn btn-sm btn-secondary" data-sglog="test"><span class="icon-wrench" aria-hidden="true"></span> ' . $t('LOG_TEST_LOGGING') . '</button>'
            . $fullBtn
            . '<span class="sglog-spacer"></span>'
            . '<button type="button" class="btn btn-sm btn-danger" data-sglog="clear"><span class="icon-trash" aria-hidden="true"></span> ' . $t('LOG_CLEAR_ALL') . '</button>'
            . '</div>'
            . '<div class="sglog-alert" data-sglog="alert" role="status" aria-live="polite" hidden></div>'
            . '<div class="sglog-filters" role="search">'
            . '<div><label class="form-label" for="' . $e($id) . '-search">' . $t('LOG_FILTER_SEARCH') . '</label>'
            . '<input type="search" class="form-control form-control-sm" id="' . $e($id) . '-search" data-sglog="search" placeholder="' . $t('LOG_FILTER_SEARCH_HINT') . '" maxlength="200"></div>'
            . '<div><label class="form-label" for="' . $e($id) . '-level">' . $t('LOG_FILTER_LEVEL') . '</label>'
            . '<select class="form-select form-select-sm" id="' . $e($id) . '-level" data-sglog="level"><option value="">' . $t('LOG_FILTER_ALL') . '</option>' . $levels . '</select></div>'
            . '<div><label class="form-label" for="' . $e($id) . '-event">' . $t('LOG_FILTER_EVENT') . '</label>'
            . '<select class="form-select form-select-sm" id="' . $e($id) . '-event" data-sglog="event"><option value="">' . $t('LOG_FILTER_ALL') . '</option></select></div>'
            . '<div><label class="form-label" for="' . $e($id) . '-range">' . $t('LOG_FILTER_WHEN') . '</label>'
            . '<select class="form-select form-select-sm" id="' . $e($id) . '-range" data-sglog="range"><option value="">' . $t('LOG_FILTER_ANY_TIME') . '</option>' . $ranges . '</select></div>'
            . '<div><label class="form-label" for="' . $e($id) . '-show">' . $t('LOG_FILTER_SHOW') . '</label>'
            . '<select class="form-select form-select-sm" id="' . $e($id) . '-show" data-sglog="show"><option value="">' . $t('LOG_FILTER_ALL_ENTRIES') . '</option><option value="purges">' . $t('LOG_FILTER_PURGES') . '</option></select></div>'
            . '<div><label class="form-label" for="' . $e($id) . '-request">' . $t('LOG_FILTER_REQUEST') . '</label>'
            . '<input type="text" class="form-control form-control-sm" id="' . $e($id) . '-request" data-sglog="request" maxlength="64" size="10"></div>'
            . '<div><button type="button" class="btn btn-sm btn-secondary" data-sglog="reset">' . $t('LOG_FILTER_RESET') . '</button></div>'
            . '</div>'
            . '<div class="sglog-entries" data-sglog="entries"><div class="p-3">' . $t('LOG_LOADING') . '</div></div>'
            . '<div class="sglog-footer" data-sglog="footer" hidden><span data-sglog="showing"></span> '
            . '<button type="button" class="btn btn-sm btn-secondary ms-2" data-sglog="more">' . $t('LOG_SHOW_MORE') . '</button></div>'
            . '<div class="sglog-file">' . $t('LOG_FILE_LABEL') . ': ' . $e($logFile) . ' &middot; ' . $t('LOG_FILE_WRITABLE') . ': ' . $e(Text::_($writable ? 'JYES' : 'JNO')) . '</div>'
            . '</div>';
    }
}
