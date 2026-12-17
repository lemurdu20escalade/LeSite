<?php

/**
 * robots.txt rules
 *
 * @package Lemur\SEO
 */

declare(strict_types=1);

namespace Lemur\SEO;

class Robots
{
    public static function init(): void
    {
        add_filter('robots_txt', [self::class, 'customizeRobotsTxt'], 10, 2);
    }

    public static function customizeRobotsTxt(string $output, bool $public): string
    {
        // A site hidden from search engines keeps core's "Disallow: /".
        if (!$public) {
            return $output;
        }

        $lines = [
            'User-agent: *',
            'Disallow: /*?s=',
            'Disallow: /search/',
            'Disallow: /espace-membre/',
            'Disallow: /annuaire/',
            'Disallow: /documents/',
            'Disallow: /todo-list/',
            'Disallow: /calendrier-membres/',
            'Disallow: /trackback/',
            'Disallow: */trackback/',
            'Disallow: /*?replytocom=',
            'Disallow: /*?p=',
            '',
            'Sitemap: ' . home_url('/wp-sitemap.xml'),
        ];

        return implode("\n", $lines);
    }
}
