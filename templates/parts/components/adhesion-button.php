<?php
/**
 * Membership button component
 *
 * The shared link to the membership information or, on that page, its form.
 *
 * @package Lemur
 *
 * @var array $args {
 *     @type string $class     CSS classes of the link
 *     @type bool   $short     Use the short label (header, footer). Default false
 *     @type bool   $form      Link directly to the configured form
 *     @type string $label     Override the configured label
 *     @type string $icon      Name of a UI icon printed after the label. Default none
 *     @type array  $icon_args Arguments of the icon
 * }
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use Lemur\Club\Membership;

$button = Membership::button();

if ($button === null) {
    return;
}

$form = !empty($args['form']);
$url = $form ? $button['url'] : lemur_get_page_permalink('nous-rejoindre');
if ($url === null) {
    return;
}

$label = $args['label'] ?? (empty($args['short']) ? $button['label'] : $button['short_label']);
$new_tab = $form && $button['new_tab'];
$icon = (string) ($args['icon'] ?? '');
?>
<a
    href="<?php echo esc_url($url); ?>"
    class="<?php echo esc_attr((string) ($args['class'] ?? '')); ?>"
    <?php echo $new_tab ? lemur_external_link_attrs() : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attributes ?>
>
    <?php echo esc_html($label); ?>
    <?php
    if ($icon !== '') {
        lemur_the_ui_icon($icon, (array) ($args['icon_args'] ?? []));
    }
    if ($new_tab) {
        echo lemur_external_link_label(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper
    }
    ?>
</a>
