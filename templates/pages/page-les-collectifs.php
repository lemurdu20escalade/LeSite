<?php
/**
 * Template Name: Les Collectifs
 * Template Post Type: page
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\Pages\CollectivesPage;
use Lemur\Fields\PageTexts;
use Lemur\Fields\ThemeOptions;

get_header();

$page_id = (int) get_the_ID();
$contact_email = (string) lemur_get_option(ThemeOptions::FIELD_EMAIL);
$call_title = PageTexts::text($page_id, CollectivesPage::CALL_TITLE);
$call_button = PageTexts::text($page_id, CollectivesPage::CALL_BUTTON);
$has_call = $contact_email !== '' && ($call_title !== '' || $call_button !== '');
?>

<main id="main-content" class="site-main">
    <?php get_template_part('templates/parts/sections/collectifs', 'header', ['page_id' => $page_id]); ?>

    <?php get_template_part('templates/parts/sections/collectifs', 'directory', ['page_id' => $page_id]); ?>

    <?php if ($has_call) : ?>
        <section class="collectifs-cta"<?php echo $call_title !== '' ? ' aria-labelledby="collectifs-cta-title"' : ''; ?>>
            <div class="container">
                <div class="frame collectifs-cta__frame">
                    <?php if ($call_title !== '') : ?>
                        <h2 id="collectifs-cta-title" class="collectifs-cta__title"><?php echo esc_html($call_title); ?></h2>
                    <?php endif; ?>
                    <?php
                    if ($call_button !== '') {
                        lemur_the_email($contact_email, $call_button);
                    }
                    ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php
get_footer();
