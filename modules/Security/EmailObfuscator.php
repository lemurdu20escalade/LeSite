<?php
/**
 * Protects email addresses from spam bots using a click-to-reveal pattern.
 *
 * @package Lemur\Security
 */

declare(strict_types=1);

namespace Lemur\Security;

class EmailObfuscator
{
    public const CLASS_PREFIX = 'lemur-email';

    private const EMAIL_PATTERN = '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/';

    // Keep quoting intact so a > in an attribute cannot expose part of it as text.
    private const HTML_TOKEN_PATTERN = <<<'REGEX'
~(<!--.*?(?:-->|$)|<![^>]*>|</?[a-z][\w:-]*(?=[\s/>])(?:[^<>"']++|"[^"]*"|'[^']*')*>)~is
REGEX;

    private const PROTECTED_TAGS = ['a', 'button', 'code', 'pre', 'script', 'style', 'textarea', 'select', 'template'];

    public static function init(): void
    {
        add_filter('the_content', [self::class, 'filterContent'], 20, 1);
        add_filter('widget_text', [self::class, 'filterContent'], 20, 1);
        add_filter('widget_text_content', [self::class, 'filterContent'], 20, 1);

        add_action('wp_footer', [self::class, 'outputConfig'], 5);
    }

    /**
     * Render a text control and a readable, masked address for visits without JavaScript.
     *
     * @param string      $email   Email address to obfuscate.
     * @param string|null $label   Optional context for the control’s accessible name.
     * @param array       $options Options: 'class', 'inline'.
     */
    public static function obfuscate(string $email, ?string $label = null, array $options = []): string
    {
        $email = sanitize_email($email);
        if (!is_email($email)) {
            return '';
        }

        [$user, $domain] = explode('@', $email, 2);
        $classes = [self::CLASS_PREFIX];
        if (!empty($options['inline'])) {
            $classes[] = self::CLASS_PREFIX . '--inline';
        }
        if (!empty($options['class'])) {
            $classes = array_merge($classes, array_filter(array_map('sanitize_html_class', explode(' ', $options['class']))));
        }

        $trigger = __('Afficher l’adresse e-mail', 'lemur');
        $label = trim($label ?? '');
        /* translators: %s: context for the address, such as a collective's name. */
        $accessible_label = $label !== '' && $label !== $trigger
            ? sprintf(__('Afficher l’adresse e-mail — %s', 'lemur'), $label)
            : $trigger;
        /* translators: 1: the part before the at sign, 2: the email domain. */
        $fallback = sprintf(__('%1$s [arobase] %2$s', 'lemur'), $user, $domain);

        return sprintf(
            '<span class="%1$s"><button type="button" class="lemur-email__trigger" data-u="%2$s" data-d="%3$s" aria-label="%4$s">%5$s</button><noscript><span class="lemur-email__fallback">%6$s</span></noscript></span>',
            esc_attr(implode(' ', $classes)),
            esc_attr(base64_encode($user)),
            esc_attr(base64_encode($domain)),
            esc_attr($accessible_label),
            esc_html($trigger),
            esc_html($fallback)
        );
    }

    public static function filterContent(string $content): string
    {
        if (!str_contains($content, '@') || is_admin()) {
            return $content;
        }

        $parts = preg_split(self::HTML_TOKEN_PATTERN, $content, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $content;
        }

        $protected = null;
        $count = count($parts);
        for ($index = 0; $index < $count; $index++) {
            $part = $parts[$index];
            if ($index % 2 === 0) {
                if ($protected === null) {
                    $parts[$index] = preg_replace_callback(
                        self::EMAIL_PATTERN,
                        static fn (array $matches): string => self::obfuscate($matches[0], null, ['inline' => true]) ?: $matches[0],
                        $part
                    ) ?? $part;
                }
                continue;
            }

            if (preg_match('~^<(/?)([a-z][\w:-]*)(?=[\s/>])~i', $part, $tag) !== 1) {
                continue;
            }

            $tag_name = strtolower($tag[2]);
            if ($protected !== null) {
                if ($tag[1] === '/' && $tag_name === $protected) {
                    $protected = null;
                }
                continue;
            }
            if ($tag[1] === '/' || !in_array($tag_name, self::PROTECTED_TAGS, true)) {
                continue;
            }

            if ($tag_name === 'a') {
                $button = self::replacePlainMailto($part, $parts[$index + 1] ?? '', $parts[$index + 2] ?? '');
                if ($button !== '') {
                    $parts[$index] = $button;
                    $parts[$index + 1] = $parts[$index + 2] = '';
                    $index += 2;
                    continue;
                }
            }

            $protected = $tag_name;
        }

        return implode('', $parts);
    }

    /**
     * Convert a link that displays only its own address into one reveal control.
     * Other links can carry a custom label, attributes or mailto parameters.
     */
    private static function replacePlainMailto(string $opening, string $text, string $closing): string
    {
        if (
            preg_match('~^<a\s+href\s*=\s*(["\'])mailto:([^"\']+)\1\s*>$~iD', $opening, $link) !== 1
            || preg_match('~^</a\s*>$~iD', $closing) !== 1
        ) {
            return '';
        }

        $email = html_entity_decode($link[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')) !== $email || !is_email($email)) {
            return '';
        }

        return self::obfuscate($email, null, ['inline' => true]);
    }

    /**
     * Supply the localized failure message to the bundled reveal control.
     */
    public static function outputConfig(): void
    {
        $config = ['unavailable' => __('Adresse e-mail indisponible', 'lemur')];

        printf(
            '<script>window.lemurEmailConfig = %s;</script>',
            wp_json_encode($config, JSON_UNESCAPED_UNICODE)
        );
    }
}
