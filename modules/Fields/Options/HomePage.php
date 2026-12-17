<?php

/**
 * Club options: homepage sub-page
 *
 * @package Lemur\Fields\Options
 */

declare(strict_types=1);

namespace Lemur\Fields\Options;

use Carbon_Fields\Field;
use Lemur\Fields\Options\Home\ActivitiesTab;
use Lemur\Fields\Options\Home\BannerTab;
use Lemur\Fields\Options\Home\CallToActionTab;
use Lemur\Fields\Options\Home\ClimbingTab;
use Lemur\Fields\Options\Home\IntroTab;
use Lemur\Fields\Options\Home\NewsTab;
use Lemur\Fields\Options\Home\ValuesTab;
use Lemur\Fields\Options\Home\WorkshopTab;

/**
 * Texts and lists of the homepage, grouped in page order.
 */
class HomePage
{
    public const TITLE_WIDTH = 40;
    public const INTRO_WIDTH = 60;

    public static function staticPageId(): int
    {
        return get_option('show_on_front') === 'page' ? (int) get_option('page_on_front') : 0;
    }

    /**
     * Fields by tab label, in the order of the sections on the page
     *
     * @return array<string, array<int, \Carbon_Fields\Field\Field>>
     */
    public static function tabs(): array
    {
        return [
            __('Bannière et présentation', 'lemur') => [
                ...BannerTab::fields(),
                Field::make('separator', 'sep_home_presentation', __('Présentation du club', 'lemur')),
                ...IntroTab::fields(),
            ],
            __('Salle et galerie', 'lemur') => ClimbingTab::fields(),
            __('Actualités', 'lemur') => NewsTab::fields(),
            __('Valeurs et activités', 'lemur') => [
                Field::make('separator', 'sep_home_values', __('Nos valeurs', 'lemur')),
                ...ValuesTab::fields(),
                Field::make('separator', 'sep_home_activities', __('Nos activités', 'lemur')),
                ...ActivitiesTab::fields(),
            ],
            __('Ressemelage', 'lemur') => WorkshopTab::fields(),
            __('Nous rejoindre', 'lemur') => CallToActionTab::fields(),
        ];
    }
}
