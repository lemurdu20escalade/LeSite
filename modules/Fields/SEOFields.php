<?php

/**
 * SEO fields of posts and pages
 *
 * The site-wide SEO options live in `Options\SeoPage`.
 *
 * @package Lemur\Fields
 */

declare(strict_types=1);

namespace Lemur\Fields;

use Carbon_Fields\Container;
use Carbon_Fields\Field;

/**
 * Registers the SEO meta box of each content
 */
class SEOFields
{
    private const POST_TYPES = ['post', 'page', 'evenements', 'collectifs'];

    public static function init(): void
    {
        add_action('carbon_fields_register_fields', [self::class, 'registerFields'], 10);
    }

    public static function registerFields(): void
    {
        Container::make('post_meta', __('SEO', 'lemur'))
            ->where('post_type', 'IN', self::POST_TYPES)
            ->set_priority('low')
            ->add_tab(__('Référencement', 'lemur'), [
                Field::make('text', 'seo_title', __('Titre', 'lemur'))
                    ->set_attribute('maxLength', 60)
                    ->set_help_text(__('Vide : titre du contenu. L’accueil reprend le nom et le slogan du site. 60 caractères maximum.', 'lemur')),

                Field::make('textarea', 'seo_description', __('Description', 'lemur'))
                    ->set_attribute('maxLength', 160)
                    ->set_rows(3)
                    ->set_help_text(__('Vide : description générée à partir du contenu ou des réglages du site. Visez 150 caractères.', 'lemur')),
            ])
            ->add_tab(__('Partage', 'lemur'), [
                Field::make('image', 'seo_image', __('Image de partage', 'lemur'))
                    ->set_help_text(__('1200 × 630 px conseillé. Vide : image mise en avant, puis image de partage par défaut du site.', 'lemur')),
            ])
            ->add_tab(__('Avancé', 'lemur'), [
                Field::make('text', 'seo_canonical', __('URL canonique', 'lemur'))
                    ->set_help_text(__('À renseigner si une autre URL est la version de référence de ce contenu. Vide : son permalien.', 'lemur')),

                Field::make('select', 'seo_robots', __('Consignes aux moteurs de recherche', 'lemur'))
                    ->set_options([
                        '' => __('Par défaut (index, follow)', 'lemur'),
                        'noindex, follow' => __('Ne pas indexer (noindex, follow)', 'lemur'),
                        'index, nofollow' => __('Ne pas suivre les liens (index, nofollow)', 'lemur'),
                        'noindex, nofollow' => __('Ne pas indexer ni suivre', 'lemur'),
                    ])
                    ->set_help_text(__('Contrôle l\'indexation par les moteurs de recherche.', 'lemur')),
            ]);
    }
}
