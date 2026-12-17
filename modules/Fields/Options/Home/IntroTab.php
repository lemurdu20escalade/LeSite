<?php

/**
 * Homepage options: club presentation tab
 *
 * @package Lemur\Fields\Options\Home
 */

declare(strict_types=1);

namespace Lemur\Fields\Options\Home;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\ThemeOptions;

/**
 * Presentation of the club alongside the waiting list
 */
class IntroTab
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'home_presentation_note')
                ->set_html(CarbonStyle::note(__('L’encadré de la liste d’attente se règle dans « Le club » > « Adhésion ». Le lien vers les autres clubs se règle dans « Fédération ».', 'lemur'))),

            Field::make('textarea', ThemeOptions::FIELD_HOME_INTRO_TEXT, __('Présentation du club', 'lemur'))
                ->set_rows(5)
                ->set_attribute('placeholder', __('ex. Le club repose sur l\'engagement bénévole de ses adhérents.', 'lemur'))
                ->set_help_text(__('Sous la bannière, à côté de l\'encadré des inscriptions. Une ligne vide sépare deux paragraphes.', 'lemur')),
        ];
    }
}
