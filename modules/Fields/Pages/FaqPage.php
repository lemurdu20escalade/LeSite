<?php

/**
 * Page texts: FAQ page
 *
 * @package Lemur\Fields\Pages
 */

declare(strict_types=1);

namespace Lemur\Fields\Pages;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;

/**
 * Eyebrow and help frame of the FAQ page
 */
class FaqPage
{
    public const TEMPLATE = 'page-faq.php';

    public const EYEBROW = 'faq_eyebrow';
    public const HELP_TITLE = 'faq_help_title';
    public const HELP_TEXT = 'faq_help_text';

    private const TITLE_WIDTH = 40;
    private const TEXT_WIDTH = 60;

    public static function label(): string
    {
        return __('Textes de la page FAQ', 'lemur');
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'faq_page_note')
                ->set_html(CarbonStyle::note(__('Le chapeau sous le titre se règle dans « Extrait ». Modifiez les questions et leurs catégories dans le menu « FAQ ».', 'lemur'))),

            Field::make('text', self::EYEBROW, __('Sur-titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Questions fréquentes', 'lemur'))
                ->set_help_text(__('Petite ligne au-dessus du titre. Vide : aucune ligne n\'est affichée.', 'lemur')),

            Field::make('separator', 'sep_faq_help', __('Encadré d\'aide', 'lemur')),

            Field::make('text', self::HELP_TITLE, __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Pas trouvé votre réponse ?', 'lemur'))
                ->set_width(self::TITLE_WIDTH)
                ->set_help_text(__('Sous les questions. Sans titre ni texte, l\'encadré n\'est pas affiché.', 'lemur')),

            Field::make('textarea', self::HELP_TEXT, __('Texte', 'lemur'))
                ->set_rows(2)
                ->set_attribute('placeholder', __('ex. Écrivez au club, nous vous répondrons.', 'lemur'))
                ->set_width(self::TEXT_WIDTH)
                ->set_help_text(__('Le bouton vers la page de contact s’ajoute automatiquement si cette page existe.', 'lemur')),
        ];
    }
}
