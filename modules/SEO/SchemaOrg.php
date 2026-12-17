<?php

/**
 * Schema.org JSON-LD graph of the current page
 *
 * @package Lemur\SEO
 */

declare(strict_types=1);

namespace Lemur\SEO;

class SchemaOrg
{
    private array $schemas = [];

    public static function init(): void
    {
        $instance = new self();
        add_action('wp', [$instance, 'buildSchemas'], 10);
        add_action('wp_head', [$instance, 'outputSchemas'], 1);

        if (current_user_can('manage_options')) {
            add_action('admin_bar_menu', [$instance, 'addDebugLink'], 100);
        }
    }

    public function buildSchemas(): void
    {
        $schemas = [ClubSchema::sportsClub(), $this->webSite()];

        if (is_singular('evenements')) {
            $schemas[] = ContentSchema::event();
        }

        if (is_page('club') || is_page('le-club')) {
            $schemas[] = ClubSchema::organization();
        }

        if (is_page('faq')) {
            $schemas[] = ContentSchema::faqPage();
        }

        if (is_page('contact')) {
            $schemas[] = $this->contactPage();
        }

        if (is_singular('post')) {
            $schemas[] = ContentSchema::article();
        }

        if (!is_front_page() && !is_404() && !is_search()) {
            $schemas[] = ContentSchema::breadcrumbList();
        }

        // A builder returns null when its content is missing.
        $this->schemas = array_values(array_filter($schemas));
    }

    private function webSite(): array
    {
        $schema = [
            '@type' => 'WebSite',
            '@id' => home_url('/#website'),
            'url' => home_url('/'),
            'name' => get_bloginfo('name'),
            'description' => get_bloginfo('description'),
            'publisher' => [
                '@id' => home_url('/#sportsclub'),
            ],
            'inLanguage' => 'fr-FR',
        ];

        return $schema;
    }

    private function contactPage(): array
    {
        $schema = [
            '@type' => 'ContactPage',
            '@id' => get_permalink() . '#contactpage',
            'name' => get_the_title(),
            'url' => get_permalink(),
            'mainEntity' => [
                '@id' => home_url('/#sportsclub'),
            ],
        ];

        return $schema;
    }

    public function outputSchemas(): void
    {
        if (empty($this->schemas)) {
            return;
        }

        $graph = [
            '@context' => 'https://schema.org',
            '@graph' => $this->schemas,
        ];

        $json = wp_json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);

        if ($json === false) {
            return;
        }

        echo '<script type="application/ld+json">' . "\n";
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON_HEX_TAG protects the script boundary.
        echo $json . "\n";
        echo '</script>' . "\n";
    }

    /**
     * Admin bar link opening the current page in the Schema.org validator.
     */
    public function addDebugLink(\WP_Admin_Bar $admin_bar): void
    {
        if (is_admin()) {
            return;
        }

        $current_url = is_singular() ? get_permalink() : home_url($_SERVER['REQUEST_URI'] ?? '/');

        $admin_bar->add_node([
            'id' => 'lemur-schema-test',
            'title' => 'Test Schema.org',
            'href' => 'https://validator.schema.org/#url=' . urlencode($current_url),
            'meta' => [
                'target' => '_blank',
                'title' => 'Tester les données structurées sur Schema.org',
            ],
        ]);
    }
}
