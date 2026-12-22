<?php

/**
 * @package     Joomla.Site
 * @subpackage  Templates.template_boilerplate
 *
 * @copyright   (C) 2024. All rights reserved by Jörg Schöneburg
 * @license     MIT License (MIT) see LICENSE.txt
 * @author      Jörg Schöneburg <info@joerg-schoeneburg.de> - https://joerg-schoeneburg.de
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use JSch\Template\Boilerplate\Site\Helper\FontHelper;
use JSch\Template\Boilerplate\Site\Helper\ThemeHelper;

/** @var Joomla\CMS\Document\HtmlDocument $this */

// template path
$tpath = $this->baseurl . 'templates/' . $this->template;

/** @var Joomla\CMS\Application\SiteApplication $app */
$app         = Factory::getApplication();
$hasAdminBar = ThemeHelper::shouldShowAdminBar();

// Detecting Active Variables
$option = $app->input->getCmd('option', '');
$view = $app->input->getCmd('view', '');
$layout = $app->input->getCmd('layout', '');
$task = $app->input->getCmd('task', '');
$itemid = $app->input->getCmd('Itemid', '');

// site name
$sitename = htmlspecialchars($app->get('sitename'), ENT_QUOTES, 'UTF-8');

// menu
$menu = $app->getMenu()->getActive();
$pageclass = $menu?->getParams()->get('pageclass_sfx', '') ?? '';

// template params
$templateparams = $app->getTemplate(true)->params;

// check frontpage
($menu->home == 1) ? $home = true : $home = false;

// Home page URL of the current language (falls back to the "All" home page)
$homeItem = $app->getMenu()->getDefault($app->getLanguage()->getTag());
$homeUrl  = $homeItem ? Route::_('index.php?Itemid=' . (int) $homeItem->id, false) : Uri::root(true) . '/';

// Browsers support SVG favicons
$this->addHeadLink('media/templates/site/' . $this->template . '/images/favicon-96x96.png', 'icon', 'rel', ['type' => 'image/png', 'sizes' => '96x96']);
$this->addHeadLink('media/templates/site/' . $this->template . '/images/favicon.svg', 'icon', 'rel', ['type' => 'image/svg+xml']);
$this->addHeadLink('media/templates/site/' . $this->template . '/images/apple-touch-icon.png', 'apple-touch-icon', 'rel', ['sizes' => '180x180']);
$this->addHeadLink('media/templates/site/' . $this->template . '/images/favicon.ico', 'shortcut icon', 'rel', ['type' => 'image/vnd.microsoft.icon']);

// Fonts from media/fonts used above the fold, e.g. 'roboto-v51-latin-regular.woff2'
$preloadFonts = [];

// An empty list would make the helper preload every woff2 file
if ($preloadFonts !== []) {
    FontHelper::preloadFonts($this, $preloadFonts);
}

$this->setMetaData('viewport', 'width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1');
$this->setMetaData('content-type', 'text/html', true);
$this->setMetaData('apple-mobile-web-app-title', $sitename, true);

// Logo file or site title param
if ($templateparams['logoFile']) {
    $logo = '<img src="' . Uri::root(true) . '/' . HTMLHelper::_('cleanImageURL', $templateparams['logoFile'])->url . '" alt="' . $sitename . '">';
} elseif ($templateparams['siteTitle']) {
    $logo = '<span class="font-bold text-2xl" title="' . $sitename . '">' . htmlspecialchars($templateparams['siteTitle'], ENT_COMPAT, 'UTF-8') . '</span>';
} else {
    $logo = '<span class="font-bold text-2xl" title="' . $sitename . '">' . $sitename . '</span>';
}

// Logo file or site title param
if ($templateparams['logoFile']) {
    $logo = HTMLHelper::_('image', Uri::root(false) . htmlspecialchars($templateparams['logoFile'], ENT_QUOTES), $sitename, ['loading' => 'eager', 'decoding' => 'async'], false, 0);
} elseif ($templateparams['siteTitle']) {
    $logo = '<span title="' . $sitename . '">' . htmlspecialchars($this->params->get('siteTitle'), ENT_COMPAT, 'UTF-8') . '</span>';
} else {
    $logo = HTMLHelper::_('image', 'logo.svg', $sitename, ['class' => 'logo inline-block', 'loading' => 'eager', 'decoding' => 'async'], true, 0);
}

// assets
/** @var Joomla\CMS\WebAsset\WebAssetManager $wa */
$wa = $this->getWebAssetManager();
$wa->registerAndUseStyle('fontawesome', 'media/system/css/joomla-fontawesome.min.css');
FontHelper::preloadAssetFonts($this, 'fontawesome', ['fa-solid-900']);
$wa->useStyle('template.boilerplate.app');
$wa->useScript('template.boilerplate.app');

$themeCss = ThemeHelper::buildRootStyles($this->template);

if ($themeCss !== '') {
    $wa->addInlineStyle($themeCss, [], [], ['template.boilerplate.app']);
}

$wa->addInlineScript('document.getElementsByTagName("html")[0].className += " js";', [], []);
