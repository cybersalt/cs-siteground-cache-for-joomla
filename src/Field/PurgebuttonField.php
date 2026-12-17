<?php

/**
 * @package     Cybersalt.Plugin.System.SgCache
 * @copyright   Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Cybersalt\Plugin\System\SgCache\Field;

\defined('_JEXEC') or die;

use Cybersalt\Plugin\System\SgCache\AdminAssets;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

/**
 * "Purge All Cache" on the Advanced tab. The purge runs behind the lock-out
 * modal in media/plg_system_sgcache/js/admin.js; the result shows next to
 * the button (errors also in the modal).
 */
class PurgebuttonField extends FormField
{
    protected $type = 'Purgebutton';

    protected function getInput(): string
    {
        $label = htmlspecialchars(Text::_('PLG_SYSTEM_SGCACHE_PURGE_ALL_CACHE'), ENT_QUOTES, 'UTF-8');

        return AdminAssets::useInForm() . <<<HTML
        <button type="button" class="btn btn-danger" id="sgcache-purge-btn">{$label}</button>
        <span id="sgcache-purge-result" class="ms-2" role="status" aria-live="polite"></span>
        <script>
        (function () {
            var btn = document.getElementById('sgcache-purge-btn');
            var result = document.getElementById('sgcache-purge-result');
            if (!btn || btn.dataset.ready) { return; }
            btn.dataset.ready = '1';
            btn.addEventListener('click', function () {
                if (!window.SgCache) { return; }
                result.textContent = '';
                result.className = 'ms-2';
                window.SgCache.purge('all').then(function (data) {
                    result.textContent = data.message || '';
                    result.className = 'ms-2 fw-semibold ' + (data.success ? 'text-success' : 'text-danger');
                });
            });
        })();
        </script>
        HTML;
    }

    protected function getLabel(): string
    {
        return '';
    }
}
