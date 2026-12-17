<?php

/**
 * Club options: places and slots tab
 *
 * @package Lemur\Fields\Options
 */

declare(strict_types=1);

namespace Lemur\Fields\Options;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Club\Places;
use Lemur\Club\Schedule;
use Lemur\Fields\ThemeOptions;

/**
 * Where and when the club climbs: the only place the slots are typed in
 */
class PlacesTab
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'places_intro')
                ->set_html(CarbonStyle::note(__('L’adresse et les horaires du lieu principal servent à l’accueil, au pied de page, aux blocs de contact et au référencement. Les autres salles de l’accueil se règlent directement dans la page d’accueil.', 'lemur'))),

            Field::make('complex', ThemeOptions::FIELD_PLACES, __('Lieux', 'lemur'))
                ->set_header_template('<%- name || "..." %>')
                ->set_help_text(__('Cochez « Lieu principal » pour afficher sa fiche sur le site. Si plusieurs lieux sont cochés, le premier de la liste est retenu.', 'lemur'))
                ->add_fields(self::placeFields()),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function mapFields(): array
    {
        return [
            Field::make('separator', 'places_gps', __('Coordonnées GPS pour le référencement', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_LATITUDE, __('Latitude', 'lemur'))
                ->set_attribute('placeholder', __('ex. 48.8566', 'lemur'))
                ->set_width(50)
                ->set_help_text(__('Latitude du lieu principal, en degrés décimaux. Renseignez aussi la longitude.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_LONGITUDE, __('Longitude', 'lemur'))
                ->set_attribute('placeholder', __('ex. 2.3522', 'lemur'))
                ->set_width(50)
                ->set_help_text(__('Longitude du lieu principal, en degrés décimaux. Le lien visible vers la carte se règle dans la fiche de la salle.', 'lemur')),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    private static function placeFields(): array
    {
        return [
            Field::make('text', Places::KEY_NAME, __('Nom', 'lemur'))
                ->set_attribute('placeholder', __('ex. Gymnase municipal', 'lemur'))
                ->set_width(70)
                ->set_help_text(__('Nom affiché au-dessus des créneaux.', 'lemur')),

            Field::make('checkbox', Places::KEY_IS_MAIN, __('Lieu principal', 'lemur'))
                ->set_option_value('yes')
                ->set_width(30)
                ->set_help_text(__('Ses créneaux et son adresse sont ceux affichés sur tout le site.', 'lemur')),

            Field::make('text', Places::KEY_ADDRESS, __('Adresse', 'lemur'))
                ->set_attribute('placeholder', __('ex. 12 rue des Exemples', 'lemur'))
                ->set_width(50)
                ->set_help_text(__('Numéro et rue, sans le code postal ni la ville.', 'lemur')),

            Field::make('text', Places::KEY_POSTAL_CODE, __('Code postal', 'lemur'))
                ->set_attribute('placeholder', __('ex. 75000', 'lemur'))
                ->set_width(20)
                ->set_help_text(__('Affiché après l\'adresse.', 'lemur')),

            Field::make('text', Places::KEY_CITY, __('Ville', 'lemur'))
                ->set_attribute('placeholder', __('ex. Paris', 'lemur'))
                ->set_width(30)
                ->set_help_text(__('Affichée après le code postal.', 'lemur')),

            Field::make('text', Places::KEY_MAP_URL, __('Lien vers la carte', 'lemur'))
                ->set_attribute('placeholder', __('ex. https://maps.google.com/?q=...', 'lemur'))
                ->set_help_text(__('Ouvert au clic sur l\'adresse. Vide : une recherche de l\'adresse sur la carte est proposée.', 'lemur')),

            Field::make('complex', Places::KEY_SLOTS, __('Horaires habituels', 'lemur'))
                ->set_header_template('<%- day %> <%- start %>-<%- end %>')
                ->set_help_text(__('Un créneau par plage horaire : deux plages le même jour font deux créneaux.', 'lemur'))
                ->add_fields(self::slotFields()),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    private static function slotFields(): array
    {
        return [
            Field::make('select', Schedule::KEY_DAY, __('Jour', 'lemur'))
                ->set_options(Schedule::dayLabels())
                ->set_width(25),

            Field::make('text', Schedule::KEY_START, __('Début', 'lemur'))
                ->set_attribute('type', 'time')
                ->set_width(20)
                ->set_help_text(__('ex. 18:00', 'lemur')),

            Field::make('text', Schedule::KEY_END, __('Fin', 'lemur'))
                ->set_attribute('type', 'time')
                ->set_width(20)
                ->set_help_text(__('ex. 22:30', 'lemur')),

            Field::make('text', Schedule::KEY_NOTE, __('Précision', 'lemur'))
                ->set_attribute('placeholder', __('ex. Tous niveaux', 'lemur'))
                ->set_width(35)
                ->set_help_text(__('Facultative, affichée à côté du créneau.', 'lemur')),
        ];
    }
}
