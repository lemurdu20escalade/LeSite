<?php

/**
 * Page texts: collectives page
 *
 * @package Lemur\Fields\Pages
 */

declare(strict_types=1);

namespace Lemur\Fields\Pages;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;

/**
 * Header, explanation and call frame of the collectives page
 */
class CollectivesPage
{
    public const TEMPLATE = 'page-les-collectifs.php';

    public const EYEBROW = 'collectifs_eyebrow';
    public const LEAD = 'collectifs_lead';
    public const INTRO_TITLE = 'collectifs_intro_title';
    public const INTRO_TEXT = 'collectifs_intro_text';
    public const INTRO_PHOTO = 'collectifs_intro_photo';
    public const INTRO_PHOTO_ALT = 'collectifs_intro_photo_alt';
    public const CALL_TITLE = 'collectifs_call_title';
    public const CALL_BUTTON = 'collectifs_call_button';

    private const TITLE_WIDTH = 40;
    private const TEXT_WIDTH = 60;

    public static function label(): string
    {
        return __('Textes de la page des collectifs', 'lemur');
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'collectifs_page_note')
                ->set_html(CarbonStyle::note(__('Cette page liste les collectifs, qui se gèrent dans « Collectifs », regroupés par domaine. Son titre est le titre de la page.', 'lemur'))),

            Field::make('text', self::EYEBROW, __('Sur-titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. L\'association', 'lemur'))
                ->set_width(self::TITLE_WIDTH)
                ->set_help_text(__('Petite ligne au-dessus du titre. Vide : aucune ligne n\'est affichée.', 'lemur')),

            Field::make('textarea', self::LEAD, __('Chapeau', 'lemur'))
                ->set_rows(2)
                ->set_attribute('placeholder', __('ex. Des groupes de bénévoles ouverts à tous les adhérents.', 'lemur'))
                ->set_width(self::TEXT_WIDTH)
                ->set_help_text(__('Sous le titre. Vide : aucun texte n\'est affiché.', 'lemur')),

            Field::make('separator', 'sep_collectifs_intro', __('Présentation des collectifs', 'lemur')),

            Field::make('text', self::INTRO_TITLE, __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Comment ça marche', 'lemur'))
                ->set_width(self::TITLE_WIDTH)
                ->set_help_text(__('Au-dessus de la liste, à côté du nombre de collectifs et de domaines.', 'lemur')),

            Field::make('textarea', self::INTRO_TEXT, __('Texte', 'lemur'))
                ->set_rows(3)
                ->set_attribute('placeholder', __('ex. Chaque collectif s\'occupe d\'un aspect de la vie du club.', 'lemur'))
                ->set_width(self::TEXT_WIDTH)
                ->set_help_text(__('Dit comment rejoindre un collectif. Vide : aucun texte n\'est affiché.', 'lemur')),

            Field::make('image', self::INTRO_PHOTO, __('Photo', 'lemur'))
                ->set_value_type('id')
                ->set_width(self::TITLE_WIDTH),

            Field::make('text', self::INTRO_PHOTO_ALT, __('Texte alternatif spécifique à cette page', 'lemur'))
                ->set_width(self::TEXT_WIDTH)
                ->set_help_text(__('Utilisé avec la photo ci-dessus. Laissez vide pour reprendre le texte alternatif de la médiathèque.', 'lemur')),

            Field::make('separator', 'sep_collectifs_call', __('Encadré de contact', 'lemur')),

            Field::make('html', 'collectifs_call_note')
                ->set_html(CarbonStyle::note(__('Le bouton écrit à l’adresse e-mail de « Le club » → « Contact et réseaux ». L’encadré nécessite cette adresse et un titre ou un libellé.', 'lemur'))),

            Field::make('text', self::CALL_TITLE, __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Envie de vous impliquer ?', 'lemur'))
                ->set_width(self::TEXT_WIDTH)
                ->set_help_text(__('En bas de page. Vide : aucun titre n\'est affiché.', 'lemur')),

            Field::make('text', self::CALL_BUTTON, __('Libellé du bouton', 'lemur'))
                ->set_attribute('placeholder', __('ex. Écrire au club', 'lemur'))
                ->set_width(self::TITLE_WIDTH)
                ->set_help_text(__('Vide : le bouton n\'est pas affiché.', 'lemur')),
        ];
    }
}
