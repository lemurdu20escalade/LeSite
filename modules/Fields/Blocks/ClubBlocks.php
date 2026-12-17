<?php

/**
 * Page builder fields: blocks fed by the club data: team, partners, events and contact
 *
 * @package Lemur\Fields\Blocks
 */

declare(strict_types=1);

namespace Lemur\Fields\Blocks;

use Carbon_Fields\Field;
use Lemur\CustomPostTypes\Events;
use Lemur\CustomPostTypes\Members;

/**
 * Blocks fed by the club data: team, partners, events and contact
 */
class ClubBlocks
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function team(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_width(50),

            Field::make('checkbox', 'use_cpt', __('Afficher les membres sélectionnés', 'lemur'))
                ->set_option_value('yes')
                ->set_default_value(true)
                ->set_width(50),

            Field::make('association', 'members', __('Membres sélectionnés', 'lemur'))
                ->set_types([['type' => 'post', 'post_type' => Members::POST_TYPE]])
                ->set_conditional_logic([[
                    'field' => 'use_cpt',
                    'value' => true,
                ]]),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function partners(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_default_value(__('Nos partenaires', 'lemur')),

            Field::make('complex', 'partners', __('Partenaires', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- name || "Nouveau partenaire" %>')
                ->add_fields([
                    Field::make('text', 'name', __('Nom', 'lemur'))
                        ->set_width(50),

                    Field::make('image', 'logo', __('Logo', 'lemur'))
                        ->set_value_type('id')
                        ->set_width(50),

                    Field::make('text', 'url', __('Site web', 'lemur'))
                        ->set_attribute('placeholder', 'https://'),
                ]),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function eventsList(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_width(50),

            Field::make('select', 'count', __('Nombre d\'événements', 'lemur'))
                ->set_options([
                    '2' => '2',
                    '3' => '3',
                    '4' => '4',
                    '6' => '6',
                    '8' => '8',
                    '12' => '12',
                ])
                ->set_default_value('4')
                ->set_width(25),

            Field::make('checkbox', 'show_past', __('Inclure les événements passés', 'lemur'))
                ->set_option_value('yes')
                ->set_default_value(false)
                ->set_width(25),

            Field::make('association', 'category_filter', __('Filtrer par type d’événement', 'lemur'))
                ->set_types([['type' => 'term', 'taxonomy' => Events::TAXONOMY]]),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function contactInfo(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur')),

            Field::make('checkbox', 'show_map', __('Afficher la carte', 'lemur'))
                ->set_option_value('yes')
                ->set_default_value(true)
                ->set_width(33),

            Field::make('checkbox', 'show_hours', __('Afficher les horaires', 'lemur'))
                ->set_option_value('yes')
                ->set_default_value(true)
                ->set_width(33),

            Field::make('checkbox', 'show_transport', __('Afficher les transports', 'lemur'))
                ->set_option_value('yes')
                ->set_default_value(true)
                ->set_width(33),

            Field::make('rich_text', 'custom_content', __('Contenu additionnel', 'lemur')),
        ];
    }
}
