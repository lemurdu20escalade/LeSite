<?php

/**
 * Carbon Fields admin styling
 *
 * Loads the admin palette, the Carbon Fields box styles and the tab memory
 * script on the screens that show Carbon Fields containers.
 *
 * @package Lemur\Admin
 */

declare(strict_types=1);

namespace Lemur\Admin;

use Lemur\Core\Theme;
use Lemur\Fields\ThemeOptions;
use RuntimeException;

/**
 * Enqueues the static admin assets (served as-is, outside the Vite build)
 */
class CarbonStyle
{
    private const ASSETS_DIR = 'assets/admin/';
    private const HANDLE_PREFIX = 'lemur-admin-';

    // Each sheet depends on the previous one: the palette defines the variables the others read.
    private const STYLES = ['palette.css', 'carbon.css', 'carbon-lists.css'];
    private const SCRIPT = 'carbon-tabs.js';
    private const REST_SCRIPT = 'carbon-rest.js';

    private const EDIT_HOOKS = ['post.php', 'post-new.php'];
    // WordPress names an options screen "<parent slug>_page_<page file>", top-level or not.
    private const OPTIONS_HOOK_INFIX = '_page_';

    private const NOTE_CLASS = 'lemur-admin-note';

    public static function init(): void
    {
        // Carbon Fields prints its own sheets in the footer, after ours: our rules win
        // by specificity (see carbon.css), not by enqueue order.
        add_action('admin_enqueue_scripts', [self::class, 'enqueue'], 10);
    }

    public static function enqueue(string $hook): void
    {
        if (!self::isCarbonScreen($hook)) {
            return;
        }

        $dependencies = [];
        foreach (self::STYLES as $file) {
            $handle = self::handle($file);
            wp_enqueue_style($handle, self::url($file), $dependencies, self::version($file));
            $dependencies = [$handle];
        }

        $rest_handle = self::handle(self::REST_SCRIPT);
        wp_enqueue_script($rest_handle, self::url(self::REST_SCRIPT), ['jquery'], self::version(self::REST_SCRIPT));
        wp_localize_script($rest_handle, 'lemurCarbonRest', [
            'root' => rest_url('carbon-fields/v1/'),
            'nonce' => wp_create_nonce('wp_rest'),
        ]);

        wp_enqueue_script(
            self::handle(self::SCRIPT),
            self::url(self::SCRIPT),
            [],
            self::version(self::SCRIPT),
            ['in_footer' => true]
        );
    }

    /**
     * Markup of an orientation note for a Carbon Fields `html` field
     *
     * @param string $text Plain text, escaped here
     */
    public static function note(string $text): string
    {
        return sprintf('<p class="%s">%s</p>', esc_attr(self::NOTE_CLASS), esc_html($text));
    }

    private static function isCarbonScreen(string $hook): bool
    {
        if (in_array($hook, self::EDIT_HOOKS, true)) {
            return true;
        }

        foreach ([ThemeOptions::PAGE_FILE, ...ThemeOptions::SUB_PAGES] as $page) {
            if (str_ends_with($hook, self::OPTIONS_HOOK_INFIX . $page)) {
                return true;
            }
        }

        return false;
    }

    private static function handle(string $file): string
    {
        return self::HANDLE_PREFIX . pathinfo($file, PATHINFO_FILENAME);
    }

    private static function url(string $file): string
    {
        return Theme::getUri(self::ASSETS_DIR . $file);
    }

    /**
     * File modification time as version: a missing asset is a deployment error, not an empty version.
     */
    private static function version(string $file): string
    {
        $path = Theme::getPath(self::ASSETS_DIR . $file);
        if (!is_file($path)) {
            throw new RuntimeException("Admin asset not found: $path");
        }

        return (string) filemtime($path);
    }
}
