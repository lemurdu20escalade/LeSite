<?php

/**
 * Front-end loading hints (preload, prefetch, defer) and editor limits
 *
 * @package Lemur\SEO
 */

declare(strict_types=1);

namespace Lemur\SEO;

class Performance
{
    private const REVISIONS_TO_KEEP = 5;

    public static function init(): void
    {
        add_action('wp_head', [self::class, 'addPreloadLinks'], 1);
        add_action('wp_head', [self::class, 'addPrefetchLinks'], 2);
        add_action('wp_default_scripts', [self::class, 'removeJQueryMigrate'], 10);

        // WP_POST_REVISIONS is defined by core before the theme loads, so
        // the limit has to go through the filter.
        add_filter('wp_revisions_to_keep', static fn (): int => self::REVISIONS_TO_KEEP);
    }

    public static function removeJQueryMigrate(\WP_Scripts $scripts): void
    {
        // Admin screens and plugins may still rely on jQuery Migrate.
        if (is_admin()) {
            return;
        }

        if (isset($scripts->registered['jquery'])) {
            $script = $scripts->registered['jquery'];
            if ($script->deps) {
                $script->deps = array_diff($script->deps, ['jquery-migrate']);
            }
        }
    }

    public static function addPreloadLinks(): void
    {
        if (!is_singular('post')) {
            return;
        }

        $image_id = (int) get_post_thumbnail_id(get_queried_object_id());
        if (!$image_id) {
            return;
        }

        // Match the cover in single.php so the browser requests the same candidate.
        $srcset = wp_get_attachment_image_srcset($image_id, 'lemur-hero');
        if ($srcset) {
            printf('<link rel="preload" as="image" imagesrcset="%s" imagesizes="100vw" fetchpriority="high">' . "\n", esc_attr($srcset));
        } elseif ($url = wp_get_attachment_image_url($image_id, 'lemur-hero')) {
            printf('<link rel="preload" as="image" href="%s" fetchpriority="high">' . "\n", esc_url($url));
        }
    }

    public static function addPrefetchLinks(): void
    {
        $prefetches = [];

        if (is_singular('post')) {
            $next = get_next_post();
            $prev = get_previous_post();

            if ($next) {
                $prefetches[] = get_permalink($next);
            }
            if ($prev) {
                $prefetches[] = get_permalink($prev);
            }
        }

        if (is_archive() && have_posts()) {
            global $wp_query;
            $count = 0;
            foreach ($wp_query->posts as $post) {
                if ($count >= 3) {
                    break;
                }
                $prefetches[] = get_permalink($post);
                $count++;
            }
        }

        foreach (array_unique($prefetches) as $url) {
            printf('<link rel="prefetch" href="%s">' . "\n", esc_url($url));
        }
    }
}
