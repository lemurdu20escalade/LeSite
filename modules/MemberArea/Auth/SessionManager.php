<?php
/**
 * WordPress session policy for the member area.
 *
 * @package Lemur\MemberArea\Auth
 */

declare(strict_types=1);

namespace Lemur\MemberArea\Auth;

use Lemur\MemberArea\Access\RolesManager;

class SessionManager
{
    public const DEFAULT_SESSION_DAYS = 7;
    public const OPTION_SESSION_DAYS = 'lemur_session_days';

    private const LEGACY_SESSION_META = [
        '_lemur_session_token',
        '_lemur_session_expiry',
        '_lemur_session_ip',
        '_lemur_session_ua',
    ];

    public static function init(): void
    {
        add_filter('auth_cookie_expiration', [self::class, 'filterCookieExpiration'], 10, 3);
        add_action('init', [self::class, 'validateSession'], 5);

        add_action('wp_login', [self::class, 'onLogin'], 10, 2);
        add_action('wp_logout', [self::class, 'onLogout']);
        add_action('after_password_reset', [self::class, 'onPasswordReset']);
        add_action('admin_init', [self::class, 'registerSettings']);
    }

    public static function filterCookieExpiration(int $expiration, int $userId, bool $remember): int
    {
        if (!RolesManager::isLemurUser($userId)) {
            return $expiration;
        }

        $lifetime = self::getSessionLifetimeSeconds();

        return $remember ? $lifetime : min($expiration, $lifetime);
    }

    public static function validateSession(): void
    {
        $userId = get_current_user_id();
        $token = wp_get_session_token();

        if ($token === '' || !RolesManager::isLemurUser($userId)) {
            return;
        }

        $session = \WP_Session_Tokens::get_instance($userId)->get($token);
        if (!is_array($session)) {
            return;
        }

        // WordPress records separate context for every browser session. Its peer
        // address is the only IP signal used here, including behind a proxy.
        $storedIp = $session['ip'] ?? '';
        $currentIp = $_SERVER['REMOTE_ADDR'] ?? '';
        $storedAgent = $session['ua'] ?? '';
        $currentAgent = wp_unslash($_SERVER['HTTP_USER_AGENT'] ?? '');

        if ($storedIp === '' || $currentIp === '' || $storedIp === $currentIp
            || $storedAgent === '' || $currentAgent === '' || $storedAgent === $currentAgent
        ) {
            return;
        }

        wp_logout();

        // API handlers keep their regular unauthenticated response.
        add_action('template_redirect', static function (): void {
            nocache_headers();
            wp_safe_redirect(add_query_arg('security_check', '1', wp_login_url()));
            exit;
        }, 1);
    }

    public static function onLogin(string $login, \WP_User $user): void
    {
        if (RolesManager::isLemurUser($user->ID)) {
            self::clearLegacySessionMeta($user->ID);
        }
    }

    public static function onLogout(int $userId): void
    {
        if ($userId > 0) {
            self::clearLegacySessionMeta($userId);
        }
    }

    public static function onPasswordReset(\WP_User $user): void
    {
        if (RolesManager::isLemurUser($user->ID)) {
            \WP_Session_Tokens::get_instance($user->ID)->destroy_all();
            self::clearLegacySessionMeta($user->ID);
        }
    }

    private static function clearLegacySessionMeta(int $userId): void
    {
        foreach (self::LEGACY_SESSION_META as $key) {
            delete_user_meta($userId, $key);
        }
    }

    public static function getSessionLifetimeSeconds(): int
    {
        return self::getSessionLifetimeDays() * DAY_IN_SECONDS;
    }

    public static function getSessionLifetimeDays(): int
    {
        return self::sanitizeSessionDays(get_option(self::OPTION_SESSION_DAYS, self::DEFAULT_SESSION_DAYS));
    }

    public static function setSessionLifetimeDays(int $days): bool
    {
        return update_option(self::OPTION_SESSION_DAYS, self::sanitizeSessionDays($days));
    }

    public static function registerSettings(): void
    {
        register_setting(
            'lemur_member_settings',
            self::OPTION_SESSION_DAYS,
            [
                'type'              => 'integer',
                'sanitize_callback' => [self::class, 'sanitizeSessionDays'],
                'default'           => self::DEFAULT_SESSION_DAYS,
            ]
        );
    }

    public static function sanitizeSessionDays($value): int
    {
        return max(1, min(30, (int) $value));
    }
}
