<?php

/**
 * Club options: membership tab
 *
 * @package Lemur\Fields\Options
 */

declare(strict_types=1);

namespace Lemur\Fields\Options;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\ThemeOptions;

/**
 * Membership button, waiting list texts and tiered pricing
 */
class MembershipTab
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return array_merge(
            [
                Field::make('html', 'membership_intro')
                    ->set_html(CarbonStyle::note(__('Le bouton d’adhésion et les informations de liste d’attente sont partagés entre plusieurs pages du site.', 'lemur'))),
            ],
            self::buttonFields(),
            self::waitlistFields(),
            self::pricingFields()
        );
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    private static function buttonFields(): array
    {
        return [
            Field::make('separator', 'sep_membership_button', __('Bouton d\'adhésion', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_ADHESION_LINK, __('Lien d\'inscription', 'lemur'))
                ->set_attribute('placeholder', __('ex. https://docs.google.com/forms/...', 'lemur'))
                ->set_help_text(__('Formulaire ou liste d\'attente, adresse complète commençant par https://. Vide : le bouton disparaît de tout le site. Un lien vers un autre site s\'ouvre dans un nouvel onglet.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_ADHESION_TEXT, __('Libellé long', 'lemur'))
                ->set_attribute('placeholder', __('ex. Rejoindre la liste d\'attente', 'lemur'))
                ->set_width(50)
                ->set_help_text(__('Accueil et page d\'adhésion. Vide : le bouton disparaît de tout le site.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_ADHESION_TEXT_SHORT, __('Libellé court', 'lemur'))
                ->set_attribute('placeholder', __('ex. Nous rejoindre', 'lemur'))
                ->set_width(50)
                ->set_help_text(__('En-tête, menu mobile et pied de page. Vide : le libellé long est repris.', 'lemur')),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    private static function waitlistFields(): array
    {
        return [
            Field::make('separator', 'sep_membership_waitlist', __('Liste d\'attente', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_HOME_WAITLIST_EYEBROW, __('Petit titre d’accueil', 'lemur'))
                ->set_attribute('placeholder', __('ex. Inscriptions', 'lemur'))
                ->set_help_text(__('La courte ligne qui précède le titre de la liste d’attente sur l’accueil.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_HOME_WAITLIST_TITLE, __('Titre de la liste d’attente', 'lemur'))
                ->set_attribute('placeholder', __('ex. Liste d\'attente 2030-2031', 'lemur'))
                ->set_help_text(__('Titre de l\'encadré de l\'accueil et de celui du bas de la page d\'adhésion.', 'lemur')),

            Field::make('textarea', ThemeOptions::FIELD_HOME_WAITLIST_TEXT, __('Dates et informations', 'lemur'))
                ->set_rows(4)
                ->set_attribute('placeholder', __('ex. Les inscriptions pour la prochaine saison seront closes fin août.', 'lemur'))
                ->set_help_text(__('Dates de clôture et de réponse, à mettre à jour chaque saison. Une ligne vide sépare deux paragraphes. Vide : l\'encadré de l\'accueil n\'est pas affiché.', 'lemur')),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    private static function pricingFields(): array
    {
        $tiersHelp = __('Montants en euros séparés par des virgules, sans espace.', 'lemur');

        return [
            Field::make('separator', 'sep_membership_pricing', __('Paliers du bloc facultatif « Formules d’adhésion »', 'lemur')),

            Field::make('html', 'membership_pricing_usage')
                ->set_html(CarbonStyle::note(__('Ces montants s’affichent uniquement si une page utilise le bloc « Formules d’adhésion ». Les tarifs présentés dans la FAQ se modifient dans la réponse correspondante.', 'lemur'))),

            Field::make('text', ThemeOptions::FIELD_ADHESION_ADULTE_PALIERS, __('Paliers de la formule Adulte', 'lemur'))
                ->set_attribute('placeholder', __('ex. 50,80,110', 'lemur'))
                ->set_help_text($tiersHelp),

            Field::make('text', ThemeOptions::FIELD_ADHESION_FAMILLE_PALIERS, __('Paliers de la formule Famille', 'lemur'))
                ->set_attribute('placeholder', __('ex. 80,110,140', 'lemur'))
                ->set_width(50)
                ->set_help_text($tiersHelp),

            Field::make('text', ThemeOptions::FIELD_ADHESION_DOUBLE_PALIERS, __('Paliers de la double licence', 'lemur'))
                ->set_attribute('placeholder', __('ex. 10,40,70', 'lemur'))
                ->set_width(50)
                ->set_help_text(__('Pour les membres déjà licenciés dans un autre club. Montants en euros séparés par des virgules, sans espace.', 'lemur')),
        ];
    }
}
