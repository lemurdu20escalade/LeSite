<?php

/**
 * Postal address formatting
 *
 * @package Lemur\Club
 */

declare(strict_types=1);

namespace Lemur\Club;

/**
 * Builds the displayed form of an address stored as street, postal code and city
 */
class PostalAddress
{
    private const LOCALITY_SEPARATOR = ', ';

    /**
     * Street followed by "postal code city" on the same line
     *
     * @param string $street     Street lines, the last one receives the locality
     * @param string $postalCode Postal code
     * @param string $city       City
     */
    public static function format(string $street, string $postalCode, string $city): string
    {
        $locality = trim($postalCode . ' ' . $city);
        $parts = array_filter([trim($street), $locality], static fn (string $part): bool => $part !== '');

        return implode(self::LOCALITY_SEPARATOR, $parts);
    }
}
