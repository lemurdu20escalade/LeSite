<?php

/**
 * Climbing places
 *
 * @package Lemur\Club
 */

declare(strict_types=1);

namespace Lemur\Club;

use Lemur\Fields\ThemeOptions;

/**
 * Reads the places where the club climbs, each with its slots
 */
class Places
{
    public const KEY_NAME = 'name';
    public const KEY_ADDRESS = 'address';
    public const KEY_STREET = 'street';
    public const KEY_POSTAL_CODE = 'postal_code';
    public const KEY_CITY = 'city';
    public const KEY_MAP_URL = 'map_url';
    public const KEY_IS_MAIN = 'is_main';
    public const KEY_SLOTS = 'slots';

    /**
     * Every place, in the order of the options page
     *
     * @return array<int, array{name: string, address: string, street: string, postal_code: string, city: string, map_url: string, is_main: bool, slots: array<int, array{day: string, start: string, end: string, note: string}>}>
     */
    public static function all(): array
    {
        $rows = lemur_get_option(ThemeOptions::FIELD_PLACES, []);

        return is_array($rows) ? array_map([self::class, 'fromRow'], $rows) : [];
    }

    /**
     * The place ticked as main one: the site shows its slots and its address
     *
     * @return array{name: string, address: string, street: string, postal_code: string, city: string, map_url: string, is_main: bool, slots: array<int, array{day: string, start: string, end: string, note: string}>}|null
     */
    public static function main(): ?array
    {
        foreach (self::all() as $place) {
            if ($place[self::KEY_IS_MAIN]) {
                return $place;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $row Row as stored by the places field
     * @return array{name: string, address: string, street: string, postal_code: string, city: string, map_url: string, is_main: bool, slots: array<int, array{day: string, start: string, end: string, note: string}>}
     */
    private static function fromRow(array $row): array
    {
        $slots = $row[self::KEY_SLOTS] ?? [];
        // Stored under the address key, the street alone: the displayed address adds the locality.
        $street = trim((string) ($row[self::KEY_ADDRESS] ?? ''));
        $postalCode = trim((string) ($row[self::KEY_POSTAL_CODE] ?? ''));
        $city = trim((string) ($row[self::KEY_CITY] ?? ''));

        return [
            self::KEY_NAME => trim((string) ($row[self::KEY_NAME] ?? '')),
            self::KEY_ADDRESS => PostalAddress::format($street, $postalCode, $city),
            self::KEY_STREET => $street,
            self::KEY_POSTAL_CODE => $postalCode,
            self::KEY_CITY => $city,
            self::KEY_MAP_URL => trim((string) ($row[self::KEY_MAP_URL] ?? '')),
            self::KEY_IS_MAIN => !empty($row[self::KEY_IS_MAIN]),
            self::KEY_SLOTS => Schedule::normalize(is_array($slots) ? $slots : []),
        ];
    }
}
