<?php

/**
 * Homepage options: values tab
 *
 * @package Lemur\Fields\Options\Home
 */

declare(strict_types=1);

namespace Lemur\Fields\Options\Home;

use Carbon_Fields\Field;
use Lemur\Fields\Options\HomePage;
use Lemur\Fields\ThemeOptions;

/**
 * Values of the association
 */
class ValuesTab
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('text', ThemeOptions::FIELD_HOME_VALUES_TITLE, __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Nos valeurs', 'lemur'))
                ->set_width(HomePage::TITLE_WIDTH)
                ->set_help_text(__('Titre de la section. Vide : aucun titre n\'est affiché.', 'lemur')),

            Field::make('textarea', ThemeOptions::FIELD_HOME_VALUES_INTRO, __('Texte d\'introduction', 'lemur'))
                ->set_rows(2)
                ->set_attribute('placeholder', __('ex. Une association animée par ses adhérents.', 'lemur'))
                ->set_width(HomePage::INTRO_WIDTH)
                ->set_help_text(__('Sous le titre. Sans introduction ni valeur, la section n\'est pas affichée.', 'lemur')),

            Field::make('complex', ThemeOptions::FIELD_HOME_VALUES_LIST, __('Valeurs', 'lemur'))
                ->set_header_template('<%- title || "..." %>')
                ->set_help_text(__('Une carte par valeur.', 'lemur'))
                ->add_fields([
                    Field::make('text', 'icon', __('Icône', 'lemur'))
                        ->set_attribute('placeholder', __('ex. users', 'lemur'))
                        ->set_width(15)
                        ->set_help_text(__('Nom du pictogramme.', 'lemur')),
                    Field::make('text', 'title', __('Titre', 'lemur'))
                        ->set_attribute('placeholder', __('ex. Bénévolat', 'lemur'))
                        ->set_width(25)
                        ->set_help_text(__('Nom de la valeur.', 'lemur')),
                    Field::make('textarea', 'description', __('Description', 'lemur'))
                        ->set_rows(2)
                        ->set_attribute('placeholder', __('ex. Le club est animé par des bénévoles.', 'lemur'))
                        ->set_width(60)
                        ->set_help_text(__('Une phrase.', 'lemur')),
                ]),
        ];
    }
}
