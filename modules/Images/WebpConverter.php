<?php
/**
 * Stores JPEG and PNG uploads as WebP, original included, so that no JPEG or
 * PNG is ever served: WordPress alone only converts the sizes it generates.
 *
 * @package Lemur\Images
 */

declare(strict_types=1);

namespace Lemur\Images;

class WebpConverter
{
    private const WEBP_MIME_TYPE = 'image/webp';

    /**
     * Formats converted to WebP. GIF is left alone: it may be animated.
     */
    private const CONVERTED_MIME_TYPES = ['image/jpeg', 'image/png'];

    /**
     * WordPress defaults to 86 for WebP; 82 is visually the same on photos for
     * noticeably lighter files.
     */
    private const WEBP_QUALITY = 82;

    public static function init(): void
    {
        add_filter('image_editor_output_format', [self::class, 'outputWebp']);
        add_filter('wp_editor_set_quality', [self::class, 'setQuality'], 10, 2);
        add_filter('wp_handle_upload', [self::class, 'convertUpload']);
    }

    /**
     * Whether the server's image library can write WebP
     */
    public static function isSupported(): bool
    {
        return wp_image_editor_supports(['mime_type' => self::WEBP_MIME_TYPE]);
    }

    /**
     * Generate every image size in WebP
     *
     * @param array<string, string> $formats Output format by source mime type
     * @return array<string, string>
     */
    public static function outputWebp(array $formats): array
    {
        if (!self::isSupported()) {
            return $formats;
        }

        foreach (self::CONVERTED_MIME_TYPES as $mime_type) {
            $formats[$mime_type] = self::WEBP_MIME_TYPE;
        }

        return $formats;
    }

    /**
     * @param int    $quality   Quality proposed by WordPress
     * @param string $mime_type Mime type being written
     */
    public static function setQuality(int $quality, string $mime_type): int
    {
        return $mime_type === self::WEBP_MIME_TYPE ? self::WEBP_QUALITY : $quality;
    }

    /**
     * Replace an uploaded JPEG or PNG by its WebP version
     *
     * @param array{file: string, url: string, type: string} $upload
     * @return array{file: string, url: string, type: string}
     */
    public static function convertUpload(array $upload): array
    {
        if (!in_array($upload['type'], self::CONVERTED_MIME_TYPES, true) || !self::isSupported()) {
            return $upload;
        }

        $webp_path = self::convertFile($upload['file']);

        // The upload stays usable in its own format; the cause is in the log.
        if ($webp_path === null) {
            return $upload;
        }

        return [
            'file' => $webp_path,
            'url'  => trailingslashit(dirname($upload['url'])) . basename($webp_path),
            'type' => self::WEBP_MIME_TYPE,
        ] + $upload;
    }

    /**
     * Write the WebP version of an image next to it and delete the source
     *
     * @return string|null Path of the WebP file, null when the conversion failed
     */
    public static function convertFile(string $source_path): ?string
    {
        $editor = wp_get_image_editor($source_path);

        if (is_wp_error($editor)) {
            self::logFailure($source_path, $editor->get_error_message());
            return null;
        }

        // WebP carries no EXIF orientation WordPress can read back: apply it now.
        $editor->maybe_exif_rotate();

        $directory = dirname($source_path);
        $webp_name = wp_unique_filename($directory, pathinfo($source_path, PATHINFO_FILENAME) . '.webp');
        $saved = $editor->save(trailingslashit($directory) . $webp_name, self::WEBP_MIME_TYPE);

        if (is_wp_error($saved)) {
            self::logFailure($source_path, $saved->get_error_message());
            return null;
        }

        wp_delete_file($source_path);

        return $saved['path'];
    }

    private static function logFailure(string $source_path, string $reason): void
    {
        error_log(sprintf('Lemur WebpConverter: %s not converted to WebP: %s', basename($source_path), $reason));
    }
}
