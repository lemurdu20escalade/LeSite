<?php

/**
 * Automatic pages options: events archive tab
 *
 * @package Lemur\Fields\Options\Auto
 */

declare(strict_types=1);

namespace Lemur\Fields\Options\Auto;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\ThemeOptions;

/**
 * Header of the page listing the events
 */
class EventsArchiveTab
{
    private const EYEBROW_WIDTH = 40;
    private const TITLE_WIDTH = 60;

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'events_archive_note')
                ->set_html(CarbonStyle::note(__('En-tête de l’archive des événements. Les événements se gèrent dans le menu « Événements ». Pour changer la page « L’Agenda », ouvrez-la depuis le menu « Pages ».', 'lemur'))),

            Field::make('text', ThemeOptions::FIELD_EVENTS_ARCHIVE_EYEBROW, __('Sur-titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Agenda', 'lemur'))
                ->set_width(self::EYEBROW_WIDTH)
                ->set_help_text(__('Petite ligne au-dessus du titre. Vide : aucune ligne n\'est affichée.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_EVENTS_ARCHIVE_TITLE, __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Événements', 'lemur'))
                ->set_width(self::TITLE_WIDTH)
                ->set_help_text(__('Titre de la page. Vide : aucun titre n\'est affiché.', 'lemur')),

            Field::make('textarea', ThemeOptions::FIELD_EVENTS_ARCHIVE_LEAD, __('Chapeau', 'lemur'))
                ->set_rows(2)
                ->set_attribute('placeholder', __('ex. Les sorties et les rendez-vous du club.', 'lemur'))
                ->set_help_text(__('Sous le titre. Vide : aucun texte n\'est affiché.', 'lemur')),
        ];
    }
}
