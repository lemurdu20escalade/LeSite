<?php
/**
 * Post Fields - Custom fields for blog posts
 *
 * Adds gallery and additional metadata to standard WordPress posts.
 *
 * @package Lemur\Fields
 */

declare(strict_types=1);

namespace Lemur\Fields;

use Carbon_Fields\Container;
use Carbon_Fields\Field;

class PostFields
{
    public const FIELD_GALLERY = 'post_gallery';
    public const FIELD_LOCATION = 'post_location';
    public const FIELD_PARTICIPANTS = 'post_participants';

    public static function init(): void
    {
        add_action('carbon_fields_register_fields', [self::class, 'registerFields']);
    }

    public static function registerFields(): void
    {
        Container::make('post_meta', __('Sortie et galerie', 'lemur'))
            ->where('post_type', '=', 'post')
            ->set_priority('high')
            ->add_tab(__('Détails de la sortie', 'lemur'), [
                Field::make('text', self::FIELD_LOCATION, __('Lieu', 'lemur'))
                    ->set_attribute('placeholder', __('Ex. Fontainebleau', 'lemur'))
                    ->set_width(50),

                Field::make('text', self::FIELD_PARTICIPANTS, __('Participant·es', 'lemur'))
                    ->set_attribute('placeholder', __('Ex. 12 personnes', 'lemur'))
                    ->set_width(50),
            ])
            ->add_tab(__('Photos', 'lemur'), [
                Field::make('media_gallery', self::FIELD_GALLERY, __('Photos de la sortie', 'lemur'))
                    ->set_type(['image'])
                    ->set_help_text(__('Ces photos forment la galerie dans l’article. Choisissez l’image de couverture dans « Image mise en avant ».', 'lemur')),
            ]);
    }

    /**
     * @param int $post_id Post ID
     * @return array<int, int> Array of attachment IDs
     */
    public static function getGallery(int $post_id): array
    {
        $gallery = carbon_get_post_meta($post_id, self::FIELD_GALLERY);
        return is_array($gallery) ? $gallery : [];
    }

    /**
     * @param int $post_id Post ID
     * @return array<string, mixed>
     */
    public static function getPostMeta(int $post_id): array
    {
        return [
            'gallery'      => self::getGallery($post_id),
            'location'     => carbon_get_post_meta($post_id, self::FIELD_LOCATION),
            'participants' => carbon_get_post_meta($post_id, self::FIELD_PARTICIPANTS),
        ];
    }
}
