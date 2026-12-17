<?php

/**
 * Page builder fields: pricing blocks: plans, membership formulas and fee breakdown
 *
 * @package Lemur\Fields\Blocks
 */

declare(strict_types=1);

namespace Lemur\Fields\Blocks;

use Carbon_Fields\Field;
use Lemur\Fields\ThemeOptions;

/**
 * Pricing blocks: plans, membership formulas and fee breakdown
 */
class PricingBlocks
{
    // Price lists a formula can show; they are typed in the club options.
    public const TIER_FIELDS = [
        ThemeOptions::FIELD_ADHESION_ADULTE_PALIERS,
        ThemeOptions::FIELD_ADHESION_FAMILLE_PALIERS,
        ThemeOptions::FIELD_ADHESION_DOUBLE_PALIERS,
    ];

    private const HALF_WIDTH = 50;
    private const QUARTER_WIDTH = 25;
    private const TITLE_WIDTH = 40;
    private const TEXT_WIDTH = 60;

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function pricing(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur')),

            Field::make('complex', 'plans', __('Formules', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- name || "Nouvelle formule" %>')
                ->add_fields([
                    Field::make('text', 'name', __('Nom de la formule', 'lemur'))
                        ->set_width(self::HALF_WIDTH),

                    Field::make('checkbox', 'highlighted', __('Mettre en avant', 'lemur'))
                        ->set_option_value('yes')
                        ->set_width(self::QUARTER_WIDTH),

                    self::badgeField()->set_width(self::QUARTER_WIDTH),

                    Field::make('text', 'price', __('Prix', 'lemur'))
                        ->set_width(self::HALF_WIDTH),

                    Field::make('text', 'period', __('Période', 'lemur'))
                        ->set_help_text(__('Ex: /an, /mois', 'lemur'))
                        ->set_width(self::HALF_WIDTH),

                    Field::make('textarea', 'features', __('Inclus (un par ligne)', 'lemur'))
                        ->set_rows(5),

                    Field::make('text', 'cta_text', __('Texte du bouton', 'lemur'))
                        ->set_width(self::HALF_WIDTH),

                    Field::make('text', 'cta_link', __('Lien du bouton', 'lemur'))
                        ->set_attribute('placeholder', 'https://')
                        ->set_width(self::HALF_WIDTH),
                ]),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function adhesionFormules(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Choisissez votre adhésion', 'lemur')),

            Field::make('textarea', 'intro', __('Introduction', 'lemur'))
                ->set_rows(2)
                ->set_help_text(__('Texte d\'introduction sous le titre', 'lemur')),

            Field::make('checkbox', 'show_prix_conscient_banner', __('Afficher le bandeau d\'explication des paliers', 'lemur'))
                ->set_option_value('yes')
                ->set_default_value(true),

            Field::make('text', 'banner_title', __('Titre du bandeau', 'lemur'))
                ->set_attribute('placeholder', __('ex. Choisissez votre palier', 'lemur'))
                ->set_width(self::TITLE_WIDTH)
                ->set_help_text(__('Sans titre ni texte, le bandeau n\'est pas affiché.', 'lemur')),

            Field::make('textarea', 'banner_text', __('Texte du bandeau', 'lemur'))
                ->set_rows(2)
                ->set_attribute('placeholder', __('ex. Les cotisations les plus élevées compensent les plus basses.', 'lemur'))
                ->set_width(self::TEXT_WIDTH)
                ->set_help_text(__('Explique le principe des paliers.', 'lemur')),

            self::formulasField(),

            Field::make('textarea', 'note', __('Note sous les formules', 'lemur'))
                ->set_rows(2)
                ->set_attribute('placeholder', __('ex. Vous choisirez votre palier lors de l\'inscription.', 'lemur'))
                ->set_help_text(__('Vide : aucune note n\'est affichée.', 'lemur')),
        ];
    }

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function transparence(): array
    {
        return [
            Field::make('text', 'title', __('Titre', 'lemur'))
                ->set_attribute('placeholder', __('ex. Où va votre cotisation ?', 'lemur')),

            Field::make('complex', 'items', __('Répartition', 'lemur'))
                ->set_collapsed(true)
                ->set_header_template('<%- label || "Nouveau poste" %> (<%- percentage %>%)')
                ->set_help_text(__('Un poste de dépense par ligne. Sans poste, le bloc n\'est pas affiché.', 'lemur'))
                ->add_fields([
                    Field::make('text', 'label', __('Libellé', 'lemur'))
                        ->set_attribute('placeholder', __('ex. Location des salles', 'lemur'))
                        ->set_width(40),

                    Field::make('text', 'percentage', __('Pourcentage', 'lemur'))
                        ->set_attribute('type', 'number')
                        ->set_attribute('min', '0')
                        ->set_attribute('max', '100')
                        ->set_width(20),

                    Field::make('select', 'color', __('Couleur', 'lemur'))
                        ->set_options([
                            'primary'   => __('Primaire', 'lemur'),
                            'secondary' => __('Secondaire', 'lemur'),
                            'success'   => __('Succès (vert)', 'lemur'),
                            'warning'   => __('Avertissement (orange)', 'lemur'),
                            'neutral'   => __('Neutre (gris)', 'lemur'),
                        ])
                        ->set_default_value('primary')
                        ->set_width(20),

                    Field::make('text', 'description', __('Description', 'lemur'))
                        ->set_width(20),
                ]),

            Field::make('textarea', 'note', __('Note sous la répartition', 'lemur'))
                ->set_rows(2)
                ->set_attribute('placeholder', __('ex. Les comptes détaillés sont présentés en assemblée générale.', 'lemur'))
                ->set_help_text(__('Vide : aucune note n\'est affichée.', 'lemur')),
        ];
    }

    /**
     * Label of the pill printed on a highlighted card
     */
    private static function badgeField(): \Carbon_Fields\Field\Field
    {
        return Field::make('text', 'badge', __('Pastille', 'lemur'))
            ->set_attribute('placeholder', __('ex. Populaire', 'lemur'))
            ->set_help_text(__('Sur la carte mise en avant. Vide : aucune pastille.', 'lemur'));
    }

    /**
     * Formulas of the membership block: the tiers themselves live in the club options
     */
    private static function formulasField(): \Carbon_Fields\Field\Field
    {
        return Field::make('complex', 'formulas', __('Formules', 'lemur'))
            ->set_collapsed(true)
            ->set_header_template('<%- name || "Nouvelle formule" %>')
            ->set_help_text(__('Une carte par formule. Sans formule, le bloc n\'est pas affiché. Les montants viennent de « Le club » > « Adhésion ».', 'lemur'))
            ->add_fields([
                Field::make('text', 'name', __('Nom de la formule', 'lemur'))
                    ->set_attribute('placeholder', __('ex. Adulte', 'lemur'))
                    ->set_width(self::HALF_WIDTH),

                Field::make('select', 'tiers', __('Paliers', 'lemur'))
                    ->set_options([
                        ThemeOptions::FIELD_ADHESION_ADULTE_PALIERS => __('Paliers de la formule Adulte', 'lemur'),
                        ThemeOptions::FIELD_ADHESION_FAMILLE_PALIERS => __('Paliers de la formule Famille', 'lemur'),
                        ThemeOptions::FIELD_ADHESION_DOUBLE_PALIERS => __('Paliers de la double licence', 'lemur'),
                    ])
                    ->set_width(self::HALF_WIDTH)
                    ->set_help_text(__('Liste de montants à afficher sur la carte.', 'lemur')),

                Field::make('text', 'description', __('Description', 'lemur'))
                    ->set_attribute('placeholder', __('ex. Adhésion individuelle', 'lemur'))
                    ->set_width(self::HALF_WIDTH),

                Field::make('checkbox', 'highlighted', __('Mettre en avant', 'lemur'))
                    ->set_option_value('yes')
                    ->set_width(self::QUARTER_WIDTH),

                self::badgeField()->set_width(self::QUARTER_WIDTH),

                Field::make('textarea', 'details', __('Inclus (un par ligne)', 'lemur'))
                    ->set_rows(3)
                    ->set_attribute('placeholder', __('ex. Accès à tous les créneaux', 'lemur')),
            ]);
    }
}
