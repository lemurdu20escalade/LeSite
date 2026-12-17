<?php
/**
 * Sign-in screen: document
 *
 * A complete page of its own, without wp_head(): nothing here loads a core
 * script or stylesheet.
 *
 * @var string|null          $style_uri
 * @var string               $form_template
 * @var array<string, mixed> $context
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Auth\LoginScreen;
use Lemur\Fields\ThemeOptions;

$site_name = get_bloginfo('name');
$logo_id = lemur_get_logo_id();
$wordmark_id = (int) lemur_get_option(ThemeOptions::FIELD_WORDMARK);
$wordmark = $wordmark_id > 0 ? wp_get_attachment_image($wordmark_id, 'medium', false, [
    'class' => 'auth__wordmark',
    'alt' => '',
    'loading' => 'eager',
]) : '';
$icon_url = get_site_icon_url(32);
$photo_id = (int) carbon_get_theme_option('home_hero_image');
$tagline = (string) carbon_get_theme_option('home_hero_subtitle');
?>
<!doctype html>
<html lang="<?php echo esc_attr(get_bloginfo('language')); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo esc_html(sprintf('%s | %s', __('Connexion', 'lemur'), $site_name)); ?></title>
    <?php if ($style_uri !== null) : ?>
        <link rel="stylesheet" href="<?php echo esc_url($style_uri); ?>">
    <?php endif; ?>
    <?php if ($icon_url !== '') : ?>
        <link rel="icon" href="<?php echo esc_url($icon_url); ?>">
    <?php endif; ?>
</head>
<body class="auth">
    <header class="auth__poster">
        <?php
        if ($photo_id > 0) {
            echo wp_get_attachment_image($photo_id, 'lemur-hero', false, [
                'class' => 'auth__photo',
                'alt' => '',
                'sizes' => '(min-width: 60rem) 60vw, 100vw',
                'loading' => 'eager',
            ]);
        }
        ?>
        <a class="auth__brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr($site_name); ?> - <?php esc_attr_e('Accueil', 'lemur'); ?>">
            <?php
            if ($logo_id) {
                echo wp_get_attachment_image($logo_id, 'medium', false, [
                    'class' => 'auth__logo',
                    'alt' => '',
                    'loading' => 'eager',
                ]);
            }
            ?>
            <?php if ($wordmark !== '') : ?>
                <?php echo $wordmark; ?>
            <?php else : ?>
                <span class="auth__brand-name"><?php echo esc_html($site_name); ?></span>
            <?php endif; ?>
        </a>
        <?php if ($tagline !== '') : ?>
            <p class="auth__tagline"><?php echo esc_html($tagline); ?></p>
        <?php endif; ?>
    </header>

    <main class="auth__panel">
        <form class="auth__form" method="post">
            <?php if ($login_nonce_action !== null) {
                wp_nonce_field($login_nonce_action, LoginScreen::NONCE_FIELD, false);
            } ?>
            <?php require $form_template; ?>
        </form>

        <a class="auth__back" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Retour au site', 'lemur'); ?></a>
    </main>
</body>
</html>
