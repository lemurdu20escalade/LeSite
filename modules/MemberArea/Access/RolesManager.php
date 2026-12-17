<?php
/**
 * Member area roles, assigned from the Galette groups
 *
 * @package Lemur\MemberArea\Access
 */

declare(strict_types=1);

namespace Lemur\MemberArea\Access;

class RolesManager
{
    public const ROLE_BUREAU = 'lemur_bureau';
    public const ROLE_MEMBRE = 'lemur_membre';
    public const ROLE_BACKUP = 'lemur_backup_member';

    public const GALETTE_MAPPING = [
        'admin'    => self::ROLE_BUREAU,
        'staff'    => self::ROLE_BUREAU,
        'bureau'   => self::ROLE_BUREAU,
        'member'   => self::ROLE_MEMBRE,
        'cotisant' => self::ROLE_MEMBRE,
        'adherent' => self::ROLE_MEMBRE,
    ];

    public const META_COLLECTIFS = 'lemur_collectifs';

    public const META_LAST_SYNC = 'lemur_last_galette_sync';

    private static bool $rolesRegistered = false;

    public static function init(): void
    {
        add_action('after_switch_theme', [self::class, 'registerRoles'], 10);

        // Recreates the roles if they were removed from the database by hand.
        add_action('init', [self::class, 'ensureRolesExist'], 5);

        add_action('lemur_galette_user_sync', [self::class, 'syncGaletteRole'], 10, 2);
    }

    public static function registerRoles(): void
    {
        if (self::$rolesRegistered) {
            return;
        }

        add_role(self::ROLE_BUREAU, __('Bureau Lemur', 'lemur'), [
            'read'                           => true,
            Capabilities::CAP_READ_MEMBER_AREA => true,
            Capabilities::CAP_EDIT_TODOS       => true,
            Capabilities::CAP_EDIT_DOCUMENTS   => true,
            Capabilities::CAP_MANAGE_MEMBERS   => true,
            Capabilities::CAP_VIEW_AUDIT_LOG   => true,
            'upload_files'                   => true,
        ]);

        add_role(self::ROLE_MEMBRE, __('Membre Lemur', 'lemur'), [
            'read'                           => true,
            Capabilities::CAP_READ_MEMBER_AREA => true,
        ]);

        // Members signed in through the WordPress fallback while Galette is unavailable.
        add_role(self::ROLE_BACKUP, __('Membre backup', 'lemur'), [
            'read'                           => true,
            Capabilities::CAP_READ_MEMBER_AREA => true,
        ]);

        self::$rolesRegistered = true;
    }

    public static function ensureRolesExist(): void
    {
        $bureau = get_role(self::ROLE_BUREAU);

        if ($bureau === null) {
            self::registerRoles();
        }
    }

    /**
     * @param int      $user_id      WordPress user ID
     * @param array<string> $galette_groups Groups from Galette OAuth response
     */
    public static function syncGaletteRole(int $user_id, array $galette_groups): void
    {
        $user = get_user_by('id', $user_id);

        if (!$user instanceof \WP_User) {
            return;
        }

        $new_role = self::determineRoleFromGroups($galette_groups);

        if (!in_array($new_role, $user->roles, true)) {
            // A member holds a single Lemur role: the one Galette gives replaces the others.
            $user->remove_role(self::ROLE_BUREAU);
            $user->remove_role(self::ROLE_MEMBRE);
            $user->remove_role(self::ROLE_BACKUP);

            $user->add_role($new_role);
        }

        $collectifs = self::extractCollectifs($galette_groups);
        update_user_meta($user_id, self::META_COLLECTIFS, $collectifs);

        update_user_meta($user_id, self::META_LAST_SYNC, current_time('mysql'));
    }

    /**
     * @param array<string> $groups Galette groups
     * @return string WordPress role slug
     */
    public static function determineRoleFromGroups(array $groups): string
    {
        // Check for bureau/admin groups first (highest privilege)
        foreach ($groups as $group) {
            $normalized = strtolower(trim($group));

            if (isset(self::GALETTE_MAPPING[$normalized])) {
                $mapped_role = self::GALETTE_MAPPING[$normalized];

                if ($mapped_role === self::ROLE_BUREAU) {
                    return self::ROLE_BUREAU;
                }
            }
        }

        foreach ($groups as $group) {
            $normalized = strtolower(trim($group));

            if (isset(self::GALETTE_MAPPING[$normalized])) {
                return self::GALETTE_MAPPING[$normalized];
            }
        }

        if (!empty($groups)) {
            return self::ROLE_MEMBRE;
        }

        return self::ROLE_BACKUP;
    }

    /**
     * @param array<string> $groups All Galette groups
     * @return array<string> Collectif names only
     */
    public static function extractCollectifs(array $groups): array
    {
        $collectifs = [];

        foreach ($groups as $group) {
            // Collectifs are prefixed with 'collectif-' in Galette
            if (str_starts_with(strtolower($group), 'collectif-')) {
                $collectifs[] = sanitize_text_field($group);
            }

            // Also include 'encadrants' group as a collectif
            if (strtolower($group) === 'encadrants') {
                $collectifs[] = 'encadrants';
            }
        }

        return array_unique($collectifs);
    }

    /**
     * @param int|null $user_id User ID or null for current user
     * @return array<string>
     */
    public static function getUserCollectifs(?int $user_id = null): array
    {
        $user_id = $user_id ?? get_current_user_id();

        if ($user_id === 0) {
            return [];
        }

        $collectifs = get_user_meta($user_id, self::META_COLLECTIFS, true);

        return is_array($collectifs) ? $collectifs : [];
    }

    public static function userInCollectif(string $collectif, ?int $user_id = null): bool
    {
        $collectifs = self::getUserCollectifs($user_id);

        return in_array($collectif, $collectifs, true);
    }

    public static function isLemurUser(?int $user_id = null): bool
    {
        $user_id = $user_id ?? get_current_user_id();

        if ($user_id === 0) {
            return false;
        }

        $user = get_user_by('id', $user_id);

        if (!$user instanceof \WP_User) {
            return false;
        }

        $lemur_roles = [self::ROLE_BUREAU, self::ROLE_MEMBRE, self::ROLE_BACKUP];

        foreach ($user->roles as $role) {
            if (in_array($role, $lemur_roles, true)) {
                return true;
            }
        }

        return false;
    }

    public static function isBureau(?int $user_id = null): bool
    {
        $user_id = $user_id ?? get_current_user_id();

        if ($user_id === 0) {
            return false;
        }

        return user_can($user_id, Capabilities::CAP_MANAGE_MEMBERS);
    }
}
