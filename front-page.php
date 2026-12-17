<?php
/**
 * Front page template.
 *
 * @package Lemur
 */

get_header();

// Where and when to climb comes right after the hero: it is what most visitors look for.
$home_sections = [
    'hero-banner',
    'home-intro',
    'home-grimper',
    'home-actu',
    'home-values',
    'home-activities',
    'choupisson',
    'cta-adhesion',
    'prefooter-fsgt',
];
?>

<main id="main-content" class="site-main">
    <?php
    foreach ($home_sections as $home_section) {
        get_template_part('templates/parts/sections/' . $home_section);
    }
    ?>
</main>

<?php
get_footer();
