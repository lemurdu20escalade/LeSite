<?php
/**
 * Federation link component
 *
 * Prints the federation acronym or its wordmark, linked when a URL is set.
 *
 * @package Lemur
 *
 * @var array $args {
 *     @type string $class           CSS classes of the link. Default none
 *     @type bool   $strong          Wrap the text acronym in <strong>. Default false
 *     @type string $wordmark_class  CSS class for the federation wordmark. Default none
 *     @type string $loading        How to load the image. Default lazy
 * }
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use Lemur\Club\Federation;

$federation = Federation::get();

if ($federation['acronym'] === '') {
    return;
}

$wordmark_class = (string) ($args['wordmark_class'] ?? '');
$acronym = '';
if ($wordmark_class !== '' && $federation['wordmark_id'] > 0) {
    $acronym = wp_get_attachment_image($federation['wordmark_id'], 'full', false, [
        'class' => $wordmark_class,
        'alt' => $federation['acronym'],
        'loading' => $args['loading'] ?? 'lazy',
    ]);
}
if ($acronym === '') {
    $acronym = esc_html($federation['acronym']);
    if (!empty($args['strong'])) {
        $acronym = '<strong>' . $acronym . '</strong>';
    }
}

if ($federation['url'] === '') {
    echo $acronym; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above
    return;
}

$class = (string) ($args['class'] ?? '');
?>
<a
    href="<?php echo esc_url($federation['url']); ?>"
    <?php if ($class !== '') : ?>
        class="<?php echo esc_attr($class); ?>"
    <?php endif; ?>
    <?php echo lemur_external_link_attrs(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attributes ?>
>
    <?php echo $acronym; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above ?>
    <?php echo lemur_external_link_label(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper ?>
</a>
