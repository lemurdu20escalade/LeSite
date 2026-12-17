<?php

/**
 * Club options: identity tab
 *
 * @package Lemur\Fields\Options
 */

declare(strict_types=1);

namespace Lemur\Fields\Options;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\ThemeOptions;

/**
 * Logos, official name and short description of the club
 */
class IdentityTab
{
    private const LOGO_WIDTH = 33;

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'identity_intro')
                ->set_html(CarbonStyle::note(__('Les logos s’affichent dans l’en-tête, le pied de page et l’écran de connexion. Le titre, le slogan et l’icône du site se règlent dans Réglages → Général.', 'lemur'))),

            Field::make('image', ThemeOptions::FIELD_LOGO, __('Logo principal', 'lemur'))
                ->set_value_type('id')
                ->set_width(self::LOGO_WIDTH)
                ->set_help_text(__('En-tête, écran de connexion et pied de page par défaut. SVG ou PNG transparent.', 'lemur')),

            Field::make('image', ThemeOptions::FIELD_LOGO_FOOTER, __('Variante pour le pied de page', 'lemur'))
                ->set_value_type('id')
                ->set_width(self::LOGO_WIDTH)
                ->set_help_text(__('Facultative. Sélectionnez une image si le pied de page nécessite un logo différent.', 'lemur')),

            Field::make('image', ThemeOptions::FIELD_WORDMARK, __('Nom dessiné du club', 'lemur'))
                ->set_value_type('id')
                ->set_width(self::LOGO_WIDTH)
                ->set_help_text(__('Affiché à côté du logo et dans la bannière d’accueil si son titre reprend le nom du site. Sans image, le titre s’affiche en texte.', 'lemur')),

            Field::make('separator', 'sep_identity_structured_data', __('Identité pour les moteurs de recherche', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_CLUB_NAME, __('Nom officiel du club', 'lemur'))
                ->set_attribute('placeholder', __('ex. Mon Club d\'Escalade', 'lemur'))
                ->set_help_text(__('Nom complet transmis aux moteurs de recherche. Vide : le titre du site est utilisé.', 'lemur')),

            Field::make('textarea', ThemeOptions::FIELD_CLUB_DESCRIPTION, __('Présentation officielle du club', 'lemur'))
                ->set_rows(3)
                ->set_attribute('placeholder', __('ex. Club d\'escalade associatif, pratique en salle et en falaise.', 'lemur'))
                ->set_help_text(__('Description de l’association dans les données structurées. La description par défaut des pages se règle dans Réglages → Référencement.', 'lemur')),
        ];
    }
}
