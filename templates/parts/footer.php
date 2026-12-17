<?php
/**
 * Site footer: contact details, opening hours and navigation.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Club\Federation;
use Lemur\Club\Places;
use Lemur\Club\Schedule;

$address = lemur_get_contact('address');
$phone = lemur_get_contact('phone');
$email = lemur_get_contact('email');
$maps_url = lemur_get_contact('maps_url');
$main_place = Places::main();
$hours_lines = $main_place ? Schedule::groupedLines($main_place[Places::KEY_SLOTS]) : [];
$federation = Federation::get();
$social_urls = lemur_get_social_urls();
$transport_lines = lemur_get_transport_lines();

$wordmark_id = (int) lemur_get_option(\Lemur\Fields\ThemeOptions::FIELD_WORDMARK);

$logo_id = lemur_get_logo_id('footer') ?: lemur_get_logo_id();
?>

<footer class="site-footer">
    <?php // Shifted on scroll (_footer-reveal.css): it carries the whole footer height. ?>
    <div class="site-footer__body">
        <?php // Two flat bands on the same four columns: identity and navigation, then the practical details. ?>
        <div class="site-footer__container container">

            <div class="site-footer__col site-footer__col--brand">
                <p class="site-footer__brand">
                    <?php
                    // The name is spelled out next to it, so the logo is decorative here.
                    if ($logo_id) {
                        echo wp_get_attachment_image($logo_id, 'medium', false, [
                            'class' => 'site-footer__logo',
                            'alt' => '',
                            'loading' => 'lazy',
                        ]);
                    }
                    ?>
                    <span class="site-footer__identity">
                        <?php if ($wordmark_id > 0) : ?>
                            <?php
                            // The drawn name stands for the written one: it carries it as its text alternative.
                            echo wp_get_attachment_image($wordmark_id, 'medium', false, [
                                'class' => 'site-footer__wordmark',
                                'alt' => get_bloginfo('name'),
                                'loading' => 'lazy',
                            ]);
                            ?>
                        <?php else : ?>
                            <span class="site-footer__logo-text"><?php echo esc_html(get_bloginfo('name')); ?></span>
                        <?php endif; ?>
                        <?php if (get_bloginfo('description')) : ?>
                            <span class="site-footer__tagline"><?php echo esc_html(get_bloginfo('description')); ?></span>
                        <?php endif; ?>
                    </span>
                </p>
            </div>

            <nav class="site-footer__col site-footer__col--nav" aria-label="<?php esc_attr_e('Pages du site', 'lemur'); ?>">
                <?php
                wp_nav_menu([
                    'theme_location' => 'footer',
                    'container' => false,
                    'menu_class' => 'site-footer__menu',
                    'fallback_cb' => false,
                    'depth' => 1,
                ]);
                ?>
            </nav>

            <div class="site-footer__col site-footer__col--join">
                <?php
                get_template_part('templates/parts/components/adhesion-button', null, [
                    'class' => 'btn btn--inverse btn--sm site-footer__cta',
                    'short' => true,
                ]);
                ?>
            </div>
        </div>

        <div class="site-footer__container container">

            <div class="site-footer__col site-footer__col--contact">
                <h2 class="site-footer__title"><?php esc_html_e('Contact', 'lemur'); ?></h2>

                <address class="site-footer__address">
                    <?php if ($address) : ?>
                        <p class="site-footer__address-item">
                            <?php echo lemur_ui_icon('location', ['class' => 'site-footer__icon']); ?>
                            <span>
                                <?php if ($maps_url) : ?>
                                    <a href="<?php echo esc_url($maps_url); ?>" target="_blank" rel="noopener noreferrer">
                                        <?php echo nl2br(esc_html($address)); ?>
                                    </a>
                                <?php else : ?>
                                    <?php echo nl2br(esc_html($address)); ?>
                                <?php endif; ?>
                            </span>
                        </p>
                    <?php endif; ?>

                    <?php if ($phone) : ?>
                        <p class="site-footer__address-item">
                            <?php echo lemur_ui_icon('phone', ['class' => 'site-footer__icon']); ?>
                            <a href="tel:<?php echo esc_attr(lemur_format_phone_link($phone)); ?>">
                                <?php echo esc_html($phone); ?>
                            </a>
                        </p>
                    <?php endif; ?>

                    <?php if ($email) : ?>
                        <p class="site-footer__address-item site-footer__address-item--email">
                            <?php lemur_the_email($email); ?>
                        </p>
                    <?php endif; ?>
                </address>
            </div>

            <div class="site-footer__col site-footer__col--access">
                <?php if (!empty($transport_lines)) : ?>
                    <h2 class="site-footer__title"><?php esc_html_e('Accès', 'lemur'); ?></h2>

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
                <?php endif; ?>
            </div>

            <div class="site-footer__col site-footer__col--hours">
                <h2 class="site-footer__title"><?php esc_html_e('Horaires', 'lemur'); ?></h2>

                <?php if (!empty($hours_lines)) : ?>
                    <div class="site-footer__hours">
                        <p><?php echo implode('<br>', array_map('esc_html', $hours_lines)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each line escaped ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="site-footer__col site-footer__col--federation">
                <h2 class="site-footer__title"><?php esc_html_e('Fédération', 'lemur'); ?></h2>

                <?php if ($federation['acronym'] !== '') : ?>
                    <p class="site-footer__affiliation">
                        <?php echo esc_html($federation['lead']); ?>
                        <?php get_template_part('templates/parts/components/federation-link', null, [
                            'strong' => true,
                            'wordmark_class' => 'site-footer__fsgt-wordmark',
                        ]); ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($social_urls)) : ?>
                    <div class="site-footer__social">
                        <?php foreach ($social_urls as $network => $url) : ?>
                            <?php
                            $social_labels = [
                                'facebook'  => __('Suivez-nous sur Facebook (ouvre dans un nouvel onglet)', 'lemur'),
                                'instagram' => __('Suivez-nous sur Instagram (ouvre dans un nouvel onglet)', 'lemur'),
                                'youtube'   => __('Regardez nos vidéos sur YouTube (ouvre dans un nouvel onglet)', 'lemur'),
                            ];
                            ?>
                            <a
                                href="<?php echo esc_url($url); ?>"
                                class="site-footer__social-link site-footer__social-link--<?php echo esc_attr($network); ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="<?php echo esc_attr($social_labels[$network] ?? ucfirst($network)); ?>"
                            >
                                <?php if ($network === 'facebook') : ?>
                                    <svg class="site-footer__social-icon" width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
                                    </svg>
                                <?php elseif ($network === 'instagram') : ?>
                                    <svg class="site-footer__social-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <rect x="2" y="2" width="20" height="20" rx="5" ry="5"/>
                                        <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/>
                                        <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>
                                    </svg>
                                <?php elseif ($network === 'youtube') : ?>
                                    <svg class="site-footer__social-icon" width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/>
                                        <polygon class="site-footer__youtube-play" points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/>
                                    </svg>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="site-footer__bottom">
            <div class="site-footer__bottom-container container">
                <p class="site-footer__copyright">
                    &copy; <?php echo esc_html(gmdate('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?>.
                </p>

                <nav class="site-footer__legal" aria-label="<?php esc_attr_e('Liens légaux', 'lemur'); ?>">
                    <?php if (get_privacy_policy_url()) : ?>
                        <a href="<?php echo esc_url(get_privacy_policy_url()); ?>">
                            <?php esc_html_e('Politique de confidentialité', 'lemur'); ?>
                        </a>
                    <?php endif; ?>

                    <?php
                    $mentions_page = lemur_get_page_by_path('mentions-legales');
                    if ($mentions_page) :
                        ?>
                        <a href="<?php echo esc_url(get_permalink($mentions_page)); ?>">
                            <?php esc_html_e('Mentions légales', 'lemur'); ?>
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
    </div>
</footer>
