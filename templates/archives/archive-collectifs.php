<?php
/**
 * Collectives archive.
 *
 * Borrows its header and its texts from the collectives page.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\Pages\CollectivesPage;
use Lemur\Fields\PageTexts;

get_header();

$page_id = PageTexts::pageId(CollectivesPage::TEMPLATE);
?>

<main id="main-content" class="site-main">
    <?php get_template_part('templates/parts/sections/collectifs', 'header', ['page_id' => $page_id]); ?>

    <?php get_template_part('templates/parts/sections/collectifs', 'directory', ['page_id' => $page_id]); ?>
</main>

<?php
get_footer();
