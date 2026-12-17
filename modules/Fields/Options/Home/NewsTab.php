<?php

/**
 * Homepage options: news tab
 *
 * @package Lemur\Fields\Options\Home
 */

declare(strict_types=1);

namespace Lemur\Fields\Options\Home;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\ThemeOptions;

/**
 * Title of the section listing the next events
 */
class NewsTab
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'home_actu_note')
                ->set_html(CarbonStyle::note(__('Cette section liste les prochains événements, qui se gèrent dans « Événements ». Sans événement à venir, elle n\'est pas affichée.', 'lemur'))),

            Field::make('text', ThemeOptions::FIELD_HOME_ACTU_TITLE, __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Prochains rendez-vous', 'lemur'))
                ->set_help_text(__('Titre de la section. Vide : aucun titre n\'est affiché.', 'lemur')),
        ];
    }
}
