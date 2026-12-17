<?php

/**
 * Club options: texts of the automatic pages sub-page
 *
 * @package Lemur\Fields\Options
 */

declare(strict_types=1);

namespace Lemur\Fields\Options;

use Lemur\Fields\Options\Auto\EventsArchiveTab;
use Lemur\Fields\Options\Auto\NotFoundTab;
use Lemur\Fields\Options\Auto\PostsArchiveTab;

/**
 * Texts of the screens WordPress builds itself, which have no page to edit
 */
class AutoPages
{
    /**
     * Fields by tab label, one tab per screen
     *
     * @return array<string, array<int, \Carbon_Fields\Field\Field>>
     */
    public static function tabs(): array
    {
        return [
            __('Archive des événements', 'lemur') => EventsArchiveTab::fields(),
            __('Archives d\'articles', 'lemur') => PostsArchiveTab::fields(),
            __('Page introuvable', 'lemur') => NotFoundTab::fields(),
        ];
    }
}
