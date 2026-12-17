<?php

/**
 * Description, robots, canonical, Open Graph and Twitter Card tags
 *
 * @package Lemur\SEO
 */

declare(strict_types=1);

namespace Lemur\SEO;

use Lemur\Core\TemplateLoader;
use Lemur\Core\Theme;
use Lemur\CustomPostTypes\Events;
use Lemur\Fields\Pages\NewsPage;
use Lemur\Fields\ThemeOptions;

class MetaTags
{
    public static function init(): void
    {
        $instance = new self();
        add_action('wp_head', [$instance, 'outputMetaTags'], 1);
        add_filter('document_title_parts', [$instance, 'customizeTitle'], 10);
        add_filter('pre_get_document_title', [$instance, 'getDocumentTitle'], 10);

        // This module prints the canonical link: core would print a second one.
        remove_action('wp_head', 'rel_canonical');

        // Same for the robots meta, which core prints since WordPress 5.7.
        remove_filter('wp_robots', 'wp_robots_max_image_preview_large');
        add_filter('wp_robots', [$instance, 'disableWpRobots'], 999);
    }

    /**
     * outputBasicMeta() prints the robots meta, honouring the per-page
     * seo_robots field; an empty list stops core from printing its own.
     *
     * @param array<string, bool|string> $robots
     * @return array<string, bool|string>
     */
    public function disableWpRobots(array $robots): array
    {
        return [];
    }

    public function outputMetaTags(): void
    {
        $image = $this->getImage();
        $this->outputBasicMeta();
        $this->outputOpenGraph($image);
        $this->outputTwitterCards($image);
        $this->outputCanonical();
    }

    private function outputBasicMeta(): void
    {
        $description = $this->getDescription();
        $robots = $this->getRobots();

        if ($description) {
            printf(
                '<meta name="description" content="%s">' . "\n",
                esc_attr($description)
            );
        }

        printf(
            '<meta name="robots" content="%s">' . "\n",
            esc_attr($robots)
        );

        $author = $this->getArticleAuthor();
        if ($author !== '') {
            printf(
                '<meta name="author" content="%s">' . "\n",
                esc_attr($author)
            );
        }

        echo '<meta property="og:locale" content="fr_FR">' . "\n";
    }

    private function outputOpenGraph(array $image): void
    {
        $og = [
            'og:type' => $this->getOgType(),
            'og:title' => $this->getTitle(),
            'og:description' => $this->getDescription(),
            'og:url' => $this->getCanonicalUrl(),
            'og:site_name' => get_bloginfo('name'),
            'og:image' => $image['url'],
            'og:image:width' => (string) $image['width'],
            'og:image:height' => (string) $image['height'],
            'og:image:alt' => $image['alt'],
        ];

        if (is_singular(Events::POST_TYPE) && function_exists('carbon_get_post_meta')) {
            $start_date = carbon_get_post_meta(get_the_ID(), Events::FIELD_DATE_START);
            $location = carbon_get_post_meta(get_the_ID(), Events::FIELD_LOCATION);

            if ($start_date) {
                $og['event:start_time'] = $start_date;
            }
            if ($location) {
                $og['event:location'] = $location;
            }
        }

        if (is_singular('post')) {
            $og['article:published_time'] = get_the_date('c');
            $og['article:modified_time'] = get_the_modified_date('c');
            $og['article:author'] = $this->getArticleAuthor();

            $categories = get_the_category();
            if ($categories) {
                $og['article:section'] = $categories[0]->name;
            }

            $tags = get_the_tags();
            if ($tags) {
                foreach ($tags as $tag) {
                    printf(
                        '<meta property="article:tag" content="%s">' . "\n",
                        esc_attr($tag->name)
                    );
                }
            }
        }

        foreach ($og as $property => $content) {
            if ($content !== '' && $content !== null) {
                printf(
                    '<meta property="%s" content="%s">' . "\n",
                    esc_attr($property),
                    esc_attr($content)
                );
            }
        }
    }

    private function outputTwitterCards(array $image): void
    {
        $twitter = [
            'twitter:card' => 'summary_large_image',
            'twitter:title' => $this->getTitle(),
            'twitter:description' => $this->getDescription(),
            'twitter:image' => $image['url'],
            'twitter:image:alt' => $image['alt'],
        ];

        if (function_exists('carbon_get_theme_option')) {
            $twitter_handle = carbon_get_theme_option(ThemeOptions::FIELD_TWITTER_HANDLE);
            if ($twitter_handle) {
                $twitter['twitter:site'] = '@' . ltrim($twitter_handle, '@');
            }
        }

        foreach ($twitter as $name => $content) {
            if ($content !== '' && $content !== null) {
                printf(
                    '<meta name="%s" content="%s">' . "\n",
                    esc_attr($name),
                    esc_attr($content)
                );
            }
        }
    }

    private function outputCanonical(): void
    {
        $canonical = $this->getCanonicalUrl();

        if ($canonical) {
            printf(
                '<link rel="canonical" href="%s">' . "\n",
                esc_url($canonical)
            );
        }
    }

    private function getTitle(): string
    {
        if (is_singular() && function_exists('carbon_get_post_meta')) {
            $custom_title = carbon_get_post_meta(get_the_ID(), 'seo_title');
            if ($custom_title !== null && $custom_title !== '') {
                return sanitize_text_field($custom_title);
            }
        }

        if (is_front_page()) {
            return get_bloginfo('name') . ' - ' . get_bloginfo('description');
        }

        if (is_singular()) {
            return get_the_title();
        }

        if (is_post_type_archive('evenements')) {
            return 'Événements - ' . get_bloginfo('name');
        }

        if (is_archive()) {
            return get_the_archive_title() . ' - ' . get_bloginfo('name');
        }

        if (is_search()) {
            return 'Recherche : ' . get_search_query();
        }

        if (is_404()) {
            return 'Page introuvable';
        }

        return get_bloginfo('name');
    }

    private function getDescription(): string
    {
        // Google cuts descriptions by width, at about this many characters.
        $max_length = 150;

        if (is_singular() && function_exists('carbon_get_post_meta')) {
            $custom_desc = carbon_get_post_meta(get_the_ID(), 'seo_description');
            if ($custom_desc !== null && $custom_desc !== '') {
                return $this->truncate(sanitize_text_field($custom_desc), $max_length);
            }
        }

        if (is_front_page()) {
            return $this->truncate($this->getSiteDescription(), $max_length);
        }

        if (is_singular('collectifs') && function_exists('carbon_get_post_meta')) {
            $collective = wp_strip_all_tags((string) carbon_get_post_meta(get_the_ID(), 'collective_description'));
            if ($collective !== '') {
                return $this->truncate($collective, $max_length);
            }
        }

        if (is_singular()) {
            $excerpt = get_the_excerpt();
            if ($excerpt) {
                return $this->truncate($excerpt, $max_length);
            }

            $content = get_the_content();
            $stripped = wp_strip_all_tags($content);
            if ($stripped !== '') {
                return $this->truncate($stripped, $max_length);
            }
        }

        if (is_post_type_archive('evenements')) {
            return \__('Découvrez tous les événements et sorties du club.', 'lemur');
        }

        if (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term && !empty($term->description)) {
                return $this->truncate($term->description, $max_length);
            }
        }

        return $this->truncate($this->getSiteDescription(), $max_length);
    }

    /**
     * Set in the admin under Lemur > Identité > Description courte.
     */
    private function getSiteDescription(): string
    {
        if (function_exists('carbon_get_theme_option')) {
            $site_desc = carbon_get_theme_option(ThemeOptions::FIELD_SITE_DESCRIPTION);
            if ($site_desc !== null && $site_desc !== '') {
                return sanitize_text_field($site_desc);
            }
        }

        return get_bloginfo('description');
    }

    /**
     * @return array{url: string, width: int, height: int, alt: string}
     */
    private function getImage(): array
    {
        $candidates = [];
        if (is_singular()) {
            $postId = get_queried_object_id();
            if (function_exists('carbon_get_post_meta')) {
                $candidates[] = [(int) carbon_get_post_meta($postId, 'seo_image'), 'full'];
            }
            $candidates[] = [(int) get_post_thumbnail_id($postId), 'large'];
        }

        if (function_exists('carbon_get_theme_option')) {
            $candidates[] = [(int) carbon_get_theme_option(ThemeOptions::FIELD_SEO_DEFAULT_IMAGE), 'full'];
        }

        $rasterTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        foreach ($candidates as [$id, $size]) {
            $image = $id > 0 ? wp_get_attachment_image_src($id, $size) : false;
            if ($image && $image[1] > 0 && $image[2] > 0
                && in_array(wp_check_filetype(wp_parse_url($image[0], PHP_URL_PATH) ?: '')['type'], $rasterTypes, true)
            ) {
                return [
                    'url' => $image[0],
                    'width' => $image[1],
                    'height' => $image[2],
                    'alt' => trim((string) get_post_meta($id, '_wp_attachment_image_alt', true)),
                ];
            }
        }

        return [
            'url' => Theme::getUri('assets/og-accueil.jpg'),
            'width' => 1200,
            'height' => 630,
            'alt' => __('Page d’accueil du site du club d’escalade Le Mur', 'lemur'),
        ];
    }

    private function getCanonicalUrl(): string
    {
        if (is_404() || is_search()) {
            return '';
        }

        if (is_singular() && function_exists('carbon_get_post_meta')) {
            $custom_canonical = carbon_get_post_meta(get_the_ID(), 'seo_canonical');
            if ($custom_canonical) {
                return esc_url_raw($custom_canonical);
            }
        }

        if ($this->isPaginatedNews()) {
            global $wp_rewrite;
            $page = (int) get_query_var('paged');
            $permalink = (string) get_permalink(get_queried_object_id());
            if ($permalink === '') {
                return '';
            }
            if (!$wp_rewrite->using_permalinks()) {
                return add_query_arg('paged', $page, $permalink);
            }
            return user_trailingslashit(trailingslashit($permalink) . $wp_rewrite->pagination_base . '/' . $page, 'paged');
        }

        if (is_singular()) {
            return (string) get_permalink();
        }

        if (is_front_page()) {
            return home_url('/');
        }

        if (is_post_type_archive()) {
            $link = get_post_type_archive_link(get_post_type());
            return $link ? $link : '';
        }

        if (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term) {
                $link = get_term_link($term);
                return is_wp_error($link) ? '' : $link;
            }
        }

        if (is_author()) {
            return get_author_posts_url(get_queried_object_id());
        }

        global $wp;
        $current_url = home_url(add_query_arg([], $wp->request ?? ''));

        return trailingslashit($current_url);
    }

    private function getOgType(): string
    {
        if (is_front_page()) {
            return 'website';
        }

        if (is_singular('post')) {
            return 'article';
        }

        if (is_singular('evenements')) {
            return 'event';
        }

        return 'website';
    }

    private function getRobots(): string
    {
        if (!get_option('blog_public') || is_preview() || (is_singular() && get_post_status() !== 'publish')) {
            return 'noindex, nofollow';
        }

        $robots = ['index', 'follow'];

        // Paginated news pages stay indexable: each page lists different articles.
        if (is_search() || (is_paged() && !$this->isPaginatedNews())) {
            $robots = ['noindex', 'follow'];
        }

        if (is_404()) {
            $robots = ['noindex', 'follow'];
        }

        if (is_singular() && function_exists('carbon_get_post_meta')) {
            $custom_robots = carbon_get_post_meta(get_the_ID(), 'seo_robots');
            if ($custom_robots) {
                return sanitize_text_field($custom_robots);
            }
        }

        return implode(', ', $robots);
    }

    private function isPaginatedNews(): bool
    {
        return is_paged() && is_page_template(TemplateLoader::storedForms(NewsPage::TEMPLATE));
    }

    private function getArticleAuthor(): string
    {
        if (!is_singular('post')) {
            return '';
        }

        $authorId = (int) get_post_field('post_author', get_queried_object_id());
        return $authorId > 0 ? trim((string) get_the_author_meta('display_name', $authorId)) : '';
    }

    public function customizeTitle(array $title_parts): array
    {
        $title_parts['site'] = get_bloginfo('name');
        return $title_parts;
    }

    public function getDocumentTitle(): string
    {
        $title = $this->getTitle();
        $site_name = get_bloginfo('name');

        if (is_front_page()) {
            return $title;
        }

        return $title . ' | ' . $site_name;
    }

    /**
     * Cuts on a word boundary.
     */
    private function truncate(string $text, int $max_length): string
    {
        $text = wp_strip_all_tags($text);
        $text = (string) preg_replace('/\s+/', ' ', $text);
        $text = trim($text);

        if (mb_strlen($text) <= $max_length) {
            return $text;
        }

        $text = mb_substr($text, 0, $max_length - 3);
        $last_space = mb_strrpos($text, ' ');

        if ($last_space !== false) {
            $text = mb_substr($text, 0, $last_space);
        }

        return $text . '...';
    }
}
