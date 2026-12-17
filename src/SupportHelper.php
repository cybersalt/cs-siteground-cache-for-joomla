<?php

/**
 * @package     Cybersalt.Plugin.System.SgCache
 * @copyright   Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Cybersalt\Plugin\System\SgCache;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

/**
 * Support details (Joomla-Brain wishlist: "Built-In Support Area" and
 * "Support Screen With a Message Form"): the saved support settings, the
 * "please contact..." sentence used in error messages, and the site details
 * that go along with a message from the Support tab. Used by the Support
 * tab (what the admin sees) and the com_ajax handler (what gets sent), so
 * both always match.
 */
final class SupportHelper
{
    public const DEFAULT_EMAIL = 'support@cybersalt.com';

    public const DEFAULT_URL = 'https://www.cybersalt.com/services/support-request-form';

    public const DEFAULT_LABEL = 'Cybersalt support';

    public const DOCS_URL = 'https://docs.cybersalt.com/extensions/siteground-cache';

    public const CHANGELOG_URL = 'https://docs.cybersalt.com/extensions/siteground-cache/changelog';

    public const ISSUES_URL = 'https://github.com/cybersalt/cs-siteground-cache-for-joomla/issues';

    public const MESSAGE_TYPES = ['bug', 'feature', 'question', 'idea', 'other'];

    /**
     * The plugin's saved settings (not what is typed in the form but not
     * saved yet). Read from the database when the plugin isn't enabled.
     */
    public static function getParams(): Registry
    {
        $plugin = PluginHelper::getPlugin('system', 'sgcache');

        if (\is_object($plugin)) {
            return new Registry($plugin->params ?? '');
        }

        try {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->getQuery(true)
                ->select($db->quoteName('params'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('sgcache'));

            return new Registry((string) $db->setQuery($query)->loadResult());
        } catch (\Throwable $e) {
            return new Registry();
        }
    }

    /** The saved support email if it is a valid address, else ''. */
    public static function getSupportEmail(?Registry $params = null): string
    {
        $params ??= self::getParams();
        $email    = trim((string) $params->get('support_email', self::DEFAULT_EMAIL));

        return MailHelper::isEmailAddress($email) ? $email : '';
    }

    /** The saved support URL if it is an http(s) address, else ''. */
    public static function getSupportUrl(?Registry $params = null): string
    {
        $params ??= self::getParams();
        $url      = trim((string) $params->get('support_url', self::DEFAULT_URL));

        return preg_match('#^https?://[^\s"\'<>]+$#i', $url) ? $url : '';
    }

    /** How support is named in messages ("Cybersalt support"). */
    public static function getSupportLabel(?Registry $params = null): string
    {
        $params ??= self::getParams();
        $label    = trim(preg_replace('/\p{C}+/u', ' ', (string) $params->get('support_label', self::DEFAULT_LABEL)) ?? '');

        return mb_substr($label, 0, 100) ?: self::DEFAULT_LABEL;
    }

    /**
     * "If this keeps happening, contact Cybersalt support (email / url)."
     * Plain text: escape it where it goes into HTML.
     */
    public static function getContactSentence(?Registry $params = null): string
    {
        $params ??= self::getParams();
        $parts    = array_filter([self::getSupportEmail($params), self::getSupportUrl($params)]);

        return $parts === []
            ? Text::sprintf('PLG_SYSTEM_SGCACHE_SUPPORT_CONTACT', self::getSupportLabel($params))
            : Text::sprintf('PLG_SYSTEM_SGCACHE_SUPPORT_CONTACT_WITH', self::getSupportLabel($params), implode(' / ', $parts));
    }

    /**
     * Site details sent with a message: label => value. Nothing secret.
     *
     * @return array<string, string>
     */
    public static function getDetails(?Registry $params = null): array
    {
        $params ??= self::getParams();
        $yes      = Text::_('JYES');
        $no       = Text::_('JNO');

        return [
            Text::_('PLG_SYSTEM_SGCACHE_SUPPORT_DETAIL_SITE')       => rtrim(Uri::root(), '/'),
            Text::_('PLG_SYSTEM_SGCACHE_SUPPORT_DETAIL_PLUGIN')     => self::getPluginVersion(),
            Text::_('PLG_SYSTEM_SGCACHE_SUPPORT_DETAIL_JOOMLA')     => JVERSION,
            Text::_('PLG_SYSTEM_SGCACHE_SUPPORT_DETAIL_PHP')        => PHP_VERSION,
            Text::_('PLG_SYSTEM_SGCACHE_SUPPORT_DETAIL_SITEGROUND') => SiteToolsClient::isSiteGround() ? $yes : $no,
            Text::_('PLG_SYSTEM_SGCACHE_SUPPORT_DETAIL_CACHE')      => (int) $params->get('enable_dynamic_cache', 1) ? $yes : $no,
            Text::_('PLG_SYSTEM_SGCACHE_SUPPORT_DETAIL_FORMS')      => (int) $params->get('cache_form_pages', 1) ? $yes : $no,
            Text::_('PLG_SYSTEM_SGCACHE_SUPPORT_DETAIL_LOGGING')    => (int) $params->get('enable_logging', 0) ? $yes : $no,
        ];
    }

    /** The installed version, from the extension's manifest cache. */
    public static function getPluginVersion(): string
    {
        try {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->getQuery(true)
                ->select($db->quoteName('manifest_cache'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('sgcache'));
            $cache = json_decode((string) $db->setQuery($query)->loadResult(), true);

            return \is_array($cache) && !empty($cache['version']) ? (string) $cache['version'] : '?';
        } catch (\Throwable $e) {
            return '?';
        }
    }
}
