<?php

/**
 * @package     Cybersalt.Plugin.System.SgCache
 * @copyright   Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Cybersalt\Plugin\System\SgCache\Field;

\defined('_JEXEC') or die;

use Cybersalt\Plugin\System\SgCache\AdminAssets;
use Cybersalt\Plugin\System\SgCache\SupportHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

/**
 * The Support tab's message form (Joomla-Brain wishlist: "Support Screen With
 * a Message Form"). A plugin has no admin screen of its own, so the form sits
 * on the plugin's Support tab. It lives inside Joomla's plugin edit form, so
 * its inputs carry no name (they are never saved with the settings) and it
 * posts with SgCache.post() (admin.js) to com_ajax, action=support.
 */
final class SupportformField extends FormField
{
    protected $type = 'Supportform';

    public function renderField($options = [])
    {
        return $this->hidden ? '' : $this->getInput();
    }

    protected function getInput()
    {
        $e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $t = static fn (string $key): string => htmlspecialchars(Text::_('PLG_SYSTEM_SGCACHE_SUPPORT_' . $key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $params  = SupportHelper::getParams();
        $to      = SupportHelper::getSupportEmail($params);
        $formUrl = SupportHelper::getSupportUrl($params);
        $user    = Factory::getApplication()->getIdentity();
        $replyTo = $user ? (string) $user->email : '';
        $id      = 'sgcache-support';

        $types = '';
        foreach (SupportHelper::MESSAGE_TYPES as $type) {
            $types .= '<option value="' . $e($type) . '">' . $t('TYPE_' . strtoupper($type)) . '</option>';
        }

        $details = '';
        foreach (SupportHelper::getDetails($params) as $label => $value) {
            $details .= '<dt class="col-sm-5">' . $e($label) . '</dt><dd class="col-sm-7">' . $e($value) . '</dd>';
        }

        $links = '<li><a href="' . $e(SupportHelper::DOCS_URL) . '" target="_blank" rel="noopener noreferrer">' . $t('LINK_DOCS') . '</a></li>'
            . '<li><a href="' . $e(SupportHelper::CHANGELOG_URL) . '" target="_blank" rel="noopener noreferrer">' . $t('LINK_CHANGELOG') . '</a></li>'
            . '<li><a href="' . $e(SupportHelper::ISSUES_URL) . '" target="_blank" rel="noopener noreferrer">' . $t('LINK_ISSUES') . '</a></li>';

        if ($formUrl !== '') {
            $links .= '<li><a href="' . $e($formUrl) . '" target="_blank" rel="noopener noreferrer">' . $t('LINK_FORM') . '</a></li>';
        }

        $recipient = $to !== ''
            ? Text::sprintf('PLG_SYSTEM_SGCACHE_SUPPORT_RECIPIENT', $to)
            : Text::_('PLG_SYSTEM_SGCACHE_SUPPORT_ERR_NO_RECIPIENT');
        $disabled  = $to === '' ? ' disabled' : '';

        $strings = json_encode([
            'sending' => Text::_('PLG_SYSTEM_SGCACHE_SUPPORT_SENDING'),
            'failed'  => Text::_('PLG_SYSTEM_SGCACHE_SUPPORT_ERR_REQUEST') . ' ' . SupportHelper::getContactSentence($params),
        ], AdminAssets::JSON_FLAGS);

        $assets = AdminAssets::useInForm();

        return <<<HTML
{$assets}
<div class="sgcache-support mt-2" id="{$id}">
    <h3 class="h5 mb-3">{$t('FORM_HEADING')}</h3>
    <!-- mt-0: Atum pulls an alert up 16px, over the heading. -->
    <div class="alert alert-info mt-0">{$t('FREE_NOTE')}</div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="mb-3">
                <label class="form-label" for="{$id}-type">{$t('TYPE_LABEL')}</label>
                <select class="form-select" id="{$id}-type" data-sgsupport="type">{$types}</select>
            </div>
            <div class="mb-3">
                <label class="form-label" for="{$id}-subject">{$t('SUBJECT_LABEL')}</label>
                <input type="text" class="form-control" id="{$id}-subject" data-sgsupport="subject" maxlength="150" autocomplete="off">
            </div>
            <div class="mb-3">
                <label class="form-label" for="{$id}-message">{$t('MESSAGE_LABEL')}</label>
                <textarea class="form-control" id="{$id}-message" data-sgsupport="message" rows="7" maxlength="20000"></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label" for="{$id}-replyto">{$t('REPLYTO_LABEL')}</label>
                <input type="email" class="form-control" id="{$id}-replyto" data-sgsupport="reply_to" value="{$e($replyTo)}" autocomplete="email">
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="{$id}-attach" data-sgsupport="attach_log">
                <label class="form-check-label" for="{$id}-attach">{$t('ATTACH_LABEL')}</label>
                <div class="form-text">{$t('ATTACH_DESC')}</div>
            </div>
            <p class="form-text">{$e($recipient)}</p>
            <button type="button" class="btn btn-primary" data-sgsupport="send"{$disabled}>{$t('SEND')}</button>
            <div class="mt-3" data-sgsupport="result" role="status" aria-live="polite"></div>
        </div>
        <div class="col-lg-5">
            <h4 class="h6">{$t('DETAILS_HEADING')}</h4>
            <p class="small text-body-secondary">{$t('DETAILS_NOTE')}</p>
            <dl class="row small mb-4">{$details}</dl>
            <h4 class="h6">{$t('LINKS_HEADING')}</h4>
            <ul class="small">{$links}</ul>
        </div>
    </div>
</div>
<script>
(function () {
    var S    = {$strings};
    var root = document.getElementById('{$id}');
    if (!root || root.dataset.ready) { return; }
    root.dataset.ready = '1';

    var get    = function (name) { return root.querySelector('[data-sgsupport="' + name + '"]'); };
    var button = get('send');
    var result = get('result');

    // These inputs sit inside Joomla's plugin form: Enter must not submit it.
    root.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter' && ev.target.tagName === 'INPUT') { ev.preventDefault(); }
    });

    var show = function (ok, text, copy) {
        result.textContent = '';
        var box = document.createElement('div');
        box.className = 'alert mt-0 ' + (ok ? 'alert-success' : 'alert-danger');
        box.textContent = text;
        result.appendChild(box);
        if (copy) {
            var area = document.createElement('textarea');
            area.className = 'form-control font-monospace small';
            area.rows = 10;
            area.readOnly = true;
            area.value = copy;
            result.appendChild(area);
        }
    };

    button.addEventListener('click', function () {
        if (!window.SgCache) { return; }
        button.disabled = true;
        result.textContent = S.sending;

        window.SgCache.post('support', {
            type: get('type').value,
            subject: get('subject').value,
            message: get('message').value,
            reply_to: get('reply_to').value,
            attach_log: get('attach_log').checked ? '1' : '0'
        }).then(function (data) {
            if (!data || typeof data.ok === 'undefined') { show(false, (data && data.error) || S.failed, ''); return; }
            show(!!data.ok, data.message || '', data.copy || '');
            if (data.ok) { get('subject').value = ''; get('message').value = ''; }
        }).catch(function () {
            show(false, S.failed, '');
        }).finally(function () {
            button.disabled = false;
        });
    });
})();
</script>
HTML;
    }
}
