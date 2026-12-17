<?php

/**
 * Automatic pages options: sign-in screen tab
 *
 * @package Lemur\Fields\Options\Auto
 */

declare(strict_types=1);

namespace Lemur\Fields\Options\Auto;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\ThemeOptions;

/**
 * Help sentence of the sign-in form
 */
class LoginTab
{
    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('html', 'login_note')
                ->set_html(CarbonStyle::note(__('Écran de connexion des adhérents et des administrateurs. Les libellés du formulaire ne se modifient pas ici.', 'lemur'))),

            Field::make('textarea', ThemeOptions::FIELD_LOGIN_HINT, __('Phrase d\'aide', 'lemur'))
                ->set_rows(2)
                ->set_attribute('placeholder', __('ex. Mot de passe oublié ? Écrivez au club.', 'lemur'))
                ->set_help_text(__('Sous le bouton de connexion : dit quoi faire quand le mot de passe est perdu. Vide : aucune phrase n\'est affichée.', 'lemur')),
        ];
    }
}
