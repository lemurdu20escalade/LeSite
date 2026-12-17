<?php

/**
 * Schema.org SportsClub and SportsOrganization nodes, built from the club options
 *
 * @package Lemur\SEO
 */

declare(strict_types=1);

namespace Lemur\SEO;

use Lemur\Club\Federation;
use Lemur\Club\Places;
use Lemur\Club\Schedule;
use Lemur\Fields\ThemeOptions;

class ClubSchema
{
    private const SPORT = 'Escalade';
    private const COUNTRY = 'FR';
    private const SOCIAL_FIELDS = [
        ThemeOptions::FIELD_FACEBOOK,
        ThemeOptions::FIELD_INSTAGRAM,
        ThemeOptions::FIELD_YOUTUBE,
    ];

    /**
     * SportsClub node, present on every page
     *
     * @return array<string, mixed>
     */
    public static function sportsClub(): array
    {
        $schema = [
            '@type' => 'SportsClub',
            '@id' => home_url('/#sportsclub'),
            'name' => self::name(),
            'description' => self::description(),
            'url' => home_url('/'),
            'telephone' => self::option(ThemeOptions::FIELD_PHONE),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => self::mainPlaceField(Places::KEY_STREET),
                'addressLocality' => self::city(),
                'postalCode' => self::mainPlaceField(Places::KEY_POSTAL_CODE),
                'addressCountry' => self::COUNTRY,
            ],
            'sameAs' => array_values(array_filter(array_map([self::class, 'option'], self::SOCIAL_FIELDS))),
            'sport' => self::SPORT,
            'priceRange' => '€€',
        ];

        $latitude = self::option(ThemeOptions::FIELD_LATITUDE);
        $longitude = self::option(ThemeOptions::FIELD_LONGITUDE);
        if ($latitude !== '' && $longitude !== '') {
            $schema['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => $latitude, 'longitude' => $longitude];
        }

        $logoUrl = self::logoUrl();
        if ($logoUrl !== '') {
            $schema['logo'] = $logoUrl;
        }

        $mainPlace = Places::main();
        if ($mainPlace !== null && !empty($mainPlace[Places::KEY_SLOTS])) {
            $schema['openingHoursSpecification'] = Schedule::openingHoursSpecification($mainPlace[Places::KEY_SLOTS]);
        }

        return $schema;
    }

    /**
     * SportsOrganization node of the club presentation page
     *
     * @return array<string, mixed>
     */
    public static function organization(): array
    {
        $schema = [
            '@type' => 'SportsOrganization',
            '@id' => home_url('/#organization'),
            'name' => self::name(),
            'description' => self::description(),
            'url' => home_url('/'),
            'sport' => self::SPORT,
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'telephone' => self::option(ThemeOptions::FIELD_PHONE),
                'contactType' => 'customer service',
                'availableLanguage' => 'French',
            ],
        ];

        $federation = self::federation();
        if ($federation !== null) {
            $schema['memberOf'] = $federation;
        }

        $logoUrl = self::logoUrl();
        if ($logoUrl !== '') {
            $schema['logo'] = $logoUrl;
        }

        return $schema;
    }

    /**
     * City of the club, also used as the locality of its events
     */
    public static function city(): string
    {
        return self::mainPlaceField(Places::KEY_CITY);
    }

    /**
     * @return array<string, string>|null Null when no federation is filled in
     */
    private static function federation(): ?array
    {
        $federation = Federation::get();
        if ($federation['acronym'] === '' && $federation['name'] === '') {
            return null;
        }

        // The full name is the official one; the acronym alone stands in when it is the only one filled in.
        $node = ['@type' => 'SportsOrganization', 'name' => $federation['name'] ?: $federation['acronym']];
        if ($federation['name'] !== '' && $federation['acronym'] !== '') {
            $node['alternateName'] = $federation['acronym'];
        }
        if ($federation['url'] !== '') {
            $node['url'] = $federation['url'];
        }

        return $node;
    }

    /**
     * The club is located at its main place: without one, its address stays empty.
     */
    private static function mainPlaceField(string $key): string
    {
        return (string) (Places::main()[$key] ?? '');
    }

    private static function name(): string
    {
        return self::option(ThemeOptions::FIELD_CLUB_NAME) ?: get_bloginfo('name');
    }

    private static function description(): string
    {
        return self::option(ThemeOptions::FIELD_CLUB_DESCRIPTION) ?: get_bloginfo('description');
    }

    private static function logoUrl(): string
    {
        $logoId = (int) lemur_get_option(ThemeOptions::FIELD_LOGO, 0);

        return $logoId > 0 ? (string) wp_get_attachment_url($logoId) : '';
    }

    private static function option(string $field): string
    {
        return trim((string) lemur_get_option($field, ''));
    }
}
