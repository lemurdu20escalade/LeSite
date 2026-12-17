<?php

declare(strict_types=1);

namespace Lemur\Fields\Pages;

use Carbon_Fields\Field;

final class TopoPage
{
    public const TEMPLATE = 'page-topo.php';
    public const INTRO = 'topo_intro';
    public const EMBED_ORIGIN = 'https://embedded.oblyk.org';
    public const EMBED_URL = 'topo_embed_url';
    public const PUBLIC_URL = 'topo_public_url';

    public static function label(): string
    {
        return __('Topo du Mur', 'lemur');
    }

    public static function fields(): array
    {
        return [
            Field::make('textarea', self::INTRO, __('Présentation du topo', 'lemur'))
                ->set_rows(3)
                ->set_help_text(__('Court texte affiché avant le plan 3D et les voies.', 'lemur')),
            Field::make('text', self::EMBED_URL, __('Adresse d’intégration Oblyk', 'lemur'))
                ->set_attribute('type', 'url')
                ->set_help_text(__('Utilisez l’adresse https://embedded.oblyk.org générée pour la salle.', 'lemur')),
            Field::make('text', self::PUBLIC_URL, __('Page publique sur Oblyk', 'lemur'))
                ->set_attribute('type', 'url'),
        ];
    }

    public static function embedUrl(string $url): string
    {
        $parts = wp_parse_url($url);
        $valid = is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && ($parts['host'] ?? '') === 'embedded.oblyk.org'
            && !array_intersect(['port', 'user', 'pass', 'fragment'], array_keys($parts))
            && preg_match('~\A/gyms/[1-9][0-9]*/[a-z0-9-]+/?\z~', $parts['path'] ?? '') === 1;

        return $valid ? $url : '';
    }
}
