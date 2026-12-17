<?php
/**
 * Block: Licence Découverte
 *
 * Displays information about trial/discovery membership.
 *
 * @package Lemur
 */

declare(strict_types=1);

$data = lemur_get_block_data();

$title = trim((string) ($data['title'] ?? ''));
$text = trim((string) ($data['text'] ?? ''));

if ($title === '' && $text === '') {
    return;
}

$mentions = array_filter(array_map('trim', explode("\n", (string) ($data['mentions'] ?? ''))));
$min_price = trim((string) ($data['min_price'] ?? ''));
if ($min_price !== '') {
    /* translators: %s: minimum price */
    $mentions[] = sprintf(__('Prix libre (minimum %s)', 'lemur'), $min_price);
}
$note = trim((string) ($data['note'] ?? ''));
$contact_page = (int) ($data['contact_page'][0]['id'] ?? 0);
$contact_url = $contact_page > 0
    ? (get_post_status($contact_page) === 'publish' ? get_permalink($contact_page) : null)
    : lemur_get_page_permalink('contact');
?>

<section class="block-licence-decouverte">
    <div class="container">
        <div class="decouverte-card frame">
            <div class="decouverte-card__content">
                <?php if ($title !== '') : ?>
                    <h2 class="decouverte-card__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
                <?php if ($text !== '') : ?>
                    <p class="decouverte-card__text"><?php echo esc_html($text); ?></p>
                <?php endif; ?>
                <?php if ($mentions !== []) : ?>
                    <ul class="decouverte-card__list">
                        <?php foreach ($mentions as $mention) : ?>
                            <li>
                                <?php lemur_the_ui_icon('check', ['width' => 18, 'height' => 18]); ?>
                                <?php echo esc_html($mention); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <?php if ($contact_url) : ?>
                <div class="decouverte-card__action">
                    <a href="<?php echo esc_url($contact_url); ?>" class="btn btn--primary btn--lg">
                        <?php esc_html_e('Nous contacter', 'lemur'); ?>
                    </a>
                    <?php if ($note !== '') : ?>
                        <p class="decouverte-card__note"><?php echo esc_html($note); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
