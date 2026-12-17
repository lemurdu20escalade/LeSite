<?php

/**
 * Page texts: membership page
 *
 * @package Lemur\Fields\Pages
 */

declare(strict_types=1);

namespace Lemur\Fields\Pages;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;

/**
 * Eyebrow of the membership page
 */
class MembershipPage
{
    public const TEMPLATE = 'page-adhesion.php';

    public const EYEBROW = 'adhesion_eyebrow';
    public const PHOTO = 'adhesion_page_photo';
    public const PHOTO_GALLERY = 'adhesion_page_photo_gallery';
    public const FORM_LABEL = 'adhesion_page_form_label';
    public const PRICES_LABEL = 'adhesion_page_prices_label';
    public const PRICES_URL = 'adhesion_page_prices_url';
    public const BEGINNER_LABEL = 'adhesion_page_beginner_label';
    public const BEGINNER_URL = 'adhesion_page_beginner_url';

    public static function label(): string
    {
        return __('Textes de la page d\'adhésion', 'lemur');
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'adhesion_page_note')
                ->set_html(CarbonStyle::note(__('Le chapeau sous le titre se règle dans « Extrait ». Ajoutez le contenu principal dans « Sections de la page ».', 'lemur'))),

            Field::make('text', self::EYEBROW, __('Sur-titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Adhésion', 'lemur'))
                ->set_help_text(__('Petite ligne au-dessus du titre. Vide : aucune ligne n\'est affichée.', 'lemur')),

            Field::make('separator', 'sep_adhesion_page_waitlist', __('Encadré de la liste d’attente', 'lemur')),

            Field::make('text', self::FORM_LABEL, __('Libellé du bouton d’inscription', 'lemur'))
                ->set_default_value(__('S’inscrire sur la liste d’attente', 'lemur'))
                ->set_width(60)
                ->set_help_text(__('Le texte de la liste d’attente et l’adresse du formulaire se règlent dans Le club → Adhésion. L’encadré s’affiche si le bouton d’adhésion est configuré.', 'lemur')),

            Field::make('image', self::PHOTO, __('Photo de l’encadré', 'lemur'))
                ->set_width(40)
                ->set_value_type('id'),

            Field::make('media_gallery', self::PHOTO_GALLERY, __('Autres photos de l’encadré', 'lemur'))
                ->set_type(['image'])
                ->set_help_text(__('Les photos s’affichent après la photo principale, dans l’ordre choisi.', 'lemur')),

            Field::make('separator', 'sep_adhesion_page_quick_links', __('Liens sous le bouton', 'lemur')),

            Field::make('text', self::PRICES_LABEL, __('Libellé du lien vers les tarifs', 'lemur'))
                ->set_default_value(__('Tarifs de l’adhésion', 'lemur'))
                ->set_width(50),
            Field::make('text', self::PRICES_URL, __('Destination du lien vers les tarifs', 'lemur'))
                ->set_help_text(__('Vide : section Adhésion de la FAQ.', 'lemur'))
                ->set_width(50),

            Field::make('text', self::BEGINNER_LABEL, __('Libellé du lien pour les débutant·es', 'lemur'))
                ->set_default_value(__('Débuter au Mur', 'lemur'))
                ->set_width(50),
            Field::make('text', self::BEGINNER_URL, __('Destination du lien pour les débutant·es', 'lemur'))
                ->set_help_text(__('Vide : section Inscription de la FAQ.', 'lemur'))
                ->set_width(50),
        ];
    }
}
