<?php

/**
 * Club options: social networks and member navigation
 *
 * @package Lemur\Fields\Options
 */

declare(strict_types=1);

namespace Lemur\Fields\Options;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\ThemeOptions;

/**
 * Social networks and the member area shortcut
 */
class LinksTab
{
    private const NETWORK_WIDTH = 33;

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function socialFields(): array
    {
        $networkHelp = __('Adresse complète commençant par https://. Vide : l\'icône n\'est pas affichée.', 'lemur');

        return [
            Field::make('html', 'links_intro')
                ->set_html(CarbonStyle::note(__('Les réseaux renseignés s’affichent sous forme d’icônes dans le pied de page.', 'lemur'))),

            Field::make('text', ThemeOptions::FIELD_FACEBOOK, __('Facebook', 'lemur'))
                ->set_attribute('placeholder', __('ex. https://facebook.com/monclub', 'lemur'))
                ->set_width(self::NETWORK_WIDTH)
                ->set_help_text($networkHelp),

            Field::make('text', ThemeOptions::FIELD_INSTAGRAM, __('Instagram', 'lemur'))
                ->set_attribute('placeholder', __('ex. https://instagram.com/monclub', 'lemur'))
                ->set_width(self::NETWORK_WIDTH)
                ->set_help_text($networkHelp),

            Field::make('text', ThemeOptions::FIELD_YOUTUBE, __('YouTube', 'lemur'))
                ->set_attribute('placeholder', __('ex. https://youtube.com/@monclub', 'lemur'))
                ->set_width(self::NETWORK_WIDTH)
                ->set_help_text($networkHelp),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function memberFields(): array
    {
        return [
            Field::make('separator', 'sep_member_display', __('Affichage', 'lemur')),

            Field::make('checkbox', ThemeOptions::FIELD_MEMBER_BUTTON_HIDDEN, __('Masquer le bouton « Espace membre »', 'lemur'))
                ->set_option_value('yes')
                ->set_help_text(__('Le bouton s\'affiche dans l\'en-tête pour les personnes connectées. Coché : il n\'est plus affiché, l\'espace membre reste accessible par son adresse.', 'lemur')),
        ];
    }
}
