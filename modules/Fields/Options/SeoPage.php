<?php

/**
 * Club options: search engines sub-page
 *
 * @package Lemur\Fields\Options
 */

declare(strict_types=1);

namespace Lemur\Fields\Options;

use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\ThemeOptions;

/**
 * Site-wide defaults for search engines and social sharing
 */
class SeoPage
{
    private const DESCRIPTION_MAX_LENGTH = 150;

    /**
     * @return array<int, \Carbon_Fields\Field\Field>
     */
    public static function generalFields(): array
    {
        return [
            Field::make('html', 'seo_general_intro')
                ->set_html(CarbonStyle::note(__('Ces réglages servent de valeurs par défaut dans les résultats de recherche et les aperçus de partage, quand une page ne définit pas les siens.', 'lemur'))),

            Field::make('textarea', ThemeOptions::FIELD_SITE_DESCRIPTION, __('Description par défaut', 'lemur'))
                ->set_rows(3)
                ->set_attribute('maxLength', self::DESCRIPTION_MAX_LENGTH)
                ->set_attribute('placeholder', __('ex. Club d\'escalade associatif ouvert aux débutants.', 'lemur'))
                ->set_help_text(sprintf(
                    /* translators: %d: maximum number of characters */
                    __('Affichée sous le titre dans les résultats de recherche. %d caractères au plus.', 'lemur'),
                    self::DESCRIPTION_MAX_LENGTH
                )),

            Field::make('image', ThemeOptions::FIELD_SEO_DEFAULT_IMAGE, __('Image de partage par défaut', 'lemur'))
                ->set_type(['image'])
                ->set_help_text(__('Pour les pages sans image de partage ni image mise en avant. Formats acceptés : JPEG, PNG, GIF et WebP. Format conseillé : 1200 × 630 px.', 'lemur')),

            Field::make('text', ThemeOptions::FIELD_TWITTER_HANDLE, __('Compte X (Twitter)', 'lemur'))
                ->set_attribute('placeholder', __('ex. @monclub', 'lemur'))
                ->set_help_text(__('Cité dans les aperçus de partage, avec ou sans @.', 'lemur')),
        ];
    }
}
