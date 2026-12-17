<?php

/**
 * Controls for sharing the link to the online schedule.
 *
 * @package Lemur\Fields\Options
 */

declare(strict_types=1);

namespace Lemur\Fields\Options;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Club\ScheduleMagicLink;
use Lemur\Fields\ThemeOptions;

final class ScheduleTab
{
    /** @return array<int, \Carbon_Fields\Field\Field> */
    public static function fields(): array
    {
        return [
            Field::make('html', 'schedule_access_help')
                ->set_html(CarbonStyle::note(__('Choisissez qui peut voir le lien vers le planning sur le site du Mur. Vous pouvez cocher plusieurs accès ou les laisser tous décochés. Les horaires restent visibles.', 'lemur'))),

            Field::make('text', ThemeOptions::FIELD_SCHEDULE_PUBLIC_URL, __('Adresse du site des créneaux', 'lemur'))
                ->set_attribute('type', 'url')
                ->set_default_value('https://creneaux.lemur-escalade.org/')
                ->set_help_text(__('Adresse utilisée par les trois modes d’accès. Laissez vide pour masquer les liens.', 'lemur')),

            Field::make('checkbox', ThemeOptions::FIELD_SCHEDULE_LINK_PUBLIC, __('Lien public', 'lemur'))
                ->set_help_text(__('Affiche le lien à tout le monde, y compris aux visiteurs sans compte.', 'lemur')),

            Field::make('checkbox', ThemeOptions::FIELD_SCHEDULE_LINK_MEMBER, __('Après connexion à l’espace membre', 'lemur'))
                ->set_default_value(true)
                ->set_help_text(__('Affiche le lien sur l’accueil et dans les accès rapides aux membres connectés.', 'lemur')),

            Field::make('checkbox', ThemeOptions::FIELD_SCHEDULE_LINK_MAGIC, __('Lien magique', 'lemur'))
                ->set_help_text(__('Donne accès au raccourci de l’accueil aux personnes qui ont reçu le lien par e-mail.', 'lemur')),

            Field::make('html', 'schedule_magic_manage')
                ->set_html(static fn (): string => sprintf(
                    '<a class="button" href="%s">%s</a> <a class="button" href="%s">%s</a>',
                    esc_url(ScheduleMagicLink::adminUrl()),
                    esc_html__('Gérer le lien magique', 'lemur'),
                    esc_url(add_query_arg('page', ThemeOptions::VENUES_PAGE_FILE, admin_url('admin.php'))),
                    esc_html__('Modifier les horaires habituels', 'lemur')
                )),

            Field::make('separator', 'sep_schedule_display', __('Affichage des prochains créneaux', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_HOME_GRIMPER_UPCOMING_TITLE, __('Titre des prochains créneaux', 'lemur'))
                ->set_default_value(__('Prochains créneaux', 'lemur'))
                ->set_help_text(__('Au-dessus des prochains créneaux sur l’accueil et la page Grimper.', 'lemur')),
        ];
    }
}
