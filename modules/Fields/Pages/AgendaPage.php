<?php

/**
 * Settings for the public club calendar.
 *
 * @package Lemur\Fields\Pages
 */

declare(strict_types=1);

namespace Lemur\Fields\Pages;

use Carbon_Fields\Field;

final class AgendaPage
{
    public const TEMPLATE = 'page-agenda.php';
    public const INTRO = 'agenda_intro';
    public const EMBED_URL = 'agenda_embed_url';
    public const EMBED_ORIGIN = 'https://cloud.lemur-escalade.org';

    public static function label(): string
    {
        return __('Agenda du club', 'lemur');
    }

    /** @return array<int, \Carbon_Fields\Field\Field> */
    public static function fields(): array
    {
        return [
            Field::make('textarea', self::INTRO, __('Présentation de l’agenda', 'lemur'))
                ->set_rows(3)
                ->set_help_text(__('Court texte affiché au-dessus du calendrier.', 'lemur')),
            Field::make('text', self::EMBED_URL, __('Adresse d’intégration de l’agenda', 'lemur'))
                ->set_attribute('type', 'url')
                ->set_help_text(__('Utilisez le lien d’intégration public de l’agenda Nextcloud du club.', 'lemur')),
        ];
    }

    public static function embedUrl(string $url): string
    {
        $pattern = '~\A' . preg_quote(self::EMBED_ORIGIN, '~') . '/(?:index\.php/)?apps/calendar/embed/[A-Za-z0-9_-]+/?\z~';

        return preg_match($pattern, $url) === 1 ? $url : '';
    }
}
