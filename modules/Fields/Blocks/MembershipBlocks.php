<?php

/**
 * Page builder fields: membership blocks: what is included, trial licence and joining steps
 *
 * @package Lemur\Fields\Blocks
 */

declare(strict_types=1);

namespace Lemur\Fields\Blocks;

use Carbon_Fields\Field;

/**
 * Membership blocks: what is included, trial licence and joining steps
 */
class MembershipBlocks
{
    private const HALF_WIDTH = 50;

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function whatsIncluded(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Votre adhésion comprend', 'lemur')),

            Field::make('select', 'columns', __('Colonnes', 'lemur'))
                ->set_options([
                    '2' => __('2 colonnes', 'lemur'),
                    '3' => __('3 colonnes', 'lemur'),
                    '4' => __('4 colonnes', 'lemur'),
                ])
                ->set_default_value('3'),

            Field::make('complex', 'items', __('Éléments', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- title || "Nouvel élément" %>')
                ->set_help_text(__('Un élément par avantage. Sans élément, le bloc n\'est pas affiché.', 'lemur'))
                ->add_fields([
                    Field::make('text', 'icon', __('Icône', 'lemur'))
                        ->set_help_text(__('Nom d\'icône (climbing, calendar, users, etc.)', 'lemur'))
                        ->set_width(20),

                    Field::make('text', 'title', __('Titre', 'lemur'))
                        ->set_attribute('placeholder', __('ex. Accès aux créneaux', 'lemur'))
                        ->set_width(80),

                    Field::make('textarea', 'description', __('Description', 'lemur'))
                        ->set_rows(2),
                ]),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function licenceDecouverte(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Envie d\'essayer ?', 'lemur'))
                ->set_help_text(__('Sans titre ni texte, le bloc n\'est pas affiché.', 'lemur')),

            Field::make('textarea', 'text', __('Texte', 'lemur'))
                ->set_rows(3)
                ->set_attribute('placeholder', __('ex. Venez découvrir le club le temps d\'une séance.', 'lemur')),

            Field::make('textarea', 'mentions', __('Mentions (une par ligne)', 'lemur'))
                ->set_rows(3)
                ->set_attribute('placeholder', __('ex. Valable pour une séance', 'lemur'))
                ->set_help_text(__('Liste à puces sous le texte.', 'lemur')),

            Field::make('text', 'min_price', __('Prix minimum', 'lemur'))
                ->set_attribute('placeholder', __('ex. 5 €', 'lemur'))
                ->set_width(self::HALF_WIDTH)
                ->set_help_text(__('Ajoute la mention « Prix libre » avec ce minimum. Vide : la mention n\'est pas affichée.', 'lemur')),

            Field::make('association', 'contact_page', __('Page du bouton « Nous contacter »', 'lemur'))
                ->set_types([['type' => 'post', 'post_type' => 'page']])
                ->set_max(1)
                ->set_width(self::HALF_WIDTH)
                ->set_help_text(__('Sans choix, la page Contact est utilisée si elle existe.', 'lemur')),

            Field::make('text', 'note', __('Note sous le bouton', 'lemur'))
                ->set_attribute('placeholder', __('ex. Prévenez-nous de votre venue', 'lemur'))
                ->set_help_text(__('Affichée sous le bouton lorsqu’une page de destination est publiée.', 'lemur')),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function process(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Comment adhérer ?', 'lemur')),

            Field::make('complex', 'steps', __('Étapes', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- title || "Nouvelle étape" %>')
                ->set_help_text(__('Numérotées dans l\'ordre de la liste. Sans étape, le bloc n\'est pas affiché.', 'lemur'))
                ->add_fields([
                    Field::make('text', 'title', __('Titre', 'lemur'))
                        ->set_attribute('placeholder', __('ex. Remplir le formulaire', 'lemur')),

                    Field::make('textarea', 'description', __('Description', 'lemur'))
                        ->set_rows(2),
                ]),
        ];
    }
}
