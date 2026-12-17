<?php

/**
 * Page builder fields: page structure blocks: banners, text with image, galleries and spacing
 *
 * @package Lemur\Fields\Blocks
 */

declare(strict_types=1);

namespace Lemur\Fields\Blocks;

use Carbon_Fields\Field;

/**
 * Page structure blocks: banners, text with image, galleries and spacing
 */
class LayoutBlocks
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function hero(): array
    {
        // Carbon keeps the Media field's hidden value in the form while its control is hidden.
        $withoutIntroImage = [[
            'field' => 'intro_image',
            'compare' => 'IN',
            'value' => ['', null, 0],
        ]];

        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_width(50),

            Field::make('text', 'subtitle', __('Sous-titre', 'lemur'))
                ->set_width(50),

            Field::make('image', 'intro_image', __('Photo à côté du titre', 'lemur'))
                ->set_value_type('id')
                ->set_help_text(__('La photo à côté du titre remplace le bandeau photo ou vidéo.', 'lemur')),

            Field::make('image', 'background_image', __('Image de fond', 'lemur'))
                ->set_value_type('url')
                ->set_width(50)
                ->set_conditional_logic($withoutIntroImage),

            Field::make('file', 'background_video', __('Vidéo de fond', 'lemur'))
                ->set_type(['video'])
                ->set_value_type('url')
                ->set_width(50)
                ->set_conditional_logic($withoutIntroImage),

            Field::make('text', 'cta_text', __('Texte du bouton', 'lemur'))
                ->set_width(50),

            Field::make('text', 'cta_link', __('Lien du bouton', 'lemur'))
                ->set_attribute('placeholder', 'https://')
                ->set_width(50),

            Field::make('select', 'height', __('Format du bandeau média', 'lemur'))
                ->set_options([
                    'full' => __('Très haut', 'lemur'),
                    'large' => __('Haut', 'lemur'),
                    'medium' => __('Standard', 'lemur'),
                    'small' => __('Compact', 'lemur'),
                ])
                ->set_default_value('large')
                ->set_help_text(__('Utilisé sur ordinateur quand une image ou une vidéo de fond est affichée. Les premiers en-têtes de « Grimper » et de « L’asso » suivent le format de la page, sans image ni vidéo de fond.', 'lemur')),

            // Carbon rewrites the sections on the next save: these hidden fields keep the saved values.
            Field::make('hidden', 'overlay_color')->set_classes('hidden'),
            Field::make('hidden', 'text_align')->set_classes('hidden'),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function textImage(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur')),

            Field::make('text', 'anchor', __('Ancre de la section', 'lemur'))
                ->set_help_text(__('Pour les liens internes, par exemple horaires.', 'lemur')),

            Field::make('rich_text', 'content', __('Contenu', 'lemur')),

            Field::make('image', 'image', __('Image', 'lemur'))
                ->set_value_type('id'),

            Field::make('text', 'image_caption', __('Légende de l’image', 'lemur'))
                ->set_help_text(__('Affichée sous l’image si une image est sélectionnée.', 'lemur')),

            Field::make('select', 'layout', __('Disposition', 'lemur'))
                ->set_options([
                    'image_left' => __('Image à gauche', 'lemur'),
                    'image_right' => __('Image à droite', 'lemur'),
                ])
                ->set_default_value('image_right')
                ->set_width(50),

            Field::make('color', 'background_color', __('Couleur de fond', 'lemur'))
                ->set_width(50),

            Field::make('select', 'presentation', __('Présentation', 'lemur'))
                ->set_options([
                    '' => __('Standard', 'lemur'),
                    'progression' => __('Séances de progression', 'lemur'),
                ]),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function cta(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur')),

            Field::make('textarea', 'description', __('Description', 'lemur'))
                ->set_rows(3),

            Field::make('text', 'button_text', __('Texte du bouton', 'lemur'))
                ->set_width(50),

            Field::make('text', 'button_link', __('Lien du bouton', 'lemur'))
                ->set_attribute('placeholder', 'https://')
                ->set_width(50),

            // Hidden so that the saved colour survives the next save: the theme sets the colours.
            Field::make('hidden', 'background_color')->set_classes('hidden'),

            Field::make('image', 'background_image', __('Image de fond', 'lemur'))
                ->set_value_type('url')
                ->set_width(50),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function gallery(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_width(50),

            Field::make('select', 'columns', __('Colonnes', 'lemur'))
                ->set_options([
                    '2' => __('2 colonnes', 'lemur'),
                    '3' => __('3 colonnes', 'lemur'),
                    '4' => __('4 colonnes', 'lemur'),
                ])
                ->set_default_value('3')
                ->set_width(25),

            Field::make('checkbox', 'lightbox_enabled', __('Visionneuse plein écran', 'lemur'))
                ->set_option_value('yes')
                ->set_default_value(true)
                ->set_width(25),

            Field::make('media_gallery', 'images', __('Images', 'lemur'))
                ->set_type(['image']),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function spacer(): array
    {
        return [
            Field::make('select', 'height', __('Hauteur', 'lemur'))
                ->set_options([
                    'sm' => __('Petit (2rem)', 'lemur'),
                    'md' => __('Moyen (4rem)', 'lemur'),
                    'lg' => __('Grand (6rem)', 'lemur'),
                    'xl' => __('Très grand (8rem)', 'lemur'),
                ])
                ->set_default_value('md'),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function htmlCustom(): array
    {
        return [
            Field::make('html', 'warning')
                ->set_html('<p>' . esc_html__('Ce bloc accepte les balises courantes de l’éditeur WordPress. Les scripts et les cadres intégrés sont filtrés à l’affichage.', 'lemur') . '</p>'),

            Field::make('textarea', 'content', __('Code HTML', 'lemur'))
                ->set_rows(12),
        ];
    }
}
