<?php
/**
 * Member directory REST API, exposing first names only (GDPR data minimisation)
 *
 * @package Lemur\Rest
 */

declare(strict_types=1);

namespace Lemur\Rest;

use Lemur\MemberArea\Access\Capabilities;
use Lemur\MemberArea\Access\RolesManager;

class MembersEndpoint
{
    public const NAMESPACE = 'lemur/v1';

    public const META_HIDE_FROM_DIRECTORY = '_lemur_hide_from_directory';

    public static function init(): void
    {
        add_action('rest_api_init', [self::class, 'registerRoutes'], 10);
    }

    public static function registerRoutes(): void
    {
        register_rest_route(self::NAMESPACE, '/members', [
            'methods'             => 'GET',
            'callback'            => [self::class, 'getMembers'],
            'permission_callback' => [self::class, 'canViewMembers'],
            'args'                => [
                'search' => [
                    'type'              => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'letter' => [
                    'type'              => 'string',
                    'sanitize_callback' => function ($value) {
                        return strtoupper(substr(sanitize_text_field($value), 0, 1));
                    },
                ],
                'page' => [
                    'type'    => 'integer',
                    'default' => 1,
                ],
                'per_page' => [
                    'type'    => 'integer',
                    'default' => 50,
                    'maximum' => 100,
                ],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/members/count', [
            'methods'             => 'GET',
            'callback'            => [self::class, 'getMembersCount'],
            'permission_callback' => [self::class, 'canViewMembers'],
        ]);
    }

    public static function canViewMembers(): bool
    {
        return Capabilities::canAccessMemberArea();
    }

    public static function getMembers(\WP_REST_Request $request): \WP_REST_Response
    {
        $search = $request->get_param('search');
        $letter = $request->get_param('letter');
        $page = max(1, (int) $request->get_param('page'));
        $per_page = min(100, max(1, (int) $request->get_param('per_page')));

        $args = [
            'role__in' => [
                RolesManager::ROLE_BUREAU,
                RolesManager::ROLE_MEMBRE,
                RolesManager::ROLE_BACKUP,
            ],
            'orderby'  => 'meta_value',
            'meta_key' => 'first_name',
            'order'    => 'ASC',
            'number'   => $per_page,
            'paged'    => $page,
        ];

        $meta_query = [];
        if (!empty($search)) {
            $meta_query[] = [
                'key'     => 'first_name',
                'value'   => $search,
                'compare' => 'LIKE',
            ];
        }

        if (!empty($letter) && ctype_alpha($letter) && strlen($letter) === 1) {
            $meta_query[] = [
                'key'     => 'first_name',
                'value'   => '^' . $letter,
                'compare' => 'REGEXP',
            ];
        }

        if ($meta_query !== []) {
            $args['meta_query'] = $meta_query;
        }

        $user_query = new \WP_User_Query($args);
        $users = $user_query->get_results();

        $members = [];

        foreach ($users as $user) {
            $hide = get_user_meta($user->ID, self::META_HIDE_FROM_DIRECTORY, true);
            if ($hide) {
                continue;
            }

            $members[] = self::formatMemberForApi($user);
        }

        $grouped = self::groupByLetter($members);

        return new \WP_REST_Response([
            'members'     => $members,
            'grouped'     => $grouped,
            'total'       => $user_query->get_total(),
            'pages'       => ceil($user_query->get_total() / $per_page),
            'current_page' => $page,
        ], 200);
    }

    public static function getMembersCount(\WP_REST_Request $request): \WP_REST_Response
    {
        $args = [
            'role__in'    => [
                RolesManager::ROLE_BUREAU,
                RolesManager::ROLE_MEMBRE,
                RolesManager::ROLE_BACKUP,
            ],
            'count_total' => true,
            'fields'      => 'ID',
        ];

        $user_query = new \WP_User_Query($args);

        return new \WP_REST_Response([
            'total' => $user_query->get_total(),
        ], 200);
    }

    /**
     * @return array<string, mixed>
     */
    private static function formatMemberForApi(\WP_User $user): array
    {
        $first_name = get_user_meta($user->ID, 'first_name', true);

        if (empty($first_name)) {
            // The display name may include the surname: keep its first word only.
            $display_name = $user->display_name;
            $parts = explode(' ', $display_name);
            $first_name = $parts[0];
        }

        $role_label = '';
        if (in_array(RolesManager::ROLE_BUREAU, $user->roles, true)) {
            $role_label = __('Bureau', 'lemur');
        }

        $collectifs = RolesManager::getUserCollectifs($user->ID);

        $obfuscated_id = self::obfuscateUserId($user->ID);

        $avatar_url = self::getPrivacySafeAvatar($first_name);

        return [
            'id'         => $obfuscated_id,
            'first_name' => sanitize_text_field($first_name),
            'initial'    => strtoupper(mb_substr($first_name, 0, 1)),
            'role'       => $role_label,
            'collectifs' => $collectifs,
            'avatar'     => $avatar_url,
        ];
    }

    /**
     * Stable per user without revealing the WordPress ID, which would allow enumeration.
     */
    private static function obfuscateUserId(int $user_id): string
    {
        return substr(hash('sha256', wp_salt('nonce') . $user_id), 0, 12);
    }

    /**
     * Gravatar would publish a hash of the email address; UI Avatars only
     * receives the initial.
     */
    private static function getPrivacySafeAvatar(string $first_name): string
    {
        $initial = mb_substr($first_name, 0, 1);
        $initial = urlencode(strtoupper($initial));

        return sprintf(
            'https://ui-avatars.com/api/?name=%s&size=80&background=4a7c59&color=ffffff&bold=true',
            $initial
        );
    }

    /**
     * @param array<array<string, mixed>> $members
     * @return array<string, array<array<string, mixed>>>
     */
    private static function groupByLetter(array $members): array
    {
        $grouped = [];

        foreach ($members as $member) {
            $letter = $member['initial'] ?? '#';

            if (!isset($grouped[$letter])) {
                $grouped[$letter] = [];
            }

            $grouped[$letter][] = $member;
        }

        ksort($grouped);

        return $grouped;
    }

    /**
     * @return array<string>
     */
    public static function getAvailableLetters(): array
    {
        global $wpdb;

        $results = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT UPPER(LEFT(meta_value, 1)) as letter
             FROM {$wpdb->usermeta}
             WHERE meta_key = %s
             AND meta_value != ''
             ORDER BY letter ASC",
            'first_name'
        ));

        return array_filter($results, function ($letter) {
            return preg_match('/^[A-Z]$/', $letter);
        });
    }

    /**
     * Whole directory, unpaginated
     *
     * @return array<array<string, mixed>>
     */
    public static function getAllMembers(): array
    {
        $users = get_users([
            'role__in' => [
                RolesManager::ROLE_BUREAU,
                RolesManager::ROLE_MEMBRE,
                RolesManager::ROLE_BACKUP,
            ],
            'orderby'  => 'meta_value',
            'meta_key' => 'first_name',
            'order'    => 'ASC',
        ]);

        $members = [];

        foreach ($users as $user) {
            $hide = get_user_meta($user->ID, self::META_HIDE_FROM_DIRECTORY, true);
            if ($hide) {
                continue;
            }

            $members[] = self::formatMemberForApi($user);
        }

        return $members;
    }
}
