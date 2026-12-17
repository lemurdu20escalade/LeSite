<?php
/**
 * Block: FAQ Inline
 *
 * Accordion FAQ section.
 *
 * @package Lemur
 */

declare(strict_types=1);

$data = lemur_get_block_data();

$title = $data['title'] ?? '';
$use_cpt = !empty($data['use_cpt']);
$faq_items = $data['faq_items'] ?? [];
$custom_questions = $data['custom_questions'] ?? [];

$block_id = 'faq-' . lemur_get_block_index();

$questions = [];

if ($use_cpt && !empty($faq_items)) {
    $post_ids = array_filter(array_column($faq_items, 'id'));

    if (!empty($post_ids)) {
        $faq_posts = get_posts([
            'post_type' => \Lemur\CustomPostTypes\FAQ::POST_TYPE,
            'post_status' => 'publish',
            'include' => $post_ids,
            'orderby' => 'post__in',
            'posts_per_page' => -1,
        ]);

        foreach ($faq_posts as $post) {
            $questions[] = [
                'question' => $post->post_title,
                'answer' => wp_kses_post((string) carbon_get_post_meta($post->ID, \Lemur\CustomPostTypes\FAQ::FIELD_ANSWER)),
            ];
        }
    }
} elseif (!$use_cpt && !empty($custom_questions)) {
    foreach ($custom_questions as $item) {
        $question = $item['question'] ?? '';
        $answer = $item['answer'] ?? '';

        if (empty($question)) {
            continue;
        }

        $questions[] = [
            'question' => $question,
            'answer' => wp_kses_post($answer),
        ];
    }
}

if (empty($questions)) {
    return;
}
?>

<section id="<?php echo esc_attr($block_id); ?>" class="block-faq">
    <div class="block-faq__container container">
        <?php if ($title) : ?>
            <h2 class="block-faq__title"><?php echo esc_html($title); ?></h2>
        <?php endif; ?>

        <div class="block-faq__list">
            <?php foreach ($questions as $index => $item) : ?>
                <?php $item_id = "{$block_id}-item-{$index}"; ?>
                <details class="faq-item">
                    <summary class="faq-item__toggle">
                        <h3 class="faq-item__question">
                            <span class="faq-item__question-text"><?php echo esc_html($item['question']); ?></span>
                            <span class="faq-item__icon" aria-hidden="true">
                                <?php lemur_the_ui_icon('plus', ['class' => 'faq-item__icon-plus']); ?>
                                <?php lemur_the_ui_icon('minus', ['class' => 'faq-item__icon-minus']); ?>
                            </span>
                        </h3>
                    </summary>

                    <div id="<?php echo esc_attr($item_id); ?>" class="faq-item__answer-content">
                        <?php echo $item['answer']; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>
