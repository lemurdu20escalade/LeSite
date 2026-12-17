<?php
/**
 * Header of the collectives listings
 *
 * The page and the post type archive print the same header: both read the
 * title and the texts typed on the collectives page.
 *
 * @package Lemur
 *
 * @var array $args {
 *     @type int|null $page_id Collectives page, null when none is published
 * }
 */

declare(strict_types=1);

use Lemur\Fields\Pages\CollectivesPage;
use Lemur\Fields\PageTexts;

$page_id = $args['page_id'] ?? null;
$eyebrow = $page_id !== null ? PageTexts::text($page_id, CollectivesPage::EYEBROW) : '';
$lead = $page_id !== null ? PageTexts::text($page_id, CollectivesPage::LEAD) : '';
// Without a page, the archive still needs its h1: the post type's own name.
$title = $page_id !== null ? get_the_title($page_id) : post_type_archive_title('', false);
?>

<header class="page-header">
    <div class="container">
        <?php if ($eyebrow !== '') : ?>
            <p class="eyebrow"><?php echo esc_html($eyebrow); ?></p>
        <?php endif; ?>
        <h1 class="page-header__title"><?php echo esc_html($title); ?></h1>
        <?php if ($lead !== '') : ?>
            <p class="page-header__lead">
                <?php echo esc_html($lead); ?>
            </p>
        <?php endif; ?>
    </div>
</header>
