<?php
namespace netibschool;

/**
 * Days of the semester, seen from "today", which is in its eighth week. All times are those of the school.
 */
final class semester {
    /** The week that is taught today. */
    public const NOW = 8;
    /** Weekday of the homework of the weeks that are over, 1 for Monday. */
    private const WEEKDAY = ['MATH9' => 5, 'PHYS9' => 4, 'ENGL9' => 5, 'CHEM9' => 3, 'BIOL9' => 2];
    /** Homework of last week, of this week and of the next, in days from today. */
    private const NEAR = [
        'MATH9' => [7 => -1, 8 => 1, 9 => 8],
        'PHYS9' => [7 => -2, 8 => 0],
        'ENGL9' => [7 => -4, 8 => 3, 9 => 9],
        'CHEM9' => [7 => -3, 8 => 2],
        'BIOL9' => [7 => -1, 8 => 5],
    ];
    /** The quiz that is still to come: days until it opens and until it closes. */
    private const NEXT = [
        'MATH9' => [2, 4], 'PHYS9' => [5, 7], 'ENGL9' => [0, 5], 'CHEM9' => [3, 6], 'BIOL9' => [6, 8],
    ];
    /** Order of the subjects in the timetable, and weekday of their examinations. */
    public const SUBJECTS = ['MATH9' => 0, 'ENGL9' => 1, 'PHYS9' => 2, 'CHEM9' => 3, 'BIOL9' => 4];

    /** Midnight today. */
    public readonly int $today;
    /** The Monday on which the semester began. */
    public readonly int $start;

    public function __construct(int $today) {
        $this->today = usergetmidnight($today);
        $weekday = (int) userdate($this->today, '%u');
        $this->start = $this->today - ($weekday - 1 + (self::NOW - 1) * 7) * DAYSECS;
    }

    /** What has happened until now. Seven in the morning, so that everything written today is before any visit. */
    public function now(): int {
        return $this->today + 7 * HOURSECS;
    }

    /** A moment some days from today. */
    public function day(int $days, float $hour = 0): int {
        return $this->today + $days * DAYSECS + (int) round($hour * HOURSECS);
    }

    /** A moment in a week of the semester. */
    public function week(int $week, int $weekday, float $hour = 0): int {
        return $this->start + (($week - 1) * 7 + $weekday - 1) * DAYSECS + (int) round($hour * HOURSECS);
    }

    /** Midnight of the first weekday on or after a moment. */
    public static function weekday(int $time): int {
        $weekday = (int) userdate($time, '%u');
        return $time + max(0, 8 - $weekday) % 7 * ($weekday > 5 ? 1 : 0) * DAYSECS;
    }

    /** One minute before midnight on the day on which homework is due. */
    public function due(string $code, int $week): int {
        $near = self::NEAR[$code][$week] ?? null;
        $day = $near === null ? $this->week($week, self::WEEKDAY[$code]) : $this->day($near);
        return $day + DAYSECS - MINSECS;
    }

    /** When a quiz opens and closes. */
    public function quiz(string $code, string $key): array {
        return match ($key) {
            'first' => [$this->week(3, 4, 8), $this->week(4, 1, 0) - MINSECS],
            'exam' => [$this->week(6, self::SUBJECTS[$code] + 1, 9), $this->week(6, self::SUBJECTS[$code] + 1, 10.25)],
            'second' => [$this->day(-6, 8), $this->day(-1) - MINSECS],
            'next' => $this->next($code),
        };
    }

    private function next(string $code): array {
        [$opens, $closes] = self::NEXT[$code];
        return [
            $opens ? self::weekday($this->day($opens)) + 8 * HOURSECS : $this->day(0, 6.75),
            max(self::weekday($this->day($opens)) + 2 * DAYSECS, $this->day($closes)) + DAYSECS - MINSECS,
        ];
    }

    /** Morning of the examination at the end of the semester. */
    public function final(string $code): int {
        return $this->week(12, self::SUBJECTS[$code] + 1, 9);
    }

    /** A moment written as in the content files: w5 is the Monday of week 5, any number counts days from today. */
    public function announced(string $when): int {
        return $when[0] === 'w' ? $this->week((int) substr($when, 1), 1, 8.2) : $this->day((int) $when, $when === '0' ? 6.7 : 14.5);
    }
}
