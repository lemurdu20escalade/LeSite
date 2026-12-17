<?php
/**
 * Theme image sizes and lazy loading
 *
 * @package Lemur\Images
 */

declare(strict_types=1);

namespace Lemur\Images;

class Optimizer
{
    /**
     * @var array<string, array{width: int, height: int, crop: bool, label: string}>|null
     */
    private static ?array $cached_sizes = null;

    /**
     * @var array<string, array{width: int, height: int, crop: bool, label: string}>
     */
    private const CUSTOM_SIZES = [
        'lemur-card' => [
            'width' => 400,
            'height' => 300,
            'crop' => true,
            'label' => 'Card (400x300)',
        ],
        // Twice the card size: what a high-density screen needs for a card
        // about 400px wide, without reaching for the gallery-sized image.
        'lemur-card-large' => [
            'width' => 800,
            'height' => 600,
            'crop' => true,
            'label' => 'Card Large (800x600)',
        ],
        // Not cropped: the banners it fills go from a wide strip on desktop to
        // nearly square on mobile, and the browser crops with object-fit.
        'lemur-hero' => [
            'width' => 1920,
            'height' => 1920,
            'crop' => false,
            'label' => 'Hero (1920 max)',
        ],
        'lemur-hero-mobile' => [
            'width' => 768,
            'height' => 500,
            'crop' => true,
            'label' => 'Hero Mobile (768x500)',
        ],
        'lemur-gallery-thumb' => [
            'width' => 300,
            'height' => 300,
            'crop' => true,
            'label' => 'Gallery Thumbnail (300x300)',
        ],
        'lemur-gallery-full' => [
            'width' => 1200,
            'height' => 900,
            'crop' => false,
            'label' => 'Gallery Full (1200x900)',
        ],
        'lemur-team' => [
            'width' => 300,
            'height' => 300,
            'crop' => true,
            'label' => 'Team Member (300x300)',
        ],
    ];

    public static function init(): void
    {
        // Called from after_setup_theme: hooking it again from here would
        // register nothing, the hook being already running.
        self::registerImageSizes();

        add_filter('image_size_names_choose', [self::class, 'addImageSizeNames']);

        add_filter('wp_get_attachment_image_attributes', [self::class, 'addLazyLoading'], 10, 3);
        add_filter('the_content', [self::class, 'addLazyLoadingToContent']);
        add_filter('post_thumbnail_html', [self::class, 'addLazyLoadingToThumbnail'], 10, 5);
    }

    /**
     * @return array<string, array{width: int, height: int, crop: bool, label: string}>
     */
    public static function getCustomSizes(): array
    {
        if (self::$cached_sizes === null) {
            self::$cached_sizes = apply_filters('lemur_image_sizes', self::CUSTOM_SIZES);
        }

        return self::$cached_sizes;
    }

    public static function registerImageSizes(): void
    {
        foreach (self::getCustomSizes() as $name => $size) {
            add_image_size(
                $name,
                $size['width'],
                $size['height'],
                $size['crop']
            );
        }
    }

    /**
     * @param array<string, string> $sizes
     * @return array<string, string>
     */
    public static function addImageSizeNames(array $sizes): array
    {
        foreach (self::getCustomSizes() as $name => $size) {
            $sizes[$name] = $size['label'];
        }

        return $sizes;
    }

    /**
     * @param array<string, string> $attr
     * @param string|int[]          $size
     * @return array<string, string>
     */
    public static function addLazyLoading(array $attr, \WP_Post $attachment, $size): array
    {
        // WordPress marks the first large image of a page as its priority:
        // that one must load at once.
        if (!isset($attr['loading']) && ($attr['fetchpriority'] ?? '') !== 'high') {
            $attr['loading'] = 'lazy';
        }

        if (!isset($attr['decoding'])) {
            $attr['decoding'] = 'async';
        }

        return $attr;
    }

    public static function addLazyLoadingToContent(string $content): string
    {
        if (empty($content)) {
            return $content;
        }

        return preg_replace_callback(
            '/<img([^>]+)>/i',
            function (array $matches): string {
                $img = $matches[0];

                if (strpos($img, 'loading=') !== false) {
                    return $img;
                }

                return str_replace('<img', '<img loading="lazy" decoding="async"', $img);
            },
            $content
        ) ?? $content;
    }

    /**
     * @param string|int[] $size
     * @param string|array $attr
     */
    public static function addLazyLoadingToThumbnail(
        string $html,
        int $post_id,
        int $post_thumbnail_id,
        $size,
        $attr
    ): string {
        if (empty($html)) {
            return $html;
        }

        // An image marked as the page's priority must load at once.
        if (strpos($html, 'loading=') === false && strpos($html, 'fetchpriority="high"') === false) {
            $html = str_replace('<img', '<img loading="lazy" decoding="async"', $html);
        }

        return $html;
    }

}
