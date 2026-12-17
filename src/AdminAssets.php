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
 * The tags that load media/plg_system_sgcache/js/admin.js (lock-out modal,
 * modal confirm, POST helper) with its settings. Printed by the header
 * Purge button on every admin page and by the settings fields; the script
 * and the settings both guard against being loaded twice.
 */
final class AdminAssets
{
    public const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;

    /** The plugin's com_ajax endpoint (administrator), without a token. */
    public static function endpoint(): string
    {
        return Uri::base() . 'index.php?option=com_ajax&plugin=sgcache&group=system&format=raw';
    }

    /** <script> tags: the settings, then the file (cache-busted by its mtime). */
    public static function tags(): string
    {
        $src = htmlspecialchars(LogViewer::mediaUrl('js/admin.js'), ENT_QUOTES, 'UTF-8');

        return self::config() . '<script src="' . $src . '"></script>';
    }

    /**
     * Use the plugin's admin stylesheet and scripts through the Web Asset
     * Manager (form fields run before the head is rendered) and return the
     * settings script to print next to the field.
     */
    public static function useInForm(bool $logViewer = false): string
    {
        $wa = \Joomla\CMS\Factory::getApplication()->getDocument()->getWebAssetManager();

        if (!$wa->assetExists('style', 'plg_system_sgcache.admin')) {
            $wa->registerStyle('plg_system_sgcache.admin', 'plg_system_sgcache/admin.css', ['version' => 'auto']);
            $wa->registerScript('plg_system_sgcache.admin', 'plg_system_sgcache/admin.js', ['version' => 'auto']);
            $wa->registerScript('plg_system_sgcache.logviewer', 'plg_system_sgcache/logviewer.js', ['version' => 'auto'], [], ['plg_system_sgcache.admin']);
        }

        $wa->useStyle('plg_system_sgcache.admin')->useScript('plg_system_sgcache.admin');

        if ($logViewer) {
            $wa->useScript('plg_system_sgcache.logviewer');
        }

        return self::config();
    }

    /** The inline script with admin.js's settings (endpoint, token, strings). */
    public static function config(): string
    {
        $config = json_encode([
            'endpoint' => self::endpoint(),
            'token'    => Session::getFormToken(),
            'strings'  => [
                'purgeTitle'  => Text::_('PLG_SYSTEM_SGCACHE_MODAL_PURGE_TITLE'),
                'purgingAll'  => Text::_('PLG_SYSTEM_SGCACHE_MODAL_PURGING_ALL'),
                'purgingPath' => Text::_('PLG_SYSTEM_SGCACHE_MODAL_PURGING_PATH'),
                'failed'      => Text::_('PLG_SYSTEM_SGCACHE_PURGE_FAILED'),
                'close'       => Text::_('JCLOSE'),
                'cancel'      => Text::_('JCANCEL'),
                'contact'     => SupportHelper::getContactSentence(),
            ],
        ], self::JSON_FLAGS);

        return '<script>window.SgCacheConfig = window.SgCacheConfig || ' . $config . ';</script>';
    }
}
