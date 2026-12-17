<?php

/**
 * Page texts - Carbon Fields containers of the pages driven by a template
 *
 * Each of these pages prints fixed sections around content managed elsewhere
 * (questions, posts, collectives, membership button): their texts are typed
 * on the page itself, in a container shown for its template only.
 *
 * @package Lemur\Fields
 */

declare(strict_types=1);

namespace Lemur\Fields;

use Carbon_Fields\Container;
use Lemur\Core\TemplateLoader;
use Lemur\Fields\Pages\AgendaPage;
use Lemur\Fields\Pages\TopoPage;
use Lemur\Fields\Pages\CollectivesPage;
use Lemur\Fields\Pages\FaqPage;
use Lemur\Fields\Pages\MembershipPage;
use Lemur\Fields\Pages\NewsPage;

/**
 * Registers the per-template containers and reads their values
 */
class PageTexts
{
    private const PAGES = [FaqPage::class, NewsPage::class, CollectivesPage::class, MembershipPage::class, AgendaPage::class, TopoPage::class];

    public static function init(): void
    {
        add_action('carbon_fields_register_fields', [self::class, 'registerFields'], 10);
    }

    /**
     * Register one container per template
     */
    public static function registerFields(): void
    {
        foreach (self::PAGES as $page) {
            Container::make('post_meta', $page::label())
                ->where('post_type', '=', 'page')
                ->where('post_template', 'IN', TemplateLoader::storedForms($page::TEMPLATE))
                ->set_priority('high')
                ->add_fields($page::fields());
        }
    }

    /**
     * Trimmed value of a text field of a page
     */
    public static function text(int $pageId, string $field): string
    {
        return trim((string) carbon_get_post_meta($pageId, $field));
    }

    /**
     * Published page using a template, for the screens that borrow its texts
     *
     * @param string $template Template file name, as in the `TEMPLATE` constants
     */
    public static function pageId(string $template): ?int
    {
        $ids = get_posts([
            'post_type' => 'page',
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'orderby' => 'ID',
            'order' => 'ASC',
            'fields' => 'ids',
            'meta_query' => [[ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one indexed key, a handful of pages
                'key' => TemplateLoader::TEMPLATE_META_KEY,
                'value' => TemplateLoader::storedForms($template),
                'compare' => 'IN',
            ]],
        ]);

        return $ids === [] ? null : (int) $ids[0];
    }
}
