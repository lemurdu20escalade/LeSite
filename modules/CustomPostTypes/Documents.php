<?php
/**
 * Documents Custom Post Type
 *
 * Manages private documents for members: PVs, reports, statutes, etc.
 * Documents are only accessible via REST API with permission check.
 *
 * @package Lemur\CustomPostTypes
 */

declare(strict_types=1);

namespace Lemur\CustomPostTypes;

use Carbon_Fields\Container;
use Carbon_Fields\Field;
use Lemur\CustomPostTypes\Traits\HasDefaultTerms;
use Lemur\MemberArea\Access\Capabilities;

class Documents
{
    use HasDefaultTerms;

    public const POST_TYPE = 'lemur_documents';

    public const TAXONOMY = 'type-document';

    public const FIELD_FILE = 'document_file';
    public const FIELD_DESCRIPTION = 'document_description';
    public const FIELD_VISIBILITY = 'document_visibility';
    public const FIELD_YEAR = 'document_year';
    public const FIELD_DOWNLOAD_COUNT = 'document_downloads';
    private const PRIVATE_FILE_META = '_lemur_private_document_file';

    public const VISIBILITY_MEMBERS = 'members';
    public const VISIBILITY_BUREAU = 'bureau';

    private const DOWNLOAD_TOKEN_LIFETIME = 3600;

    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain',
        'image/jpeg',
        'image/png',
    ];

    public static function init(): void
    {
        add_action('init', [self::class, 'register'], 10);
        add_action('init', [self::class, 'registerTaxonomy'], 10);
        add_action('carbon_fields_register_fields', [self::class, 'registerFields'], 10);
        add_action('rest_api_init', [self::class, 'registerRestRoutes'], 10);
        add_action('add_meta_boxes_' . self::POST_TYPE, [self::class, 'addFileMetaBox']);
        add_action('post_edit_form_tag', [self::class, 'enableFileUpload']);
        add_action('save_post_' . self::POST_TYPE, [self::class, 'savePrivateUpload']);
        add_action('admin_notices', [self::class, 'showUploadError']);

        add_filter('manage_' . self::POST_TYPE . '_posts_columns', [self::class, 'addAdminColumns'], 10);
        add_action('manage_' . self::POST_TYPE . '_posts_custom_column', [self::class, 'renderAdminColumns'], 10, 2);

        add_filter('user_has_cap', [self::class, 'filterCapabilities'], 10, 4);
    }

    public static function register(): void
    {
        $labels = [
            'name'                  => __('Documents', 'lemur'),
            'singular_name'         => __('Document', 'lemur'),
            'menu_name'             => __('Documents membres', 'lemur'),
            'add_new'               => __('Ajouter', 'lemur'),
            'add_new_item'          => __('Ajouter un document', 'lemur'),
            'edit_item'             => __('Modifier le document', 'lemur'),
            'new_item'              => __('Nouveau document', 'lemur'),
            'view_item'             => __('Voir le document', 'lemur'),
            'search_items'          => __('Rechercher un document', 'lemur'),
            'not_found'             => __('Aucun document trouvé', 'lemur'),
            'not_found_in_trash'    => __('Aucun document dans la corbeille', 'lemur'),
            'all_items'             => __('Tous les documents', 'lemur'),
        ];

        $args = [
            'labels'              => $labels,
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'show_in_rest'        => false, // Custom REST endpoint only
            'query_var'           => false,
            'rewrite'             => false,
            'capability_type'     => 'lemur_document',
            'map_meta_cap'        => true,
            'has_archive'         => false,
            'hierarchical'        => false,
            'menu_position'       => 25,
            'menu_icon'           => 'dashicons-media-document',
            'supports'            => ['title'],
        ];

        register_post_type(self::POST_TYPE, $args);
    }

    public static function registerTaxonomy(): void
    {
        $labels = [
            'name'          => __('Types de document', 'lemur'),
            'singular_name' => __('Type de document', 'lemur'),
            'search_items'  => __('Rechercher un type', 'lemur'),
            'all_items'     => __('Tous les types', 'lemur'),
            'edit_item'     => __('Modifier le type', 'lemur'),
            'update_item'   => __('Mettre à jour', 'lemur'),
            'add_new_item'  => __('Ajouter un type', 'lemur'),
            'new_item_name' => __('Nom du type', 'lemur'),
            'menu_name'     => __('Types', 'lemur'),
        ];

        $args = [
            'labels'            => $labels,
            'hierarchical'      => true,
            'public'            => false,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_rest'      => false,
            'rewrite'           => false,
        ];

        register_taxonomy(self::TAXONOMY, [self::POST_TYPE], $args);

        self::insertDefaultTerms();
    }

    private static function insertDefaultTerms(): void
    {
        self::insertTermsOnce(self::TAXONOMY, [
            'PV',
            'Comptes-rendus',
            'Statuts',
            'Documents internes',
            'Formulaires',
            'Guides',
        ]);
    }

    public static function registerFields(): void
    {
        Container::make('post_meta', __('Détails du document', 'lemur'))
            ->where('post_type', '=', self::POST_TYPE)
            ->add_tab(__('Informations et accès', 'lemur'), [
                Field::make('select', self::FIELD_VISIBILITY, __('Accès au document', 'lemur'))
                    ->set_options([
                        self::VISIBILITY_MEMBERS => __('Tous les membres', 'lemur'),
                        self::VISIBILITY_BUREAU  => __('Bureau uniquement', 'lemur'),
                    ])
                    ->set_default_value(self::VISIBILITY_MEMBERS)
                    ->set_width(50),

                Field::make('text', self::FIELD_YEAR, __('Année', 'lemur'))
                    ->set_attribute('type', 'number')
                    ->set_attribute('min', '2000')
                    ->set_attribute('max', (string) ((int) date('Y') + 1))
                    ->set_default_value(date('Y'))
                    ->set_width(50),

                Field::make('textarea', self::FIELD_DESCRIPTION, __('Description', 'lemur'))
                    ->set_rows(3)
                    ->set_help_text(__('Brève description du contenu du document', 'lemur')),
            ])
            ->add_tab(__('Statistiques', 'lemur'), [
                Field::make('text', self::FIELD_DOWNLOAD_COUNT, __('Nombre de téléchargements', 'lemur'))
                    ->set_attribute('type', 'number')
                    ->set_attribute('readOnly', true)
                    ->set_default_value('0')
                    ->set_help_text(__('Le compteur est mis à jour automatiquement lors des téléchargements.', 'lemur')),
            ]);
    }

    public static function addFileMetaBox(): void
    {
        add_meta_box('lemur-private-document', __('Fichier privé', 'lemur'), [self::class, 'renderFileMetaBox'], self::POST_TYPE, 'normal', 'high');
    }

    public static function enableFileUpload(\WP_Post $post): void
    {
        if ($post->post_type === self::POST_TYPE) {
            echo ' enctype="multipart/form-data"';
        }
    }

    public static function renderFileMetaBox(\WP_Post $post): void
    {
        $file = self::getPrivateFile($post->ID);
        if ($file !== null) {
            echo '<p>' . esc_html($file['name']) . '</p>';
        } elseif (get_post_meta($post->ID, '_' . self::FIELD_FILE, true)) {
            echo '<p>' . esc_html__('Ce document attend la migration de son fichier vers le stockage privé.', 'lemur') . '</p>';
        }

        if (self::getPrivateDirectory() === null) {
            echo '<p>' . esc_html__('Configurez le dossier privé des documents avant d’ajouter un fichier.', 'lemur') . '</p>';
            return;
        }

        wp_nonce_field('lemur_private_document_' . $post->ID, 'lemur_private_document_nonce', false);
        echo '<label for="lemur_private_document_file">' . esc_html__('Choisir un fichier', 'lemur') . '</label> ';
        echo '<input id="lemur_private_document_file" name="lemur_private_document_file" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.jpeg,.png">';
    }

    public static function savePrivateUpload(int $post_id): void
    {
        $upload = $_FILES['lemur_private_document_file'] ?? null;
        $nonce = $_POST['lemur_private_document_nonce'] ?? null;
        if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
            || !is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'lemur_private_document_' . $post_id)
            || !current_user_can('edit_post', $post_id) || wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }

        if (!self::storePrivateUpload($post_id, $upload)) {
            add_filter('redirect_post_location', static function (string $location): string {
                return add_query_arg('lemur_document_file_error', '1', $location);
            });
        }
    }

    public static function showUploadError(): void
    {
        if (get_current_screen()?->post_type === self::POST_TYPE && isset($_GET['lemur_document_file_error'])) {
            echo '<div class="notice notice-error"><p>' . esc_html__('Le fichier privé n’a pas été enregistré. Vérifiez le format, la taille et la configuration du stockage.', 'lemur') . '</p></div>';
        }
    }

    private static function storePrivateUpload(int $post_id, array $upload): bool
    {
        $directory = self::getPrivateDirectory();
        $source = $upload['tmp_name'] ?? null;
        $original = $upload['name'] ?? null;
        if ($directory === null || ($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($source)
            || !is_uploaded_file($source) || !is_string($original) || filesize($source) > wp_max_upload_size()) {
            return false;
        }

        $name = sanitize_file_name($original);
        $type = wp_check_filetype_and_ext($source, $name)['type'] ?? null;
        if ($name === '' || !in_array($type, self::ALLOWED_MIME_TYPES, true)) {
            return false;
        }

        $key = bin2hex(random_bytes(24));
        $path = $directory . DIRECTORY_SEPARATOR . $key . '.dat';
        if (!move_uploaded_file($source, $path)) {
            return false;
        }

        if (!chmod($path, 0600) || !update_post_meta($post_id, self::PRIVATE_FILE_META, ['key' => $key, 'name' => $name, 'mime' => $type])) {
            wp_delete_file($path);
            return false;
        }

        return true;
    }

    private static function getPrivateDirectory(): ?string
    {
        $configured = defined('LEMUR_PRIVATE_DOCUMENTS_DIR') ? constant('LEMUR_PRIVATE_DOCUMENTS_DIR') : null;
        $directory = is_string($configured) ? realpath($configured) : false;
        if ($directory === false || $directory === DIRECTORY_SEPARATOR || !is_dir($directory) || !is_readable($directory)) {
            return null;
        }

        foreach ([$_SERVER['DOCUMENT_ROOT'] ?? '', ABSPATH, WP_CONTENT_DIR] as $path) {
            $root = $path !== '' ? realpath($path) : false;
            if ($root !== false && ($directory === $root || str_starts_with($directory, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR))) {
                return null;
            }
        }

        return $directory;
    }

    private static function getPrivateFile(int $post_id): ?array
    {
        $directory = self::getPrivateDirectory();
        $file = get_post_meta($post_id, self::PRIVATE_FILE_META, true);
        if ($directory === null || !is_array($file) || !is_string($file['key'] ?? null)
            || !preg_match('/\A[a-f0-9]{48}\z/', $file['key']) || !is_string($file['name'] ?? null)
            || !in_array($file['mime'] ?? null, self::ALLOWED_MIME_TYPES, true)) {
            return null;
        }

        $path = $directory . DIRECTORY_SEPARATOR . $file['key'] . '.dat';
        if (realpath($path) !== $path || !is_file($path) || !is_readable($path)) {
            return null;
        }

        return ['path' => $path, 'name' => $file['name'], 'mime' => $file['mime']];
    }

    public static function getDownloadDetails(int $post_id): ?array
    {
        if (!self::canReadDocument($post_id)) {
            return null;
        }

        $file = self::getPrivateFile($post_id);
        if ($file === null) {
            return null;
        }

        return [
            'url' => rest_url('lemur/v1/download/' . self::generateDownloadToken($post_id)),
            'type' => strtoupper(pathinfo($file['name'], PATHINFO_EXTENSION)),
            'size' => size_format(filesize($file['path'])),
        ];
    }

    public static function registerRestRoutes(): void
    {
        register_rest_route('lemur/v1', '/documents', [
            'methods'             => 'GET',
            'callback'            => [self::class, 'restGetDocuments'],
            'permission_callback' => [self::class, 'canViewDocuments'],
        ]);

        // Secure download with token (prevents enumeration and adds time-limit)
        register_rest_route('lemur/v1', '/download/(?P<token>[a-zA-Z0-9_-]+)', [
            'methods'             => 'GET',
            'callback'            => [self::class, 'restDownload'],
            'permission_callback' => [self::class, 'canDownload'],
            'args'                => [
                'token' => [
                    'type'              => 'string',
                    'required'          => true,
                    'sanitize_callback' => 'sanitize_text_field',
                    'validate_callback' => function ($param) {
                        return is_string($param) && strlen($param) >= 32;
                    },
                ],
            ],
        ]);
    }

    public static function canViewDocuments(): bool
    {
        return Capabilities::canAccessMemberArea();
    }

    public static function canDownload(\WP_REST_Request $request): bool
    {
        $token = $request->get_param('token');
        $token_data = is_string($token) ? self::resolveDownloadToken($token) : null;

        return $token_data !== null && self::canReadDocument($token_data['document_id']);
    }

    private static function canReadDocument(int $document_id): bool
    {
        if ($document_id <= 0 || !Capabilities::canAccessMemberArea()) {
            return false;
        }

        $document = get_post($document_id);
        if (!$document || $document->post_type !== self::POST_TYPE || $document->post_status !== 'publish') {
            return false;
        }

        $visibility = carbon_get_post_meta($document_id, self::FIELD_VISIBILITY);

        return match ($visibility) {
            self::VISIBILITY_BUREAU => Capabilities::isBureau(),
            self::VISIBILITY_MEMBERS, '', null, false => true,
            default => false,
        };
    }

    public static function restGetDocuments(\WP_REST_Request $request): \WP_REST_Response
    {
        $args = [
            'post_type'      => self::POST_TYPE,
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ];

        $category = $request->get_param('category');
        if (!empty($category)) {
            $args['tax_query'] = [
                [
                    'taxonomy' => self::TAXONOMY,
                    'field'    => 'slug',
                    'terms'    => sanitize_text_field($category),
                ],
            ];
        }

        $year = $request->get_param('year');
        if (!empty($year)) {
            $args['meta_query'] = [
                [
                    'key'   => '_' . self::FIELD_YEAR,
                    'value' => (int) $year,
                ],
            ];
        }

        $data = array_map([self::class, 'formatDocumentForApi'], self::getDocuments($args));

        return new \WP_REST_Response($data, 200);
    }

    /**
     * @param \WP_REST_Request $request REST request
     * @return \WP_REST_Response|void
     */
    public static function restDownload(\WP_REST_Request $request)
    {
        $token = $request->get_param('token');
        $token_data = is_string($token) ? self::resolveDownloadToken($token) : null;

        if ($token_data === null || !self::canReadDocument($token_data['document_id'])) {
            return new \WP_REST_Response(['error' => 'Invalid or expired download link'], 403);
        }

        $document_id = $token_data['document_id'];
        $file = self::getPrivateFile($document_id);
        $stream = $file !== null ? fopen($file['path'], 'rb') : false;
        if ($stream === false) {
            return new \WP_REST_Response(['error' => 'File not found'], 404);
        }

        $stat = fstat($stream);
        header('Content-Type: ' . $file['mime']);
        header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($file['name']));
        if ($stat !== false) {
            header('Content-Length: ' . $stat['size']);
        }
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-cache, no-store, must-revalidate');

        if ($request->get_method() !== 'HEAD') {
            $count = (int) carbon_get_post_meta($document_id, self::FIELD_DOWNLOAD_COUNT);
            carbon_set_post_meta($document_id, self::FIELD_DOWNLOAD_COUNT, $count + 1);
            fpassthru($stream);
        }
        fclose($stream);
        exit;
    }

    /**
     * @param \WP_Post $document Document post
     * @return array<string, mixed>
     */
    private static function formatDocumentForApi(\WP_Post $document): array
    {
        $download = self::getDownloadDetails($document->ID);

        $terms = wp_get_post_terms($document->ID, self::TAXONOMY);
        $category = !empty($terms) && !is_wp_error($terms) ? $terms[0]->name : null;

        return [
            'id'           => self::obfuscateDocumentId($document->ID),
            'title'        => get_the_title($document),
            'description'  => carbon_get_post_meta($document->ID, self::FIELD_DESCRIPTION),
            'category'     => $category,
            'year'         => carbon_get_post_meta($document->ID, self::FIELD_YEAR),
            'visibility'   => carbon_get_post_meta($document->ID, self::FIELD_VISIBILITY) ?: self::VISIBILITY_MEMBERS,
            'downloads'    => (int) carbon_get_post_meta($document->ID, self::FIELD_DOWNLOAD_COUNT),
            'file_size'    => $download['size'] ?? null,
            'file_type'    => $download['type'] ?? null,
            'download_url' => $download['url'] ?? null,
            'date'         => get_the_date('c', $document),
        ];
    }

    /**
     * @param array<string, string> $columns Existing columns
     * @return array<string, string>
     */
    public static function addAdminColumns(array $columns): array
    {
        $new_columns = [];

        foreach ($columns as $key => $value) {
            $new_columns[$key] = $value;

            if ($key === 'title') {
                $new_columns['doc_type'] = __('Type', 'lemur');
                $new_columns['doc_year'] = __('Année', 'lemur');
                $new_columns['doc_downloads'] = __('Téléchargements', 'lemur');
            }
        }

        return $new_columns;
    }

    public static function renderAdminColumns(string $column, int $post_id): void
    {
        switch ($column) {
            case 'doc_type':
                $file = self::getPrivateFile($post_id);
                echo $file === null ? '—' : esc_html(strtoupper(pathinfo($file['name'], PATHINFO_EXTENSION)));
                break;

            case 'doc_year':
                $year = carbon_get_post_meta($post_id, self::FIELD_YEAR);
                echo esc_html($year ?: '—');
                break;

            case 'doc_downloads':
                $count = carbon_get_post_meta($post_id, self::FIELD_DOWNLOAD_COUNT);
                echo esc_html($count ?: '0');
                break;
        }
    }

    /**
     * @param array<string, bool> $allcaps All capabilities
     * @param array<string>       $caps    Required capabilities
     * @param array<mixed>        $args    Arguments
     * @param \WP_User            $user    User object
     * @return array<string, bool>
     */
    public static function filterCapabilities(array $allcaps, array $caps, array $args, \WP_User $user): array
    {
        $cap_mapping = [
            'edit_lemur_document'    => Capabilities::CAP_EDIT_DOCUMENTS,
            'edit_lemur_documents'   => Capabilities::CAP_EDIT_DOCUMENTS,
            'delete_lemur_document'  => Capabilities::CAP_EDIT_DOCUMENTS,
            'delete_lemur_documents' => Capabilities::CAP_EDIT_DOCUMENTS,
            'publish_lemur_documents' => Capabilities::CAP_EDIT_DOCUMENTS,
        ];

        foreach ($cap_mapping as $doc_cap => $lemur_cap) {
            if (in_array($doc_cap, $caps, true)) {
                // Check directly in $allcaps to avoid recursion (user_can triggers user_has_cap filter)
                if (!empty($allcaps[$lemur_cap]) || !empty($allcaps['manage_options'])) {
                    $allcaps[$doc_cap] = true;
                }
            }
        }

        return $allcaps;
    }

    /**
     * @param array<string, mixed> $args Additional query args
     * @return array<\WP_Post>
     */
    public static function getDocuments(array $args = []): array
    {
        if (!Capabilities::canAccessMemberArea()) {
            return [];
        }

        $query = array_merge([
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ], $args, ['post_type' => self::POST_TYPE, 'post_status' => 'publish']);

        return array_values(array_filter(get_posts($query), static function (\WP_Post $doc): bool {
            return self::canReadDocument($doc->ID);
        }));
    }

    /**
     * @return array<\WP_Term>
     */
    public static function getCategories(): array
    {
        $ids = array_column(self::getDocuments(), 'ID');
        if ($ids === []) {
            return [];
        }

        $terms = get_terms([
            'taxonomy'   => self::TAXONOMY,
            'hide_empty' => true,
            'object_ids' => $ids,
        ]);

        return is_wp_error($terms) ? [] : $terms;
    }

    /**
     * Obfuscate document ID to prevent enumeration
     *
     * @param int $document_id Document post ID
     * @return string Obfuscated ID (12 chars)
     */
    private static function obfuscateDocumentId(int $document_id): string
    {
        return substr(hash_hmac('sha256', 'lemur_document_id:' . $document_id, wp_salt('nonce')), 0, 12);
    }

    /**
     * Generate secure download token
     *
     * Token is time-limited and bound to the current user.
     * Format: base64(document_id:user_id:expiry:signature)
     *
     * @param int $document_id Document post ID
     * @return string Secure download token
     */
    private static function generateDownloadToken(int $document_id): string
    {
        $user_id = get_current_user_id();
        $expiry = time() + self::DOWNLOAD_TOKEN_LIFETIME;

        $payload = $document_id . ':' . $user_id . ':' . $expiry;

        $signature = self::signDownloadToken($payload);

        $token = $payload . ':' . $signature;

        return rtrim(strtr(base64_encode($token), '+/', '-_'), '=');
    }

    /**
     * @param string $token Download token
     * @return array{document_id: int, user_id: int, expiry: int}|null Token data or null if invalid
     */
    private static function resolveDownloadToken(string $token): ?array
    {
        $decoded = base64_decode(strtr($token, '-_', '+/'), true);

        if ($decoded === false) {
            return null;
        }

        $parts = explode(':', $decoded);

        if (count($parts) !== 4) {
            return null;
        }

        [$document_id, $user_id, $expiry, $provided_signature] = $parts;

        $document_id = (int) $document_id;
        $user_id = (int) $user_id;
        $expiry = (int) $expiry;

        if ($expiry < time()) {
            return null;
        }

        // The token is bound to the user who requested it.
        if ($user_id !== get_current_user_id()) {
            return null;
        }

        $payload = $document_id . ':' . $user_id . ':' . $expiry;
        $expected_signature = self::signDownloadToken($payload);

        if (!hash_equals($expected_signature, $provided_signature)) {
            return null;
        }

        return [
            'document_id' => $document_id,
            'user_id'     => $user_id,
            'expiry'      => $expiry,
        ];
    }

    private static function signDownloadToken(string $payload): string
    {
        return hash_hmac('sha256', 'lemur_document_download:' . wp_get_session_token() . ':' . $payload, wp_salt('nonce'));
    }
}
