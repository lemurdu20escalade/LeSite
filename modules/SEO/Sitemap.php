<?php
/**
 * Keeps out of the XML sitemap what search engines must not be sent to:
 * the member area, which redirects signed-out visitors to the login and is
 * disallowed in robots.txt, and term archives, which no page links to.
 *
 * @package Lemur\SEO
 */

declare(strict_types=1);

namespace Lemur\SEO;

class Sitemap
{
    private const MEMBER_AREA_PATH = 'espace-membre';

    public static function init(): void
    {
        add_filter('wp_sitemaps_posts_query_args', [self::class, 'excludeMemberArea'], 10, 2);
        add_filter('wp_sitemaps_taxonomies', '__return_empty_array');
    }

    /**
     * @param array<string, mixed> $args      Query arguments of a sitemap page
     * @param string               $post_type Post type being listed
     * @return array<string, mixed>
     */
    public static function excludeMemberArea(array $args, string $post_type): array
    {
        if ($post_type !== 'page') {
            return $args;
        }

        $root = get_page_by_path(self::MEMBER_AREA_PATH);
        if (!$root instanceof \WP_Post) {
            return $args;
        }

        $children = get_pages(['child_of' => $root->ID]);
        $excluded = array_merge([$root->ID], wp_list_pluck($children, 'ID'));
        $args['post__not_in'] = array_merge($args['post__not_in'] ?? [], $excluded);

        return $args;
    }
}
