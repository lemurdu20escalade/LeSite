<?php

/**
 * Homepage options: where to climb tab
 *
 * @package Lemur\Fields\Options\Home
 */

declare(strict_types=1);

namespace Lemur\Fields\Options\Home;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\Options\HomePage;
use Lemur\Fields\ThemeOptions;

/**
 * Texts of the section showing the main place and the other gyms
 */
class ClimbingTab
{
    private const HALF_WIDTH = 50;

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'home_grimper_note')
                ->set_html(CarbonStyle::note(__('La salle et ses horaires se règlent dans Le club → Salles et accès. Le titre commun des prochains créneaux se règle dans Créneaux.', 'lemur'))),

            Field::make('text', ThemeOptions::FIELD_HOME_GRIMPER_TITLE, __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Où grimper ?', 'lemur'))
                ->set_width(HomePage::TITLE_WIDTH)
                ->set_help_text(__('Titre de la section. Vide : aucun titre n\'est affiché.', 'lemur')),

            Field::make('textarea', ThemeOptions::FIELD_HOME_GRIMPER_INTRO, __('Texte d\'introduction', 'lemur'))
                ->set_rows(2)
                ->set_attribute('placeholder', __('ex. Le club grimpe au gymnase municipal.', 'lemur'))
                ->set_width(HomePage::INTRO_WIDTH)
                ->set_help_text(__('Sous le titre. Vide : aucun texte n\'est affiché.', 'lemur')),

            Field::make('separator', 'sep_home_grimper_schedule', __('Textes du planning', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_HOME_GRIMPER_REGULAR_TITLE, __('Titre des horaires habituels', 'lemur'))
                ->set_default_value(__('Horaires habituels', 'lemur'))
                ->set_width(self::HALF_WIDTH),

            Field::make('text', ThemeOptions::FIELD_HOME_GRIMPER_OPENING_NOTE, __('Condition d’ouverture', 'lemur'))
                ->set_default_value(__('La salle ouvre en présence d’un·e référent·e.', 'lemur'))
                ->set_width(self::HALF_WIDTH)
                ->set_help_text(__('Sous les prochains créneaux. Vide : la mention est masquée.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_HOME_GRIMPER_SCHEDULE_LABEL, __('Libellé du lien vers le planning', 'lemur'))
                ->set_default_value(__('Voir les créneaux disponibles', 'lemur'))
                ->set_width(self::HALF_WIDTH)
                ->set_help_text(__('L’adresse et les accès se règlent dans Créneaux. Vide : le lien est masqué sur l’accueil.', 'lemur')),

            Field::make('separator', 'sep_home_grimper_other_places', __('Autres salles', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_HOME_GRIMPER_OTHER_TITLE, __('Titre des autres salles', 'lemur'))
                ->set_attribute('placeholder', __('ex. Ailleurs dans la région', 'lemur'))
                ->set_width(self::HALF_WIDTH)
                ->set_help_text(__('Au-dessus de la liste ci-dessous. Vide : aucun titre n\'est affiché.', 'lemur')),

            Field::make('complex', ThemeOptions::FIELD_HOME_GRIMPER_OTHER_GYMS, __('Autres salles', 'lemur'))
                ->set_header_template('<%- name || "..." %>')
                ->set_help_text(__('Salles où les adhérents peuvent aussi grimper, sans créneaux du club.', 'lemur'))
                ->add_fields([
                    Field::make('text', 'name', __('Nom', 'lemur'))
                        ->set_attribute('placeholder', __('ex. Les autres clubs de la fédération', 'lemur'))
                        ->set_width(self::HALF_WIDTH)
                        ->set_help_text(__('Nom de la salle ou du réseau.', 'lemur')),
                    Field::make('text', 'info', __('Information', 'lemur'))
                        ->set_attribute('placeholder', __('ex. Accès libre avec la licence', 'lemur'))
                        ->set_width(self::HALF_WIDTH)
                        ->set_help_text(__('Conditions d\'accès, en une phrase.', 'lemur')),
                ]),

            Field::make('separator', 'sep_home_grimper_gallery', __('Galerie du mur', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_HOME_GRIMPER_GALLERY_TITLE, __('Titre de la galerie', 'lemur'))
                ->set_default_value(__('Le mur en images', 'lemur')),

            Field::make('media_gallery', ThemeOptions::FIELD_HOME_GRIMPER_GALLERY, __('Photos de la salle', 'lemur'))
                ->set_type(['image'])
                ->set_help_text(__('Galerie sous les créneaux. Faites glisser les photos pour définir leur ordre.', 'lemur')),
        ];
    }
}
