<?php

declare(strict_types=1);

namespace Lemur\Core;

/**
 * Loads page, CPT single and CPT archive templates from the templates/ folder
 *
 * @package Lemur
 */
class TemplateLoader
{
    private const TEMPLATES_DIR = 'templates';
    private const PAGES_DIR = self::TEMPLATES_DIR . '/pages/';
    public const TEMPLATE_META_KEY = '_wp_page_template';
    private const EDIT_SCREEN = 'post.php';

    /**
     * CPT templates mapping: type => [slug => filename]
     */
    private const CPT_TEMPLATES = [
        'single' => [
            'evenements' => 'singles/single-evenements.php',
            'collectifs' => 'singles/single-collectifs.php',
        ],
        'archive' => [
            'evenements' => 'archives/archive-evenements.php',
            'collectifs' => 'archives/archive-collectifs.php',
        ],
    ];

    /**
     * Page templates mapping: filename => label
     */
    private const PAGE_TEMPLATES = [
        'templates/pages/page-actu.php' => 'Actualités',
        'templates/pages/page-adhesion.php' => 'Adhésion',
        'templates/pages/page-agenda.php' => 'Agenda',
        'templates/pages/page-annuaire.php' => 'Annuaire',
        'templates/pages/page-calendrier-membres.php' => 'Calendrier Membres',
        'templates/pages/page-club.php' => 'Le Club',
        'templates/pages/page-documents.php' => 'Documents',
        'templates/pages/page-espace-membre.php' => 'Espace Membre',
        'templates/pages/page-faq.php' => 'FAQ',
        'templates/pages/page-grimper.php' => 'Grimper',
        'templates/pages/page-lasso.php' => 'L’asso',
        'templates/pages/page-les-collectifs.php' => 'Les Collectifs',
        'templates/pages/page-topo.php' => 'Topo du Mur',
        'templates/pages/page-todo-list.php' => 'Tâches',
    ];

    public static function init(): void
    {
        add_filter('single_template', [self::class, 'loadSingleTemplate'], 10);
        add_filter('archive_template', [self::class, 'loadArchiveTemplate'], 10);

        add_filter('theme_page_templates', [self::class, 'registerPageTemplates'], 10, 3);
        add_filter('page_template', [self::class, 'loadPageTemplate'], 10);
        add_action('template_redirect', [self::class, 'redirectLegacyAssociationPage'], 9);
    }

    public static function redirectLegacyAssociationPage(): void
    {
        global $wp;

        if (($wp->request ?? '') !== 'lasso') {
            return;
        }

        $page = get_page_by_path('l-asso');
        if (!$page || $page->post_status !== 'publish') {
            return;
        }

        if (wp_safe_redirect(get_permalink($page), 301)) {
            exit;
        }
    }

    /**
     * A page saved before the templates moved to their folder stores the bare file name.
     * Offered under that name, its template stays selected in the editor and survives the
     * next save; otherwise WordPress would reset the page to the default template.
     *
     * @param array<string, string> $templates
     * @param \WP_Theme|null        $theme     Unused, position imposed by the filter
     * @param \WP_Post|null         $post      Page being saved; the editor's template list passes none
     * @return array<string, string>
     */
    public static function registerPageTemplates(array $templates, $theme = null, $post = null): array
    {
        $registered = self::PAGE_TEMPLATES;
        $page = $post instanceof \WP_Post ? $post : self::editedPage();
        $stored = $page instanceof \WP_Post ? (string) get_post_meta($page->ID, self::TEMPLATE_META_KEY, true) : '';
        $path = self::PAGES_DIR . $stored;

        if ($stored !== '' && isset($registered[$path])) {
            $registered[$stored] = $registered[$path];
            unset($registered[$path]);
        }

        return array_merge($templates, $registered);
    }

    /**
     * Page open in the editor, whose template list WordPress builds without naming the page
     *
     * Limited to the edit screen: the quick edit form of the pages list is shared by every row.
     */
    private static function editedPage(): ?\WP_Post
    {
        return ($GLOBALS['pagenow'] ?? '') === self::EDIT_SCREEN ? get_post() : null;
    }

    /**
     * The two forms under which a page template may be stored: bare file name and theme path
     *
     * @param string $file Template file name, e.g. `page-faq.php`
     * @return array{0: string, 1: string}
     */
    public static function storedForms(string $file): array
    {
        return [$file, self::PAGES_DIR . $file];
    }

    /**
     * Pages saved before the templates moved to templates/pages/ store the
     * bare file name (page-xxx.php); both forms resolve to the same file.
     */
    public static function loadPageTemplate(string $template): string
    {
        $page_template = get_page_template_slug();

        if (empty($page_template)) {
            return $template;
        }

        if (isset(self::PAGE_TEMPLATES[$page_template])) {
            $custom_template = get_theme_file_path($page_template);

            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }

        if (strpos($page_template, 'page-') === 0) {
            $new_path = self::PAGES_DIR . $page_template;
            $custom_template = get_theme_file_path($new_path);

            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }

        return $template;
    }

    public static function loadSingleTemplate(string $template): string
    {
        return self::resolveTemplate('single', $template);
    }

    public static function loadArchiveTemplate(string $template): string
    {
        return self::resolveTemplate('archive', $template);
    }

    private static function resolveTemplate(string $type, string $default): string
    {
        $post_type = get_query_var('post_type');

        if (is_array($post_type)) {
            $post_type = reset($post_type);
        }

        if (empty($post_type) || !isset(self::CPT_TEMPLATES[$type][$post_type])) {
            return $default;
        }

        $custom_template = get_theme_file_path(
            self::TEMPLATES_DIR . '/' . self::CPT_TEMPLATES[$type][$post_type]
        );

        if (file_exists($custom_template)) {
            return $custom_template;
        }

        return $default;
    }
}
