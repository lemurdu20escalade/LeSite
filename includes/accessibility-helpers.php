<?php

/**
 * Accessibility Helper Functions
 *
 * @package Lemur
 */

declare(strict_types=1);

function lemur_external_link_attrs(): string
{
    return 'target="_blank" rel="noopener noreferrer"';
}

function lemur_external_link_label(): string
{
    return '<span class="sr-only">' . esc_html__('(ouvre dans un nouvel onglet)', 'lemur') . '</span>';
}

