<?php
/**
 * Serves the theme's sign-in screen at an address of the site's own and
 * answers "not found" on the addresses every WordPress shares, so that neither
 * the URL of the login nor a probe of /wp-login.php or /wp-admin/ tells what
 * runs the site.
 *
 * @package Lemur\Security
 */

declare(strict_types=1);

namespace Lemur\Security;

use Lemur\Auth\LoginScreen;

class LoginGateway
{
    /**
     * Path of the sign-in screen, filterable with lemur_login_slug
     */
    private const DEFAULT_SLUG = 'connexion';

    private const CORE_LOGIN_FILE = 'wp-login.php';

    /**
     * Admin entry points that signed-out visitors legitimately call: front-end
     * AJAX and form posts.
     */
    private const PUBLIC_ADMIN_FILES = ['admin-ajax.php', 'admin-post.php'];

    public static function init(): void
    {
        add_action('init', [self::class, 'hideCoreAddresses'], 1);
        add_action('wp_loaded', [self::class, 'serveLogin'], 1);

        add_filter('site_url', [self::class, 'rewriteLoginUrl'], 10, 1);
        add_filter('network_site_url', [self::class, 'rewriteLoginUrl'], 10, 1);
        add_filter('wp_redirect', [self::class, 'rewriteLoginUrl'], 10, 1);
    }

    public static function getSlug(): string
    {
        return trim((string) apply_filters('lemur_login_slug', self::DEFAULT_SLUG), '/');
    }

    /**
     * @param array<string, string> $arguments Query arguments
     */
    public static function url(array $arguments = []): string
    {
        return add_query_arg($arguments, home_url(self::getSlug() . '/'));
    }

    /**
     * Point every link WordPress builds to its login file at the gateway
     */
    public static function rewriteLoginUrl(string $url): string
    {
        return str_replace(self::CORE_LOGIN_FILE, self::getSlug() . '/', $url);
    }

    /**
     * Answer 404 on the stock login file and on the admin for signed-out visitors
     */
    public static function hideCoreAddresses(): void
    {
        $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));

        if ($script === self::CORE_LOGIN_FILE) {
            self::sendNotFound();
        }

        if (is_admin() && !is_user_logged_in() && !in_array($script, self::PUBLIC_ADMIN_FILES, true)) {
            self::sendNotFound();
        }
    }

    /**
     * Hand the request to the sign-in screen when the gateway address is requested
     */
    public static function serveLogin(): void
    {
        $path = trim((string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
        $home_path = trim((string) wp_parse_url(home_url(), PHP_URL_PATH), '/');
        $gateway = trim($home_path . '/' . self::getSlug(), '/');

        if ($path !== $gateway) {
            return;
        }

        LoginScreen::handle();
    }

    private static function sendNotFound(): never
    {
        global $wp_query;

        $wp_query->set_404();
        status_header(404);
        nocache_headers();

        $template = get_404_template();
        if ($template !== '') {
            include $template;
        }

        exit;
    }
}
