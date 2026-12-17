<?php
/**
 * Access Control for Member Area
 *
 * Handles page protection, access verification, and content restriction.
 *
 * @package Lemur\MemberArea\Access
 */

declare(strict_types=1);

namespace Lemur\MemberArea\Access;

class AccessControl
{
    public const PROTECTED_PAGES = [
        'espace-membre',
        'documents',
        'annuaire',
        'todo-list',
        'calendrier-membres',
    ];

    public const QUERY_VAR_DENIED_REASON = 'lemur_access_denied';

    public const OPTION_LOGIN_PAGE = 'lemur_member_login_page';

    public static function init(): void
    {
        add_action('template_redirect', [self::class, 'protectPages'], 10);
        add_action('pre_get_posts', static function (\WP_Query $query): void {
            if (!is_admin() && $query->is_main_query() && $query->is_search()) {
                $args = self::excludeProtectedPages($query->query_vars);
                foreach (['post__in', 'post__not_in'] as $key) {
                    if (isset($args[$key])) {
                        $query->set($key, $args[$key]);
                    }
                }
            }
        });

        add_action('send_headers', [self::class, 'addNoCacheHeaders'], 10);

        add_action('wp_head', [self::class, 'addNoIndexMeta'], 1);

        add_shortcode('membre_only', [self::class, 'shortcodeMemberOnly']);
        add_shortcode('bureau_only', [self::class, 'shortcodeBureauOnly']);
        add_shortcode('collectif_only', [self::class, 'shortcodeCollectifOnly']);
        add_shortcode('membre_content', [self::class, 'shortcodeMemberContent']);

        add_filter('login_message', [self::class, 'loginMessage'], 10);

        add_filter('query_vars', [self::class, 'registerQueryVars'], 10);
    }

    public static function addNoIndexMeta(): void
    {
        if (!self::isProtectedPage()) {
            return;
        }

        // Backs up the X-Robots-Tag header sent in addNoCacheHeaders().
        echo '<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">' . "\n";
    }

    public static function protectPages(): void
    {
        if (is_admin() || wp_doing_ajax()) {
            return;
        }

        if (!self::isProtectedPage()) {
            return;
        }

        if (!Capabilities::canAccessMemberArea()) {
            self::handleAccessDenied();
        }
    }

    public static function isProtectedPage(): bool
    {
        $page = get_queried_object();

        return is_page() && $page instanceof \WP_Post && self::isProtectedPageObject($page);
    }

    public static function isProtectedPageObject(\WP_Post $page): bool
    {
        return $page->post_type === 'page' && (
            in_array($page->post_name, self::PROTECTED_PAGES, true)
            || (bool) carbon_get_post_meta($page->ID, 'page_members_only')
        );
    }

    public static function excludeProtectedPages(array $args): array
    {
        if (Capabilities::canAccessMemberArea()) {
            return $args;
        }

        static $protected_ids = null;
        if ($protected_ids === null) {
            $pages = get_posts([
                'post_type' => 'page',
                'post_status' => 'any',
                'posts_per_page' => -1,
                'no_found_rows' => true,
                'update_post_term_cache' => false,
            ]);
            $protected = array_filter($pages, [self::class, 'isProtectedPageObject']);
            $protected_ids = array_column($protected, 'ID');
        }

        if (!empty($args['post__in'])) {
            // WP_Query gives an include list precedence over any exclusion.
            $args['post__in'] = array_values(array_diff($args['post__in'], $protected_ids)) ?: [0];
        } else {
            $args['post__not_in'] = array_unique(array_merge($args['post__not_in'] ?? [], $protected_ids));
        }

        return $args;
    }

    public static function handleAccessDenied(string $reason = 'not_logged_in'): void
    {
        if (!is_user_logged_in()) {
            self::redirectToLogin($reason);
            return;
        }

        self::show403($reason);
    }

    public static function redirectToLogin(string $reason = 'not_logged_in'): void
    {
        $login_url = self::getLoginUrl();

        $redirect_url = add_query_arg([
            'redirect_to' => urlencode(self::getCurrentUrl()),
            'reason'      => $reason,
        ], $login_url);

        wp_safe_redirect($redirect_url);
        exit;
    }

    public static function show403(string $reason = 'insufficient_permissions'): void
    {
        global $wp_query;

        status_header(403);
        $wp_query->set_404();

        set_query_var(self::QUERY_VAR_DENIED_REASON, $reason);

        $template = locate_template('403.php');

        if ($template) {
            include $template;
            exit;
        }

        wp_die(
            self::getAccessDeniedMessage($reason),
            __('Accès refusé', 'lemur'),
            ['response' => 403]
        );
    }

    public static function getLoginUrl(): string
    {
        $custom_page = get_option(self::OPTION_LOGIN_PAGE);

        if ($custom_page) {
            $page_url = get_permalink((int) $custom_page);

            if ($page_url) {
                return $page_url;
            }
        }

        return wp_login_url();
    }

    public static function getCurrentUrl(): string
    {
        $protocol = is_ssl() ? 'https://' : 'http://';
        $host = sanitize_text_field($_SERVER['HTTP_HOST'] ?? '');
        $uri = sanitize_text_field($_SERVER['REQUEST_URI'] ?? '/');

        return $protocol . $host . $uri;
    }

    public static function addNoCacheHeaders(): void
    {
        if (!self::isProtectedPage()) {
            return;
        }

        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Cache-Control: post-check=0, pre-check=0', false);
        header('Pragma: no-cache');
        header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

        header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet', true);
    }

    public static function shortcodeMemberOnly(array $atts, ?string $content = null): string
    {
        if (!Capabilities::canAccessMemberArea()) {
            return '';
        }

        return do_shortcode($content ?? '');
    }

    public static function shortcodeBureauOnly(array $atts, ?string $content = null): string
    {
        if (!Capabilities::isBureau()) {
            return '';
        }

        return do_shortcode($content ?? '');
    }

    public static function shortcodeCollectifOnly(array $atts, ?string $content = null): string
    {
        $atts = shortcode_atts([
            'name' => '',
        ], $atts);

        $collectif = sanitize_text_field($atts['name']);

        if (empty($collectif)) {
            return '';
        }

        if (!RolesManager::userInCollectif($collectif)) {
            return '';
        }

        return do_shortcode($content ?? '');
    }

    public static function shortcodeMemberContent(array $atts, ?string $content = null): string
    {
        $atts = shortcode_atts([
            'guest'   => __('Ce contenu est réservé aux membres.', 'lemur'),
            'role'    => '',
            'class'   => 'membre-restricted',
            'show_login' => 'true',
        ], $atts);

        $has_access = false;
        $role = sanitize_text_field($atts['role']);

        if ($role === 'bureau') {
            $has_access = Capabilities::isBureau();
        } elseif (!empty($role)) {
            $has_access = RolesManager::userInCollectif($role);
        } else {
            $has_access = Capabilities::canAccessMemberArea();
        }

        if ($has_access) {
            return do_shortcode($content ?? '');
        }

        $message = '<div class="' . esc_attr($atts['class']) . '">';
        $message .= '<p>' . esc_html($atts['guest']) . '</p>';

        if ($atts['show_login'] === 'true' && !is_user_logged_in()) {
            $login_url = self::getLoginUrl();
            $message .= '<p><a href="' . esc_url($login_url) . '" class="membre-login-link">';
            $message .= esc_html__('Se connecter', 'lemur');
            $message .= '</a></p>';
        }

        $message .= '</div>';

        return $message;
    }

    public static function getAccessDeniedMessage(string $reason = ''): string
    {
        $messages = [
            'not_logged_in'            => __('Vous devez être connecté pour accéder à cette page.', 'lemur'),
            'insufficient_permissions' => __('Vous n\'avez pas les permissions nécessaires pour accéder à cette page.', 'lemur'),
            'session_expired'          => __('Votre session a expiré. Veuillez vous reconnecter.', 'lemur'),
            'bureau_required'          => __('Cette page est réservée aux membres du bureau.', 'lemur'),
            'collectif_required'       => __('Cette page est réservée aux membres de ce collectif.', 'lemur'),
        ];

        return $messages[$reason] ?? $messages['insufficient_permissions'];
    }

    public static function loginMessage(string $message): string
    {
        if (!isset($_GET['session_expired'])) {
            return $message;
        }

        $expired_message = '<p class="message">';
        $expired_message .= esc_html__('Votre session a expiré. Veuillez vous reconnecter.', 'lemur');
        $expired_message .= '</p>';

        return $expired_message . $message;
    }

    /**
     * @param array<string> $vars Query vars
     * @return array<string>
     */
    public static function registerQueryVars(array $vars): array
    {
        $vars[] = self::QUERY_VAR_DENIED_REASON;

        return $vars;
    }

}
