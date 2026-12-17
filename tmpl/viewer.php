<?php
/**
 * Cybersalt SiteGround Cache: full-page log viewer (opened from the Logs tab).
 *
 * The same viewer as the Logs tab (Cybersalt\Plugin\System\SgCache\LogViewer),
 * on a page of its own. It loads Joomla's own Bootstrap and icon styles, so
 * it follows the admin's light or dark theme ($theme, passed by the Logs
 * tab; the browser's setting when there is none).
 *
 * @package     Cybersalt.Plugin.System.SgCache
 * @copyright   Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Cybersalt\Plugin\System\SgCache\AdminAssets;
use Cybersalt\Plugin\System\SgCache\LogViewer;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

// Provided by ajaxRenderViewer(): $theme ('light', 'dark' or '')
$e      = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$root   = Uri::root(true);
$title  = Text::_('PLG_SYSTEM_SGCACHE_VIEWER_TITLE');
$lang   = \Joomla\CMS\Factory::getApplication()->getLanguage()->getTag();
$themeAttr = $theme !== '' ? ' data-bs-theme="' . $e($theme) . '" data-color-scheme="' . $e($theme) . '"' : '';
?>
<!DOCTYPE html>
<html lang="<?php echo $e($lang); ?>"<?php echo $themeAttr; ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $e($title); ?></title>
    <?php if ($theme === '') : ?>
    <script>
    // No theme passed: follow the browser's setting.
    (function () {
        var dark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        document.documentElement.setAttribute('data-bs-theme', dark);
        document.documentElement.setAttribute('data-color-scheme', dark);
    })();
    </script>
    <?php endif; ?>
    <link rel="stylesheet" href="<?php echo $e($root . '/media/vendor/bootstrap/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo $e($root . '/media/system/css/joomla-fontawesome.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo $e(LogViewer::mediaUrl('css/admin.css')); ?>">
</head>
<body class="bg-body text-body">
<main class="container-fluid py-3">
    <h1 class="h4 mb-3"><?php echo $e($title); ?></h1>
    <?php echo LogViewer::render('sglog-full', true); ?>
</main>
<?php echo AdminAssets::config(); ?>
<script src="<?php echo $e(LogViewer::mediaUrl('js/admin.js')); ?>"></script>
<script src="<?php echo $e(LogViewer::mediaUrl('js/logviewer.js')); ?>"></script>
</body>
</html>
