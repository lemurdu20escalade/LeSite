<?php
/**
 * Default taxonomy terms, inserted once per taxonomy
 *
 * @package Lemur\CustomPostTypes\Traits
 */

declare(strict_types=1);

namespace Lemur\CustomPostTypes\Traits;

trait HasDefaultTerms
{
    /**
     * The option flag spares the term lookups on every init. A default term
     * deleted by hand afterwards is therefore not recreated.
     *
     * @param string   $taxonomy      Taxonomy slug
     * @param string[] $default_terms Array of term names
     */
    protected static function insertTermsOnce(string $taxonomy, array $default_terms): void
    {
        $option_key = "lemur_{$taxonomy}_terms_installed";

        if (get_option($option_key)) {
            return;
        }

        foreach ($default_terms as $term) {
            if (!term_exists($term, $taxonomy)) {
                wp_insert_term($term, $taxonomy);
            }
        }

        update_option($option_key, true, false); // autoload = false
    }

}
