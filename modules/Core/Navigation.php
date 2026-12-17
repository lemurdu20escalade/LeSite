<?php
/**
 * Theme navigation menus
 *
 * @package Lemur\Core
 */

declare(strict_types=1);

namespace Lemur\Core;

class Navigation
{
    public const LOCATIONS = [
        'primary' => 'Menu principal',
        'footer'  => 'Menu pied de page',
    ];

    /**
     * Runs from Theme::init() on after_setup_theme, so menus are registered
     * directly rather than through another hook.
     */
    public static function init(): void
    {
        self::registerMenus();
    }

    public static function registerMenus(): void
    {
        register_nav_menus(
            array_map(
                static fn(string $label): string => __($label, 'lemur'),
                self::LOCATIONS
            )
        );
    }

    /**
     * @param array<string, mixed> $args Additional wp_nav_menu arguments
     */
    public static function render(string $location, array $args = []): void
    {
        $defaults = [
            'theme_location' => $location,
            'container'      => 'nav',
            'container_class' => 'navigation navigation--' . $location,
            'menu_class'     => 'navigation__list',
            'fallback_cb'    => false,
        ];

        wp_nav_menu(array_merge($defaults, $args));
    }
}
