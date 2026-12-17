<?php
/**
 * Template Name: Grimper
 *
 * Template for the climbing activities page. It only exists so editors can
 * pick it by name: the markup is the page builder template.
 *
 * @package Lemur
 */

declare(strict_types=1);

$section_style = 'grimper';
$page_section_groups = [
    'avec-les-enfants' => ['next' => 'text-image-5', 'title' => __('Venir au Mur', 'lemur')],
    'topotheque' => ['next' => 'recette-pour-une-sortie', 'title' => __('Préparer une sortie', 'lemur')],
];
require get_template_directory() . '/page.php';
