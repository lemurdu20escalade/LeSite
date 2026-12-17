<?php

/**
 * Homepage options: call to action tab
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
 * Band inviting to join, above the federation mention
 */
class CallToActionTab
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'home_cta_note')
                ->set_html(CarbonStyle::note(__('Le bouton du bandeau vient de « Le club » > « Adhésion ». Sans titre, texte ni bouton, le bandeau n\'est pas affiché.', 'lemur'))),

            Field::make('text', ThemeOptions::FIELD_HOME_CTA_TITLE, __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Envie de grimper avec nous ?', 'lemur'))
                ->set_width(HomePage::TITLE_WIDTH)
                ->set_help_text(__('Au-dessus du bouton d\'adhésion. Vide : aucun titre n\'est affiché.', 'lemur')),

            Field::make('textarea', ThemeOptions::FIELD_HOME_CTA_DESCRIPTION, __('Texte', 'lemur'))
                ->set_rows(2)
                ->set_attribute('placeholder', __('ex. Rejoignez la liste d\'attente pour la prochaine saison.', 'lemur'))
                ->set_width(HomePage::INTRO_WIDTH)
                ->set_help_text(__('Une phrase, à côté du bouton d\'adhésion. Vide : aucun texte n\'est affiché.', 'lemur')),
        ];
    }
}
