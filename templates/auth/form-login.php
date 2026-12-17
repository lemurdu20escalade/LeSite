<?php
/**
 * Sign-in form
 *
 * @var array<string, mixed> $context
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\ThemeOptions;

$hint = trim((string) lemur_get_option(ThemeOptions::FIELD_LOGIN_HINT, ''));
$galetteLoginUrl = function_exists('lemur_galette_local_login_url')
    ? lemur_galette_local_login_url($context['redirect_to'])
    : '';
$nativeMemberLogin = lemur_allows_wp_login();
?>
<h1 class="auth__title"><?php esc_html_e('Connexion', 'lemur'); ?></h1>

<?php if ($context['error'] !== '') : ?>
    <p class="auth__message auth__message--error" id="auth-error" role="alert"><?php echo esc_html($context['error']); ?></p>
<?php elseif ($context['notice'] !== '') : ?>
    <p class="auth__message" role="status"><?php echo esc_html($context['notice']); ?></p>
<?php endif; ?>

<?php if ($galetteLoginUrl !== '') : ?>
    <a class="auth__back" href="<?php echo esc_url($galetteLoginUrl); ?>">
        <?php esc_html_e('Se connecter avec Galette', 'lemur'); ?>
    </a>
<?php elseif (!$nativeMemberLogin && $context['error'] === '' && $context['notice'] === '') : ?>
    <p class="auth__message"><?php esc_html_e('La connexion avec Galette est momentanément indisponible.', 'lemur'); ?></p>
<?php endif; ?>

<?php if (!$nativeMemberLogin) : ?>
    <p class="auth__hint"><?php esc_html_e('Pour l’espace membre, utilisez Galette. Le formulaire WordPress reste accessible à l’administration.', 'lemur'); ?></p>
<?php endif; ?>

<p class="auth__field">
    <label for="auth-login"><?php esc_html_e('Identifiant ou adresse e-mail', 'lemur'); ?></label>
    <input id="auth-login" name="log" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" value="<?php echo esc_attr($context['login']); ?>"<?php echo $context['error'] !== '' ? ' aria-invalid="true" aria-describedby="auth-error"' : ''; ?> required<?php echo $galetteLoginUrl === '' ? ' autofocus' : ''; ?>>
</p>

<p class="auth__field">
    <label for="auth-password"><?php esc_html_e('Mot de passe', 'lemur'); ?></label>
    <input id="auth-password" name="pwd" type="password" autocomplete="current-password"<?php echo $context['error'] !== '' ? ' aria-invalid="true" aria-describedby="auth-error"' : ''; ?> required>
</p>

<p class="auth__check">
    <input id="auth-remember" name="rememberme" type="checkbox" value="1">
    <label for="auth-remember"><?php esc_html_e('Rester connecté sur cet appareil', 'lemur'); ?></label>
</p>

<input type="hidden" name="redirect_to" value="<?php echo esc_attr($context['redirect_to']); ?>">

<button class="auth__submit" type="submit"><?php esc_html_e('Se connecter', 'lemur'); ?></button>

<?php if ($hint !== '') : ?>
    <p class="auth__hint"><?php echo esc_html($hint); ?></p>
<?php endif; ?>
