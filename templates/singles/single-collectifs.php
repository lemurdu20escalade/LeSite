<?php
/**
 * Single collectif
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\CustomPostTypes\Collectives;

get_header();

$collective_id = get_the_ID();
$description = (string) carbon_get_post_meta($collective_id, Collectives::FIELD_DESCRIPTION);
$objectives_raw = (string) carbon_get_post_meta($collective_id, Collectives::FIELD_OBJECTIVES);
$practical_content = trim((string) carbon_get_post_meta($collective_id, Collectives::FIELD_REVIEW));
$contact = Collectives::contact($collective_id);
$contact_email = $contact['email'];
$mailing_list = $contact['list'];
$list_address = $contact['list_address'];
$meeting_frequency = trim((string) carbon_get_post_meta($collective_id, Collectives::FIELD_MEETING_FREQUENCY));

$objectives = array_filter(array_map('trim', explode("\n", $objectives_raw)), static fn (string $line): bool => $line !== '');

$domains = get_the_terms($collective_id, Collectives::TAXONOMY);
$domain = is_array($domains) ? $domains[0]->name : '';

$same_address = $list_address !== '' && strcasecmp($list_address, $contact_email) === 0;
$show_list = $mailing_list !== '' && !$same_address;
$has_details = $meeting_frequency !== '' || $show_list;
$has_practical_info = $meeting_frequency !== '' || $mailing_list !== '' || $contact_email !== '';
$layout_class = 'collective-single__layout' . ($has_practical_info ? ' collective-single__layout--with-aside' : '');
$has_body = $description !== '' || $objectives !== [] || $practical_content !== '' || $has_practical_info;
?>

<main id="main-content" class="site-main">
    <article class="collective-single">
        <header class="page-header">
            <div class="container">
                <?php if ($domain !== '') : ?>
                    <p class="eyebrow"><?php echo esc_html($domain); ?></p>
                <?php endif; ?>
                <h1 class="page-header__title"><?php echo esc_html(get_the_title($collective_id)); ?></h1>
            </div>
        </header>

        <div class="container section-space">
            <?php if ($has_body) : ?>
            <div class="<?php echo esc_attr($layout_class); ?>">
                <div class="collective-single__main">
                    <?php if ($description !== '') : ?>
                        <section class="collective-single__section">
                            <h2 class="collective-single__heading"><?php esc_html_e('Présentation', 'lemur'); ?></h2>
                            <div class="collective-single__description">
                                <?php echo wp_kses_post($description); ?>
                            </div>
                        </section>
                    <?php endif; ?>

                    <?php if ($objectives !== []) : ?>
                        <section class="collective-single__section">
                            <h2 class="collective-single__heading"><?php esc_html_e('Objectifs', 'lemur'); ?></h2>
                            <ul class="collective-single__objectives">
                                <?php foreach ($objectives as $objective) : ?>
                                    <li><?php echo esc_html($objective); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endif; ?>
                    <?php if ($practical_content !== '') : ?>
                        <section class="collective-single__section">
                            <h2 class="collective-single__heading"><?php esc_html_e('En pratique', 'lemur'); ?></h2>
                            <div class="collective-single__description">
                                <?php echo wp_kses_post($practical_content); ?>
                            </div>
                        </section>
                    <?php endif; ?>
                </div>

                <?php if ($has_practical_info) : ?>
                    <aside class="collective-aside frame" aria-labelledby="collective-aside-title">
                        <h2 id="collective-aside-title" class="collective-aside__title">
                            <?php echo esc_html($has_details ? __('Informations pratiques', 'lemur') : __('Contact du collectif', 'lemur')); ?>
                        </h2>

                        <?php if ($has_details) : ?>
                            <dl class="collective-aside__list">
                                <?php if ($meeting_frequency !== '') : ?>
                                    <div class="collective-aside__item">
                                        <dt class="eyebrow"><?php esc_html_e('Réunions', 'lemur'); ?></dt>
                                        <dd class="collective-aside__value"><?php echo esc_html($meeting_frequency); ?></dd>
                                    </div>
                                <?php endif; ?>

                                <?php if ($show_list) : ?>
                                    <div class="collective-aside__item">
                                        <dt class="eyebrow"><?php esc_html_e('Liste de diffusion', 'lemur'); ?></dt>
                                        <dd class="collective-aside__value">
                                            <?php
                                            if ($list_address !== '') {
                                                lemur_the_email($list_address, strstr($list_address, '@', true) . '@', ['inline' => true]);
                                            } else {
                                                echo esc_html($mailing_list . '@');
                                            }
                                            ?>
                                        </dd>
                                    </div>
                                <?php endif; ?>
                            </dl>
                        <?php endif; ?>

                        <?php
                        if ($contact_email !== '') {
                            lemur_the_email($contact_email);
                        }
                        ?>
                    </aside>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <nav class="collective-single__nav" aria-label="<?php esc_attr_e('Navigation des collectifs', 'lemur'); ?>">
                <a href="<?php echo esc_url(home_url('/les-collectifs/')); ?>" class="btn btn--secondary btn--sm">
                    <?php echo lemur_ui_icon('chevron-left', ['width' => 16, 'height' => 16]); ?>
                    <?php esc_html_e('Retour aux collectifs', 'lemur'); ?>
                </a>
            </nav>
        </div>
    </article>
</main>

<?php
get_footer();
