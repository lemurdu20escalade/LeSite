<?php
/**
 * Backup Authentication
 *
 * Provides fallback authentication when Galette OAuth2 is unavailable.
 * Supports three modes: oauth2, backup, and both.
 *
 * @package Lemur\MemberArea\Auth
 */

declare(strict_types=1);

namespace Lemur\MemberArea\Auth;

use Lemur\MemberArea\Access\Capabilities;

class BackupAuth
{
    public const MODE_OAUTH2 = 'oauth2';
    public const MODE_BACKUP = 'backup';
    public const MODE_BOTH = 'both';

    public const OPTION_AUTH_MODE = 'lemur_auth_mode';
    public const OPTION_GALETTE_STATUS = 'lemur_galette_status';

    public const GALETTE_STATUS_ONLINE = 'online';
    public const GALETTE_STATUS_OFFLINE = 'offline';
    public const GALETTE_STATUS_UNKNOWN = 'unknown';

    public static function init(): void
    {
        add_filter('wp_authenticate_user', [self::class, 'filterNativeMemberAuthentication'], 30);
        add_action('update_option_' . self::OPTION_AUTH_MODE, static function ($previous, $mode): void {
            if ($previous !== self::MODE_OAUTH2 && $mode === self::MODE_OAUTH2) {
                self::revokeMemberSessions();
            }
        }, 10, 2);
        add_action('add_option_' . self::OPTION_AUTH_MODE, static function ($option, $mode): void {
            if ($mode === self::MODE_OAUTH2) {
                self::revokeMemberSessions();
            }
        }, 10, 2);

        add_action('admin_notices', [self::class, 'adminNotice'], 10);

        MemberSettings::init();

        add_action('admin_init', [self::class, 'registerSettings'], 10);
    }

    private static function revokeMemberSessions(): void
    {
        $page_size = 100;
        $offset = 0;
        do {
            $users = get_users([
                'capability' => Capabilities::CAP_READ_MEMBER_AREA,
                'orderby' => 'ID',
                'order' => 'ASC',
                'number' => $page_size,
                'offset' => $offset,
            ]);

            foreach ($users as $user) {
                if (!user_can($user, 'manage_options')) {
                    \WP_Session_Tokens::get_instance($user->ID)->destroy_all();
                }
            }
            $offset += $page_size;
        } while (count($users) === $page_size);
    }

    /**
     * @return string One of MODE_OAUTH2, MODE_BACKUP, or MODE_BOTH
     */
    public static function getAuthMode(): string
    {
        $mode = get_option(self::OPTION_AUTH_MODE, self::MODE_BACKUP);

        $valid_modes = [self::MODE_OAUTH2, self::MODE_BACKUP, self::MODE_BOTH];

        if (!in_array($mode, $valid_modes, true)) {
            return self::MODE_BACKUP;
        }

        return $mode;
    }

    public static function setAuthMode(string $mode): bool
    {
        $valid_modes = [self::MODE_OAUTH2, self::MODE_BACKUP, self::MODE_BOTH];

        if (!in_array($mode, $valid_modes, true)) {
            return false;
        }

        return update_option(self::OPTION_AUTH_MODE, $mode);
    }

    public static function isBackupModeActive(): bool
    {
        $mode = self::getAuthMode();

        return $mode === self::MODE_BACKUP || $mode === self::MODE_BOTH;
    }

    public static function filterNativeMemberAuthentication(\WP_User|\WP_Error $user): \WP_User|\WP_Error
    {
        if ($user instanceof \WP_Error || self::getAuthMode() !== self::MODE_OAUTH2
            || user_can($user, 'manage_options') || !user_can($user, Capabilities::CAP_READ_MEMBER_AREA)
        ) {
            return $user;
        }

        return new \WP_Error(
            'oauth2_required',
            __('La connexion à l’espace membre se fait avec Galette.', 'lemur')
        );
    }

    public static function adminNotice(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $mode = self::getAuthMode();

        if ($mode === self::MODE_BACKUP) {
            $message = sprintf(
                /* translators: %s: Settings URL */
                __('L’espace membre utilise la connexion WordPress de secours. <a href="%s">Configurer</a>', 'lemur'),
                esc_url(MemberSettings::url())
            );

            printf(
                '<div class="notice notice-warning"><p>%s</p></div>',
                wp_kses($message, ['a' => ['href' => []]])
            );
        }

        $galette_status = get_option(self::OPTION_GALETTE_STATUS, self::GALETTE_STATUS_UNKNOWN);

        if ($galette_status === self::GALETTE_STATUS_OFFLINE && $mode !== self::MODE_BACKUP) {
            printf(
                '<div class="notice notice-error"><p>%s</p></div>',
                esc_html__('Galette semble inaccessible. Envisagez la connexion WordPress de secours.', 'lemur')
            );
        }
    }

    public static function registerSettings(): void
    {
        register_setting(
            'lemur_member_settings',
            self::OPTION_AUTH_MODE,
            [
                'type'              => 'string',
                'sanitize_callback' => [self::class, 'sanitizeAuthMode'],
                'default'           => self::MODE_BACKUP,
            ]
        );
    }

    public static function sanitizeAuthMode($value): string
    {
        $valid_modes = [self::MODE_OAUTH2, self::MODE_BACKUP, self::MODE_BOTH];

        if (is_string($value) && in_array($value, $valid_modes, true)) {
            return $value;
        }

        return self::MODE_BACKUP;
    }

    public static function getGaletteStatus(): string
    {
        return get_option(self::OPTION_GALETTE_STATUS, self::GALETTE_STATUS_UNKNOWN);
    }

    public static function getAuthModeLabel(string $mode): string
    {
        $labels = [
            self::MODE_OAUTH2 => __('Galette', 'lemur'),
            self::MODE_BACKUP => __('WordPress (secours)', 'lemur'),
            self::MODE_BOTH   => __('Galette et WordPress', 'lemur'),
        ];

        return $labels[$mode] ?? $mode;
    }

    /**
     * @return array<string, string>
     */
    public static function getAvailableModes(): array
    {
        return [
            self::MODE_BACKUP => self::getAuthModeLabel(self::MODE_BACKUP),
            self::MODE_BOTH   => self::getAuthModeLabel(self::MODE_BOTH),
            self::MODE_OAUTH2 => self::getAuthModeLabel(self::MODE_OAUTH2),
        ];
    }
}
