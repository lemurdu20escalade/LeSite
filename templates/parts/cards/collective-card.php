<?php
/**
 * Row of a collective in the directory table, stacked as a card under 1024px.
 *
 * Expects $args['collective'] (WP_Post) and $args['domain'] (string).
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\CustomPostTypes\Collectives;

$collective = $args['collective'];
$domain = $args['domain'];

$description = trim(wp_strip_all_tags((string) carbon_get_post_meta($collective->ID, Collectives::FIELD_DESCRIPTION)));
$contact = Collectives::contact($collective->ID);
$mailing_list = $contact['list'];
$list_address = $contact['list_address'];

$role_class = 'collectifs-table__cell collectifs-table__cell--role';
$list_class = 'collectifs-table__cell collectifs-table__cell--list';
if ($description === '') {
    $role_class .= ' collectifs-table__cell--empty';
}
if ($mailing_list === '') {
    $list_class .= ' collectifs-table__cell--empty';
}
?>
<tr class="collectifs-table__row">
    <th scope="row" class="collectifs-table__cell collectifs-table__cell--name">
        <a href="<?php echo esc_url(get_permalink($collective)); ?>" class="collectifs-table__link"><?php echo esc_html(get_the_title($collective)); ?></a>
    </th>
    <td class="collectifs-table__cell collectifs-table__cell--domain">
        <span class="pill"><?php echo esc_html($domain); ?></span>
    </td>
    <td class="<?php echo esc_attr($role_class); ?>" data-label="<?php esc_attr_e('Rôle', 'lemur'); ?>">
        <?php echo esc_html($description); ?>
    </td>
    <td class="<?php echo esc_attr($list_class); ?>" data-label="<?php esc_attr_e('Liste', 'lemur'); ?>">
        <?php
        if ($list_address !== '') {
            lemur_the_email($list_address, strstr($list_address, '@', true) . '@', ['inline' => true]);
        } elseif ($mailing_list !== '') {
            echo esc_html($mailing_list . '@');
        }
        ?>
    </td>
</tr>
