<?php
/**
 * Primary menu as a plain list of links. Top-level entries with children
 * get a disclosure button next to their link (the link stays clickable).
 *
 * @package Lemur\Core
 */

declare(strict_types=1);

namespace Lemur\Core;

use Walker_Nav_Menu;

class NavigationWalker extends Walker_Nav_Menu
{
    private const SUBMENU_ID_PREFIX = 'submenu-';

    /**
     * ID of the last top-level item with children: start_lvl() does not
     * receive the parent item, yet the list needs the id the button controls.
     */
    private int $openParentId = 0;

    /**
     * @param string   $output Used to append additional content (passed by reference).
     * @param int      $depth  Depth of menu item.
     * @param \stdClass|null $args   An object of wp_nav_menu() arguments.
     */
    public function start_lvl(&$output, $depth = 0, $args = null): void
    {
        $indent = str_repeat("\t", $depth);
        $atts = ['class' => 'sub-menu'];

        if ($depth === 0) {
            $atts['id'] = self::SUBMENU_ID_PREFIX . $this->openParentId;
        }

        $output .= "\n{$indent}<ul" . $this->buildAttributes($atts) . ">\n";
    }

    /**
     * @param string   $output Used to append additional content (passed by reference).
     * @param int      $depth  Depth of menu item.
     * @param \stdClass|null $args   An object of wp_nav_menu() arguments.
     */
    public function end_lvl(&$output, $depth = 0, $args = null): void
    {
        $indent = str_repeat("\t", $depth);
        $output .= "{$indent}</ul>\n";
    }

    /**
     * @param string   $output Used to append additional content (passed by reference).
     * @param \WP_Post $item   Menu item data object.
     * @param int      $depth  Depth of menu item.
     * @param \stdClass|null $args   An object of wp_nav_menu() arguments.
     * @param int      $id     Current item ID.
     */
    public function start_el(&$output, $item, $depth = 0, $args = null, $id = 0): void
    {
        $args = $args ?? new \stdClass();
        $indent = ($depth > 0) ? str_repeat("\t", $depth) : '';

        $classes = empty($item->classes) ? [] : (array) $item->classes;
        $hasSubmenu = $depth === 0 && in_array('menu-item-has-children', $classes, true);

        $output .= "{$indent}<li" . $this->buildAttributes([
            'class' => $this->itemClasses($item, $classes, $depth, $hasSubmenu),
        ]) . '>';

        $title = apply_filters('the_title', $item->title, $item->ID);
        $title = apply_filters('nav_menu_item_title', $title, $item, $args, $depth);

        $itemOutput = $args->before ?? '';
        $itemOutput .= '<a' . $this->buildAttributes($this->linkAttributes($item)) . '>';
        $itemOutput .= ($args->link_before ?? '') . esc_html($title) . ($args->link_after ?? '');
        $itemOutput .= '</a>';

        if ($hasSubmenu) {
            $this->openParentId = (int) $item->ID;
            $itemOutput .= $this->submenuToggle((string) $title);
        }

        $itemOutput .= $args->after ?? '';

        $output .= apply_filters('walker_nav_menu_start_el', $itemOutput, $item, $depth, $args);
    }

    /**
     * @param string   $output Used to append additional content (passed by reference).
     * @param \WP_Post $item   Menu item data object.
     * @param int      $depth  Depth of menu item.
     * @param \stdClass|null $args   An object of wp_nav_menu() arguments.
     */
    public function end_el(&$output, $item, $depth = 0, $args = null): void
    {
        $output .= "</li>\n";
    }

    /**
     * @param \WP_Post      $item
     * @param array<string> $classes WordPress classes of the item
     */
    private function itemClasses($item, array $classes, int $depth, bool $hasSubmenu): string
    {
        $classes[] = 'nav-menu__item';

        if ($depth === 0) {
            $classes[] = 'nav-menu__item--top';
        }
        if ($hasSubmenu) {
            $classes[] = 'has-submenu';
        }
        if ($item->current ?? false) {
            $classes[] = 'is-active';
        }
        if (($item->current_item_parent ?? false) || ($item->current_item_ancestor ?? false)) {
            $classes[] = 'is-active-parent';
        }

        return implode(' ', array_filter($classes));
    }

    /**
     * @param \WP_Post $item
     * @return array<string, string>
     */
    private function linkAttributes($item): array
    {
        $atts = [
            'href' => !empty($item->url) ? $item->url : '',
            'class' => 'nav-menu__link',
        ];

        if ($item->current ?? false) {
            $atts['aria-current'] = 'page';
        }

        if (!empty($item->target) && $item->target === '_blank') {
            $atts['target'] = '_blank';
            $atts['rel'] = 'noopener noreferrer';
        }

        return $atts;
    }

    /**
     * Disclosure button; site-header.js keeps aria-expanded in sync.
     */
    private function submenuToggle(string $parentTitle): string
    {
        $attributes = $this->buildAttributes([
            'type' => 'button',
            'class' => 'nav-menu__toggle',
            'aria-expanded' => 'false',
            'aria-controls' => self::SUBMENU_ID_PREFIX . $this->openParentId,
            'aria-label' => sprintf(
                /* translators: %s: parent menu item title */
                __('Sous-menu de %s', 'lemur'),
                wp_strip_all_tags($parentTitle)
            ),
        ]);

        $chevron = lemur_ui_icon('chevron-down', [
            'width' => 16,
            'height' => 16,
            'class' => 'nav-menu__chevron',
        ]);

        return '<button' . $attributes . '>' . $chevron . '</button>';
    }

    /**
     * @param array<string, string|null> $atts Empty and null values are skipped
     */
    private function buildAttributes(array $atts): string
    {
        $attributes = '';
        foreach ($atts as $attr => $value) {
            if ($value !== null && $value !== '') {
                $attributes .= ' ' . esc_attr($attr) . '="' . esc_attr($value) . '"';
            }
        }
        return $attributes;
    }
}
