<?php

/**
 * Federation the club is affiliated to
 *
 * @package Lemur\Club
 */

declare(strict_types=1);

namespace Lemur\Club;

use Lemur\Fields\ThemeOptions;

/**
 * Reads the federation fields
 */
class Federation
{
    private const TEXT_FIELDS = [
        'acronym' => ThemeOptions::FIELD_FSGT_ACRONYM,
        'name' => ThemeOptions::FIELD_FSGT_NAME,
        'url' => ThemeOptions::FIELD_FSGT_URL,
        'sentence' => ThemeOptions::FIELD_FSGT_TEXT,
        'lead' => ThemeOptions::FIELD_FSGT_AFFILIATION_LEAD,
        'link_label' => ThemeOptions::FIELD_FSGT_LINK_LABEL,
        'clubs_url' => ThemeOptions::FIELD_HOME_WAITLIST_CLUBS_URL,
        'clubs_label' => ThemeOptions::FIELD_FSGT_CLUBS_LABEL,
    ];

    /**
     * @return array{acronym: string, name: string, url: string, sentence: string, lead: string, link_label: string, clubs_url: string, clubs_label: string, logo_id: int, wordmark_id: int}
     */
    public static function get(): array
    {
        $federation = [];
        foreach (self::TEXT_FIELDS as $key => $field) {
            $federation[$key] = trim((string) lemur_get_option($field, ''));
        }
        $federation['logo_id'] = (int) lemur_get_option(ThemeOptions::FIELD_FSGT_LOGO, 0);
        $federation['wordmark_id'] = (int) lemur_get_option(ThemeOptions::FIELD_FSGT_WORDMARK, 0);

        return $federation;
    }
}
