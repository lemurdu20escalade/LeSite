<?php

/**
 * WordPress settings for member navigation, sign-in and sessions.
 *
 * @package Lemur
 */

declare(strict_types=1);

namespace Lemur\MemberArea\Auth;

use Carbon_Fields\Container;
use Carbon_Fields\Field;
use Lemur\Admin\CarbonStyle;
use Lemur\Fields\Options\Auto\LoginTab;
use Lemur\Fields\Options\LinksTab;

final class MemberSettings
{
    public const PAGE = 'lemur-member-settings';

    private const LEGACY_PAGE = 'lemur-members-display';

    public static function init(): void
    {
        add_action('carbon_fields_register_fields', [self::class, 'registerFields']);
        add_action('admin_menu', [self::class, 'redirectLegacyPage'], 99);
    }

    public static function url(): string
    {
        return add_query_arg('page', self::PAGE, admin_url('options-general.php'));
    }

    public static function registerFields(): void
    {
        $datastore = new MemberOptionDatastore();

        Container::make('theme_options', __('Espace membre', 'lemur'))
            ->set_page_parent('options-general.php')
            ->set_page_file(self::PAGE)
            ->add_fields([
                Field::make('separator', 'sep_member_auth', __('Connexion et sessions', 'lemur')),

                Field::make('select', BackupAuth::OPTION_AUTH_MODE, __('Mode de connexion', 'lemur'))
                    ->set_options(BackupAuth::getAvailableModes())
                    ->set_default_value(BackupAuth::MODE_BACKUP)
                    ->set_datastore($datastore)
                    ->set_help_text(__('Choisissez comment les adhérents se connectent à l’espace membre.', 'lemur')),

                Field::make('text', SessionManager::OPTION_SESSION_DAYS, __('Durée maximale des sessions (jours)', 'lemur'))
                    ->set_attribute('type', 'number')
                    ->set_attribute('min', 1)
                    ->set_attribute('max', 30)
                    ->set_attribute('step', 1)
                    ->set_default_value(SessionManager::DEFAULT_SESSION_DAYS)
                    ->set_datastore($datastore)
                    ->set_help_text(__('De 1 à 30 jours. Cette durée s’applique aux nouvelles sessions des adhérents.', 'lemur')),

                Field::make('html', 'member_galette_status')
                    ->set_html(static fn (): string => CarbonStyle::note(sprintf(
                        /* translators: %s: Galette connection status. */
                        __('Statut de Galette lors de la dernière tentative de connexion : %s.', 'lemur'),
                        match (BackupAuth::getGaletteStatus()) {
                            BackupAuth::GALETTE_STATUS_ONLINE => __('en ligne', 'lemur'),
                            BackupAuth::GALETTE_STATUS_OFFLINE => __('hors ligne', 'lemur'),
                            default => __('inconnu', 'lemur'),
                        }
                    ))),

                ...LoginTab::fields(),
                ...LinksTab::memberFields(),
            ]);
    }

    public static function redirectLegacyPage(): void
    {
        global $pagenow;

        if ($pagenow !== 'admin.php'
            || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET'
            || ($_GET['page'] ?? null) !== self::LEGACY_PAGE
            || !current_user_can('manage_options')
        ) {
            return;
        }

        wp_safe_redirect(self::url());
        exit;
    }
}
