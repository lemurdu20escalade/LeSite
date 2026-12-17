<?php

/**
 * Homepage options: banner tab
 *
 * @package Lemur\Fields\Options\Home
 */

declare(strict_types=1);

namespace Lemur\Fields\Options\Home;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\ThemeOptions;

/**
 * Photo, title and collectives tile of the banner
 */
class BannerTab
{
    private const HALF_WIDTH = 50;

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'home_intro_note')
                ->set_html(CarbonStyle::note(__('Les onglets suivent l’ordre des sections de l’accueil. Les informations communes au site, comme la salle principale ou la liste d’attente, se règlent dans Le club.', 'lemur'))),

            Field::make('image', ThemeOptions::FIELD_HOME_HERO_IMAGE, __('Première photo', 'lemur'))
                ->set_value_type('id')
                ->set_help_text(__('Photo d’ouverture de l’accueil, aussi utilisée sur l’écran de connexion. Sans photo, la bannière reste en aplats de couleur.', 'lemur')),

            Field::make('media_gallery', ThemeOptions::FIELD_HOME_HERO_GALLERY, __('Autres photos de la bannière', 'lemur'))
                ->set_type(['image'])
                ->set_help_text(__('Les photos défilent automatiquement dans cet ordre après la première. Laissez vide pour garder une photo fixe.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_HOME_HERO_SLOGAN, __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. L\'escalade pour tous', 'lemur'))
                ->set_width(self::HALF_WIDTH)
                ->set_help_text(__('Titre principal de l’accueil. S’il correspond au nom du site, le nom dessiné est repris depuis « Le club » > « Identité », lorsqu’il est renseigné.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_HOME_HERO_SUBTITLE, __('Sous-titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Club associatif de montagne et d\'escalade', 'lemur'))
                ->set_width(self::HALF_WIDTH)
                ->set_help_text(__('Également affiché sur l’écran de connexion. Sur l’accueil, le sigle FSGT reprend son lettrage. Vide : aucune ligne ne s’affiche.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_HOME_HERO_LOCATION, __('Mention de lieu', 'lemur'))
                ->set_help_text(__('Courte indication affichée sous le sous-titre. L’adresse et les horaires se règlent dans Le club → Salles et accès.', 'lemur')),

            Field::make('separator', 'sep_hero_collectives', __('Tuile des collectifs', 'lemur')),

            Field::make('html', 'home_hero_collectives_note')
                ->set_html(CarbonStyle::note(__('La tuile s\'affiche sur la photo : le nombre de collectifs publiés, suivi de ce libellé. Les collectifs se gèrent dans « Collectifs ».', 'lemur'))),

            Field::make('text', ThemeOptions::FIELD_HOME_HERO_COLLECTIVES_ONE, __('Libellé pour un seul collectif', 'lemur'))
                ->set_attribute('placeholder', __('ex. groupe bénévole', 'lemur'))
                ->set_width(self::HALF_WIDTH)
                ->set_help_text(__('Au singulier. Vide : la tuile n\'est pas affichée quand il n\'y a qu\'un collectif.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_HOME_HERO_COLLECTIVES_MANY, __('Libellé pour plusieurs collectifs', 'lemur'))
                ->set_attribute('placeholder', __('ex. groupes bénévoles', 'lemur'))
                ->set_width(self::HALF_WIDTH)
                ->set_help_text(__('Au pluriel. Vide : la tuile n\'est pas affichée.', 'lemur')),
        ];
    }
}
