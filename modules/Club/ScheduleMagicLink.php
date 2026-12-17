<?php
/**
 * A revocable email link that grants access to the planning shortcut.
 *
 * @package Lemur
 */

declare(strict_types=1);

namespace Lemur\Club;

use Lemur\Fields\ThemeOptions;

final class ScheduleMagicLink
{
    private const OPTION = 'lemur_schedule_magic_grant';
    private const COOKIE = 'lemur_schedule_access';
    private const REDEEM_ACTION = 'lemur_schedule_redeem';
    private const MANAGE_ACTION = 'lemur_schedule_manage';
    private const ADMIN_PAGE = 'lemur-schedule-link';

    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'registerAdminPage'], 20);
        add_action('admin_post_' . self::MANAGE_ACTION, [self::class, 'manage']);
        add_action('admin_post_nopriv_' . self::MANAGE_ACTION, [self::class, 'manage']);
        add_action('admin_post_' . self::REDEEM_ACTION, [self::class, 'redeem']);
        add_action('admin_post_nopriv_' . self::REDEEM_ACTION, [self::class, 'redeem']);
    }

    public static function adminUrl(): string
    {
        return add_query_arg('page', self::ADMIN_PAGE, admin_url('admin.php'));
    }

    public static function registerAdminPage(): void
    {
        add_submenu_page(
            ThemeOptions::SCHEDULE_PAGE_FILE,
            __('Lien magique des créneaux', 'lemur'),
            __('Lien magique des créneaux', 'lemur'),
            'manage_options',
            self::ADMIN_PAGE,
            [self::class, 'renderAdminPage']
        );
    }

    public static function renderAdminPage(): void
    {
        $grant = self::storedGrant();
        $enabled = ScheduleAccess::magicEnabled();
        $now = new \DateTimeImmutable('today', wp_timezone());
        $startDate = $grant !== null && $grant['starts'] !== null
            ? wp_date('Y-m-d', $grant['starts'])
            : $now->format('Y-m-d');
        $endDate = $grant !== null
            ? wp_date('Y-m-d', $grant['expires'] - 1)
            : $now->modify('+1 year -1 day')->format('Y-m-d');
        $notice = $_GET['schedule_link_notice'] ?? '';
        ?>
        <div class="wrap" id="lemur-schedule-magic-settings">
            <h1><?php esc_html_e('Lien magique des créneaux', 'lemur'); ?></h1>
            <p><?php esc_html_e('Copiez ce lien dans un e-mail aux adhérents. Toute personne qui le reçoit peut ouvrir le raccourci vers les créneaux pendant la période choisie.', 'lemur'); ?></p>
            <?php self::renderNotice(is_string($notice) ? sanitize_key($notice) : ''); ?>
            <?php if (!$enabled) : ?>
                <p>
                    <?php esc_html_e('Activez « Lien magique » et renseignez l’adresse du site dans les réglages Créneaux.', 'lemur'); ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=' . ThemeOptions::SCHEDULE_PAGE_FILE)); ?>">
                        <?php esc_html_e('Ouvrir les réglages Créneaux', 'lemur'); ?>
                    </a>
                </p>
            <?php elseif ($grant !== null) : ?>
                <?php self::renderStatus($grant); ?>
                <p>
                    <label for="lemur-schedule-magic-url"><?php esc_html_e('Lien à partager', 'lemur'); ?></label><br>
                    <input id="lemur-schedule-magic-url" class="large-text code" type="text" readonly
                        value="<?php echo esc_attr(add_query_arg([
                            'action' => self::REDEEM_ACTION,
                            'token' => self::signature($grant, 'email'),
                        ], admin_url('admin-post.php'))); ?>">
                </p>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="<?php echo esc_attr(self::MANAGE_ACTION); ?>">
                <?php wp_nonce_field(self::MANAGE_ACTION); ?>
                <?php if ($enabled) : ?>
                    <input type="hidden" name="grant_revision" value="<?php echo esc_attr(self::revision($grant)); ?>">
                    <h2><?php esc_html_e('Période de validité', 'lemur'); ?></h2>
                    <p class="description">
                        <?php
                        printf(
                            /* translators: %s: WordPress time zone */
                            esc_html__('Le lien fonctionne du premier jour au dernier jour inclus, dans le fuseau horaire du site (%s).', 'lemur'),
                            esc_html(wp_timezone_string())
                        );
                        ?>
                    </p>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="lemur-schedule-magic-start"><?php esc_html_e('Date de début', 'lemur'); ?></label></th>
                            <td><input id="lemur-schedule-magic-start" name="starts_on" type="date" value="<?php echo esc_attr($startDate); ?>" required></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="lemur-schedule-magic-end"><?php esc_html_e('Dernier jour de validité', 'lemur'); ?></label></th>
                            <td><input id="lemur-schedule-magic-end" name="ends_on" type="date" value="<?php echo esc_attr($endDate); ?>" required></td>
                        </tr>
                    </table>
                    <p class="submit">
                        <?php if ($grant !== null) : ?>
                            <button class="button button-primary" name="operation" value="save_period"><?php esc_html_e('Enregistrer la période', 'lemur'); ?></button>
                            <button class="button" name="operation" value="generate"><?php esc_html_e('Remplacer le lien', 'lemur'); ?></button>
                        <?php else : ?>
                            <button class="button button-primary" name="operation" value="generate"><?php esc_html_e('Créer le lien', 'lemur'); ?></button>
                        <?php endif; ?>
                    </p>
                    <?php if ($grant !== null) : ?>
                        <p class="description"><?php esc_html_e('Enregistrer la période conserve l’adresse du lien. Après une prolongation, les adhérents peuvent rouvrir le lien d’origine pour retrouver le raccourci.', 'lemur'); ?></p>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($grant !== null) : ?>
                    <?php if (!$enabled) : ?>
                        <input type="hidden" name="grant_revision" value="<?php echo esc_attr(self::revision($grant)); ?>">
                    <?php endif; ?>
                    <p><button class="button" name="operation" value="revoke" formnovalidate><?php esc_html_e('Révoquer le lien', 'lemur'); ?></button></p>
                    <p class="description"><?php esc_html_e('Remplacer ou révoquer le lien coupe aussi les accès déjà ouverts avec celui-ci.', 'lemur'); ?></p>
                <?php endif; ?>
            </form>
        </div>
        <?php
    }

    private static function renderNotice(string $notice): void
    {
        $message = match ($notice) {
            'generated' => __('Lien créé.', 'lemur'),
            'saved' => __('Période enregistrée.', 'lemur'),
            'revoked' => __('Lien révoqué.', 'lemur'),
            'invalid_dates' => __('Renseignez deux dates valides. Le dernier jour doit être aujourd’hui ou plus tard et suivre la date de début ou coïncider avec elle.', 'lemur'),
            'stale' => __('Le lien a changé depuis l’ouverture de cette page. Vérifiez le lien et sa période avant de réessayer.', 'lemur'),
            'disabled' => __('Activez le lien magique et renseignez l’adresse des créneaux avant d’enregistrer.', 'lemur'),
            default => '',
        };
        if ($message !== '') {
            $type = in_array($notice, ['generated', 'saved', 'revoked'], true) ? 'success' : 'error';
            printf('<div class="notice notice-%s"><p>%s</p></div>', esc_attr($type), esc_html($message));
        }
    }

    private static function renderStatus(array $grant): void
    {
        $now = time();
        $status = match (true) {
            $grant['starts'] !== null && $now < $grant['starts'] => __('À venir', 'lemur'),
            $now >= $grant['expires'] => __('Expiré', 'lemur'),
            default => __('Actif', 'lemur'),
        };
        $dateFormat = get_option('date_format');
        $period = $grant['starts'] !== null
            ? sprintf(
                /* translators: 1: first valid day, 2: last valid day */
                __('Du %1$s au %2$s inclus.', 'lemur'),
                wp_date($dateFormat, $grant['starts']),
                wp_date($dateFormat, $grant['expires'] - 1)
            )
            : sprintf(
                /* translators: %s: date and time the current link stops working */
                __('Fin de validité le %s.', 'lemur'),
                wp_date($dateFormat . ' ' . get_option('time_format'), $grant['expires'])
            );

        printf('<p><strong>%s</strong> · %s</p>', esc_html($status), esc_html($period));
    }

    public static function manage(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            wp_die(esc_html__('Cette action exige un formulaire.', 'lemur'), '', ['response' => 405]);
        }

        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Accès refusé.', 'lemur'), '', ['response' => 403]);
        }

        check_admin_referer(self::MANAGE_ACTION);
        $operation = $_POST['operation'] ?? null;
        $stored = get_option(self::OPTION);
        $grant = self::normalizeGrant($stored);
        $revision = $_POST['grant_revision'] ?? null;
        if (!is_string($revision) || !hash_equals(self::revision($grant), $revision)) {
            $notice = 'stale';
        } elseif ($operation === 'revoke') {
            $notice = self::writeGrant($stored, null) ? 'revoked' : 'stale';
        } elseif (!ScheduleAccess::magicEnabled()) {
            $notice = 'disabled';
        } else {
            $notice = self::savePeriod($operation, $grant, $stored);
        }

        wp_safe_redirect(add_query_arg('schedule_link_notice', $notice, self::adminUrl()), 303);
        exit;
    }

    private static function savePeriod(mixed $operation, ?array $grant, mixed $stored): string
    {
        $starts = self::parseDate($_POST['starts_on'] ?? null);
        $ends = self::parseDate($_POST['ends_on'] ?? null);
        $expires = $ends?->modify('+1 day')->getTimestamp();
        if ($starts === null || $expires === null || $starts->getTimestamp() >= $expires || $expires <= time()) {
            return 'invalid_dates';
        }

        if ($operation === 'generate') {
            $grant = [
                'seed' => bin2hex(random_bytes(32)),
                'signed_expiry' => $expires,
            ];
        } elseif ($operation !== 'save_period' || $grant === null) {
            return 'stale';
        }

        $grant['starts'] = $starts->getTimestamp();
        $grant['expires'] = $expires;
        if (!self::writeGrant($stored, $grant)) {
            return 'stale';
        }

        return $operation === 'generate' ? 'generated' : 'saved';
    }

    private static function writeGrant(mixed $expected, ?array $grant): bool
    {
        global $wpdb;

        $previous = maybe_serialize($expected);
        $next = maybe_serialize($grant);
        // The revision check catches stale forms. The comparison in the write guards
        // against a second request changing the grant between that check and the write.
        if ($grant === null) {
            $changed = $wpdb->query($wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name = %s AND BINARY option_value = %s",
                self::OPTION,
                $previous
            ));
        } elseif ($expected === false) {
            $changed = $wpdb->query($wpdb->prepare(
                "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
                self::OPTION,
                $next
            ));
        } elseif ($next === $previous) {
            return true;
        } else {
            $changed = $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s",
                $next,
                self::OPTION,
                $previous
            ));
        }

        if ($changed !== 1) {
            return false;
        }

        wp_cache_delete_multiple([self::OPTION, 'notoptions', 'alloptions'], 'options');

        return true;
    }

    private static function parseDate(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value) || preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value) !== 1) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, wp_timezone());

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }

    public static function redeem(): void
    {
        self::sendPrivateHeaders();
        $grant = ScheduleAccess::magicEnabled() ? self::activeGrant() : null;
        if ($grant === null || !self::matches($_GET['token'] ?? null, $grant, 'email')) {
            wp_die(esc_html__('Ce lien vers les créneaux est invalide ou a expiré.', 'lemur'), '', ['response' => 403]);
        }

        setcookie(self::COOKIE, self::signature($grant, 'browser'), [
            'expires' => $grant['expires'],
            'path' => COOKIEPATH ?: '/',
            'secure' => is_ssl() || wp_parse_url(home_url(), PHP_URL_SCHEME) === 'https',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        wp_safe_redirect(home_url('/#creneaux'), 303);
        exit;
    }

    public static function hasCookie(): bool
    {
        return isset($_COOKIE[self::COOKIE]);
    }

    public static function hasAccess(): bool
    {
        if (!self::hasCookie() || !ScheduleAccess::magicEnabled()) {
            return false;
        }

        $grant = self::activeGrant();

        return $grant !== null && self::matches($_COOKIE[self::COOKIE], $grant, 'browser');
    }

    public static function sendPrivateHeaders(): void
    {
        nocache_headers();
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');
    }

    /** @return array{seed: string, starts: int|null, expires: int, signed_expiry: int}|null */
    private static function activeGrant(): ?array
    {
        $grant = self::storedGrant();
        $now = time();

        return $grant !== null && ($grant['starts'] === null || $grant['starts'] <= $now) && $now < $grant['expires']
            ? $grant : null;
    }

    /** @return array{seed: string, starts: int|null, expires: int, signed_expiry: int}|null */
    private static function storedGrant(): ?array
    {
        return self::normalizeGrant(get_option(self::OPTION));
    }

    /** @return array{seed: string, starts: int|null, expires: int, signed_expiry: int}|null */
    private static function normalizeGrant(mixed $grant): ?array
    {
        if (!is_array($grant) || !is_string($grant['seed'] ?? null) || !is_int($grant['expires'] ?? null)) {
            return null;
        }

        // signed_expiry is part of the signature and keeps its first value when the
        // dates change, so links and cookies already sent still match.
        return [
            'seed' => $grant['seed'],
            'starts' => is_int($grant['starts'] ?? null) ? $grant['starts'] : null,
            'expires' => $grant['expires'],
            'signed_expiry' => (int) ($grant['signed_expiry'] ?? $grant['expires']),
        ];
    }

    private static function revision(?array $grant): string
    {
        return $grant === null ? '' : hash_hmac('sha256', serialize($grant), wp_salt('nonce'));
    }

    private static function signature(array $grant, string $purpose): string
    {
        return hash_hmac('sha256', $purpose . '|' . $grant['seed'] . '|' . $grant['signed_expiry'], wp_salt('auth'));
    }

    private static function matches(mixed $value, array $grant, string $purpose): bool
    {
        return is_string($value) && strlen($value) === 64 && hash_equals(self::signature($grant, $purpose), $value);
    }
}
