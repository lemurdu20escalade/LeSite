<?php

/**
 * Page builder fields: editorial list blocks: features, questions, testimonials, timeline, figures and values
 *
 * @package Lemur\Fields\Blocks
 */

declare(strict_types=1);

namespace Lemur\Fields\Blocks;

use Carbon_Fields\Field;

/**
 * Editorial list blocks: features, questions, testimonials, timeline, figures and values
 */
class EditorialBlocks
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function features(): array
    {
        return [
            Field::make('text', 'title', __('Titre de section', 'lemur'))
                ->set_width(50),

            Field::make('select', 'columns', __('Présentation', 'lemur'))
                ->set_options([
                    '2' => __('2 colonnes', 'lemur'),
                    '3' => __('3 colonnes', 'lemur'),
                    '4' => __('4 colonnes', 'lemur'),
                    'guide' => __('Guide par thème', 'lemur'),
                ])
                ->set_default_value('3')
                ->set_width(50),

            Field::make('textarea', 'subtitle', __('Sous-titre', 'lemur'))
                ->set_rows(2),

            Field::make('image', 'image', __('Photo d’introduction', 'lemur'))
                ->set_value_type('id')
                ->set_conditional_logic([[
                    'field' => 'columns',
                    'value' => 'guide',
                    'compare' => '!=',
                ]]),

            Field::make('complex', 'guide_topics', __('Titres et liens du guide', 'lemur'))
                ->set_conditional_logic([[
                    'field' => 'columns',
                    'value' => 'guide',
                ]])
                ->set_collapsed(true)
                ->set_max(4)
                ->set_header_template('<%- title || "Rubrique du guide" %>')
                ->set_help_text(__('Ajouter une ligne uniquement pour une rubrique à personnaliser. Sans réglage, les titres et liens actuels sont conservés.', 'lemur'))
                ->add_fields([
                    Field::make('select', 'topic', __('Rubrique', 'lemur'))
                        ->set_options(self::featureTopics())
                        ->set_width(50),

                    Field::make('text', 'title', __('Titre affiché', 'lemur'))
                        ->set_width(50)
                        ->set_help_text(__('Vide : le titre d’origine est conservé.', 'lemur')),

                    Field::make('association', 'page', __('Page du lien', 'lemur'))
                        ->set_types([['type' => 'post', 'post_type' => 'page']])
                        ->set_max(1)
                        ->set_width(50)
                        ->set_help_text(__('Vide : la destination d’origine est conservée.', 'lemur')),

                    Field::make('text', 'link_label', __('Libellé du lien', 'lemur'))
                        ->set_width(50)
                        ->set_help_text(__('Vide : le libellé d’origine est conservé.', 'lemur')),

                    Field::make('checkbox', 'hide_link', __('Masquer le lien', 'lemur'))
                        ->set_option_value('yes'),
                ]),

            Field::make('complex', 'items', __('Points à afficher', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- title || "Nouveau point" %>')
                ->add_fields([
                    Field::make('text', 'icon', __('Icône', 'lemur'))
                        ->set_help_text(__('Dans une présentation en colonnes sans photo. Saisissez un emoji ou un nom d’icône, par exemple climbing.', 'lemur'))
                        ->set_width(20),

                    Field::make('text', 'title', __('Titre', 'lemur'))
                        ->set_width(80),

                    Field::make('textarea', 'description', __('Description', 'lemur'))
                        ->set_rows(3),

                    Field::make('text', 'link_url', __('Adresse du lien', 'lemur'))
                        ->set_width(50)
                        ->set_help_text(__('Facultatif, pour la présentation en colonnes.', 'lemur')),

                    Field::make('text', 'link_label', __('Libellé du lien', 'lemur'))
                        ->set_width(50)
                        ->set_help_text(__('Pour la présentation en colonnes. Le lien s’affiche si son adresse et son libellé sont renseignés.', 'lemur')),

                    Field::make('select', 'topic', __('Rubrique du guide', 'lemur'))
                        ->set_options(self::featureTopics())
                        ->set_help_text(__('Pour la présentation « Guide par thème ».', 'lemur')),
                ]),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function featureTopics(): array
    {
        return [
            '' => __('Autres informations', 'lemur'),
            'join' => __('Rejoindre le club', 'lemur'),
            'climb' => __('Grimper', 'lemur'),
            'volunteer' => __('S’impliquer', 'lemur'),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function faq(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_width(50),

            Field::make('checkbox', 'use_cpt', __('Choisir les questions dans la FAQ', 'lemur'))
                ->set_option_value('yes')
                ->set_width(50),

            Field::make('association', 'faq_items', __('Questions sélectionnées', 'lemur'))
                ->set_types([['type' => 'post', 'post_type' => 'faq']])
                ->set_conditional_logic([[
                    'field' => 'use_cpt',
                    'value' => true,
                ]]),

            Field::make('complex', 'custom_questions', __('Questions personnalisées', 'lemur'))
                ->set_conditional_logic([[
                    'field' => 'use_cpt',
                    'value' => false,
                ]])
                ->set_collapsed(true)
                ->set_header_template('<%- question || "Nouvelle question" %>')
                ->add_fields([
                    Field::make('text', 'question', __('Question', 'lemur')),

                    Field::make('rich_text', 'answer', __('Réponse', 'lemur')),
                ]),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function testimonials(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur')),

            // Only the grid is implemented. Preserve existing layout values on save.
            Field::make('hidden', 'layout')->set_classes('hidden')->set_default_value('grid'),

            Field::make('complex', 'testimonials', __('Témoignages', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- author || "Nouveau témoignage" %>')
                ->add_fields([
                    Field::make('textarea', 'quote', __('Citation', 'lemur'))
                        ->set_rows(4),

                    Field::make('text', 'author', __('Auteur', 'lemur'))
                        ->set_width(50),

                    Field::make('text', 'role', __('Rôle/Fonction', 'lemur'))
                        ->set_width(50),

                    Field::make('image', 'photo', __('Photo', 'lemur'))
                        ->set_value_type('id'),
                ]),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function timeline(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur')),

            Field::make('complex', 'events', __('Événements', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- date %> - <%- title || "Nouvel événement" %>')
                ->add_fields([
                    Field::make('text', 'date', __('Date', 'lemur'))
                        ->set_help_text(__('Ex: 1987, Janvier 2020', 'lemur'))
                        ->set_width(30),

                    Field::make('text', 'title', __('Titre', 'lemur'))
                        ->set_width(70),

                    Field::make('textarea', 'description', __('Description', 'lemur'))
                        ->set_rows(3),

                    Field::make('image', 'image', __('Image', 'lemur'))
                        ->set_value_type('id'),
                ]),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function stats(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_default_value(__('Le club en chiffres', 'lemur')),

            Field::make('complex', 'stats', __('Statistiques', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- label || "Nouvelle statistique" %>')
                ->add_fields([
                    // Hidden so that the saved icon survives the next save: figures show no icon.
                    Field::make('hidden', 'icon')->set_classes('hidden'),

                    Field::make('text', 'number', __('Nombre', 'lemur'))
                        ->set_width(20),

                    Field::make('text', 'suffix', __('Suffixe', 'lemur'))
                        ->set_help_text(__('Ex: +, ans, etc.', 'lemur'))
                        ->set_width(15),

                    Field::make('text', 'label', __('Libellé', 'lemur'))
                        ->set_width(65),
                ]),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function values(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_default_value(__('Nos valeurs', 'lemur')),

            Field::make('textarea', 'intro', __('Introduction', 'lemur'))
                ->set_rows(2),

            Field::make('complex', 'values', __('Valeurs', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- title || "Nouvelle valeur" %>')
                ->add_fields([
                    Field::make('text', 'icon', __('Icône (emoji)', 'lemur'))
                        ->set_width(20),

                    Field::make('text', 'title', __('Titre', 'lemur'))
                        ->set_width(80),

                    Field::make('textarea', 'description', __('Description', 'lemur'))
                        ->set_rows(3),
                ]),
        ];
    }
}
