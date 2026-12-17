<?php

/**
 * Membership button
 *
 * @package Lemur\Club
 */

declare(strict_types=1);

namespace Lemur\Club;

use Lemur\Fields\ThemeOptions;

/**
 * Reads the button that leads to the club's registration form
 */
class Membership
{
    /**
     * The button, or null when it must not be shown
     *
     * Without a link or a label there is nothing to click: every template hides the button.
     *
     * @return array{url: string, label: string, short_label: string, new_tab: bool}|null
     */
    public static function button(): ?array
    {
        $url = trim((string) lemur_get_option(ThemeOptions::FIELD_ADHESION_LINK, ''));
        $label = trim((string) lemur_get_option(ThemeOptions::FIELD_ADHESION_TEXT, ''));

        if ($url === '' || $label === '') {
            return null;
        }

        $shortLabel = trim((string) lemur_get_option(ThemeOptions::FIELD_ADHESION_TEXT_SHORT, ''));

        return [
            'url' => $url,
            'label' => $label,
            'short_label' => $shortLabel !== '' ? $shortLabel : $label,
            'new_tab' => self::isExternal($url),
        ];
    }

    private static function isExternal(string $url): bool
    {
        $host = wp_parse_url($url, PHP_URL_HOST);

        return is_string($host) && $host !== wp_parse_url(home_url(), PHP_URL_HOST);
    }
}
