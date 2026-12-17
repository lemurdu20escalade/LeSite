<?php

/**
 * Club options: contact details tab
 *
 * @package Lemur\Fields\Options
 */

declare(strict_types=1);

namespace Lemur\Fields\Options;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\ThemeOptions;

/**
 * Contact details and access by public transport
 */
class ContactTab
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'contact_intro')
                ->set_html(CarbonStyle::note(__('L’e-mail et le téléphone s’affichent dans le pied de page et les blocs de contact. Retrouvez les adresses et les transports dans Le club → Salles et accès.', 'lemur'))),

            Field::make('text', ThemeOptions::FIELD_EMAIL, __('E-mail', 'lemur'))
                ->set_attribute('type', 'email')
                ->set_attribute('placeholder', __('ex. contact@example.org', 'lemur'))
                ->set_width(50)
                ->set_help_text(__('Affiché masqué, à révéler au clic.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_PHONE, __('Téléphone', 'lemur'))
                ->set_attribute('placeholder', __('ex. 01 23 45 67 89', 'lemur'))
                ->set_attribute('type', 'tel')
                ->set_attribute('pattern', '[0-9 +]+')
                ->set_width(50)
                ->set_help_text(__('Vide : aucune ligne téléphone n\'est affichée.', 'lemur')),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function transportFields(): array
    {
        return [
            Field::make('separator', 'sep_contact_transport', __('Transports vers le lieu principal', 'lemur')),

            Field::make('complex', ThemeOptions::FIELD_TRANSPORT_LINES, __('Lignes', 'lemur'))
                ->set_header_template('<%- type.toUpperCase() %> <%- line %> — <%- station || "..." %>')
                ->set_help_text(__('Une entrée par ligne et par arrêt. Ces indications s’affichent dans le pied de page et dans les blocs de contact qui affichent les transports.', 'lemur'))
                ->add_fields([
                    Field::make('select', 'type', __('Type', 'lemur'))
                        ->set_options([
                            'metro' => __('Métro', 'lemur'),
                            'rer'   => __('RER', 'lemur'),
                            'bus'   => __('Bus', 'lemur'),
                            'tram'  => __('Tram', 'lemur'),
                        ])
                        ->set_width(20),

                    Field::make('text', 'line', __('Ligne', 'lemur'))
                        ->set_attribute('placeholder', __('ex. 11', 'lemur'))
                        ->set_width(20),

                    Field::make('text', 'station', __('Station', 'lemur'))
                        ->set_attribute('placeholder', __('ex. Nom de la station', 'lemur'))
                        ->set_width(60),
                ]),
        ];
    }
}
