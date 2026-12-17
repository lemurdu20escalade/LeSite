<?php

/**
 * Automatic pages options: posts archives tab
 *
 * @package Lemur\Fields\Options\Auto
 */

declare(strict_types=1);

namespace Lemur\Fields\Options\Auto;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\ThemeOptions;

/**
 * Header of the post listings: categories, tags, dates and authors
 */
class PostsArchiveTab
{
    private const EYEBROW_WIDTH = 40;
    private const TITLE_WIDTH = 60;

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        $showFullListTitle = get_option('show_on_front') === 'page' && (int) get_option('page_for_posts') > 0;
        $title = $showFullListTitle
            ? Field::make('text', ThemeOptions::FIELD_POSTS_ARCHIVE_TITLE, __('Titre de la liste complète', 'lemur'))
                ->set_attribute('placeholder', __('ex. Toutes les actualités', 'lemur'))
                ->set_width(self::TITLE_WIDTH)
                ->set_help_text(__('Affiché sur la page des articles définie dans Réglages → Lecture.', 'lemur'))
            : Field::make('hidden', ThemeOptions::FIELD_POSTS_ARCHIVE_TITLE)->set_classes('hidden');

        return [
            Field::make('html', 'posts_archive_note')
                ->set_html(CarbonStyle::note(__('En-tête des listes d\'articles par catégorie, étiquette, date ou auteur : WordPress en compose le titre. La page des actualités, elle, se règle dans « Pages ».', 'lemur'))),

            Field::make('text', ThemeOptions::FIELD_POSTS_ARCHIVE_EYEBROW, __('Sur-titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Actualités', 'lemur'))
                ->set_width(self::EYEBROW_WIDTH)
                ->set_help_text(__('Petite ligne au-dessus du titre. Vide : aucune ligne n\'est affichée.', 'lemur')),

            $title,
        ];
    }
}
