<?php
/**
 * Breadcrumb.
 *
 * @package Lemur
 */

declare(strict_types=1);

if (is_front_page()) {
    return;
}

$items = [];

$items[] = [
    'url' => home_url('/'),
    'label' => __('Accueil', 'lemur'),
    'is_home' => true,
];

if (is_singular()) {
    $post = get_post();
    $post_type = get_post_type();

    if ($post_type !== 'page' && $post_type !== 'post') {
        $post_type_obj = get_post_type_object($post_type);
        if ($post_type_obj && $post_type_obj->has_archive) {
            $items[] = [
                'url' => get_post_type_archive_link($post_type),
                'label' => $post_type_obj->labels->name,
            ];
        }
    }

    if ($post_type === 'post') {
        $blog_page = lemur_get_page_by_path('actus') ?? lemur_get_page_by_path('actu');
        if ($blog_page) {
            $items[] = [
                'url' => get_permalink($blog_page),
                'label' => get_the_title($blog_page),
            ];
        }
    }

    // Only the direct parent: a deeper trail would crowd the bar.
    if ($post_type === 'page' && $post && $post->post_parent) {
        $parent = get_post($post->post_parent);
        if ($parent) {
            $items[] = [
                'url' => get_permalink($parent),
                'label' => get_the_title($parent),
            ];
        }
    }

    $items[] = [
        'url' => '',
        'label' => wp_trim_words(get_the_title(), 5, '...'),
    ];

} elseif (is_post_type_archive()) {
    $post_type_obj = get_queried_object();
    if ($post_type_obj) {
        $items[] = [
            'url' => '',
            'label' => $post_type_obj->labels->name,
        ];
    }

} elseif (is_category() || is_tag() || is_tax()) {
    $term = get_queried_object();
    if ($term) {
        $items[] = [
            'url' => '',
            'label' => $term->name,
        ];
    }

} elseif (is_search()) {
    $items[] = [
        'url' => '',
        'label' => __('Recherche', 'lemur'),
    ];

} elseif (is_404()) {
    $items[] = [
        'url' => '',
        'label' => __('Page introuvable', 'lemur'),
    ];

} elseif (is_archive()) {
    $items[] = [
        'url' => '',
        'label' => get_the_archive_title(),
    ];
}

if (count($items) <= 1) {
    return;
}

$last_index = count($items) - 1;
?>
<nav class="breadcrumb" aria-label="<?php esc_attr_e('Fil d\'Ariane', 'lemur'); ?>">
    <ol class="breadcrumb__list" itemscope itemtype="https://schema.org/BreadcrumbList">
        <?php foreach ($items as $index => $item) :
            $is_current = ($index === $last_index);
            $is_home = !empty($item['is_home']);
        ?>
            <li class="breadcrumb__item<?php echo $is_home ? ' breadcrumb__item--home' : ''; ?>" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                <?php if ($item['url'] && !$is_current) : ?>
                    <a href="<?php echo esc_url($item['url']); ?>"
                       class="breadcrumb__link"
                       <?php echo $is_home ? 'aria-label="' . esc_attr__('Accueil', 'lemur') . '"' : ''; ?>
                       itemprop="item">
                        <?php if ($is_home) : ?>
                            <?php lemur_the_ui_icon('house', ['width' => 16, 'height' => 16]); ?>
                            <span class="sr-only" itemprop="name"><?php echo esc_html($item['label']); ?></span>
                        <?php else : ?>
                            <span itemprop="name"><?php echo esc_html($item['label']); ?></span>
                        <?php endif; ?>
                    </a>
                <?php else : ?>
                    <span class="breadcrumb__current" aria-current="page" itemprop="item">
                        <span itemprop="name"><?php echo esc_html($item['label']); ?></span>
                    </span>
                <?php endif; ?>
                <meta itemprop="position" content="<?php echo esc_attr((string) ($index + 1)); ?>">
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
