<?php

/**
 * Club options: federation tab
 *
 * @package Lemur\Fields\Options
 */

declare(strict_types=1);

namespace Lemur\Fields\Options;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\ThemeOptions;

/**
 * The federation the club is affiliated to
 */
class FederationTab
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'federation_intro')
                ->set_html(CarbonStyle::note(__('La mention de la fédération s\'affiche dans le pied de page et sur l\'accueil (bannière, « Nos valeurs », encadré « Inscriptions », bandeau du bas de page). Sans sigle, elle n\'est pas affichée.', 'lemur'))),

            Field::make('text', ThemeOptions::FIELD_FSGT_ACRONYM, __('Sigle', 'lemur'))
                ->set_attribute('placeholder', __('ex. FFME', 'lemur'))
                ->set_width(25)
                ->set_help_text(__('Texte du lien vers la fédération.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_FSGT_NAME, __('Nom complet', 'lemur'))
                ->set_attribute('placeholder', __('ex. Fédération française de la montagne et de l\'escalade', 'lemur'))
                ->set_width(75)
                ->set_help_text(__('Transmis aux moteurs de recherche avec le sigle.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_FSGT_URL, __('Site de la fédération', 'lemur'))
                ->set_attribute('placeholder', __('ex. https://www.example.org', 'lemur'))
                ->set_help_text(__('Adresse complète commençant par https://. Vide : le sigle est affiché sans lien.', 'lemur')),

            Field::make('image', ThemeOptions::FIELD_FSGT_WORDMARK, __('Logo typographique', 'lemur'))
                ->set_value_type('id')
                ->set_classes('lemur-admin-logo-on-dark')
                ->set_help_text(__('Bannière d’accueil et pied de page. Choisissez une version lisible sur fond foncé. Sans image, le sigle s’affiche en texte.', 'lemur')),

            Field::make('image', ThemeOptions::FIELD_FSGT_LOGO, __('Logo du bandeau en bas de l’accueil', 'lemur'))
                ->set_value_type('id')
                ->set_width(30)
                ->set_help_text(__('Image affichée près de la phrase d’affiliation.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_FSGT_TEXT, __('Phrase d\'affiliation', 'lemur'))
                ->set_attribute('placeholder', __('ex. Club affilié à la Fédération française de la montagne et de l\'escalade', 'lemur'))
                ->set_width(70)
                ->set_help_text(__('Phrase complète du bandeau du bas de l\'accueil.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_FSGT_AFFILIATION_LEAD, __('Mention courte, avant le sigle', 'lemur'))
                ->set_attribute('placeholder', __('ex. Association affiliée à la', 'lemur'))
                ->set_width(50)
                ->set_help_text(__('Pied de page et « Nos valeurs » : ce texte est suivi du sigle.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_FSGT_LINK_LABEL, __('Libellé du lien vers la fédération', 'lemur'))
                ->set_attribute('placeholder', __('ex. En savoir plus sur la FFME', 'lemur'))
                ->set_width(50)
                ->set_help_text(__('Bandeau du bas de l\'accueil. Vide : le lien n\'est pas affiché.', 'lemur')),

            Field::make('separator', 'sep_federation_clubs', __('Liste des clubs', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_HOME_WAITLIST_CLUBS_URL, __('Adresse de la liste des clubs', 'lemur'))
                ->set_attribute('placeholder', __('ex. https://www.example.org/clubs', 'lemur'))
                ->set_width(50)
                ->set_help_text(__('Proposée aux personnes en liste d’attente sur l’accueil et la page Nous rejoindre.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_FSGT_CLUBS_LABEL, __('Libellé du lien', 'lemur'))
                ->set_attribute('placeholder', __('ex. Liste des clubs de la fédération', 'lemur'))
                ->set_width(50)
                ->set_help_text(__('Le lien s\'affiche quand l\'adresse et le libellé sont remplis.', 'lemur')),
        ];
    }
}
