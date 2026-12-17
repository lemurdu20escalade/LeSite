<?php

/**
 * Homepage options: activities tab
 *
 * @package Lemur\Fields\Options\Home
 */

declare(strict_types=1);

namespace Lemur\Fields\Options\Home;

use Carbon_Fields\Field;
use Lemur\Fields\Options\HomePage;
use Lemur\Fields\ThemeOptions;

/**
 * Activities of the club, one card each
 */
class ActivitiesTab
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('text', ThemeOptions::FIELD_HOME_ACTIVITIES_TITLE, __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Nos activités', 'lemur'))
                ->set_width(HomePage::TITLE_WIDTH)
                ->set_help_text(__('Titre de la section. Vide : aucun titre n\'est affiché.', 'lemur')),

            Field::make('textarea', ThemeOptions::FIELD_HOME_ACTIVITIES_INTRO, __('Texte d\'introduction', 'lemur'))
                ->set_rows(2)
                ->set_attribute('placeholder', __('ex. Le club organise des séances toute l\'année.', 'lemur'))
                ->set_width(HomePage::INTRO_WIDTH)
                ->set_help_text(__('Sous le titre. Vide : aucun texte n\'est affiché.', 'lemur')),

            Field::make('complex', ThemeOptions::FIELD_HOME_ACTIVITIES_LIST, __('Activités', 'lemur'))
                ->set_header_template('<%- title || "..." %>')
                ->set_help_text(__('Une carte par activité. Sans activité, la section n\'est pas affichée.', 'lemur'))
                ->add_fields([
                    Field::make('image', 'image', __('Photo', 'lemur'))
                        ->set_help_text(__('Remplace l\'icône sur la carte.', 'lemur'))
                        ->set_width(15),
                    Field::make('text', 'icon', __('Icône de secours', 'lemur'))
                        ->set_attribute('placeholder', __('ex. climbing', 'lemur'))
                        ->set_width(15)
                        ->set_help_text(__('Nom du pictogramme, utilisé sans photo.', 'lemur')),
                    Field::make('text', 'title', __('Titre', 'lemur'))
                        ->set_attribute('placeholder', __('ex. Escalade en salle', 'lemur'))
                        ->set_width(25)
                        ->set_help_text(__('Nom de l\'activité.', 'lemur')),
                    Field::make('text', 'description', __('Description', 'lemur'))
                        ->set_attribute('placeholder', __('ex. Escalade en voie encordée toute l’année', 'lemur'))
                        ->set_width(45)
                        ->set_help_text(__('Une courte phrase.', 'lemur')),
                ]),
        ];
    }
}
