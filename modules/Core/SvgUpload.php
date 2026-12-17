<?php
/**
 * SVG uploads, restricted to users with 'upload_files'
 *
 * An SVG is a document that can carry scripts, so every upload is rebuilt
 * from an element whitelist: event handlers, script-capable elements,
 * dangerous URLs and SVG data URIs are dropped. Size limits guard against
 * oversized files and gzip bombs.
 *
 * @package Lemur\Core
 */

declare(strict_types=1);

namespace Lemur\Core;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMComment;
use DOMProcessingInstruction;
use DOMAttr;

class SvgUpload
{
    private const MAX_FILE_SIZE = 2 * 1024 * 1024;

    private const MAX_DECOMPRESSED_SIZE = 5 * 1024 * 1024;

    /**
     * @var array<string>
     */
    private const SVG_SIGNATURES = [
        '<?xml',
        '<svg',
        '<!--',
    ];

    /**
     * Extensible through the 'lemur_svg_allowed_elements' filter.
     *
     * @var array<string>
     */
    private const ALLOWED_ELEMENTS = [
        'svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline',
        'polygon', 'text', 'tspan', 'textPath', 'defs', 'symbol', 'use',
        'clipPath', 'mask', 'pattern', 'image', 'switch', 'linearGradient',
        'radialGradient', 'stop', 'title', 'desc', 'metadata', 'a',
        'animate', 'animateMotion', 'animateTransform', 'set', 'mpath',
        'marker', 'filter', 'feBlend', 'feColorMatrix', 'feComponentTransfer',
        'feComposite', 'feConvolveMatrix', 'feDiffuseLighting', 'feDisplacementMap',
        'feDropShadow', 'feFlood', 'feFuncA', 'feFuncB', 'feFuncG', 'feFuncR',
        'feGaussianBlur', 'feImage', 'feMerge', 'feMergeNode', 'feMorphology',
        'feOffset', 'feSpecularLighting', 'feTile', 'feTurbulence',
        'feDistantLight', 'fePointLight', 'feSpotLight',
    ];

    /**
     * Removed even if a filter adds them to the whitelist.
     *
     * @var array<string>
     */
    private const DANGEROUS_ELEMENTS = [
        'script',
        'foreignObject',
        'iframe',
        'object',
        'embed',
        'handler',
        'listener',
    ];

    /**
     * @var array<string>
     */
    private const EVENT_ATTRIBUTES = [
        'onabort', 'onactivate', 'onafterprint', 'onafterupdate', 'onbeforeactivate',
        'onbeforecopy', 'onbeforecut', 'onbeforedeactivate', 'onbeforeeditfocus',
        'onbeforepaste', 'onbeforeprint', 'onbeforeunload', 'onbeforeupdate',
        'onbegin', 'onblur', 'onbounce', 'oncellchange', 'onchange', 'onclick',
        'oncontextmenu', 'oncontrolselect', 'oncopy', 'oncut', 'ondataavailable',
        'ondatasetchanged', 'ondatasetcomplete', 'ondblclick', 'ondeactivate',
        'ondrag', 'ondragend', 'ondragleave', 'ondragenter', 'ondragover',
        'ondragdrop', 'ondragstart', 'ondrop', 'onend', 'onerror', 'onerrorupdate',
        'onfilterchange', 'onfinish', 'onfocus', 'onfocusin', 'onfocusout',
        'onhashchange', 'onhelp', 'oninput', 'onkeydown', 'onkeypress', 'onkeyup',
        'onlayoutcomplete', 'onload', 'onlosecapture', 'onmessage', 'onmousedown',
        'onmouseenter', 'onmouseleave', 'onmousemove', 'onmouseout', 'onmouseover',
        'onmouseup', 'onmousewheel', 'onmove', 'onmoveend', 'onmovestart',
        'onoffline', 'ononline', 'onoutofsync', 'onpaste', 'onpause', 'onpopstate',
        'onprogress', 'onpropertychange', 'onreadystatechange', 'onredo', 'onrepeat',
        'onreset', 'onresize', 'onresizeend', 'onresizestart', 'onresume',
        'onreverse', 'onrowsenter', 'onrowexit', 'onrowdelete', 'onrowinserted',
        'onscroll', 'onseek', 'onselect', 'onselectionchange', 'onselectstart',
        'onstart', 'onstop', 'onstorage', 'onsyncrestored', 'onsubmit', 'ontimeerror',
        'ontrackchange', 'onundo', 'onunload', 'onurlflip', 'onzoom',
    ];

    public static function init(): void
    {
        add_filter('upload_mimes', [self::class, 'allowSvgMime']);
        add_filter('wp_check_filetype_and_ext', [self::class, 'fixSvgMimeType'], 10, 5);
        add_filter('wp_handle_upload_prefilter', [self::class, 'sanitizeSvgUpload']);
        add_filter('wp_generate_attachment_metadata', [self::class, 'generateSvgMetadata'], 10, 3);
        add_filter('wp_get_attachment_image_src', [self::class, 'fixSvgImageSrc'], 10, 4);
        add_filter('wp_prepare_attachment_for_js', [self::class, 'prepareSvgForJs'], 10, 3);
        add_action('admin_head', [self::class, 'adminSvgStyles']);
        add_filter('carbon_fields_attachment_metadata', [self::class, 'carbonFieldsSvgMetadata'], 10, 3);
    }

    /**
     * @param array<string, string> $mimes
     * @return array<string, string>
     */
    public static function allowSvgMime(array $mimes): array
    {
        if (current_user_can('upload_files')) {
            $mimes['svg'] = 'image/svg+xml';
            $mimes['svgz'] = 'image/svg+xml';
        }

        return $mimes;
    }

    /**
     * WordPress cannot sniff SVG content, so the type is set from the extension.
     *
     * @param array<string, mixed> $data     File data
     * @param string               $file     File path
     * @param string               $filename File name
     * @param array<string>|null   $mimes    Allowed mimes
     * @param string|false         $real_mime Real mime type
     * @return array<string, mixed>
     */
    public static function fixSvgMimeType(
        array $data,
        string $file,
        string $filename,
        ?array $mimes = null,
        $real_mime = false
    ): array {
        if (!current_user_can('upload_files')) {
            return $data;
        }

        $ext = pathinfo($filename, PATHINFO_EXTENSION);

        if ($ext === 'svg' || $ext === 'svgz') {
            $data['ext'] = $ext;
            $data['type'] = 'image/svg+xml';
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $file Uploaded file data
     * @return array<string, mixed>
     */
    public static function sanitizeSvgUpload(array $file): array
    {
        if (!isset($file['type']) || $file['type'] !== 'image/svg+xml') {
            // The browser-reported type is unreliable for SVG.
            $ext = pathinfo($file['name'] ?? '', PATHINFO_EXTENSION);
            if (!in_array(strtolower($ext), ['svg', 'svgz'], true)) {
                return $file;
            }
        }

        if (!current_user_can('upload_files')) {
            $file['error'] = __('Vous n\'avez pas la permission d\'uploader des fichiers SVG.', 'lemur');
            return $file;
        }

        $file_path = $file['tmp_name'] ?? '';
        if (!$file_path || !file_exists($file_path)) {
            return $file;
        }

        $file_size = filesize($file_path);
        if ($file_size === false || $file_size > self::MAX_FILE_SIZE) {
            $file['error'] = sprintf(
                /* translators: %s: maximum file size */
                __('Le fichier SVG dépasse la taille maximale autorisée (%s).', 'lemur'),
                size_format(self::MAX_FILE_SIZE)
            );
            return $file;
        }

        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        if ($ext === 'svgz') {
            $content = self::readGzippedFile($file_path);
        } else {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
            $content = file_get_contents($file_path);
        }

        if ($content === false) {
            $file['error'] = __('Impossible de lire le fichier SVG.', 'lemur');
            return $file;
        }

        if (!self::isValidSvgContent($content)) {
            $file['error'] = __('Le fichier ne semble pas être un SVG valide.', 'lemur');
            return $file;
        }

        $sanitized = self::sanitize($content);

        if ($sanitized === null) {
            $file['error'] = __('Le fichier SVG n\'est pas valide ou contient du contenu non autorisé.', 'lemur');
            return $file;
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
        if (file_put_contents($file_path, $sanitized) === false) {
            $file['error'] = __('Impossible de sauvegarder le fichier SVG sanitisé.', 'lemur');
            return $file;
        }

        return $file;
    }

    private static function isValidSvgContent(string $content): bool
    {
        $content = ltrim($content);

        $bom = "\xEF\xBB\xBF";
        if (str_starts_with($content, $bom)) {
            $content = substr($content, 3);
        }

        foreach (self::SVG_SIGNATURES as $signature) {
            if (stripos($content, $signature) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return string|null Null when the content is not a valid SVG
     */
    public static function sanitize(string $content): ?string
    {
        $content = preg_replace('/<\?(?!xml).*?\?>/s', '', $content) ?? $content;

        // DOCTYPE and ENTITY declarations are the vectors for XXE and entity expansion.
        $content = preg_replace('/<!DOCTYPE[^>]*>/i', '', $content) ?? $content;

        $content = preg_replace('/<!ENTITY[^>]*>/i', '', $content) ?? $content;

        // CDATA can hide script content from the DOM walk below.
        $content = preg_replace('/<!\[CDATA\[.*?\]\]>/s', '', $content) ?? $content;

        libxml_use_internal_errors(true);

        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;

        // LIBXML_NONET blocks network access while parsing.
        $flags = LIBXML_NONET;

        $loaded = $dom->loadXML($content, $flags);

        if (!$loaded) {
            libxml_clear_errors();
            return null;
        }

        libxml_clear_errors();

        $root = $dom->documentElement;
        if (!$root || strtolower($root->localName) !== 'svg') {
            return null;
        }

        $allowedElements = apply_filters('lemur_svg_allowed_elements', self::ALLOWED_ELEMENTS);

        self::sanitizeNode($root, $allowedElements);

        $output = $dom->saveXML($root);

        if ($output === false) {
            return null;
        }

        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $output;
    }

    /**
     * @param array<string> $allowedElements
     */
    private static function sanitizeNode(DOMNode $node, array $allowedElements): void
    {
        // Copied first: removing from a live childNodes list skips siblings.
        $children = [];
        if ($node->hasChildNodes()) {
            foreach ($node->childNodes as $child) {
                $children[] = $child;
            }
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tagName = strtolower($child->localName);

                if (in_array($tagName, self::DANGEROUS_ELEMENTS, true)) {
                    $node->removeChild($child);
                    continue;
                }

                if (!in_array($tagName, $allowedElements, true)) {
                    $node->removeChild($child);
                    continue;
                }

                self::sanitizeAttributes($child);

                self::sanitizeNode($child, $allowedElements);
            } elseif ($child instanceof DOMComment) {
                $node->removeChild($child);
            } elseif ($child instanceof DOMProcessingInstruction) {
                $node->removeChild($child);
            }
        }
    }

    private static function sanitizeAttributes(DOMElement $element): void
    {
        $attributesToRemove = [];

        /** @var DOMAttr $attr */
        foreach ($element->attributes as $attr) {
            $attrName = strtolower($attr->name);
            $attrValue = $attr->value;

            if (in_array($attrName, self::EVENT_ATTRIBUTES, true)) {
                $attributesToRemove[] = $attr->name;
                continue;
            }

            // Catches event attributes missing from the list above.
            if (str_starts_with($attrName, 'on')) {
                $attributesToRemove[] = $attr->name;
                continue;
            }

            if (self::isDangerousUrl($attrValue)) {
                $attributesToRemove[] = $attr->name;
                continue;
            }

            if ($attrName === 'href' || $attrName === 'xlink:href') {
                if (!self::isAllowedHref($attrValue, $element->localName)) {
                    $attributesToRemove[] = $attr->name;
                    continue;
                }
            }

            if ($attrName === 'style') {
                $cleanedStyle = self::sanitizeStyleAttribute($attrValue);
                if ($cleanedStyle !== null) {
                    $element->setAttribute($attr->name, $cleanedStyle);
                } else {
                    $attributesToRemove[] = $attr->name;
                }
            }
        }

        // Removing during the loop would skip attributes of the live map.
        foreach ($attributesToRemove as $attrName) {
            $element->removeAttribute($attrName);
        }
    }

    private static function isDangerousUrl(string $value): bool
    {
        $value = strtolower(trim($value));

        // Browsers ignore whitespace and control characters inside a scheme ("java\tscript:").
        $value = preg_replace('/[\s\x00-\x1f]+/', '', $value);

        $dangerousProtocols = [
            'javascript:',
            'vbscript:',
            'livescript:',
            'mocha:',
            'data:text/html',
            'data:application',
        ];

        foreach ($dangerousProtocols as $protocol) {
            if (str_starts_with($value, $protocol)) {
                return true;
            }
        }

        return false;
    }

    private static function isAllowedHref(string $value, string $tagName): bool
    {
        $value = trim($value);
        $tagName = strtolower($tagName);

        if (str_starts_with($value, '#')) {
            return true;
        }

        if ($tagName === 'a') {
            if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
                return true;
            }
            if (str_starts_with($value, 'mailto:')) {
                return true;
            }
            return false;
        }

        if ($tagName === 'use') {
            // An external <use> target would bring in unsanitized SVG.
            return str_starts_with($value, '#');
        }

        if ($tagName === 'image') {
            // Raster formats only: an SVG data URI would bypass this sanitizer.
            if (preg_match('/^data:image\/(png|jpeg|jpg|gif|webp);base64,/i', $value)) {
                return true;
            }
            if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
                return true;
            }
            return false;
        }

        return false;
    }

    /**
     * @return string|null Null when the attribute must be removed
     */
    private static function sanitizeStyleAttribute(string $style): ?string
    {
        if (preg_match('/url\s*\([^)]*(?:javascript|vbscript|data:text|data:application)/i', $style)) {
            return null;
        }

        // expression() and behavior: run script in legacy IE, -moz-binding in old Firefox.
        if (preg_match('/expression\s*\(/i', $style)) {
            return null;
        }

        if (preg_match('/behavior\s*:/i', $style)) {
            return null;
        }

        if (preg_match('/-moz-binding\s*:/i', $style)) {
            return null;
        }

        return $style;
    }

    /**
     * Reads in chunks and stops past MAX_DECOMPRESSED_SIZE to defuse gzip bombs.
     *
     * @return string|false False on read failure or when the limit is exceeded
     */
    private static function readGzippedFile(string $path)
    {
        $gz = gzopen($path, 'rb');
        if ($gz === false) {
            return false;
        }

        $content = '';
        $totalSize = 0;

        while (!gzeof($gz)) {
            $chunk = gzread($gz, 8192);
            if ($chunk === false) {
                gzclose($gz);
                return false;
            }

            $totalSize += strlen($chunk);

            if ($totalSize > self::MAX_DECOMPRESSED_SIZE) {
                gzclose($gz);
                return false;
            }

            $content .= $chunk;
        }

        gzclose($gz);

        return $content;
    }

    /**
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    public static function generateSvgMetadata(array $metadata, int $attachment_id, string $context = ''): array
    {
        $file = get_attached_file($attachment_id);

        if (!$file || !file_exists($file)) {
            return $metadata;
        }

        $mime_type = get_post_mime_type($attachment_id);
        if ($mime_type !== 'image/svg+xml') {
            return $metadata;
        }

        $dimensions = self::getSvgDimensions($file);

        if ($dimensions) {
            $metadata['width'] = $dimensions['width'];
            $metadata['height'] = $dimensions['height'];
            $metadata['file'] = wp_basename($file);
        }

        return $metadata;
    }

    /**
     * SVGs have no generated sizes: every size points to the original file.
     *
     * @param array<mixed>|false $image
     * @param string|int[]       $size
     * @return array<mixed>|false
     */
    public static function fixSvgImageSrc($image, int $attachment_id, $size, bool $icon)
    {
        $mime_type = get_post_mime_type($attachment_id);

        if ($mime_type !== 'image/svg+xml') {
            return $image;
        }

        $url = wp_get_attachment_url($attachment_id);

        if (!$url) {
            return $image;
        }

        $metadata = wp_get_attachment_metadata($attachment_id);
        $width = $metadata['width'] ?? 100;
        $height = $metadata['height'] ?? 100;

        return [$url, $width, $height, false];
    }

    /**
     * Gives the media library the sizes and type it needs to preview an SVG.
     *
     * @param array<string, mixed> $response
     * @param array<mixed>|false   $meta
     * @return array<string, mixed>
     */
    public static function prepareSvgForJs(array $response, \WP_Post $attachment, $meta): array
    {
        if ($response['mime'] !== 'image/svg+xml') {
            return $response;
        }

        $file = get_attached_file($attachment->ID);

        if (!$file || !file_exists($file)) {
            return $response;
        }

        $dimensions = self::getSvgDimensions($file);
        $width = $dimensions['width'] ?? 100;
        $height = $dimensions['height'] ?? 100;

        $response['width'] = $width;
        $response['height'] = $height;

        $url = $response['url'];

        $response['sizes'] = [
            'full' => [
                'url' => $url,
                'width' => $width,
                'height' => $height,
                'orientation' => $width >= $height ? 'landscape' : 'portrait',
            ],
            'thumbnail' => [
                'url' => $url,
                'width' => 150,
                'height' => 150,
                'orientation' => 'portrait',
            ],
            'medium' => [
                'url' => $url,
                'width' => $width,
                'height' => $height,
                'orientation' => $width >= $height ? 'landscape' : 'portrait',
            ],
        ];

        $response['type'] = 'image';
        $response['subtype'] = 'svg+xml';

        $response['icon'] = $url;

        return $response;
    }

    /**
     * The viewBox wins over width/height, which may carry relative units.
     *
     * @return array{width: int, height: int}|null
     */
    private static function getSvgDimensions(string $file): ?array
    {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
        $content = file_get_contents($file);

        if (!$content) {
            return null;
        }

        if (preg_match('/viewBox=["\']?\s*(\d+(?:\.\d+)?)\s+(\d+(?:\.\d+)?)\s+(\d+(?:\.\d+)?)\s+(\d+(?:\.\d+)?)\s*["\']?/i', $content, $matches)) {
            return [
                'width' => (int) round((float) $matches[3]),
                'height' => (int) round((float) $matches[4]),
            ];
        }

        $width = null;
        $height = null;

        if (preg_match('/\bwidth=["\']?(\d+(?:\.\d+)?)(px|em|%)?["\']?/i', $content, $matches)) {
            $width = (int) round((float) $matches[1]);
        }

        if (preg_match('/\bheight=["\']?(\d+(?:\.\d+)?)(px|em|%)?["\']?/i', $content, $matches)) {
            $height = (int) round((float) $matches[1]);
        }

        if ($width && $height) {
            return [
                'width' => $width,
                'height' => $height,
            ];
        }

        return ['width' => 100, 'height' => 100];
    }

    /**
     * Carbon Fields reads attachments through its own REST endpoint, which
     * bypasses wp_prepare_attachment_for_js, so SVG previews need this filter.
     *
     * @param array<string, mixed> $metadata
     * @param int|string           $id       Attachment ID or URL
     * @param string               $type     'id' or 'url'
     * @return array<string, mixed>
     */
    public static function carbonFieldsSvgMetadata(array $metadata, $id, string $type): array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return $metadata;
        }

        $attachment_id = (int) $id;
        $mime_type = get_post_mime_type($attachment_id);

        if ($mime_type !== 'image/svg+xml') {
            return $metadata;
        }

        $url = wp_get_attachment_url($attachment_id);

        if (!$url) {
            return $metadata;
        }

        // Carbon Fields previews thumb_url, and SVGs have no generated thumbnail.
        $metadata['thumb_url'] = $url;

        if (empty($metadata['file_url'])) {
            $metadata['file_url'] = $url;
        }

        $metadata['file_type'] = 'image';

        $file = get_attached_file($attachment_id);
        if ($file && file_exists($file)) {
            $dimensions = self::getSvgDimensions($file);
            if ($dimensions) {
                $metadata['width'] = $dimensions['width'];
                $metadata['height'] = $dimensions['height'];
                $metadata['sizes'] = [
                    'full' => [
                        'url' => $url,
                        'width' => $dimensions['width'],
                        'height' => $dimensions['height'],
                    ],
                    'thumbnail' => [
                        'url' => $url,
                        'width' => 150,
                        'height' => 150,
                    ],
                ];
            }
        }

        return $metadata;
    }

    public static function adminSvgStyles(): void
    {
        $screen = get_current_screen();

        $allowed_screens = ['upload', 'media', 'post', 'page', 'edit', 'toplevel_page_crb_carbon_fields_container_lemur_options'];
        if (!$screen || !in_array($screen->base, $allowed_screens, true)) {
            if (!$screen || strpos($screen->base, 'carbon') === false) {
                return;
            }
        }

        echo '<style>
            /* SVG thumbnails in media library grid */
            .attachment-266x266,
            .thumbnail img {
                width: 100% !important;
                height: auto !important;
            }

            /* SVG in attachment details */
            .attachment-info .thumbnail img[src$=".svg"],
            .media-frame-content .attachment img[src$=".svg"],
            .media-sidebar .thumbnail img[src$=".svg"] {
                width: 100%;
                height: auto;
                max-height: 200px;
                object-fit: contain;
            }

            /* Carbon Fields image field preview */
            .cf-field .cf-field__head img[src$=".svg"],
            .cf-field .cf-thumb img[src$=".svg"],
            .carbon-field .carbon-attachment .thumbnail img[src$=".svg"],
            .cf-file__inner img[src$=".svg"],
            .cf-image__image[src$=".svg"] {
                width: 100% !important;
                height: auto !important;
                max-width: 150px;
                max-height: 150px;
                object-fit: contain;
                background: #f0f0f0;
                padding: 10px;
                border-radius: 4px;
            }

            /* SVG in media modal */
            .media-frame .attachments-browser .attachment img[src$=".svg"] {
                padding: 10px;
                background: #f6f7f7;
            }

            /* Fix icon display for SVG files */
            .attachment .icon[src$=".svg"],
            .media-icon img[src$=".svg"] {
                width: 100%;
                height: auto;
            }
        </style>';
    }
}
