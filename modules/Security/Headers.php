<?php

/**
 * HTTP security headers
 *
 * @package Lemur\Security
 */

declare(strict_types=1);

namespace Lemur\Security;

use Lemur\Club\ScheduleAccess;
use Lemur\Fields\Pages\AgendaPage;
use Lemur\Fields\Pages\TopoPage;

class Headers
{
    private array $headers = [];

    private bool $isHttps;

    public static function init(): void
    {
        $instance = new self();
        $instance->isHttps = is_ssl();

        add_action('send_headers', [$instance, 'sendSecurityHeaders'], 10);
        add_action('admin_init', [$instance, 'sendAdminHeaders'], 10);

        if (current_user_can('manage_options')) {
            add_action('admin_notices', [$instance, 'checkHttpsNotice'], 10);
        }
    }

    public function sendSecurityHeaders(): void
    {
        if (is_admin()) {
            return;
        }

        $this->buildHeaders();

        foreach ($this->headers as $header => $value) {
            if ($value !== '' && $value !== null) {
                header("{$header}: {$value}");
            }
        }
    }

    public function sendAdminHeaders(): void
    {
        // Unlike the front end, the admin is never framed, not even by the site itself.
        header('X-Frame-Options: DENY');
    }

    private function buildHeaders(): void
    {
        $this->headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-XSS-Protection' => '1; mode=block',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => $this->getPermissionsPolicy(),
            'Content-Security-Policy' => $this->getContentSecurityPolicy(),
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ];

        // Browsers require a secure context for COOP and HTTPS for HSTS.
        if ($this->isHttps) {
            $this->headers['Cross-Origin-Opener-Policy'] = 'same-origin';
            $this->headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        // Pages are always revalidated: a cached page keeps pointing at hashed
        // assets that the next deployment deletes, and comes back unstyled.
        if (is_user_logged_in() || wp_get_environment_type() !== 'production') {
            $this->headers['Cache-Control'] = 'private, no-cache, no-store, must-revalidate';
            $this->headers['Pragma'] = 'no-cache';
        } else {
            $this->headers['Cache-Control'] = 'public, no-cache';
        }
    }

    private function getPermissionsPolicy(): string
    {
        $policies = [
            'accelerometer' => '()',
            'autoplay' => '(self)',
            'camera' => '()',
            'cross-origin-isolated' => '()',
            'display-capture' => '()',
            'encrypted-media' => '()',
            'fullscreen' => '(self)',
            'geolocation' => '()',
            'gyroscope' => '()',
            'keyboard-map' => '()',
            'magnetometer' => '()',
            'microphone' => '()',
            'midi' => '()',
            'payment' => '()',
            'picture-in-picture' => '()',
            'publickey-credentials-get' => '()',
            'screen-wake-lock' => '()',
            'sync-xhr' => '()',
            'usb' => '()',
            'web-share' => '(self)',
            'xr-spatial-tracking' => '()',
        ];

        $parts = [];
        foreach ($policies as $feature => $value) {
            $parts[] = "{$feature}={$value}";
        }

        return implode(', ', $parts);
    }

    private function getContentSecurityPolicy(): string
    {
        $site_url = home_url();
        $vite_dev_url = defined('LEMUR_VITE_DEV_URL') ? LEMUR_VITE_DEV_URL : '';

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => [
                "'self'",
                "'unsafe-inline'",
                "'unsafe-eval'",   // Alpine.js (standard build) evaluates directives with new Function()
            ],
            'style-src' => ["'self'", "'unsafe-inline'"],
            'img-src' => ["'self'", 'data:', 'https:'],
            'font-src' => ["'self'"],
            'connect-src' => array_values(array_filter(["'self'", ScheduleAccess::origin()])),
            'frame-src' => [
                "'self'",
                AgendaPage::EMBED_ORIGIN,
                TopoPage::EMBED_ORIGIN,
            ],
            'frame-ancestors' => ["'self'"],
            'form-action' => ["'self'"],
            'base-uri' => ["'self'"],
            'object-src' => ["'none'"],
        ];

        // Over plain HTTP (local dev) this directive makes the browser
        // request every asset over HTTPS, which nothing serves.
        if ($this->isHttps) {
            $directives['upgrade-insecure-requests'] = [];
        }

        if ($vite_dev_url && defined('LEMUR_DEV_MODE') && LEMUR_DEV_MODE) {
            $directives['script-src'][] = $vite_dev_url;
            $directives['connect-src'][] = $vite_dev_url;
            $directives['connect-src'][] = str_replace('http:', 'ws:', $vite_dev_url);
        }

        $csp_parts = [];
        foreach ($directives as $directive => $values) {
            if (empty($values)) {
                $csp_parts[] = $directive;
            } else {
                $csp_parts[] = $directive . ' ' . implode(' ', $values);
            }
        }

        return implode('; ', $csp_parts);
    }

    public function checkHttpsNotice(): void
    {
        $screen = get_current_screen();
        if ($screen === null || $screen->id !== 'dashboard') {
            return;
        }

        if (!is_ssl()) {
            printf(
                '<div class="notice notice-warning is-dismissible"><p><strong>%s</strong> %s</p></div>',
                esc_html__('Lemur Sécurité :', 'lemur'),
                esc_html__('Le site n\'utilise pas HTTPS. Les headers HSTS ne seront pas actifs.', 'lemur')
            );
        }
    }

}
