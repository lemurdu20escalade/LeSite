<?php
/**
 * Visibility of the links to the club's online schedule.
 *
 * @package Lemur
 */

declare(strict_types=1);

namespace Lemur\Club;

use Lemur\Fields\ThemeOptions;
use Lemur\MemberArea\Access\Capabilities;

final class ScheduleAccess
{
    private const DEFAULT_HOST = 'creneaux.lemur-escalade.org';

    public static function init(): void
    {
        add_action('template_redirect', [self::class, 'protectPersonalizedPage'], 11);
        add_action('template_redirect', [self::class, 'bufferLinks'], 21);
        add_filter('the_content', [self::class, 'filterLinks'], 100);
        add_filter('the_excerpt', [self::class, 'filterLinks'], 100);
        add_filter('wp_nav_menu_objects', [self::class, 'filterMenu']);
        foreach (['admin_post_', 'admin_post_nopriv_'] as $hook) {
            add_action($hook . 'lemur_schedule_open', [self::class, 'openSchedule']);
        }
        ScheduleMagicLink::init();
    }

    public static function destination(): string
    {
        $url = sanitize_url(trim((string) carbon_get_theme_option(ThemeOptions::FIELD_SCHEDULE_PUBLIC_URL)), ['http', 'https']);
        $parts = wp_parse_url($url);

        return !empty($parts['host']) && in_array($parts['scheme'] ?? '', ['https', 'http'], true)
            && !isset($parts['user']) && !isset($parts['pass']) ? $url : '';
    }

    /**
     * Scheme and host of the schedule site, without path; empty if unset or invalid.
     */
    public static function origin(): string
    {
        $parts = wp_parse_url(self::destination());
        if (empty($parts['host'])) {
            return '';
        }

        return $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    private static function publicEnabled(): bool
    {
        return self::enabled(ThemeOptions::FIELD_SCHEDULE_LINK_PUBLIC) && self::destination() !== '';
    }

    public static function magicEnabled(): bool
    {
        return self::enabled(ThemeOptions::FIELD_SCHEDULE_LINK_MAGIC) && self::destination() !== '';
    }

    private static function memberEnabled(): bool
    {
        return self::enabled(ThemeOptions::FIELD_SCHEDULE_LINK_MEMBER) && Capabilities::canAccessMemberArea();
    }

    private static function enabled(string $field): bool
    {
        return carbon_get_theme_option($field) === true;
    }

    public static function homeLink(): string
    {
        if (self::publicEnabled()) {
            return self::destination();
        }

        return self::memberLink() ?: (ScheduleMagicLink::hasAccess() ? self::privateLink() : '');
    }

    public static function memberLink(): string
    {
        return self::memberEnabled() && self::destination() !== '' ? self::privateLink() : '';
    }

    private static function privateLink(): string
    {
        return add_query_arg('action', 'lemur_schedule_open', admin_url('admin-post.php'));
    }

    public static function openSchedule(): void
    {
        $url = self::destination();
        ScheduleMagicLink::sendPrivateHeaders();
        if ($url === '' || (!self::memberEnabled() && !ScheduleMagicLink::hasAccess())) {
            wp_die(esc_html__('Ce lien vers les créneaux est indisponible.', 'lemur'), '', ['response' => 403]);
        }

        // The destination is entered by a site administrator and never taken from the request.
        wp_redirect($url, 302);
        exit;
    }

    public static function protectPersonalizedPage(): void
    {
        if (is_front_page() && (ScheduleMagicLink::hasCookie() || self::memberEnabled())) {
            ScheduleMagicLink::sendPrivateHeaders();
        }
    }

    public static function bufferLinks(): void
    {
        // Carbon field values and custom navigation do not all pass through the_content.
        if (!is_feed() && !is_robots() && !is_trackback()) {
            ob_start([self::class, 'filterLinks']);
        }
    }

    public static function filterLinks(string $html): string
    {
        if (is_admin() || stripos($html, '<a') === false) {
            return $html;
        }

        $destination = wp_parse_url(self::destination()) ?: [];
        $siteHost = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
        $public = self::publicEnabled();
        $privateLink = self::privateLink();
        $tags = new \WP_HTML_Tag_Processor($html);
        while ($tags->next_tag('A')) {
            $href = $tags->get_attribute('href');
            $isPublicLink = self::isScheduleLink($href, $destination, $siteHost);
            if ($isPublicLink && !$public) {
                foreach (['href', 'target', 'rel', 'ping', 'download', 'tabindex'] as $attribute) {
                    $tags->remove_attribute($attribute);
                }
                $tags->add_class('lemur-schedule-unlinked');
            } elseif ($isPublicLink || $href === $privateLink) {
                $rel = preg_split('/\s+/', strtolower((string) $tags->get_attribute('rel')), -1, PREG_SPLIT_NO_EMPTY);
                $rel = array_unique([...array_diff($rel, ['opener']), 'noopener', 'noreferrer']);
                $tags->set_attribute('target', '_blank');
                $tags->set_attribute('rel', implode(' ', $rel));
            }
        }

        return $tags->get_updated_html();
    }

    public static function filterMenu(array $items): array
    {
        if (self::publicEnabled()) {
            return $items;
        }

        $destination = wp_parse_url(self::destination()) ?: [];
        $siteHost = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));

        return array_filter($items, static fn ($item): bool => !self::isScheduleLink($item->url, $destination, $siteHost));
    }

    private static function isScheduleLink(string|bool|null $url, array $destination, string $siteHost): bool
    {
        if (!is_string($url)) {
            return false;
        }

        $parts = wp_parse_url(trim($url));
        $host = strtolower(rtrim($parts['host'] ?? '', '.'));
        if ($host === self::DEFAULT_HOST) {
            return true;
        }

        if (empty($destination['host'])) {
            return false;
        }

        $path = rtrim($destination['path'] ?? '', '/');
        $destinationHost = strtolower(rtrim($destination['host'], '.'));
        $linkPath = rtrim($parts['path'] ?? '', '/');

        if ($host === '' && !isset($parts['scheme']) && str_starts_with($url, '/')) {
            $host = $siteHost;
        }

        return $host === $destinationHost && ($path !== '' || $host !== $siteHost)
            && ($path === '' || $linkPath === $path || str_starts_with($linkPath, $path . '/'));
    }
}
