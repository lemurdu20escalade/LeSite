<?php
/**
 * Disables the block editor site-wide and restores the classic editor
 *
 * @package Lemur\Core
 */

declare(strict_types=1);

namespace Lemur\Core;

class DisableGutenberg
{
    public static function init(): void
    {
        add_filter('use_block_editor_for_post', '__return_false', 100);
        add_filter('use_block_editor_for_post_type', '__return_false', 100);

        add_filter('use_widgets_block_editor', '__return_false');
        add_action('admin_enqueue_scripts', [self::class, 'dequeueGutenbergStyles'], 100);
        add_action('wp_enqueue_scripts', [self::class, 'dequeueBlockStyles'], 100);
        add_action('wp_footer', [self::class, 'removeInlineStyles'], 100);
        add_filter('body_class', [self::class, 'removeBlockBodyClasses']);

        // Late priority: core and plugins register these features on init first.
        add_action('init', [self::class, 'removeBlockFeatures'], 100);
    }

    public static function removeBlockFeatures(): void
    {
        remove_theme_support('core-block-patterns');
        remove_action('enqueue_block_editor_assets', 'wp_enqueue_editor_block_directory_assets');
        remove_action('wp_body_open', 'wp_global_styles_render_svg_filters');
    }

    public static function dequeueGutenbergStyles(): void
    {
        wp_dequeue_style('wp-block-library');
        wp_dequeue_style('wp-block-library-theme');
    }

    public static function dequeueBlockStyles(): void
    {
        wp_dequeue_style('wp-block-library');
        wp_dequeue_style('wp-block-library-theme');
        wp_dequeue_style('wc-blocks-style');
        wp_dequeue_style('global-styles');
        wp_dequeue_style('classic-theme-styles');
    }

    /**
     * Core enqueues these styles late, so they are dequeued again in the footer.
     */
    public static function removeInlineStyles(): void
    {
        wp_dequeue_style('global-styles');
        wp_dequeue_style('core-block-supports');
    }

    /**
     * @param string[] $classes
     * @return string[]
     */
    public static function removeBlockBodyClasses(array $classes): array
    {
        return array_filter($classes, function ($class) {
            return !str_starts_with($class, 'wp-block-');
        });
    }
}
