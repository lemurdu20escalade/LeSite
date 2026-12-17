<?php
/**
 * Sign-out confirmation, when the sign-out link came without its nonce
 *
 * @var array<string, mixed> $context
 *
 * @package Lemur
 */

declare(strict_types=1);
?>
<h1 class="auth__title"><?php esc_html_e('Se déconnecter ?', 'lemur'); ?></h1>

<?php if ($context['error'] !== '') : ?>
    <p class="auth__message auth__message--error" role="alert"><?php echo esc_html($context['error']); ?></p>
<?php elseif ($context['notice'] !== '') : ?>
    <p class="auth__message" role="status"><?php echo esc_html($context['notice']); ?></p>
<?php endif; ?>

<input type="hidden" name="action" value="logout">
<?php wp_nonce_field('log-out', '_wpnonce', false); ?>

<button class="auth__submit" type="submit"><?php esc_html_e('Se déconnecter', 'lemur'); ?></button>
