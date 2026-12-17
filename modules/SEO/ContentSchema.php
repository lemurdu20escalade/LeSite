<?php

/**
 * Schema.org Event, FAQPage, Article and BreadcrumbList nodes of the content being displayed
 *
 * @package Lemur\SEO
 */

declare(strict_types=1);

namespace Lemur\SEO;

use Lemur\CustomPostTypes\Events;

class ContentSchema
{
    public static function event(): ?array
    {
        $post = get_post();
        if (!$post) {
            return null;
        }

        if (!function_exists('carbon_get_post_meta')) {
            return null;
        }

        $start_date = carbon_get_post_meta($post->ID, Events::FIELD_DATE_START);
        if (!$start_date) {
            return null;
        }

        $end_date = carbon_get_post_meta($post->ID, Events::FIELD_DATE_END);
        $location = carbon_get_post_meta($post->ID, Events::FIELD_LOCATION);
        $price = carbon_get_post_meta($post->ID, Events::FIELD_PRICE);
        $max_participants = carbon_get_post_meta($post->ID, Events::FIELD_MAX_PARTICIPANTS);

        $schema = [
            '@type' => 'Event',
            '@id' => get_permalink($post->ID) . '#event',
            'name' => get_the_title($post),
            'description' => wp_strip_all_tags(get_the_excerpt($post)),
            'url' => get_permalink($post->ID),
            'startDate' => $start_date,
            'endDate' => $end_date ?: $start_date,
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'organizer' => [
                '@id' => home_url('/#sportsclub'),
            ],
        ];

        if (has_post_thumbnail($post->ID)) {
            $schema['image'] = get_the_post_thumbnail_url($post->ID, 'large');
        }

        if ($location) {
            $schema['location'] = [
                '@type' => 'Place',
                'name' => $location,
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => ClubSchema::city(),
                    'addressCountry' => 'FR',
                ],
            ];
        }

        if ($price !== null && $price !== '') {
            $schema['offers'] = [
                '@type' => 'Offer',
                'price' => floatval($price),
                'priceCurrency' => 'EUR',
                'availability' => 'https://schema.org/InStock',
                'url' => get_permalink($post->ID),
            ];

            if ($max_participants) {
                $schema['offers']['inventoryLevel'] = [
                    '@type' => 'QuantitativeValue',
                    'value' => intval($max_participants),
                ];
            }
        }

        return $schema;
    }

    public static function faqPage(): ?array
    {
        $faqs = lemur_get_faq(['post_status' => 'publish']);

        if (empty($faqs)) {
            return null;
        }

        $mainEntity = [];

        foreach ($faqs as $faq) {
            $answer = '';
            if (function_exists('carbon_get_post_meta')) {
                $answer = carbon_get_post_meta($faq->ID, 'faq_answer');
            }
            if (empty($answer)) {
                $answer = $faq->post_content;
            }

            $mainEntity[] = [
                '@type' => 'Question',
                'name' => get_the_title($faq),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => wp_strip_all_tags(apply_filters('the_content', $answer)),
                ],
            ];
        }

        $schema = [
            '@type' => 'FAQPage',
            '@id' => get_permalink() . '#faqpage',
            'mainEntity' => $mainEntity,
        ];

        return $schema;
    }

    public static function article(): ?array
    {
        $post = get_post();
        if (!$post) {
            return null;
        }

        $schema = [
            '@type' => 'Article',
            '@id' => get_permalink($post->ID) . '#article',
            'headline' => get_the_title($post),
            'description' => html_entity_decode(wp_strip_all_tags(get_the_excerpt($post)), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'url' => get_permalink($post->ID),
            'datePublished' => get_the_date('c', $post),
            'dateModified' => get_the_modified_date('c', $post),
            'publisher' => [
                '@id' => home_url('/#sportsclub'),
            ],
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => get_permalink($post->ID),
            ],
            'inLanguage' => 'fr-FR',
        ];

        $authorId = (int) $post->post_author;
        $author = $authorId > 0 ? trim((string) get_the_author_meta('display_name', $authorId)) : '';
        if ($author !== '') {
            $schema['author'] = ['@type' => 'Person', 'name' => $author];
        }

        $image = wp_get_attachment_image_src((int) get_post_thumbnail_id($post->ID), 'large');
        if ($image && $image[1] > 0 && $image[2] > 0) {
            $schema['image'] = [
                '@type' => 'ImageObject',
                'url' => $image[0],
                'width' => $image[1],
                'height' => $image[2],
            ];
        }

        return $schema;
    }

    public static function breadcrumbList(): ?array
    {
        $items = [];
        $position = 1;

        $items[] = [
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => 'Accueil',
            'item' => home_url('/'),
        ];

        if (is_singular('evenements')) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => 'Événements',
                'item' => get_post_type_archive_link('evenements'),
            ];
        }

        $post_id = get_the_ID();
        if (is_page() && $post_id && wp_get_post_parent_id($post_id)) {
            $parent = get_post(wp_get_post_parent_id($post_id));
            if ($parent) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => $position++,
                    'name' => get_the_title($parent),
                    'item' => get_permalink($parent),
                ];
            }
        }

        // The last item is the current page and takes no 'item' URL.
        $items[] = [
            '@type' => 'ListItem',
            'position' => $position,
            'name' => get_the_title(),
        ];

        $schema = [
            '@type' => 'BreadcrumbList',
            '@id' => get_permalink() . '#breadcrumb',
            'itemListElement' => $items,
        ];

        return $schema;
    }
}
