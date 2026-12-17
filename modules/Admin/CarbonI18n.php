<?php

/**
 * Carbon Fields interface in French
 *
 * Carbon Fields hands its UI translations to its JavaScript indexed by entry
 * number; WordPress 6.5+ does not provide them that way, so the interface
 * stays in English ("Add Entry", "Collapse All"). The table is rebuilt here,
 * indexed by source string, then completed.
 *
 * @package Lemur\Admin
 */

declare(strict_types=1);

namespace Lemur\Admin;

class CarbonI18n
{
    private const UI_DOMAIN = 'carbon-fields-ui';
    private const CORE_DOMAIN = 'carbon-fields';
    private const CORE_SCRIPT = 'carbon-fields-core';
    private const LANGUAGE = 'fr';

    // Default names of a repeatable row, used in "Add %s" when a field sets no label.
    // The bundled French file leaves them untranslated ("Ajouter Entry").
    private const ROW_LABELS = [
        'Entry' => 'une ligne',
        'Entries' => 'lignes',
    ];

    // Carbon Fields enqueues its scripts on this hook at priority 9 and WordPress prints them at 20.
    private const PRELOAD_PRIORITY = 10;

    public static function init(): void
    {
        add_filter('carbon_fields_config', [self::class, 'translateConfig'], 10);
        add_filter('gettext_' . self::CORE_DOMAIN, [self::class, 'translateRowLabel'], 10, 2);
        add_action('admin_print_footer_scripts', [self::class, 'preloadStrings'], self::PRELOAD_PRIORITY);
    }

    /**
     * Replace the UI translation table with one indexed by source string
     *
     * @param array<string, mixed> $config Configuration passed to the Carbon Fields scripts
     * @return array<string, mixed>
     */
    public static function translateConfig(array $config): array
    {
        $header = $config['config']['locale'][''] ?? null;
        if (!is_array($header) || !self::isFrenchAccount()) {
            return $config;
        }

        $locale = ['' => $header];
        foreach (get_translations_for_domain(self::UI_DOMAIN)->entries as $entry) {
            if ($entry->singular !== '' && $entry->translations !== []) {
                $locale[$entry->singular] = $entry->translations;
            }
        }
        foreach (self::strings() as $source => $translation) {
            $locale[$source] = [$translation];
        }

        $config['config']['locale'] = $locale;

        return $config;
    }

    /**
     * Translate the default row names Carbon Fields resolves on the server
     *
     * @param string $translation Translated text
     * @param string $text Source text
     */
    public static function translateRowLabel(string $translation, string $text): string
    {
        if (!isset(self::ROW_LABELS[$text]) || !self::isFrenchAccount()) {
            return $translation;
        }

        return self::ROW_LABELS[$text];
    }

    /**
     * Hand the strings to Carbon Fields before its core script runs
     *
     * Some strings are read when the script is evaluated (the "Search..." of an
     * association field is a component default): the table of `carbon_fields_config`
     * arrives too late for them. They go into the copy of `@wordpress/i18n` bundled by
     * Carbon Fields (`window.cf.vendor`); if a later version renames that internal,
     * the optional chaining leaves those strings in English.
     */
    public static function preloadStrings(): void
    {
        if (!wp_script_is(self::CORE_SCRIPT, 'registered') || !self::isFrenchAccount()) {
            return;
        }

        $locale = ['' => ['domain' => self::UI_DOMAIN, 'lang' => self::LANGUAGE]];
        foreach (self::strings() as $source => $translation) {
            $locale[$source] = [$translation];
        }

        wp_add_inline_script(
            self::CORE_SCRIPT,
            sprintf(
                "window.cf.vendor['@wordpress/i18n']?.setLocaleData(%s, %s);",
                wp_json_encode($locale),
                wp_json_encode(self::UI_DOMAIN)
            ),
            'before'
        );
    }

    private static function isFrenchAccount(): bool
    {
        return str_starts_with(get_user_locale(), self::LANGUAGE);
    }

    /**
     * Strings missing from, or wrong in, the bundled French translation
     *
     * "Add %s" receives the singular name of the list. Numbers arrive bare
     * ("%s" is 3, not "3 items").
     *
     * @return array<string, string> Source string => translation
     */
    private static function strings(): array
    {
        return [
            'Add' => 'Ajouter',
            'Add %s' => 'Ajouter %s',
            'Clear' => 'Effacer',
            'Click to edit' => 'Cliquer pour modifier',
            'Close' => 'Fermer',
            'Collapse' => 'Replier',
            'Collapse All' => 'Tout replier',
            'Expand All' => 'Tout déplier',
            'Duplicate' => 'Dupliquer',
            'Edit' => 'Modifier',
            'Remove' => 'Supprimer',
            'No options.' => 'Aucune option.',
            'Please choose' => 'Choisir…',
            'Search...' => 'Rechercher…',
            'Select a color' => 'Choisir une couleur',
            'Select Image' => 'Choisir une image',
            'Use Image' => 'Utiliser cette image',
            'Select File' => 'Choisir un fichier',
            'Use File' => 'Utiliser ce fichier',
            'Select Attachments' => 'Choisir des fichiers',
            'Use Attachments' => 'Utiliser ces fichiers',
            'Select Date' => 'Choisir une date',
            'Select Time' => 'Choisir une heure',
            'Show All Options' => 'Afficher toutes les options',
            'Show Less Options' => 'Afficher moins d\'options',
            'Showing %1$d of %2$d results' => '%1$d résultats affichés sur %2$d',
            'There are no entries yet.' => 'Rien pour l\'instant.',
            'This field is required.' => 'Ce champ est obligatoire.',
            'Maximum number of items reached (%s items)' => "Nombre maximum atteint\u{00A0}: %s.",
            'Minimum number of items not reached (%s items)' => "Nombre minimum non atteint\u{00A0}: %s.",
            'Minimum number of rows not reached (%1$d %2$s)' => "Il en faut au moins\u{00A0}%1\$d (%2\$s).",
            'An error occured.' => 'Une erreur est survenue.',
            'An error occurred while trying to fetch association options.' => 'Les choix n\'ont pas pu être chargés.',
            'An error occurred while trying to fetch files data.' => 'Le fichier n\'a pas pu être chargé.',
            'An error occurred while trying to fetch oembed preview.' => 'L\'aperçu n\'a pas pu être chargé.',
            'Not Found' => 'Introuvable',
            'Thumbnail' => 'Miniature',
            'Visual' => 'Visuel',
            'Text' => 'Texte',
        ];
    }
}
