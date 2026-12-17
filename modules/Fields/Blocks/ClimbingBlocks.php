<?php

/**
 * Page builder fields: climbing practice blocks: activities, levels, places and equipment
 *
 * @package Lemur\Fields\Blocks
 */

declare(strict_types=1);

namespace Lemur\Fields\Blocks;

use Carbon_Fields\Field;

/**
 * Climbing practice blocks: activities, levels, places and equipment
 */
class ClimbingBlocks
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function activities(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_default_value(__('Nos activités', 'lemur')),

            Field::make('complex', 'activities', __('Activités', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- title || "Nouvelle activité" %>')
                ->add_fields([
                    Field::make('text', 'icon', __('Icône (emoji)', 'lemur'))
                        ->set_width(15),

                    Field::make('text', 'title', __('Titre', 'lemur'))
                        ->set_width(85),

                    Field::make('image', 'image', __('Image', 'lemur'))
                        ->set_value_type('id'),

                    Field::make('rich_text', 'description', __('Description', 'lemur')),

                    Field::make('textarea', 'features', __('Points clés (un par ligne)', 'lemur'))
                        ->set_rows(4),

                    Field::make('text', 'level', __('Niveau requis', 'lemur'))
                        ->set_help_text(__('Ex: Tous niveaux, Intermédiaire, Confirmé', 'lemur')),
                ]),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function levels(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_default_value(__('Niveaux de pratique', 'lemur')),

            Field::make('textarea', 'intro', __('Introduction', 'lemur'))
                ->set_rows(2),

            Field::make('complex', 'levels', __('Niveaux', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- title || "Nouveau niveau" %>')
                ->add_fields([
                    Field::make('text', 'title', __('Titre', 'lemur')),

                    // Hidden so that the saved colour survives the next save: the design does not read it.
                    Field::make('hidden', 'color')->set_classes('hidden'),

                    Field::make('textarea', 'description', __('Description', 'lemur'))
                        ->set_rows(3),

                    Field::make('text', 'requirements', __('Prérequis', 'lemur')),
                ]),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function locations(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_default_value(__('Où grimper ?', 'lemur')),

            Field::make('complex', 'locations', __('Lieux', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- name || "Nouveau lieu" %>')
                ->add_fields([
                    Field::make('text', 'name', __('Nom', 'lemur'))
                        ->set_width(50),

                    Field::make('select', 'type', __('Type', 'lemur'))
                        ->set_options([
                            'indoor' => __('Indoor (salle)', 'lemur'),
                            'outdoor' => __('Outdoor (falaise)', 'lemur'),
                            'bloc' => __('Bloc', 'lemur'),
                        ])
                        ->set_default_value('indoor')
                        ->set_width(50),

                    Field::make('image', 'image', __('Image', 'lemur'))
                        ->set_value_type('id'),

                    Field::make('text', 'address', __('Adresse', 'lemur')),

                    Field::make('textarea', 'description', __('Description', 'lemur'))
                        ->set_rows(3),

                    Field::make('text', 'map_link', __('Lien Google Maps', 'lemur'))
                        ->set_attribute('placeholder', 'https://maps.google.com/...'),
                ]),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function equipment(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_default_value(__('Matériel', 'lemur')),

            Field::make('text', 'intro', __('Texte sous le titre', 'lemur')),

            Field::make('complex', 'provided', __('Fourni par le club', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- item || "Nouvel équipement" %>')
                ->add_fields([
                    Field::make('text', 'item', __('Équipement', 'lemur'))
                        ->set_width(60),

                    Field::make('text', 'note', __('Note', 'lemur'))
                        ->set_help_text(__('Ex: sur demande, pour débutants', 'lemur'))
                        ->set_width(40),
                ]),

            Field::make('text', 'required_title', __('Titre de la colonne « À apporter »', 'lemur'))
                ->set_default_value(__('À apporter', 'lemur')),

            Field::make('complex', 'required', __('À apporter', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- item || "Nouvel équipement" %>')
                ->add_fields([
                    Field::make('text', 'item', __('Équipement', 'lemur'))
                        ->set_width(60),

                    Field::make('text', 'note', __('Note', 'lemur'))
                        ->set_help_text(__('Ex: obligatoire, recommandé', 'lemur'))
                        ->set_width(40),
                ]),
        ];
    }
}
