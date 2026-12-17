<?php
/**
 * An editorial guide with related actions for each group of features.
 *
 * @package Lemur
 */

declare(strict_types=1);

$topics = [
    'join' => [__('Rejoindre le club', 'lemur'), 'nous-rejoindre', __('Voir les modalités d’adhésion', 'lemur')],
    'climb' => [__('Grimper', 'lemur'), 'grimper', __('Voir les lieux et les horaires', 'lemur')],
    'volunteer' => [__('S’impliquer', 'lemur'), 'les-collectifs', __('Découvrir les collectifs', 'lemur')],
    '' => [__('Autres informations', 'lemur'), '', ''],
];
$guide_topics = [];
foreach ((array) (lemur_get_block_data()['guide_topics'] ?? []) as $settings) {
    $topic = $settings['topic'] ?? '';
    if (isset($topics[$topic]) && !isset($guide_topics[$topic])) {
        $guide_topics[$topic] = $settings;
    }
}

$grouped = [];
foreach ($args['items'] as $item) {
    if (!empty($item['title'])) {
        $topic = $item['topic'] ?? '';
        $grouped[isset($topics[$topic]) ? $topic : ''][] = $item;
    }
}
?>
<div class="features-guide">
    <?php foreach ($topics as $topic => [$title, $page, $label]) : ?>
        <?php
        if (empty($grouped[$topic])) {
            continue;
        }
        $settings = $guide_topics[$topic] ?? [];
        $custom_title = trim((string) ($settings['title'] ?? ''));
        $custom_label = trim((string) ($settings['link_label'] ?? ''));
        $page_id = (int) ($settings['page'][0]['id'] ?? 0);
        $url = null;
        if (empty($settings['hide_link'])) {
            if ($page_id > 0) {
                $url = get_post_status($page_id) === 'publish' ? get_permalink($page_id) : null;
            } elseif ($page !== '') {
                $url = lemur_get_page_permalink($page);
            }
        }
        $label = $custom_label !== '' ? $custom_label : $label;
        ?>
        <div class="features-guide__topic<?php echo $topic === 'join' ? ' features-guide__topic--join' : ''; ?>">
            <h3><?php echo esc_html($custom_title !== '' ? $custom_title : $title); ?></h3>
            <dl class="features-guide__items">
                <?php foreach ($grouped[$topic] as $item) : ?>
                    <div class="features-guide__item">
                        <dt><?php echo esc_html($item['title']); ?></dt>
                        <dd><?php echo esc_html($item['description'] ?? ''); ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
            <?php if ($url && $label !== '') : ?>
                <a class="features-guide__link" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
