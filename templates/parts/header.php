<?php
/**
 * Header Template Part
 *
 * Site header: logo and name, primary navigation, membership button,
 * and the toggle panel that replaces the navigation under 1024px.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\ThemeOptions;

$member_page = get_page_by_path('espace-membre');
$member_link = $member_page ? get_permalink($member_page) : home_url('/espace-membre/');
$wordmark_id = (int) lemur_get_option(ThemeOptions::FIELD_WORDMARK);
$show_member_button = is_user_logged_in() && empty(lemur_get_option(ThemeOptions::FIELD_MEMBER_BUTTON_HIDDEN));
?>

<header
    class="site-header"
    x-data="siteHeader()"
    x-bind="headerBindings"
    role="banner"
>
    <div class="site-header__container container">

        <a
            href="<?php echo esc_url(home_url('/')); ?>"
            class="site-header__logo"
            aria-label="<?php echo esc_attr(get_bloginfo('name')); ?> - <?php esc_attr_e('Accueil', 'lemur'); ?>"
        >
            <?php
            $logo_id = lemur_get_logo_id();
            if ($logo_id) {
                echo wp_get_attachment_image($logo_id, 'medium', false, [
                    'class' => 'site-header__logo-img',
                    'alt' => '',
                    'loading' => 'eager',
                ]);
            }
            ?>
            <?php if ($wordmark_id > 0) : ?>
                <?php
                // The link is already named by its aria-label: the drawn name is decorative.
                echo wp_get_attachment_image($wordmark_id, 'medium', false, [
                    'class' => 'site-header__wordmark',
                    'alt' => '',
                    'loading' => 'eager',
                ]);
                ?>
            <?php else : ?>
                <span class="site-header__logo-text"><?php echo esc_html(get_bloginfo('name')); ?></span>
            <?php endif; ?>
        </a>

        <nav
            id="main-navigation"
            class="site-header__nav"
            aria-label="<?php esc_attr_e('Navigation principale', 'lemur'); ?>"
        >
            <?php
            wp_nav_menu([
                'theme_location' => 'primary',
                'container' => false,
                'menu_class' => 'nav-menu',
                'menu_id' => 'primary-menu',
                'fallback_cb' => false,
                'walker' => new \Lemur\Core\NavigationWalker(),
            ]);
            ?>
        </nav>

        <div class="site-header__actions">
            <?php
            get_template_part('templates/parts/components/adhesion-button', null, [
                'class' => 'btn btn--primary site-header__cta',
                'short' => true,
            ]);
            ?>

            <?php if ($show_member_button) : ?>
                <a
                    href="<?php echo esc_url($member_link); ?>"
                    class="btn btn--secondary btn--sm site-header__member-btn"
                >
                    <?php esc_html_e('Espace membre', 'lemur'); ?>
                </a>
            <?php endif; ?>
        </div>

        <button
            class="site-header__burger"
            type="button"
            x-ref="burger"
            x-on:click="mobileMenuOpen = !mobileMenuOpen"
            aria-expanded="false"
            x-bind:aria-expanded="mobileMenuOpen.toString()"
            aria-controls="mobile-menu"
            aria-label="<?php esc_attr_e('Ouvrir le menu', 'lemur'); ?>"
            x-bind:aria-label="mobileMenuOpen ? '<?php echo esc_js(__('Fermer le menu', 'lemur')); ?>' : '<?php echo esc_js(__('Ouvrir le menu', 'lemur')); ?>'"
        >
            <?php lemur_the_ui_icon('menu', ['width' => 24, 'height' => 24, 'class' => 'site-header__burger-open']); ?>
            <?php lemur_the_ui_icon('x', ['width' => 24, 'height' => 24, 'class' => 'site-header__burger-close']); ?>
        </button>
    </div>

    <div
        id="mobile-menu"
        class="site-header__mobile-menu"
        x-show="mobileMenuOpen"
        x-transition:enter="mobile-menu-enter"
        x-transition:enter-start="mobile-menu-enter-start"
        x-transition:enter-end="mobile-menu-enter-end"
        x-transition:leave="mobile-menu-leave"
        x-transition:leave-start="mobile-menu-leave-start"
        x-transition:leave-end="mobile-menu-leave-end"
        x-cloak
    >
        <nav aria-label="<?php esc_attr_e('Menu mobile', 'lemur'); ?>">
            <?php
            wp_nav_menu([
                'theme_location' => 'primary',
                'container' => false,
                'menu_class' => 'mobile-nav-menu',
                'fallback_cb' => false,
                'depth' => 2,
            ]);
            ?>
        </nav>

        <div class="mobile-nav-actions">
            <?php
            get_template_part('templates/parts/components/adhesion-button', null, [
                'class' => 'btn btn--primary btn--block',
                'short' => true,
            ]);
            ?>

            <?php if ($show_member_button) : ?>
                <a
                    href="<?php echo esc_url($member_link); ?>"
                    class="btn btn--secondary btn--block"
                >
                    <?php esc_html_e('Espace membre', 'lemur'); ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
