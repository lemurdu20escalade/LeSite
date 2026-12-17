<?php
/**
 * Sign-in screen
 *
 * The theme's own sign-in and sign-out, served by the login gateway in place
 * of the core login file: its markup, scripts and styles never reach the
 * visitor.
 *
 * @package Lemur\Auth
 */

declare(strict_types=1);

namespace Lemur\Auth;

use Lemur\Core\Assets;
use Lemur\Core\Theme;
use Lemur\Security\LoginGateway;

/**
 * Routes the actions of the sign-in screen and renders its forms
 */
class LoginScreen
{
    public const NONCE_ACTION = 'lemur-auth';
    public const NONCE_FIELD = '_lemur_auth';

    private const STYLE_ENTRY = 'src/css/login.css';
    private const FORMS = ['login', 'logout'];
    private const COOKIE_NAME = 'lemur_login_nonce';

    /**
     * Confirmations shown after a redirect, keyed by query argument
     */
    private const NOTICE_ARGUMENTS = ['loggedout', 'session_expired', 'security_check', 'reason'];

    public static function handle(): never
    {
        nocache_headers();
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');

        match (sanitize_key(self::inputString($_REQUEST['action'] ?? null))) {
            'logout' => self::logout(),
            default => self::login(),
        };
    }

    private static function isSubmitted(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }

    private static function inputString(mixed $value): string
    {
        return is_string($value) ? wp_unslash($value) : '';
    }

    private static function hasValidNonce(): bool
    {
        $nonce = $_POST[self::NONCE_FIELD] ?? null;
        $browser = self::browserNonce();

        return is_string($nonce) && $browser !== null
            && wp_verify_nonce(wp_unslash($nonce), self::NONCE_ACTION . ':' . $browser) !== false;
    }

    private static function cookieName(): string
    {
        return (is_ssl() ? '__Host-' : '') . self::COOKIE_NAME;
    }

    private static function browserNonce(): ?string
    {
        $value = $_COOKIE[self::cookieName()] ?? null;

        return is_string($value) && preg_match('/\A[a-f0-9]{64}\z/', $value) ? $value : null;
    }

    private static function prepareLoginNonce(): string
    {
        $browser = self::browserNonce();
        if ($browser === null) {
            $browser = bin2hex(random_bytes(32));
            setcookie(self::cookieName(), $browser, [
                'path' => '/',
                'secure' => is_ssl(),
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
        }

        return self::NONCE_ACTION . ':' . $browser;
    }

    /**
     * Print one of the forms inside the screen's layout and stop
     *
     * @param string               $form    One of self::FORMS
     * @param array<string, mixed> $context Values the templates read: error, notice, login, redirect_to
     */
    private static function render(string $form, array $context = []): never
    {
        if (!in_array($form, self::FORMS, true)) {
            throw new \InvalidArgumentException('Unknown sign-in form: ' . $form);
        }

        $style_uri = Assets::entryUri(self::STYLE_ENTRY);
        if ($style_uri === null) {
            error_log('Lemur LoginScreen: ' . self::STYLE_ENTRY . ' is missing from the build, screen served unstyled');
        }

        $context += [
            'error' => '',
            'notice' => self::noticeFromQuery(),
            // Typed identifier, given back after a failed try.
            'login' => sanitize_text_field(self::inputString($_POST['log'] ?? null)),
        ];
        $login_nonce_action = $form === 'login' ? self::prepareLoginNonce() : null;
        $form_template = Theme::getPath('templates/auth/form-' . $form . '.php');

        require Theme::getPath('templates/auth/layout.php');
        exit;
    }

    private static function login(): never
    {
        $requested = wp_validate_redirect(self::inputString($_REQUEST['redirect_to'] ?? null), '');

        if (is_user_logged_in()) {
            self::redirect(self::destination($requested, wp_get_current_user()));
        }

        if (!self::isSubmitted()) {
            self::render('login', ['redirect_to' => $requested]);
        }

        if (!self::hasValidNonce()) {
            self::render('login', [
                'redirect_to' => $requested,
                'error' => __('La page a expiré. Réessayez.', 'lemur'),
            ]);
        }

        if (LoginThrottle::isLocked()) {
            self::renderLocked($requested);
        }

        $login = self::inputString($_POST['log'] ?? null);
        $password = self::inputString($_POST['pwd'] ?? null);
        if (trim($login) === '' || $password === '') {
            self::render('login', [
                'redirect_to' => $requested,
                'error' => __('Saisissez votre identifiant et votre mot de passe.', 'lemur'),
            ]);
        }

        $user = wp_signon([
            'user_login' => sanitize_text_field($login),
            // A password is used as typed: sanitising would change it.
            'user_password' => $password,
            'remember' => !empty($_POST['rememberme']),
        ]);

        if ($user instanceof \WP_User) {
            LoginThrottle::clear();
            self::redirect(self::destination($requested, $user));
        }

        LoginThrottle::recordFailure();
        if (LoginThrottle::isLocked()) {
            self::renderLocked($requested);
        }

        self::render('login', [
            'redirect_to' => $requested,
            'error' => __('Identifiant ou mot de passe incorrect.', 'lemur'),
        ]);
    }

    private static function renderLocked(string $requested): never
    {
        status_header(429);
        self::render('login', [
            'redirect_to' => $requested,
            'error' => sprintf(
                /* translators: %d: number of minutes */
                __('Trop de tentatives. Réessayez dans %d minutes.', 'lemur'),
                LoginThrottle::LOCK_MINUTES
            ),
        ]);
    }

    private static function logout(): never
    {
        if (!is_user_logged_in()) {
            self::redirect(LoginGateway::url());
        }

        // Without the nonce of a real sign-out link, ask: a link planted on
        // another site must not sign anyone out.
        $nonce = sanitize_text_field(self::inputString($_REQUEST['_wpnonce'] ?? null));
        if (wp_verify_nonce($nonce, 'log-out') === false) {
            self::render('logout');
        }

        wp_logout();
        self::redirect(LoginGateway::url(['loggedout' => '1']));
    }

    private static function destination(string $requested, \WP_User $user): string
    {
        $default = $requested !== '' ? $requested : admin_url();

        return (string) apply_filters('login_redirect', $default, $requested, $user);
    }

    private static function redirect(string $url): never
    {
        wp_safe_redirect($url);
        exit;
    }

    private static function noticeFromQuery(): string
    {
        $galetteStatus = $_GET['galette_status'] ?? null;
        $galetteNotice = match ($galetteStatus) {
            'expired' => __('Votre accès à l’espace membre n’a pas pu être confirmé. Reconnectez-vous avec Galette.', 'lemur'),
            'unavailable' => __('Galette est momentanément indisponible. Réessayez dans quelques instants.', 'lemur'),
            'retry' => __('La connexion à Galette a été interrompue. Recommencez depuis cette page.', 'lemur'),
            default => '',
        };
        if ($galetteNotice !== '') {
            return $galetteNotice;
        }

        $notices = [
            'loggedout' => __('Vous êtes déconnecté.', 'lemur'),
            'session_expired' => __('Votre session a expiré. Reconnectez-vous.', 'lemur'),
            'security_check' => __('Par sécurité, reconnectez-vous.', 'lemur'),
            'reason' => __('Connectez-vous pour accéder à l\'espace membre.', 'lemur'),
        ];

        foreach (self::NOTICE_ARGUMENTS as $argument) {
            if (isset($_GET[$argument])) {
                return $notices[$argument];
            }
        }

        return '';
    }
}
