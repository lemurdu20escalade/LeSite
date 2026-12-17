<?php
/**
 * Theme bootstrap
 *
 * @package Lemur\Core
 */

declare(strict_types=1);

namespace Lemur\Core;

class Theme
{
    private static bool $initialized = false;

    public static function init(): void
    {
        if (self::$initialized) {
            return;
        }

        self::$initialized = true;

        self::registerSupports();
        self::initModules();
    }

    private static function registerSupports(): void
    {
        add_theme_support('title-tag');

        add_theme_support('post-thumbnails');
        // Page templates print the excerpt as their lead paragraph.
        add_post_type_support('page', 'excerpt');

        // comment-form and comment-list are left out: comments are disabled.
        add_theme_support('html5', [
            'search-form',
            'gallery',
            'caption',
            'style',
            'script',
        ]);

        add_theme_support('responsive-embeds');

        add_theme_support('customize-selective-refresh-widgets');

        add_theme_support('custom-logo', [
            'height'      => 100,
            'width'       => 400,
            'flex-height' => true,
            'flex-width'  => true,
        ]);
    }

    private static function initModules(): void
    {
        Assets::init();
        Navigation::init();
        SvgUpload::init();
        DisableGutenberg::init();
        TemplateLoader::init();

        \Lemur\Images\Optimizer::init();
        \Lemur\Images\WebpConverter::init();

        \Lemur\Fields\ThemeOptions::init();
        \Lemur\Club\ScheduleAccess::init();
        \Lemur\Fields\PageTexts::init();
        \Lemur\Fields\PageFields::init();
        \Lemur\Fields\PostFields::init();
        \Lemur\Fields\SEOFields::init();

        \Lemur\CustomPostTypes\Events::init();
        \Lemur\CustomPostTypes\Members::init();
        \Lemur\CustomPostTypes\FAQ::init();
        \Lemur\CustomPostTypes\Collectives::init();
        \Lemur\CustomPostTypes\Documents::init();
        \Lemur\CustomPostTypes\Tasks::init();

        \Lemur\SEO\SchemaOrg::init();
        \Lemur\SEO\MetaTags::init();
        \Lemur\SEO\Robots::init();
        \Lemur\SEO\Sitemap::init();
        \Lemur\SEO\Performance::init();

        \Lemur\Security\Hardening::init();
        \Lemur\Security\LoginGateway::init();
        \Lemur\Security\EmailObfuscator::init();
        \Lemur\Security\Headers::init();

        \Lemur\Typography\Ordinals::init();

        \Lemur\Admin\CacheControl::init();
        \Lemur\Admin\CarbonStyle::init();
        \Lemur\Admin\CarbonI18n::init();

        \Lemur\MemberArea\Access\RolesManager::init();
        \Lemur\MemberArea\Access\Capabilities::init();
        \Lemur\MemberArea\Access\AccessControl::init();
        \Lemur\MemberArea\Auth\BackupAuth::init();
        \Lemur\MemberArea\Auth\SessionManager::init();
        \Lemur\Rest\MembersEndpoint::init();
        \Lemur\Rest\TasksEndpoint::init();
    }

    public static function isDevMode(): bool
    {
        return defined('LEMUR_DEV_MODE') && LEMUR_DEV_MODE;
    }

    public static function getViteDevUrl(): string
    {
        return defined('LEMUR_VITE_DEV_URL') ? LEMUR_VITE_DEV_URL : 'http://localhost:5173';
    }

    public static function getPath(string $path = ''): string
    {
        return get_template_directory() . ($path ? '/' . ltrim($path, '/') : '');
    }

    public static function getUri(string $path = ''): string
    {
        return get_template_directory_uri() . ($path ? '/' . ltrim($path, '/') : '');
    }

}
