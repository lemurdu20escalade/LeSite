<?php
/**
 * Sets French ordinal suffixes in superscript (1er, 2e, 20e) on the rendered page.
 *
 * @package Lemur\Typography
 */

declare(strict_types=1);

namespace Lemur\Typography;

/**
 * Works on the final HTML rather than on each field: most texts are printed
 * through esc_html(), which would escape a <sup> typed in the back-office.
 */
class Ordinals
{
    /**
     * A number directly followed by an ordinal suffix. The lookbehind rejects
     * numbers that are part of a word, a path, an entity or a colour code.
     */
    private const ORDINAL_PATTERN = '/(?<![\p{L}\p{N}\/#&.=_])(\d+)(ers?|res?|ndes?|nds?|i?[èe]mes?|es?)(?![\p{L}\p{N}])/u';

    /**
     * Long suffixes (2ème, 2ième, 2eme) that French typography abbreviates to "e"
     */
    private const LONG_SUFFIX_PATTERN = '/^i?[èe]me/u';

    /**
     * Elements whose text must stay untouched: not rendered as HTML, or already superscript
     */
    private const SKIPPED_ELEMENTS = ['script', 'style', 'textarea', 'select', 'pre', 'code', 'svg', 'sup'];

    private const BODY_OPENING_TAG = '<body';

    /**
     * Runs after the member-area access check, which may redirect
     */
    private const HOOK_PRIORITY = 20;

    public static function init(): void
    {
        add_action('template_redirect', [self::class, 'bufferPage'], self::HOOK_PRIORITY);
    }

    /**
     * Buffer the page so that ordinals are processed once, on the whole document
     */
    public static function bufferPage(): void
    {
        if (is_feed() || is_robots() || is_embed()) {
            return;
        }

        ob_start([self::class, 'superscriptPage']);
    }

    /**
     * Superscript the ordinals of a full HTML document, leaving <head> as is
     */
    public static function superscriptPage(string $page): string
    {
        $body_offset = stripos($page, self::BODY_OPENING_TAG);

        // Not an HTML document (redirect, download, XML): nothing to typeset.
        if ($body_offset === false) {
            return $page;
        }

        return substr($page, 0, $body_offset) . self::superscript(substr($page, $body_offset));
    }

    /**
     * Superscript the ordinals found in the text nodes of an HTML fragment
     */
    public static function superscript(string $html): string
    {
        $skipped_element = null;
        $output = '';

        foreach (wp_html_split($html) as $token) {
            if (!str_starts_with($token, '<')) {
                $output .= $skipped_element === null ? self::superscriptText($token) : $token;
                continue;
            }

            if ($skipped_element === null) {
                $skipped_element = self::openedSkippedElement($token);
            } elseif (stripos($token, '</' . $skipped_element) === 0) {
                $skipped_element = null;
            }

            $output .= $token;
        }

        return $output;
    }

    /**
     * Name of the skipped element a tag opens, null for any other tag
     */
    private static function openedSkippedElement(string $tag): ?string
    {
        if (preg_match('/^<([a-z]+)/i', $tag, $matches) !== 1) {
            return null;
        }

        $name = strtolower($matches[1]);

        return in_array($name, self::SKIPPED_ELEMENTS, true) ? $name : null;
    }

    private static function superscriptText(string $text): string
    {
        $result = preg_replace_callback(
            self::ORDINAL_PATTERN,
            static fn (array $matches): string => $matches[1] . '<sup>' . self::abbreviate($matches[2]) . '</sup>',
            $text
        );

        // A page with plain ordinals beats a blank one: keep the text, report the cause.
        if ($result === null) {
            error_log('Lemur Ordinals: ' . preg_last_error_msg() . ' on "' . substr($text, 0, 80) . '"');

            return $text;
        }

        return $result;
    }

    /**
     * Reduce a long suffix to its typographic form: "ème" → "e", "èmes" → "es"
     */
    private static function abbreviate(string $suffix): string
    {
        return (string) preg_replace(self::LONG_SUFFIX_PATTERN, 'e', $suffix);
    }
}
