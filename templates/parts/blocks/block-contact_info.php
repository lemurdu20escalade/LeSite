<?php
/**
 * Block: Contact Info
 *
 * Contact information from theme options.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Club\Places;
use Lemur\Club\Schedule;

$data = lemur_get_block_data();

$title = $data['title'] ?? __('Contact', 'lemur');
$show_map = !empty($data['show_map']);
$show_hours = !empty($data['show_hours']);
$show_transport = !empty($data['show_transport']);
$custom_content = $data['custom_content'] ?? '';

$block_id = 'contact-' . lemur_get_block_index();

$address = lemur_get_contact('address');
$phone = lemur_get_contact('phone');
$email = lemur_get_contact('email');
$maps_url = lemur_get_contact('maps_url');
$main_place = Places::main();
$hours_lines = $main_place ? Schedule::groupedLines($main_place[Places::KEY_SLOTS]) : [];
$transport_lines = lemur_get_transport_lines();
?>

<section id="<?php echo esc_attr($block_id); ?>" class="block-contact">
    <div class="block-contact__container container">
        <?php if ($title) : ?>
            <h2 class="block-contact__title"><?php echo esc_html($title); ?></h2>
        <?php endif; ?>

        <div class="block-contact__grid">
            <div class="block-contact__info">
                <?php if ($address) : ?>
                    <div class="block-contact__item">
                        <?php lemur_the_ui_icon('location', ['width' => 24, 'height' => 24, 'class' => 'block-contact__icon']); ?>
                        <div class="block-contact__item-content">
                            <h3 class="block-contact__item-title"><?php esc_html_e('Adresse', 'lemur'); ?></h3>
                            <?php if ($maps_url) : ?>
                                <a href="<?php echo esc_url($maps_url); ?>" target="_blank" rel="noopener noreferrer">
                                    <?php echo nl2br(esc_html($address)); ?>
                                </a>
                            <?php else : ?>
                                <p><?php echo nl2br(esc_html($address)); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($phone) : ?>
                    <div class="block-contact__item">
                        <?php lemur_the_ui_icon('phone', ['width' => 24, 'height' => 24, 'class' => 'block-contact__icon']); ?>
                        <div class="block-contact__item-content">
                            <h3 class="block-contact__item-title"><?php esc_html_e('Téléphone', 'lemur'); ?></h3>
                            <a href="tel:<?php echo esc_attr(lemur_format_phone_link($phone)); ?>">
                                <?php echo esc_html($phone); ?>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($email) : ?>
                    <div class="block-contact__item">
                        <div class="block-contact__item-content">
                            <h3 class="block-contact__item-title"><?php esc_html_e('E-mail', 'lemur'); ?></h3>
                            <?php lemur_the_email($email, null, ['inline' => true]); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($show_transport && !empty($transport_lines)) : ?>
                    <div class="block-contact__item block-contact__item--transport">
                        <?php lemur_the_ui_icon('tram-front', ['width' => 24, 'height' => 24, 'class' => 'block-contact__icon']); ?>
                        <div class="block-contact__item-content">
                            <h3 class="block-contact__item-title"><?php esc_html_e('Accès', 'lemur'); ?></h3>
                            <div class="transport-lines">
                                <?php foreach ($transport_lines as $line) : ?>
                                    <div class="transport-line">
                                        <span class="transport-badge transport-badge--<?php echo esc_attr($line['type']); ?>">
                                            <span class="transport-badge__icon"><?php echo lemur_transport_icon($line['type']); ?></span>
                                            <span class="transport-badge__line" data-line="<?php echo esc_attr($line['line']); ?>">
                                                <?php echo esc_html($line['line']); ?>
                                            </span>
                                        </span>
                                        <?php if (!empty($line['station'])) : ?>
                                            <span class="transport-line__station"><?php echo esc_html($line['station']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($show_hours && !empty($hours_lines)) : ?>
                <div class="block-contact__hours">
                    <h3 class="block-contact__hours-title"><?php esc_html_e('Horaires', 'lemur'); ?></h3>
                    <div class="block-contact__hours-content prose">
                        <p><?php echo implode('<br>', array_map('esc_html', $hours_lines)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each line escaped ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($custom_content) : ?>
                <div class="block-contact__custom prose">
                    <?php echo wp_kses_post($custom_content); ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($show_map && $maps_url) : ?>
            <div class="block-contact__map">
                <a
                    href="<?php echo esc_url($maps_url); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn btn--outline"
                >
                    <?php esc_html_e('Voir sur la carte', 'lemur'); ?>
                    <?php lemur_the_ui_icon('external-link', ['width' => 16, 'height' => 16]); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>
