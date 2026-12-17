<?php

/**
 * Climbing slots formatting
 *
 * @package Lemur\Club
 */

declare(strict_types=1);

namespace Lemur\Club;

/**
 * Turns the slots of a place into the forms the site displays
 *
 * A slot is `['day' => 'lundi', 'start' => '18:00', 'end' => '22:30', 'note' => '']`.
 */
class Schedule
{
    public const KEY_DAY = 'day';
    public const KEY_START = 'start';
    public const KEY_END = 'end';
    public const KEY_NOTE = 'note';

    // Week order, and the Schema.org name of each day.
    private const SCHEMA_DAYS = [
        'lundi' => 'Monday',
        'mardi' => 'Tuesday',
        'mercredi' => 'Wednesday',
        'jeudi' => 'Thursday',
        'vendredi' => 'Friday',
        'samedi' => 'Saturday',
        'dimanche' => 'Sunday',
    ];

    private const TIME_PATTERN = '/^(?:[01]\d|2[0-3]):[0-5]\d$/';
    private const HOUR_MARK = 'h';
    private const FULL_HOUR = '00';
    private const RANGE_SEPARATOR = '-';
    private const LIST_SEPARATOR = ', ';
    private const ROW_RANGES_SEPARATOR = ' / ';

    /**
     * Day labels indexed by stored value, in week order
     *
     * @return array<string, string>
     */
    public static function dayLabels(): array
    {
        return [
            'lundi' => __('Lundi', 'lemur'),
            'mardi' => __('Mardi', 'lemur'),
            'mercredi' => __('Mercredi', 'lemur'),
            'jeudi' => __('Jeudi', 'lemur'),
            'vendredi' => __('Vendredi', 'lemur'),
            'samedi' => __('Samedi', 'lemur'),
            'dimanche' => __('Dimanche', 'lemur'),
        ];
    }

    /**
     * Complete slots only, sorted by day then start time
     *
     * A row still being filled in (no day or no time) is not a slot yet.
     *
     * @param array<int, array<string, mixed>> $rows Rows as stored by the slots field
     * @return array<int, array{day: string, start: string, end: string, note: string}>
     */
    public static function normalize(array $rows): array
    {
        $slots = [];
        foreach ($rows as $row) {
            $slot = [
                self::KEY_DAY => (string) ($row[self::KEY_DAY] ?? ''),
                self::KEY_START => (string) ($row[self::KEY_START] ?? ''),
                self::KEY_END => (string) ($row[self::KEY_END] ?? ''),
                self::KEY_NOTE => trim((string) ($row[self::KEY_NOTE] ?? '')),
            ];
            if (self::isComplete($slot)) {
                $slots[] = $slot;
            }
        }

        $dayOrder = array_flip(array_keys(self::SCHEMA_DAYS));
        usort($slots, static fn (array $a, array $b): int => [$dayOrder[$a[self::KEY_DAY]], $a[self::KEY_START]]
            <=> [$dayOrder[$b[self::KEY_DAY]], $b[self::KEY_START]]);

        return $slots;
    }

    /**
     * One sentence per identical set of ranges: "Lundi, mardi, jeudi : 18h-22h30"
     *
     * @param array<int, array{day: string, start: string, end: string, note: string}> $slots Normalized slots
     * @return array<int, string>
     */
    public static function groupedLines(array $slots): array
    {
        /* translators: separator between two time ranges of the same day, in a sentence */
        $rangesSeparator = __(' et ', 'lemur');
        $lines = [];
        foreach (self::groupedDayRows($slots) as $row) {
            $days = array_map('mb_strtolower', $row['days']);
            /* translators: 1: days sharing the same hours, 2: time ranges */
            $lines[] = sprintf(
                __('%1$s : %2$s', 'lemur'),
                self::capitalize(implode(self::LIST_SEPARATOR, $days)),
                implode($rangesSeparator, $row['ranges'])
            );
        }

        return $lines;
    }

    /**
     * Days with the same time ranges, ordered by the first day in each group.
     *
     * @param array<int, array{day: string, start: string, end: string, note: string}> $slots Normalized slots
     * @return array<int, array{days: array<int, string>, ranges: array<int, string>}>
     */
    public static function groupedDayRows(array $slots): array
    {
        $labels = self::dayLabels();
        $groups = [];
        foreach (self::rangesByDay($slots) as $day => $ranges) {
            $key = implode(self::ROW_RANGES_SEPARATOR, $ranges);
            $groups[$key] ??= ['days' => [], 'ranges' => $ranges];
            $groups[$key]['days'][] = $labels[$day];
        }

        return array_values($groups);
    }

    /**
     * One row per day, for tables and definition lists
     *
     * @param array<int, array{day: string, start: string, end: string, note: string}> $slots Normalized slots
     * @return array<int, array{day: string, hours: string, note: string}>
     */
    public static function dayRows(array $slots): array
    {
        $labels = self::dayLabels();
        $notesByDay = [];
        foreach ($slots as $slot) {
            if ($slot[self::KEY_NOTE] !== '') {
                $notesByDay[$slot[self::KEY_DAY]][$slot[self::KEY_NOTE]] = true;
            }
        }

        $rows = [];
        foreach (self::rangesByDay($slots) as $day => $ranges) {
            $rows[] = [
                'day' => $labels[$day],
                'hours' => implode(self::ROW_RANGES_SEPARATOR, $ranges),
                'note' => implode(self::LIST_SEPARATOR, array_keys($notesByDay[$day] ?? [])),
            ];
        }

        return $rows;
    }

    /**
     * Schema.org `OpeningHoursSpecification` list
     *
     * @param array<int, array{day: string, start: string, end: string, note: string}> $slots Normalized slots
     * @return array<int, array<string, string>>
     */
    public static function openingHoursSpecification(array $slots): array
    {
        return array_map(static fn (array $slot): array => [
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => self::SCHEMA_DAYS[$slot[self::KEY_DAY]],
            'opens' => $slot[self::KEY_START],
            'closes' => $slot[self::KEY_END],
        ], $slots);
    }

    /**
     * @param array{day: string, start: string, end: string, note: string} $slot
     */
    private static function isComplete(array $slot): bool
    {
        return isset(self::SCHEMA_DAYS[$slot[self::KEY_DAY]])
            && preg_match(self::TIME_PATTERN, $slot[self::KEY_START]) === 1
            && preg_match(self::TIME_PATTERN, $slot[self::KEY_END]) === 1;
    }

    /**
     * Displayed ranges of each day, in week order
     *
     * @param array<int, array{day: string, start: string, end: string, note: string}> $slots Normalized slots
     * @return array<string, array<int, string>>
     */
    private static function rangesByDay(array $slots): array
    {
        $ranges = [];
        foreach ($slots as $slot) {
            $ranges[$slot[self::KEY_DAY]][] = self::formatTime($slot[self::KEY_START])
                . self::RANGE_SEPARATOR
                . self::formatTime($slot[self::KEY_END]);
        }

        return $ranges;
    }

    /**
     * "18:00" becomes "18h", "22:30" becomes "22h30"
     */
    private static function formatTime(string $time): string
    {
        [$hours, $minutes] = explode(':', $time);

        return (int) $hours . self::HOUR_MARK . ($minutes === self::FULL_HOUR ? '' : $minutes);
    }

    private static function capitalize(string $text): string
    {
        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }
}
