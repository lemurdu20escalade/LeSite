<?php

/**
 * Homepage options: resoling workshop tab
 *
 * @package Lemur\Fields\Options\Home
 */

declare(strict_types=1);

namespace Lemur\Fields\Options\Home;

use Carbon_Fields\Field;
use Lemur\Fields\Options\HomePage;
use Lemur\Fields\ThemeOptions;

/**
 * Presentation of the partner workshop and its drop-off points
 */
class WorkshopTab
{
    private const HALF_WIDTH = 50;

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function fields(): array
    {
        return [
            Field::make('text', ThemeOptions::FIELD_HOME_WORKSHOP_NAME, __('Nom de l\'atelier', 'lemur'))
                ->set_attribute('placeholder', __('ex. Atelier Semelle', 'lemur'))
                ->set_width(HomePage::INTRO_WIDTH)
                ->set_help_text(__('Décrit le visuel pour les lecteurs d\'écran ; affiché avec un pictogramme quand il n\'y a pas de visuel.', 'lemur')),

            Field::make('image', ThemeOptions::FIELD_HOME_CHOUPISSON_IMAGE, __('Visuel de l\'atelier', 'lemur'))
                ->set_help_text(__('Logo ou dessin de l\'atelier.', 'lemur'))
                ->set_width(HomePage::TITLE_WIDTH),

            Field::make('text', ThemeOptions::FIELD_HOME_WORKSHOP_TITLE, __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Faire ressemeler ses chaussons', 'lemur'))
                ->set_help_text(__('Titre de la section. Sans titre, texte ni point de dépôt, la section n\'est pas affichée.', 'lemur')),

            Field::make('textarea', ThemeOptions::FIELD_HOME_WORKSHOP_TEXT, __('Texte', 'lemur'))
                ->set_rows(3)
                ->set_attribute('placeholder', __('ex. Un atelier associatif répare les chaussons de toutes marques.', 'lemur'))
                ->set_help_text(__('Sous le titre. Vide : aucun texte n\'est affiché.', 'lemur')),

            Field::make('complex', ThemeOptions::FIELD_HOME_WORKSHOP_POINTS, __('Points de dépôt', 'lemur'))
                ->set_header_template('<%- label || "..." %>')
                ->set_help_text(__('Une ligne par lieu ou par mode de dépôt.', 'lemur'))
                ->add_fields([
                    Field::make('text', 'label', __('Lieu', 'lemur'))
                        ->set_attribute('placeholder', __('ex. Gymnase municipal', 'lemur'))
                        ->set_width(self::HALF_WIDTH)
                        ->set_help_text(__('Nom du lieu ou du mode de dépôt.', 'lemur')),
                    Field::make('text', 'detail', __('Précision', 'lemur'))
                        ->set_attribute('placeholder', __('ex. Sur rendez-vous', 'lemur'))
                        ->set_width(self::HALF_WIDTH)
                        ->set_help_text(__('Jours, conditions ou accès, en une phrase.', 'lemur')),
                ]),

            Field::make('text', ThemeOptions::FIELD_HOME_WORKSHOP_CONTACT_LEAD, __('Phrase de contact', 'lemur'))
                ->set_attribute('placeholder', __('ex. Une question ? Écrivez à l\'atelier :', 'lemur'))
                ->set_width(self::HALF_WIDTH)
                ->set_help_text(__('Suivie de l\'adresse e-mail. Vide : l\'adresse est affichée seule.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_HOME_CHOUPISSON_EMAIL, __('E-mail de contact de l\'atelier', 'lemur'))
                ->set_attribute('type', 'email')
                ->set_attribute('placeholder', __('ex. atelier@example.org', 'lemur'))
                ->set_width(self::HALF_WIDTH)
                ->set_help_text(__('Affiché masqué, à révéler au clic. Vide : pas de ligne de contact.', 'lemur')),
        ];
    }
}
