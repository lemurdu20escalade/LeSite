<?php

/**
 * Allows admins to invalidate client-side cache for all users.
 * Provides admin bar quick action and tools page.
 *
 * @package Lemur\Admin
 */

declare(strict_types=1);

namespace Lemur\Admin;

class CacheControl
{
    public const OPTION_KEY = 'lemur_cache_version';

    public const MENU_SLUG = 'lemur-cache-control';

    private const NONCE_ACTION = 'lemur_clear_cache';

    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'addAdminMenu'], 10);
        add_action('admin_bar_menu', [self::class, 'addAdminBarMenu'], 100);
        add_action('admin_post_lemur_quick_clear_cache', [self::class, 'handleQuickClear'], 10);
        add_action('admin_notices', [self::class, 'showClearNotice'], 10);
        add_action('admin_head', [self::class, 'addAdminBarStyles'], 10);
        add_action('wp_head', [self::class, 'addAdminBarStyles'], 10);
    }

    public static function addAdminMenu(): void
    {
        add_submenu_page(
            'tools.php',
            __('Cache Client', 'lemur'),
            __('Cache Client', 'lemur'),
            'manage_options',
            self::MENU_SLUG,
            [self::class, 'renderAdminPage']
        );
    }

    public static function addAdminBarMenu(\WP_Admin_Bar $wp_admin_bar): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $wp_admin_bar->add_node([
            'id'    => 'lemur-cache',
            'title' => '<span class="ab-icon dashicons dashicons-update"></span>' .
                       esc_html__('Cache', 'lemur'),
            'href'  => admin_url('tools.php?page=' . self::MENU_SLUG),
            'meta'  => [
                'title' => __('Gestion du cache client', 'lemur'),
            ],
        ]);

        $clear_url = wp_nonce_url(
            admin_url('admin-post.php?action=lemur_quick_clear_cache'),
            self::NONCE_ACTION
        );

        $wp_admin_bar->add_node([
            'id'     => 'lemur-cache-clear',
            'parent' => 'lemur-cache',
            'title'  => __('Vider le cache', 'lemur'),
            'href'   => $clear_url,
            'meta'   => [
                'title' => __('Invalider le cache immédiatement', 'lemur'),
            ],
        ]);

        $wp_admin_bar->add_node([
            'id'     => 'lemur-cache-settings',
            'parent' => 'lemur-cache',
            'title'  => __('Réglages', 'lemur'),
            'href'   => admin_url('tools.php?page=' . self::MENU_SLUG),
        ]);
    }

    public static function handleQuickClear(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Vous n\'avez pas les permissions nécessaires.', 'lemur'),
                esc_html__('Accès refusé', 'lemur'),
                ['response' => 403]
            );
        }

        check_admin_referer(self::NONCE_ACTION);

        self::invalidateCache();

        $redirect_url = wp_get_referer();
        if (!$redirect_url) {
            $redirect_url = admin_url();
        }

        $redirect_url = add_query_arg('lemur_cache_cleared', '1', $redirect_url);

        wp_safe_redirect($redirect_url);
        exit;
    }

    public static function showClearNotice(): void
    {
        if (!isset($_GET['lemur_cache_cleared'])) {
            return;
        }

        printf(
            '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
            esc_html__('Cache client invalidé avec succès !', 'lemur')
        );
    }

    public static function addAdminBarStyles(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <style>
            #wp-admin-bar-lemur-cache .ab-icon {
                top: 2px;
            }
            #wp-admin-bar-lemur-cache .ab-icon::before {
                content: "\f463";
                font-family: dashicons;
                font-size: 16px;
            }
        </style>
        <?php
    }

    public static function renderAdminPage(): void
    {
        if (isset($_POST['lemur_clear_cache']) && check_admin_referer(self::NONCE_ACTION . '_form')) {
            self::invalidateCache();
            echo '<div class="notice notice-success"><p>' .
                 esc_html__('Cache invalidé ! Les utilisateurs chargeront les nouvelles données au prochain rechargement.', 'lemur') .
                 '</p></div>';
        }

        $current_version = self::getCacheVersion();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Cache Client', 'lemur'); ?></h1>

            <div class="card" style="max-width: 600px; padding: 20px;">
                <h2><?php esc_html_e('Invalider le cache', 'lemur'); ?></h2>
                <p><?php esc_html_e('Change la version du cache. Au prochain chargement, les utilisateurs récupéreront les données fraîches depuis le serveur.', 'lemur'); ?></p>

                <form method="post">
                    <?php wp_nonce_field(self::NONCE_ACTION . '_form'); ?>
                    <p>
                        <button type="submit" name="lemur_clear_cache" class="button button-primary">
                            <?php esc_html_e('Invalider le cache', 'lemur'); ?>
                        </button>
                    </p>
                </form>

                <hr style="margin: 20px 0;" />

                <h3><?php esc_html_e('État actuel', 'lemur'); ?></h3>
                <p>
                    <strong><?php esc_html_e('Version :', 'lemur'); ?></strong>
                    <code><?php echo esc_html($current_version > 0 ? (string) $current_version : __('aucune', 'lemur')); ?></code>
                </p>
                <?php if ($current_version > 0) : ?>
                    <p>
                        <strong><?php esc_html_e('Dernière invalidation :', 'lemur'); ?></strong>
                        <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $current_version)); ?>
                    </p>
                <?php endif; ?>

            </div>
        </div>
        <?php
    }

    /**
     * @return int Unix time of the last invalidation, 0 if there was none
     */
    public static function getCacheVersion(): int
    {
        return (int) get_option(self::OPTION_KEY, 0);
    }

    public static function invalidateCache(): int
    {
        $new_version = time();
        update_option(self::OPTION_KEY, $new_version);

        /**
         * Fires after cache is invalidated
         *
         * @param int $new_version New cache version timestamp
         */
        do_action('lemur_cache_invalidated', $new_version);

        return $new_version;
    }
}
