<?php
/**
 * Custom Capabilities for Member Area
 *
 * Defines and manages custom WordPress capabilities for the member area.
 *
 * @package Lemur\MemberArea\Access
 */

declare(strict_types=1);

namespace Lemur\MemberArea\Access;

class Capabilities
{
    public const CAP_READ_MEMBER_AREA = 'read_member_area';
    public const CAP_EDIT_TODOS = 'edit_lemur_todos';
    public const CAP_EDIT_DOCUMENTS = 'edit_lemur_documents';
    public const CAP_MANAGE_MEMBERS = 'manage_lemur_members';
    public const CAP_VIEW_AUDIT_LOG = 'view_lemur_audit_log';

    public static function init(): void
    {
        // On init rather than admin_init, so that front-end requests see the capabilities too.
        add_action('init', [self::class, 'grantToAdministrator'], 5);

        add_action('after_switch_theme', [self::class, 'grantToAdministrator'], 10);

        add_filter('map_meta_cap', [self::class, 'mapMetaCap'], 10, 4);
    }

    public static function grantToAdministrator(): void
    {
        $admin = get_role('administrator');

        if ($admin === null) {
            return;
        }

        $capabilities = [
            self::CAP_READ_MEMBER_AREA,
            self::CAP_EDIT_TODOS,
            self::CAP_EDIT_DOCUMENTS,
            self::CAP_MANAGE_MEMBERS,
            self::CAP_VIEW_AUDIT_LOG,
        ];

        $task_caps = [
            'edit_lemur_task',
            'read_lemur_task',
            'delete_lemur_task',
            'edit_lemur_tasks',
            'edit_others_lemur_tasks',
            'publish_lemur_tasks',
            'read_private_lemur_tasks',
            'delete_lemur_tasks',
            'delete_private_lemur_tasks',
            'delete_published_lemur_tasks',
            'delete_others_lemur_tasks',
            'edit_private_lemur_tasks',
            'edit_published_lemur_tasks',
        ];

        $document_caps = [
            'edit_lemur_document',
            'read_lemur_document',
            'delete_lemur_document',
            'edit_lemur_documents',
            'edit_others_lemur_documents',
            'publish_lemur_documents',
            'read_private_lemur_documents',
            'delete_lemur_documents',
            'delete_private_lemur_documents',
            'delete_published_lemur_documents',
            'delete_others_lemur_documents',
            'edit_private_lemur_documents',
            'edit_published_lemur_documents',
        ];

        $all_caps = array_merge($capabilities, $task_caps, $document_caps);

        foreach ($all_caps as $cap) {
            if (!$admin->has_cap($cap)) {
                $admin->add_cap($cap);
            }
        }
    }

    /**
     * @param array<string> $caps    Required capabilities
     * @param string        $cap     Capability being checked
     * @param int           $user_id User ID
     * @param mixed[]       $args    Additional arguments
     * @return array<string>
     */
    public static function mapMetaCap(array $caps, string $cap, int $user_id, array $args): array
    {
        if ($cap === 'edit_lemur_document' || $cap === 'delete_lemur_document') {
            $caps = [self::CAP_EDIT_DOCUMENTS];
        }

        if ($cap === 'edit_lemur_task' || $cap === 'delete_lemur_task') {
            $caps = [self::CAP_EDIT_TODOS];
        }

        return $caps;
    }

    public static function canAccessMemberArea(?int $user_id = null): bool
    {
        $user_id = $user_id ?? get_current_user_id();

        if ($user_id === 0) {
            return false;
        }

        if (user_can($user_id, 'manage_options')) {
            return true;
        }

        return user_can($user_id, self::CAP_READ_MEMBER_AREA);
    }

    public static function canEditTodos(?int $user_id = null): bool
    {
        $user_id = $user_id ?? get_current_user_id();

        if ($user_id === 0) {
            return false;
        }

        return user_can($user_id, self::CAP_EDIT_TODOS);
    }

    public static function canEditDocuments(?int $user_id = null): bool
    {
        $user_id = $user_id ?? get_current_user_id();

        if ($user_id === 0) {
            return false;
        }

        return user_can($user_id, self::CAP_EDIT_DOCUMENTS);
    }

    public static function canManageMembers(?int $user_id = null): bool
    {
        $user_id = $user_id ?? get_current_user_id();

        if ($user_id === 0) {
            return false;
        }

        return user_can($user_id, self::CAP_MANAGE_MEMBERS);
    }

    public static function isBureau(?int $user_id = null): bool
    {
        return self::canManageMembers($user_id);
    }

}
