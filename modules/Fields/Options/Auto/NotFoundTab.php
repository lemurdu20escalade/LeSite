<?php

/**
 * Automatic pages options: page not found tab
 *
 * @package Lemur\Fields\Options\Auto
 */

declare(strict_types=1);

namespace Lemur\Fields\Options\Auto;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\ThemeOptions;

/**
 * Message of the 404 page and the pages it suggests
 */
class NotFoundTab
{
    public const KEY_PAGE = 'page';
    public const KEY_TITLE = 'title';
    public const KEY_TEXT = 'text';

    private const TITLE_WIDTH = 40;
    private const TEXT_WIDTH = 60;

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'not_found_note')
                ->set_html(CarbonStyle::note(__('Affichée quand une adresse ne correspond à aucune page : un message, puis des pages vers lesquelles repartir.', 'lemur'))),

            Field::make('text', ThemeOptions::FIELD_NOT_FOUND_TITLE, __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Cette page n\'existe pas', 'lemur'))
                ->set_help_text(__('Titre du message. Vide : aucun titre n\'est affiché.', 'lemur')),

            Field::make('textarea', ThemeOptions::FIELD_NOT_FOUND_TEXT, __('Texte', 'lemur'))
                ->set_rows(2)
                ->set_attribute('placeholder', __('ex. La page a peut-être été déplacée. Repartez d\'une page connue.', 'lemur'))
                ->set_help_text(__('Sous le titre, au-dessus du bouton de retour à l\'accueil. Vide : aucun texte n\'est affiché.', 'lemur')),

            Field::make('separator', 'sep_not_found_links', __('Pages proposées', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_NOT_FOUND_LINKS_TITLE, __('Titre de la liste', 'lemur'))
                ->set_attribute('placeholder', __('ex. Les pages les plus demandées', 'lemur'))
                ->set_help_text(__('Au-dessus des cartes. Vide : aucun titre n\'est affiché.', 'lemur')),

            Field::make('complex', ThemeOptions::FIELD_NOT_FOUND_LINKS, __('Cartes', 'lemur'))
                ->set_header_template('<%- title || "..." %>')
                ->set_help_text(__('Une carte par page. Sans carte, la liste n\'est pas affichée.', 'lemur'))
                ->add_fields([
                    Field::make('association', self::KEY_PAGE, __('Page liée', 'lemur'))
                        ->set_types([['type' => 'post', 'post_type' => 'page']])
                        ->set_max(1)
                        ->set_help_text(__('La carte mène à cette page. Sans page publiée, la carte n\'est pas affichée.', 'lemur')),
                    Field::make('text', self::KEY_TITLE, __('Titre', 'lemur'))
                        ->set_attribute('placeholder', __('ex. Où et quand grimper', 'lemur'))
                        ->set_width(self::TITLE_WIDTH)
                        ->set_help_text(__('Vide : le titre de la page est repris.', 'lemur')),
                    Field::make('text', self::KEY_TEXT, __('Texte', 'lemur'))
                        ->set_attribute('placeholder', __('ex. Les créneaux de la semaine et l\'adresse de la salle.', 'lemur'))
                        ->set_width(self::TEXT_WIDTH)
                        ->set_help_text(__('Une phrase, sous le titre de la carte.', 'lemur')),
                ]),
        ];
    }
}
