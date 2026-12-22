<?php

/**
 * @package     Joomla.Site
 * @subpackage  Templates.template_boilerplate
 *
 * @copyright   (C) 2024. All rights reserved by Jörg Schöneburg
 * @license     MIT License (MIT) see LICENSE.txt
 * @author      Jörg Schöneburg <info@joerg-schoeneburg.de> - https://joerg-schoeneburg.de
 */

declare(strict_types=1);

namespace JSch\Template\Boilerplate\Site\Helper;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Uri\Uri;

/**
 * Adds preload links for web fonts that are needed above the fold.
 *
 * @since 1.0.0
 */
class FontHelper
{
    /**
     * Preloads woff2 files from the media folder of the active template.
     *
     * The URLs carry no query string, so the @font-face rules must reference the files without one as well.
     *
     * @param HtmlDocument $document Document the links are added to
     * @param string[]     $only     File names to preload, e.g. "roboto-regular.woff2"; empty preloads every woff2 file
     *
     * @return void
     *
     * @since 1.0.0
     */
    public static function preloadFonts(HtmlDocument $document, array $only = []): void
    {
        $folder = '/media/templates/site/' . $document->template . '/fonts/';
        $files  = array_map('basename', glob(JPATH_ROOT . $folder . '*.woff2') ?: []);

        if ($only !== []) {
            $files = array_intersect($files, $only);
        }

        foreach ($files as $file) {
            self::addPreload($document, Uri::root(true) . $folder . rawurlencode($file));
        }
    }

    /**
     * Preloads woff2 fonts referenced by the stylesheet of an active style asset.
     *
     * The URL is taken from the CSS file including its query string. A preload with a different
     * query string would not match the request of the stylesheet and the font would load twice.
     *
     * @param HtmlDocument $document  Document the links are added to
     * @param string       $assetName Name of the style asset, e.g. "fontawesome"
     * @param string[]     $fonts     Font file names without extension, e.g. "fa-solid-900"
     *
     * @return void
     *
     * @since 1.0.0
     */
    public static function preloadAssetFonts(HtmlDocument $document, string $assetName, array $fonts): void
    {
        $wa = $document->getWebAssetManager();

        if ($fonts === [] || !$wa->assetExists('style', $assetName) || !$wa->isAssetActive('style', $assetName)) {
            return;
        }

        // Web path of the stylesheet without the query string
        $cssUrl = explode('?', $wa->getAsset('style', $assetName)->getUri(), 2)[0];
        $root   = Uri::root(true);

        // External stylesheets cannot be read from disk
        if (!str_starts_with($cssUrl, $root . '/') || str_starts_with($cssUrl, '//')) {
            return;
        }

        $cssPath = JPATH_ROOT . substr($cssUrl, strlen($root));

        if (!is_readable($cssPath)) {
            return;
        }

        $css = (string) file_get_contents($cssPath);

        foreach ($fonts as $font) {
            $pattern = '~url\(\s*["\']?((?:[^"\')\s]*/)?' . preg_quote($font, '~') . '\.woff2(?:\?[^"\')\s#]*)?)~';

            if (preg_match($pattern, $css, $matches) === 1) {
                self::addPreload($document, self::resolveRelativeUrl($matches[1], dirname($cssUrl)));
            }
        }
    }

    /**
     * Resolves a URL from a stylesheet against the folder of that stylesheet, like the browser does.
     *
     * @param string $url     URL as written in the CSS file
     * @param string $baseUrl Web path of the folder that contains the stylesheet
     *
     * @return string Root-relative URL; absolute URLs are returned unchanged
     *
     * @since 1.0.0
     */
    private static function resolveRelativeUrl(string $url, string $baseUrl): string
    {
        if (str_starts_with($url, '/') || preg_match('~^[a-z][a-z0-9+.-]*:~i', $url) === 1) {
            return $url;
        }

        // Only the path is resolved, the query string stays untouched
        $parts    = explode('?', $url, 2);
        $segments = [];

        foreach (explode('/', $baseUrl . '/' . $parts[0]) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                array_pop($segments);
                continue;
            }

            $segments[] = $segment;
        }

        return '/' . implode('/', $segments) . (isset($parts[1]) ? '?' . $parts[1] : '');
    }

    /**
     * Adds a single font preload link to the document head.
     *
     * Fonts are always requested in CORS mode, so crossorigin is required even for the same origin.
     *
     * @param HtmlDocument $document Document the link is added to
     * @param string       $url      Font URL
     *
     * @return void
     *
     * @since 1.0.0
     */
    private static function addPreload(HtmlDocument $document, string $url): void
    {
        $document->addHeadLink(
            htmlspecialchars($url, ENT_QUOTES, 'UTF-8'),
            'preload',
            'rel',
            ['as' => 'font', 'type' => 'font/woff2', 'crossorigin' => 'anonymous']
        );
    }
}
