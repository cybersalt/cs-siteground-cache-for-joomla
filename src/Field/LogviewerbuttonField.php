<?php

/**
 * @package     Cybersalt.Plugin.System.SgCache
 * @copyright   Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Cybersalt\Plugin\System\SgCache\Field;

\defined('_JEXEC') or die;

use Cybersalt\Plugin\System\SgCache\AdminAssets;
use Cybersalt\Plugin\System\SgCache\LogViewer;
use Joomla\CMS\Form\FormField;

/**
 * The Logs tab's log viewer. The markup is shared with the full-page viewer
 * (Cybersalt\Plugin\System\SgCache\LogViewer); behaviour is in
 * media/plg_system_sgcache/js/logviewer.js.
 */
class LogviewerbuttonField extends FormField
{
    protected $type = 'Logviewerbutton';

    protected function getInput(): string
    {
        return AdminAssets::useInForm(true) . LogViewer::render('sglog-tab');
    }

    protected function getLabel(): string
    {
        return '';
    }
}
