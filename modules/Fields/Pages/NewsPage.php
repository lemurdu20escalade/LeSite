<?php

/**
 * Page texts: news page
 *
 * @package Lemur\Fields\Pages
 */

declare(strict_types=1);

namespace Lemur\Fields\Pages;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;

/**
 * Eyebrow of the page listing the posts
 */
class NewsPage
{
    public const TEMPLATE = 'page-actu.php';

    public const EYEBROW = 'actu_eyebrow';

    public static function label(): string
    {
        return __('Textes de la page des actualités', 'lemur');
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'actu_page_note')
                ->set_html(CarbonStyle::note(__('Le texte saisi dans l’éditeur s’affiche sous le titre. Publiez et modifiez les actualités dans le menu « Articles ».', 'lemur'))),

            Field::make('text', self::EYEBROW, __('Sur-titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Vie du club', 'lemur'))
                ->set_help_text(__('Petite ligne au-dessus du titre. Vide : aucune ligne n\'est affichée.', 'lemur')),
        ];
    }
}
