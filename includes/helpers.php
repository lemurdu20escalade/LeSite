<?php
/**
 * Theme helper functions
 *
 * @package Lemur
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

function lemur_get_option(string $key, mixed $default = null): mixed
{
    // Carbon Fields must be booted before calling this
    if (!function_exists('carbon_get_theme_option')) {
        return $default;
    }

    return carbon_get_theme_option($key) ?? $default;
}

function lemur_format_date(string|int $date, string $format = 'j F Y'): string
{
    $timestamp = is_numeric($date) ? (int) $date : strtotime($date);

    if (!$timestamp) {
        return '';
    }

    return wp_date($format, $timestamp) ?: '';
}

/**
 * @param string $type Logo type: 'main' or 'footer'
 * @return int|null Attachment ID or null if not set
 */
function lemur_get_logo_id(string $type = 'main'): ?int
{
    $key = $type === 'footer'
        ? \Lemur\Fields\ThemeOptions::FIELD_LOGO_FOOTER
        : \Lemur\Fields\ThemeOptions::FIELD_LOGO;

    $id = lemur_get_option($key);

    return $id ? (int) $id : null;
}

/**
 * The club has no address of its own: its address and its map link are those of the main place.
 *
 * @param string $field Field name: 'phone', 'email', 'address', 'maps_url'
 * @return string|null
 */
function lemur_get_contact(string $field): ?string
{
    if ($field === 'address' || $field === 'maps_url') {
        return lemur_get_main_place_contact($field);
    }

    $keys = [
        'phone' => \Lemur\Fields\ThemeOptions::FIELD_PHONE,
        'email' => \Lemur\Fields\ThemeOptions::FIELD_EMAIL,
    ];

    if (!isset($keys[$field])) {
        return null;
    }

    $value = lemur_get_option($keys[$field]);

    if ($value === null || $value === '') {
        return null;
    }

    return $field === 'email'
        ? sanitize_email($value)
        : (string) preg_replace('/[^\d\s+\-\(\)]/', '', $value);
}

/**
 * Address or map link of the main place
 *
 * @param string $field 'address' (place name, then its address on a second line) or 'maps_url'
 * @return string|null Null without a main place or when the value is empty
 */
function lemur_get_main_place_contact(string $field): ?string
{
    $place = \Lemur\Club\Places::main();

    if ($place === null) {
        return null;
    }

    if ($field === 'maps_url') {
        return $place[\Lemur\Club\Places::KEY_MAP_URL] !== '' ? esc_url($place[\Lemur\Club\Places::KEY_MAP_URL]) : null;
    }

    $lines = array_filter(
        [$place[\Lemur\Club\Places::KEY_NAME], $place[\Lemur\Club\Places::KEY_ADDRESS]],
        static fn (string $line): bool => $line !== ''
    );

    return $lines === [] ? null : sanitize_textarea_field(implode("\n", $lines));
}

/**
 * @param string $network Network name: 'facebook', 'instagram', 'youtube'
 * @return string|null
 */
function lemur_get_social_url(string $network): ?string
{
    $keys = [
        'facebook' => \Lemur\Fields\ThemeOptions::FIELD_FACEBOOK,
        'instagram' => \Lemur\Fields\ThemeOptions::FIELD_INSTAGRAM,
        'youtube' => \Lemur\Fields\ThemeOptions::FIELD_YOUTUBE,
    ];

    if (!isset($keys[$network])) {
        return null;
    }

    $url = lemur_get_option($keys[$network]);

    return $url ? esc_url($url) : null;
}

/**
 * @return array<string, string> Array of network => url
 */
function lemur_get_social_urls(): array
{
    $networks = ['facebook', 'instagram', 'youtube'];
    $urls = [];

    foreach ($networks as $network) {
        $url = lemur_get_social_url($network);
        if ($url) {
            $urls[$network] = $url;
        }
    }

    return $urls;
}

function lemur_format_phone_link(string $phone): string
{
    $phone = trim($phone);

    $hasPlus = str_starts_with($phone, '+');

    $digits = preg_replace('/[^\d]/', '', $phone);

    return $hasPlus ? '+' . $digits : $digits;
}

function lemur_get_page_by_path(string $path): ?\WP_Post
{
    static $cache = [];

    if (!isset($cache[$path])) {
        $cache[$path] = get_page_by_path($path);
    }

    return $cache[$path];
}

/**
 * RATP/IDFM-style pictogram of a transport type
 *
 * @param string $type Transport type: 'metro', 'bus', 'tram', 'rer'
 * @return string SVG markup
 *
 * @see https://www.ratp.fr/ (official reference)
 */
function lemur_transport_icon(string $type): string
{
    $icons = [
        'metro' => '<svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="#fff" stroke="#1d1d1b" stroke-width="1.5"/><path fill="#1d1d1b" d="M17.5 17V7.5c0-.6-.3-1.2-1.3-1.2-.7 0-1 .3-1.3 1l-3.2 6.6h0l-3.2-6.6c-.3-.7-.6-1-1.3-1-1 0-1.3.6-1.3 1.2V17c0 .6.4.9 1 .9s1-.3 1-.9V10h0l2.8 6c.2.4.5.6 1 .6s.7-.2 1-.6l2.8-6h0v7c0 .6.5.9 1 .9s1-.3 1-.9"/></svg>',

        'bus' => '<svg width="36" height="24" viewBox="0 0 36 24" aria-hidden="true"><rect width="36" height="24" rx="4" fill="#00814f"/><text x="18" y="16.5" text-anchor="middle" fill="#fff" font-family="Arial,Helvetica,sans-serif" font-size="13" font-weight="bold">BUS</text></svg>',

        'tram' => '<svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="#fff" stroke="#1d1d1b" stroke-width="1.5"/><text x="12" y="17" text-anchor="middle" fill="#1d1d1b" font-family="Arial,Helvetica,sans-serif" font-size="15" font-weight="bold">T</text></svg>',

        'rer' => '<svg width="36" height="24" viewBox="0 0 36 24" aria-hidden="true"><rect width="36" height="24" rx="4" fill="#fff" stroke="#1d1d1b" stroke-width="1.5"/><text x="18" y="16.5" text-anchor="middle" fill="#1d1d1b" font-family="Arial,Helvetica,sans-serif" font-size="12" font-weight="bold">RER</text></svg>',
    ];

    return $icons[$type] ?? '';
}

/**
 * One entry per line number: "3bis, 11" typed in one row gives two entries.
 *
 * @return array<int, array{type: string, line: string, station: string}>
 */
function lemur_get_transport_lines(): array
{
    $lines = lemur_get_option(\Lemur\Fields\ThemeOptions::FIELD_TRANSPORT_LINES, []);

    if (!is_array($lines)) {
        return [];
    }

    $result = [];

    foreach ($lines as $item) {
        $type = sanitize_text_field($item['type'] ?? '');
        $lineValue = sanitize_text_field($item['line'] ?? '');
        $station = sanitize_text_field($item['station'] ?? '');

        if (empty($type) || empty($lineValue)) {
            continue;
        }

        $lineNumbers = array_map('trim', explode(',', $lineValue));

        foreach ($lineNumbers as $line) {
            if (empty($line)) {
                continue;
            }

            $result[] = [
                'type'    => $type,
                'line'    => $line,
                'station' => $station,
            ];
        }
    }

    return $result;
}

// ==========================================================================
// Page Builder Helpers
// ==========================================================================

/**
 * @param int|null $post_id Optional post ID, defaults to current post.
 * @param array<string, array{next: string, title: string}> $groups Paired text blocks keyed by their first anchor.
 */
function lemur_render_page_sections(?int $post_id = null, array $groups = []): void
{
    if (!function_exists('carbon_get_post_meta')) {
        return;
    }

    if ($post_id === null) {
        $post_id = get_the_ID();
    }

    if (!$post_id) {
        return;
    }

    $sections = carbon_get_post_meta($post_id, 'page_sections');

    if (empty($sections) || !is_array($sections)) {
        return;
    }

    $group_end = null;
    foreach ($sections as $index => $section) {
        $type = $section['_type'] ?? '';

        if (empty($type)) {
            continue;
        }

        $type_safe = sanitize_file_name($type);
        $template_path = get_template_directory() . "/templates/parts/blocks/block-{$type_safe}.php";

        if (!file_exists($template_path)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log("[Lemur] Block template not found: block-{$type_safe}.php");
            }
            continue;
        }

        $group = $groups[$section['anchor'] ?? ''] ?? null;
        if ($group_end === null && $group !== null) {
            $next = $sections[$index + 1] ?? [];
            $next_anchor = ($next['anchor'] ?? '') ?: 'text-image-' . ($index + 1);
            if ($type === 'text_image' && ($next['_type'] ?? '') === 'text_image'
                && $next_anchor === $group['next']
                && empty($section['image']) && empty($next['image'])
                && empty($section['background_color']) && empty($next['background_color'])
                && empty($section['presentation']) && empty($next['presentation'])) {
                $group_end = $index + 1;
                $group_title_id = 'section-group-title-' . $index;
                ?>
                <section class="grimper-resource-group" aria-labelledby="<?php echo esc_attr($group_title_id); ?>">
                    <div class="container">
                        <h2 class="grimper-resource-group__title" id="<?php echo esc_attr($group_title_id); ?>">
                            <?php echo esc_html($group['title']); ?>
                        </h2>
                        <div class="grimper-resource-group__grid">
                <?php
            }
        }

        set_query_var('block_data', $section);
        set_query_var('block_index', $index);

        /**
         * Fires before a block is rendered
         *
         * @param string $type    Block type name
         * @param array  $section Block data
         * @param int    $index   Block index
         */
        do_action('lemur_before_block', $type, $section, $index);

        get_template_part('templates/parts/blocks/block', $type_safe, ['grouped' => $group_end !== null]);

        /**
         * Fires after a block is rendered
         *
         * @param string $type    Block type name
         * @param array  $section Block data
         * @param int    $index   Block index
         */
        do_action('lemur_after_block', $type, $section, $index);

        if ($group_end === $index) {
            ?>
                        </div>
                    </div>
                </section>
            <?php
            $group_end = null;
        }
    }
}

/**
 * Call this function at the top of block templates to retrieve
 * the data passed by lemur_render_page_sections().
 *
 * @return array<string, mixed>
 */
function lemur_get_block_data(): array
{
    $data = get_query_var('block_data', []);

    return is_array($data) ? $data : [];
}

function lemur_get_block_index(): int
{
    return (int) get_query_var('block_index', 0);
}

function lemur_has_page_sections(?int $post_id = null): bool
{
    if (!function_exists('carbon_get_post_meta')) {
        return false;
    }

    if ($post_id === null) {
        $post_id = get_the_ID();
    }

    if (!$post_id) {
        return false;
    }

    $sections = carbon_get_post_meta($post_id, 'page_sections');

    return !empty($sections) && is_array($sections);
}

/**
 * Validates and returns only safe CSS color formats.
 * Prevents CSS injection attacks via inline styles.
 *
 * Supported formats:
 * - Hex: #fff, #ffffff, #ffffffff (with alpha)
 * - RGB: rgb(255, 128, 0), rgb(255 128 0), rgba(255, 128, 0, 0.5)
 * - HSL: hsl(120, 50%, 50%), hsla(120, 50%, 50%, 0.5)
 * - Keywords: transparent, currentColor, inherit
 *
 * @param string $color   Raw color value
 * @param string $default Default color if validation fails
 * @return string Sanitized color or default
 */
function lemur_sanitize_css_color(string $color, string $default = ''): string
{
    $color = trim($color);

    if (empty($color)) {
        return $default;
    }

    $safe_keywords = [
        'transparent',
        'currentcolor',
        'inherit',
        'initial',
        'unset',
    ];

    if (in_array(strtolower($color), $safe_keywords, true)) {
        return $color;
    }

    // Hex colors: #fff, #ffffff, #ffffffff
    if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $color)) {
        return $color;
    }

    // RGB/RGBA: rgb(255, 128, 0) or rgb(255 128 0) or rgba(255, 128, 0, 0.5)
    // Supports both comma and space syntax, percentages, and decimal alpha
    if (preg_match('/^rgba?\(\s*[\d.]+%?[\s,]+[\d.]+%?[\s,]+[\d.]+%?(\s*[,\/]\s*[\d.]+%?)?\s*\)$/i', $color)) {
        return $color;
    }

    // HSL/HSLA: hsl(120, 50%, 50%) or hsla(120, 50%, 50%, 0.5)
    if (preg_match('/^hsla?\(\s*[\d.]+\s*[,\s]\s*[\d.]+%\s*[,\s]\s*[\d.]+%(\s*[,\/]\s*[\d.]+%?)?\s*\)$/i', $color)) {
        return $color;
    }

    return $default;
}

/**
 * Validates URL for use in CSS url() function.
 *
 * @param string $url Raw URL value
 * @return string|null Sanitized URL or null if invalid
 */
function lemur_sanitize_css_url(string $url): ?string
{
    $url = trim($url);

    if (empty($url)) {
        return null;
    }

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }

    // Only allow http/https protocols
    $parsed = wp_parse_url($url);
    if (!isset($parsed['scheme']) || !in_array($parsed['scheme'], ['http', 'https'], true)) {
        return null;
    }

    return esc_url($url);
}

// =============================================================================
// Image Helper Functions
// =============================================================================

function lemur_responsive_image(
    int $attachment_id,
    string $size = 'large',
    array $attr = [],
    bool $lazy = true
): void {
    if (!$attachment_id) {
        return;
    }

    $default_attr = [
        'class' => 'responsive-image',
    ];

    // Disable lazy loading for above-the-fold images
    if (!$lazy) {
        $default_attr['loading'] = 'eager';
        $default_attr['fetchpriority'] = 'high';
    }

    $attr = array_merge($default_attr, $attr);

    echo wp_get_attachment_image($attachment_id, $size, false, $attr);
}

/**
 * Allows different image sources for different viewport sizes.
 *
 * @param int   $attachment_id Attachment ID
 * @param array $sources       Sources by breakpoint (each with 'size', 'media' and optional 'sizes')
 * @param array $attr          HTML attributes for the <img> element
 * @param bool  $lazy          Enable lazy loading (default: true)
 */
function lemur_picture(int $attachment_id, array $sources = [], array $attr = [], bool $lazy = true): void
{
    if (!$attachment_id) {
        return;
    }

    // Default sources for hero images
    $default_sources = [
        'mobile' => [
            'size' => 'lemur-hero-mobile',
            'media' => '(max-width: 767px)',
        ],
        'desktop' => [
            'size' => 'lemur-hero',
            'media' => '(min-width: 768px)',
        ],
    ];

    $sources = array_merge($default_sources, $sources);

    $image = wp_get_attachment_image_src($attachment_id, 'lemur-hero');
    if ($image === false) {
        return;
    }
    [$img_src, $width, $height] = $image;
    $img_alt = get_post_meta($attachment_id, '_wp_attachment_image_alt', true);

    $loading_attr = $lazy ? 'lazy' : 'eager';
    $priority_attr = $lazy ? '' : ' fetchpriority="high"';

    $attr_string = '';
    foreach ($attr as $key => $value) {
        $attr_string .= sprintf(' %s="%s"', esc_attr($key), esc_attr($value));
    }
    ?>
    <picture>
        <?php foreach ($sources as $source) : ?>
            <?php
            $candidate = wp_get_attachment_image_src($attachment_id, $source['size']);
            if ($candidate === false) {
                continue;
            }
            $srcset = wp_get_attachment_image_srcset($attachment_id, $source['size']);
            // A crop with a unique aspect ratio has no srcset in WordPress.
            if (!$srcset && !$candidate[3]) {
                continue;
            }
            ?>
            <source
                media="<?php echo esc_attr($source['media']); ?>"
                srcset="<?php echo esc_attr($srcset ?: $candidate[0]); ?>"
                <?php if ($srcset && !empty($source['sizes'])) : ?>
                    sizes="<?php echo esc_attr($source['sizes']); ?>"
                <?php endif; ?>
                width="<?php echo (int) $candidate[1]; ?>"
                height="<?php echo (int) $candidate[2]; ?>"
            >
        <?php endforeach; ?>

        <img
            src="<?php echo esc_url($img_src); ?>"
            alt="<?php echo esc_attr($img_alt); ?>"
            width="<?php echo (int) $width; ?>"
            height="<?php echo (int) $height; ?>"
            loading="<?php echo esc_attr($loading_attr); ?>"
            decoding="async"<?php echo $priority_attr; ?>
            <?php echo $attr_string; ?>
        >
    </picture>
    <?php
}

// =============================================================================
// Event Helper Functions
// =============================================================================

/**
 * @param int   $limit Number of events to retrieve
 * @param array $args  Additional WP_Query arguments
 * @return \WP_Post[]
 */
function lemur_get_upcoming_events(int $limit = 4, array $args = []): array
{
    // The date in the key makes the cached list roll over at midnight.
    $cache_key = 'lemur_upcoming_events_' . $limit . '_' . current_time('Y-m-d');

    // Custom arguments bypass the cache: the key does not describe them.
    if (empty($args)) {
        $cached = get_transient($cache_key);
        if ($cached !== false) {
            return $cached;
        }
    }

    $default_args = [
        'post_type'      => \Lemur\CustomPostTypes\Events::POST_TYPE,
        'posts_per_page' => $limit,
        'meta_key'       => \Lemur\CustomPostTypes\Events::META_DATE_START,
        'orderby'        => 'meta_value',
        'order'          => 'ASC',
        'meta_query'     => [
            [
                'key'     => \Lemur\CustomPostTypes\Events::META_DATE_START,
                'value'   => current_time('Y-m-d'),
                'compare' => '>=',
                'type'    => 'DATE',
            ],
        ],
    ];

    $query = new \WP_Query(array_merge($default_args, $args));
    $posts = $query->posts;

    if (empty($args)) {
        set_transient($cache_key, $posts, HOUR_IN_SECONDS);
    }

    return $posts;
}

function lemur_format_event_date(int $event_id): string
{
    $start = carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_DATE_START);
    $end = carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_DATE_END);

    if (!$start) {
        return '';
    }

    $start_timestamp = strtotime($start);
    $formatted = date_i18n('j F Y', $start_timestamp);

    if ($end && $end !== $start) {
        $end_timestamp = strtotime($end);

        if (date('F Y', $start_timestamp) === date('F Y', $end_timestamp)) {
            $formatted = date_i18n('j', $start_timestamp) . ' - ' . date_i18n('j F Y', $end_timestamp);
        } else {
            $formatted .= ' - ' . date_i18n('j F Y', $end_timestamp);
        }
    }

    return $formatted;
}

function lemur_format_event_time(int $event_id): string
{
    $start = carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_TIME_START);
    $end = carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_TIME_END);

    if (!$start) {
        return '';
    }

    $formatted = esc_html($start);

    if ($end) {
        $formatted .= ' - ' . esc_html($end);
    }

    return $formatted;
}

function lemur_event_registrations_open(int $event_id): bool
{
    $deadline = carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_REGISTRATION_DEADLINE);
    $max = carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_MAX_PARTICIPANTS);
    $current = carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_CURRENT_PARTICIPANTS);
    $link = carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_REGISTRATION_LINK);

    if (empty($link)) {
        return false;
    }

    // A date-only deadline includes the whole day in the WordPress timezone.
    if ($deadline && $deadline < current_time('Y-m-d')) {
        return false;
    }

    if ($max && $current && (int) $current >= (int) $max) {
        return false;
    }

    return true;
}

/**
 * @param int $event_id Event post ID
 * @return int|null Null if no limit set
 */
function lemur_event_remaining_spots(int $event_id): ?int
{
    $max = carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_MAX_PARTICIPANTS);
    $current = carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_CURRENT_PARTICIPANTS);

    if (!$max) {
        return null;
    }

    return max(0, (int) $max - (int) $current);
}

function lemur_event_is_past(int $event_id): bool
{
    $date = carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_DATE_END)
        ?: carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_DATE_START);

    if (!$date) {
        return false;
    }

    $today = current_time('Y-m-d');
    if ($date !== $today) {
        return $date < $today;
    }

    $end_time = carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_TIME_END);
    return $end_time && $end_time <= current_time('H:i');
}

function lemur_get_event_difficulty_label(int $event_id): string
{
    $difficulty = carbon_get_post_meta($event_id, \Lemur\CustomPostTypes\Events::FIELD_DIFFICULTY);

    $labels = [
        ''             => __('Tous niveaux', 'lemur'),
        'beginner'     => __('Débutant', 'lemur'),
        'intermediate' => __('Intermédiaire', 'lemur'),
        'advanced'     => __('Confirmé', 'lemur'),
        'expert'       => __('Expert', 'lemur'),
    ];

    return $labels[$difficulty] ?? $labels[''];
}

/**
 * Returns upcoming events of the same type, then fills with other types.
 *
 * @param int $event_id Current event ID to exclude
 * @param int $limit    Number of events to return
 * @return \WP_Post[]
 */
function lemur_get_related_events(int $event_id, int $limit = 3): array
{
    $event_types = get_the_terms($event_id, \Lemur\CustomPostTypes\Events::TAXONOMY);
    $type_slugs = ($event_types && !is_wp_error($event_types))
        ? wp_list_pluck($event_types, 'slug')
        : [];

    $args = [
        'post_type'      => \Lemur\CustomPostTypes\Events::POST_TYPE,
        'posts_per_page' => $limit,
        'post__not_in'   => [$event_id],
        'meta_key'       => \Lemur\CustomPostTypes\Events::META_DATE_START,
        'orderby'        => 'meta_value',
        'order'          => 'ASC',
        'meta_query'     => [
            [
                'key'     => \Lemur\CustomPostTypes\Events::META_DATE_START,
                'value'   => current_time('Y-m-d'),
                'compare' => '>=',
                'type'    => 'DATE',
            ],
        ],
    ];

    if (!empty($type_slugs)) {
        $args['tax_query'] = [
            [
                'taxonomy' => \Lemur\CustomPostTypes\Events::TAXONOMY,
                'field'    => 'slug',
                'terms'    => $type_slugs,
            ],
        ];
    }

    $query = new \WP_Query($args);
    $related = $query->posts;

    if (count($related) < $limit && !empty($type_slugs)) {
        $remaining = $limit - count($related);
        $exclude_ids = array_merge([$event_id], wp_list_pluck($related, 'ID'));

        $more_args = [
            'post_type'      => \Lemur\CustomPostTypes\Events::POST_TYPE,
            'posts_per_page' => $remaining,
            'post__not_in'   => $exclude_ids,
            'meta_key'       => \Lemur\CustomPostTypes\Events::META_DATE_START,
            'orderby'        => 'meta_value',
            'order'          => 'ASC',
            'meta_query'     => [
                [
                    'key'     => \Lemur\CustomPostTypes\Events::META_DATE_START,
                    'value'   => current_time('Y-m-d'),
                    'compare' => '>=',
                    'type'    => 'DATE',
                ],
            ],
        ];

        $more_query = new \WP_Query($more_args);
        $related = array_merge($related, $more_query->posts);
    }

    return $related;
}

// =============================================================================
// FAQ Helper Functions
// =============================================================================

/**
 * @param array $args Additional WP_Query arguments
 * @return \WP_Post[]
 */
function lemur_get_faq(array $args = []): array
{
    $default_args = [
        'post_type'      => \Lemur\CustomPostTypes\FAQ::POST_TYPE,
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'ASC',
    ];

    $query = new \WP_Query(array_merge($default_args, $args));
    $questions = $query->posts;

    if (!isset($args['orderby']) && !isset($args['order'])) {
        $positions = [];
        foreach ($questions as $question) {
            $positions[$question->ID] = (int) (carbon_get_post_meta($question->ID, \Lemur\CustomPostTypes\FAQ::FIELD_ORDER) ?: 10);
        }
        // Equal positions keep the existing date order, including older entries without metadata.
        usort($questions, static fn(\WP_Post $left, \WP_Post $right): int => $positions[$left->ID] <=> $positions[$right->ID]);
    }

    return $questions;
}

/**
 * @param string|int $category Category slug or ID
 * @return \WP_Post[]
 */
function lemur_get_faq_by_category($category): array
{
    $field = is_numeric($category) ? 'term_id' : 'slug';

    return lemur_get_faq([
        'tax_query' => [
            [
                'taxonomy' => \Lemur\CustomPostTypes\FAQ::TAXONOMY,
                'field'    => $field,
                'terms'    => $category,
            ],
        ],
    ]);
}

/**
 * @return array<string, array{term: \WP_Term, questions: \WP_Post[]}>
 */
function lemur_get_faq_grouped_by_category(): array
{
    $categories = get_terms([
        'taxonomy'   => \Lemur\CustomPostTypes\FAQ::TAXONOMY,
        'hide_empty' => true,
    ]);

    if (is_wp_error($categories)) {
        return [];
    }

    $grouped = [];

    foreach ($categories as $category) {
        $questions = lemur_get_faq_by_category($category->term_id);

        if (!empty($questions)) {
            $grouped[$category->slug] = [
                'term'      => $category,
                'questions' => $questions,
            ];
        }
    }

    return $grouped;
}

function lemur_get_faq_answer(int $faq_id): string
{
    return \Lemur\CustomPostTypes\FAQ::getAnswer($faq_id);
}

/**
 * @param \WP_Post[] $questions Array of FAQ posts
 * @return array<string, mixed> Schema.org data
 */
function lemur_generate_faq_schema(array $questions): array
{
    $schema = [
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        'mainEntity' => [],
    ];

    foreach ($questions as $question) {
        $answer = lemur_get_faq_answer($question->ID);

        if (empty($answer)) {
            continue;
        }

        $schema['mainEntity'][] = [
            '@type'          => 'Question',
            'name'           => get_the_title($question),
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => wp_strip_all_tags($answer),
            ],
        ];
    }

    return $schema;
}

/**
 * @param \WP_Post[] $questions Array of FAQ posts
 */
function lemur_output_faq_schema(array $questions): void
{
    $schema = lemur_generate_faq_schema($questions);

    if (empty($schema['mainEntity'])) {
        return;
    }

    printf(
        '<script type="application/ld+json">%s</script>',
        wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );
}

// =============================================================================
// Navigation Helpers
// =============================================================================

function lemur_get_page_permalink(string $path): ?string
{
    $page = lemur_get_page_by_path($path);

    return $page ? get_permalink($page) : null;
}

/**
 * Link to a published FAQ question, or to its topic when the question is not published.
 */
function lemur_get_faq_question_url(string $slug, string $theme): string
{
    $faq = lemur_get_page_permalink('faq');
    if (!$faq) {
        return '';
    }

    $question = get_page_by_path($slug, OBJECT, [\Lemur\CustomPostTypes\FAQ::POST_TYPE]);
    $fragment = $question && $question->post_status === 'publish'
        ? 'faq-question-' . $question->ID
        : 'faq-theme-' . $theme;

    return $faq . '#' . $fragment;
}

// =============================================================================
// UI Icons Helpers
// =============================================================================

/**
 * Inline SVG icon: 24x24 viewBox, stroked with currentColor
 *
 * @param string $name Icon name
 * @param array{
 *     width?: int,
 *     height?: int,
 *     class?: string,
 *     aria-hidden?: string
 * } $attr Optional attributes
 * @return string SVG markup or empty string if icon not found
 */
function lemur_ui_icon(string $name, array $attr = []): string
{
    $defaults = [
        'width' => 20,
        'height' => 20,
        'class' => '',
        'aria-hidden' => 'true',
    ];

    $attr = array_merge($defaults, $attr);

    static $icons;
    $icons ??= require __DIR__ . '/lucide-icons.php';

    if (!isset($icons[$name])) {
        return '';
    }

    $class_attr = $attr['class'] ? ' class="' . esc_attr($attr['class']) . '"' : '';

    return sprintf(
        '<svg width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"%s aria-hidden="%s">%s</svg>',
        (int) $attr['width'],
        (int) $attr['height'],
        $class_attr,
        esc_attr($attr['aria-hidden']),
        $icons[$name]
    );
}

function lemur_the_ui_icon(string $name, array $attr = []): void
{
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG is hardcoded
    echo lemur_ui_icon($name, $attr);
}

/**
 * Inline SVG icon for an icon value stored in content.
 *
 * Editors typed emoji in the "icon" fields. They render differently on every
 * system and cannot be coloured, so each known emoji maps to a drawn icon.
 * An icon name is accepted as well; anything unknown falls back to a neutral
 * circle so a card never loses its icon slot.
 *
 * @param string $value Emoji or icon name stored in the field
 * @param array  $attr  Optional attributes, see lemur_ui_icon()
 * @return string SVG markup
 */
function lemur_content_icon(string $value, array $attr = []): string
{
    $emoji_to_icon = [
        '🤝' => 'handshake',
        '👨‍👩‍👧' => 'users',
        '👥' => 'users',
        '📅' => 'calendar',
        '🗓️' => 'calendar',
        '🏕️' => 'mountain',
        '🎓' => 'graduation-cap',
        '📈' => 'trending-up',
        '🤲' => 'repeat',
        '🙌' => 'repeat',
        '🔄' => 'repeat',
        '🧩' => 'grid',
        '🌿' => 'leaf',
        '🌱' => 'leaf',
        '🌳' => 'leaf',
        '🧗' => 'mountain',
        '🏔️' => 'mountain',
        '☀️' => 'sun',
        '❄️' => 'snowflake',
        '📚' => 'book',
        '📝' => 'edit',
        '📊' => 'bar-chart',
    ];

    $value = trim($value);
    $name = $emoji_to_icon[$value] ?? $value;
    $svg = lemur_ui_icon($name, $attr);

    return $svg !== '' ? $svg : lemur_ui_icon('circle', $attr);
}

// =============================================================================
// Adhesion Helper Functions
// =============================================================================

/**
 * @param string $csv Comma-separated values (e.g., "50,80,110,140")
 * @return array<int> Array of integer values
 */
function lemur_parse_paliers(string $csv): array
{
    if (empty($csv)) {
        return [];
    }

    $values = array_map('trim', explode(',', $csv));
    $paliers = [];

    foreach ($values as $value) {
        if (is_numeric($value)) {
            $paliers[] = (int) $value;
        }
    }

    sort($paliers, SORT_NUMERIC);

    return $paliers;
}

// =============================================================================
// Email Obfuscation Helper Functions
// =============================================================================

/**
 * Obfuscate an email address with click-to-reveal protection
 *
 * Usage in templates:
 * ```php
 * // Basic usage
 * <?= lemur_email('contact@example.org') ?>
 *
 * // With custom label
 * <?= lemur_email('contact@example.org', 'Nous contacter') ?>
 *
 * // Inline in content
 * <?= lemur_email('contact@example.org', null, ['inline' => true]) ?>
 * ```
 *
 * @param string      $email   Email address to obfuscate
 * @param string|null $label   Optional custom label (shows obfuscated email if null)
 * @param array       $options Options: 'class', 'inline'
 * @return string HTML markup
 */
function lemur_email(string $email, ?string $label = null, array $options = []): string
{
    return \Lemur\Security\EmailObfuscator::obfuscate($email, $label, $options);
}

function lemur_the_email(string $email, ?string $label = null, array $options = []): void
{
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output is escaped in EmailObfuscator
    echo lemur_email($email, $label, $options);
}
