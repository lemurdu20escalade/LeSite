<?php

/**
 * Turns off WordPress features the site does not use and closes user enumeration
 *
 * @package Lemur\Security
 */

declare(strict_types=1);

namespace Lemur\Security;

use Lemur\MemberArea\Access\AccessControl;
use Lemur\MemberArea\Access\Capabilities;

class Hardening
{
    public static function init(): void
    {
        self::disableFileEditor();
        self::disableComments();
        self::cleanupHead();
        self::disableXmlRpc();
        self::restrictRestApi();
        self::secureLogin();
        self::miscHardening();
    }

    private static function disableFileEditor(): void
    {
        if (!defined('DISALLOW_FILE_EDIT')) {
            define('DISALLOW_FILE_EDIT', true);
        }

        add_action('admin_menu', function (): void {
            remove_submenu_page('themes.php', 'theme-editor.php');
            remove_submenu_page('plugins.php', 'plugin-editor.php');
        }, 999);

        add_action('admin_init', function (): void {
            global $pagenow;
            $blocked_pages = ['theme-editor.php', 'plugin-editor.php'];

            if (in_array($pagenow, $blocked_pages, true)) {
                wp_die(
                    esc_html__('L\'éditeur de fichiers est désactivé pour des raisons de sécurité.', 'lemur'),
                    esc_html__('Accès refusé', 'lemur'),
                    ['response' => 403]
                );
            }
        }, 1);
    }

    private static function disableComments(): void
    {
        add_action('init', function (): void {
            remove_post_type_support('post', 'comments');
            remove_post_type_support('post', 'trackbacks');
            remove_post_type_support('page', 'comments');
            remove_post_type_support('page', 'trackbacks');

            foreach (get_post_types() as $post_type) {
                if (post_type_supports($post_type, 'comments')) {
                    remove_post_type_support($post_type, 'comments');
                    remove_post_type_support($post_type, 'trackbacks');
                }
            }
        }, 100);

        add_filter('comments_open', '__return_false', 20, 2);
        add_filter('pings_open', '__return_false', 20, 2);

        add_filter('comments_array', '__return_empty_array', 10, 2);
        add_filter('get_comments_number', '__return_zero');

        add_action('admin_menu', function (): void {
            remove_menu_page('edit-comments.php');
        }, 999);

        add_action('admin_bar_menu', function (\WP_Admin_Bar $wp_admin_bar): void {
            $wp_admin_bar->remove_node('comments');
        }, 999);

        add_action('admin_init', function (): void {
            remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');
        }, 10);

        add_filter('manage_posts_columns', function (array $columns): array {
            unset($columns['comments']);
            return $columns;
        }, 10);

        add_filter('manage_pages_columns', function (array $columns): array {
            unset($columns['comments']);
            return $columns;
        }, 10);

        add_action('admin_init', function (): void {
            global $pagenow;
            if ($pagenow === 'edit-comments.php') {
                wp_safe_redirect(admin_url());
                exit;
            }
        }, 1);

        remove_action('wp_head', 'feed_links_extra', 3);

        add_filter('rest_endpoints', function (array $endpoints): array {
            unset($endpoints['/wp/v2/comments']);
            unset($endpoints['/wp/v2/comments/(?P<id>[\d]+)']);
            return $endpoints;
        }, 10);

        add_action('admin_init', function (): void {
            remove_meta_box('dashboard_recent_drafts', 'dashboard', 'side');
        }, 10);
    }

    private static function cleanupHead(): void
    {
        remove_action('wp_head', 'wp_generator');
        add_filter('the_generator', '__return_empty_string');

        add_filter('style_loader_src', [self::class, 'removeVersionQuery'], 10, 2);
        add_filter('script_loader_src', [self::class, 'removeVersionQuery'], 10, 2);

        remove_action('wp_head', 'wlwmanifest_link');

        remove_action('wp_head', 'rsd_link');

        remove_action('wp_head', 'wp_shortlink_wp_head');
        remove_action('template_redirect', 'wp_shortlink_header', 11);

        remove_action('wp_head', 'adjacent_posts_rel_link_wp_head', 10);

        remove_action('wp_head', 'rest_output_link_wp_head', 10);
        remove_action('template_redirect', 'rest_output_link_header', 11);

        remove_action('wp_head', 'wp_oembed_add_discovery_links', 10);

        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('admin_print_scripts', 'print_emoji_detection_script');
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('admin_print_styles', 'print_emoji_styles');
        remove_filter('the_content_feed', 'wp_staticize_emoji');
        remove_filter('comment_text_rss', 'wp_staticize_emoji');
        remove_filter('wp_mail', 'wp_staticize_emoji_for_email');

        add_filter('emoji_svg_url', '__return_false');

        add_filter('wp_headers', function (array $headers): array {
            unset($headers['X-Pingback']);
            return $headers;
        }, 10);
    }

    /**
     * The ?ver= query string discloses core and plugin versions to visitors.
     */
    public static function removeVersionQuery(string $src, string $handle): string
    {
        // Logged-in users keep it so updated assets bypass their cache.
        if (is_admin() || is_user_logged_in()) {
            return $src;
        }

        if (strpos($src, 'lemur') !== false) {
            return $src;
        }

        if (strpos($src, 'ver=') !== false) {
            $src = remove_query_arg('ver', $src);
        }

        return $src;
    }

    private static function disableXmlRpc(): void
    {
        add_filter('xmlrpc_enabled', '__return_false');

        add_filter('xmlrpc_methods', function (array $methods): array {
            return [];
        }, 10);

        add_action('init', function (): void {
            if (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) {
                wp_die(
                    'XML-RPC est désactivé.',
                    'Forbidden',
                    ['response' => 403]
                );
            }
        }, 1);

        add_filter('xmlrpc_rsd_apis', '__return_empty_array');

        add_filter('pre_ping', function (array &$links): void {
            $links = [];
        }, 10);

        add_action('pre_ping', function (array &$links, array &$pung, int $post_id): void {
            $home = home_url();
            foreach ($links as $key => $link) {
                if (strpos($link, $home) === 0) {
                    unset($links[$key]);
                }
            }
        }, 10, 3);
    }

    private static function restrictRestApi(): void
    {
        add_filter('rest_pre_dispatch', static function ($result, \WP_REST_Server $server, \WP_REST_Request $request) {
            if ($result !== null) {
                return $result;
            }

            $route = rtrim($request->get_route(), '/');
            if (!Capabilities::canAccessMemberArea() && preg_match('~^/wp/v2/pages/(\d+)(?:/|$)~i', $route, $matches)) {
                $page = get_post((int) $matches[1]);
                if ($page instanceof \WP_Post && AccessControl::isProtectedPageObject($page)) {
                    return new \WP_Error('rest_post_invalid_id', __('Page introuvable.', 'lemur'), ['status' => 404]);
                }
            }

            if (is_user_logged_in() || (
                in_array($request->get_method(), ['GET', 'HEAD'], true)
                && preg_match('~^/(?:wp/v2/(?:posts|pages|categories|tags|media)(?:/\d+)?|oembed/1\.0/embed)$~i', $route)
            )) {
                return $result;
            }

            return new \WP_Error(
                'rest_forbidden',
                __('Authentification requise.', 'lemur'),
                ['status' => 401]
            );
        }, 10, 3);

        add_filter('rest_page_query', [AccessControl::class, 'excludeProtectedPages']);
        add_filter('rest_post_search_query', [AccessControl::class, 'excludeProtectedPages']);
        add_filter('is_post_embeddable', static function (bool $embeddable, \WP_Post $post): bool {
            return $embeddable && (Capabilities::canAccessMemberArea() || !AccessControl::isProtectedPageObject($post));
        }, 10, 2);

        // The users endpoint lists login slugs to anyone.
        add_filter('rest_endpoints', function (array $endpoints): array {
            if (!is_user_logged_in()) {
                unset($endpoints['/wp/v2/users']);
                unset($endpoints['/wp/v2/users/(?P<id>[\d]+)']);
            }
            return $endpoints;
        }, 10);
    }

    private static function secureLogin(): void
    {
        // Author archives and ?author=N both reveal login slugs.
        add_action('template_redirect', function (): void {
            if (is_author()) {
                wp_safe_redirect(home_url(), 301);
                exit;
            }
        }, 1);

        add_action('init', function (): void {
            if (isset($_GET['author']) && !is_admin()) {
                wp_safe_redirect(home_url(), 301);
                exit;
            }
        }, 1);

        add_filter('wp_sitemaps_add_provider', function ($provider, string $name) {
            if ($name === 'users') {
                return false;
            }
            return $provider;
        }, 10, 2);
    }

    private static function miscHardening(): void
    {
        add_filter('wp_is_application_passwords_available_for_user', function (bool $available, \WP_User $user): bool {
            if (!user_can($user, 'manage_options')) {
                return false;
            }
            return $available;
        }, 10, 2);

        // Holds even if wp-config.php defines DISALLOW_FILE_EDIT as false.
        add_filter('file_mod_allowed', function (bool $allowed, string $context): bool {
            if ($context === 'edit_plugins' || $context === 'edit_themes') {
                return false;
            }
            return $allowed;
        }, 10, 2);

        add_action('wp_dashboard_setup', function (): void {
            remove_meta_box('dashboard_primary', 'dashboard', 'side');
            remove_meta_box('dashboard_quick_press', 'dashboard', 'side');
        }, 999);

        add_filter('option_users_can_register', '__return_zero');

        add_action('user_profile_update_errors', function (\WP_Error $errors, bool $update, \stdClass $user): void {
            if (isset($_POST['pass1']) && !empty($_POST['pass1'])) {
                $password = sanitize_text_field($_POST['pass1']);
                if (strlen($password) < 12) {
                    $errors->add('weak_password', __('Le mot de passe doit contenir au moins 12 caractères.', 'lemur'));
                }
            }
        }, 10, 3);

        remove_filter('pre_user_description', 'wp_filter_kses');
        add_filter('pre_user_description', 'wp_strip_all_tags');

        remove_action('welcome_panel', 'wp_welcome_panel');

        add_filter('auto_update_core', '__return_false');
        add_filter('auto_update_plugin', '__return_false');
        add_filter('auto_update_theme', '__return_false');
    }

}
