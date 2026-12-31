<?php
namespace netibschool;

/**
 * What kind of student each account is. Everything that a student does follows from this and from the task, never from chance:
 * a second run gives the same school.
 */
final class people {
    /** Students with a story, by number. The others differ only by what their number gives them. */
    private const STORIES = [
        'steady' => [13, 22, 31, 53, 76], 'improving' => [24, 37, 56, 79, 91], 'onesubject' => [9, 20, 42, 64, 85],
        'missing' => [4, 29, 48, 71, 96], 'late' => [6, 34, 59, 82], 'exams' => [11, 28, 45, 68, 93],
        'reviser' => [15, 40, 62, 88], 'away' => [47, 75],
    ];
    /** What is known about single pieces of work, because a message speaks of it: account, course, week => plan. */
    private const FIXED = [
        'student001' => [
            'MATH9' => [2 => ['returned' => true], 6 => ['wrong' => [3 => 1]], 7 => ['format' => 'photo']],
            'PHYS9' => [7 => ['missing' => true]],
            'ENGL9' => [7 => ['wrong' => [2 => 1], 'returned' => true]],
            'CHEM9' => [7 => ['wrong' => [3 => 0]]],
            'BIOL9' => [2 => ['format' => 'photo'], 7 => ['extension' => 2, 'missing' => true]],
        ],
        'student004' => ['MATH9' => [4 => ['late' => 3], 5 => ['sent' => -4]]],
        'student008' => ['MATH9' => [7 => ['wrong' => [3 => 0]]]],
        'student011' => ['MATH9' => [7 => ['extension' => 1, 'missing' => true]]],
        'student013' => ['CHEM9' => [3 => ['wrong' => [], 'format' => 'photo']]],
        'student018' => ['ENGL9' => [5 => ['wrong' => [], 'version' => 1]]],
        'student024' => ['MATH9' => [5 => ['format' => 'text']]],
        'student031' => ['ENGL9' => [3 => ['wrong' => [], 'version' => 1]]],
    ];

    /** A number from 0 to 1 that belongs to these words and no others. */
    public static function draw(string|int ...$about): float {
        return hexdec(substr(md5(implode('|', $about)), 0, 7)) / 0xfffffff;
    }

    /** One of several things, chosen in the same way. */
    public static function pick(array $choices, string|int ...$about): mixed {
        return array_values($choices)[min(count($choices) - 1, (int) (self::draw(...$about) * count($choices)))];
    }

    /** Text with [[one|or|another]] in it, settled for one student. */
    public static function settle(string $text, string|int ...$about): string {
        $number = 0;
        return preg_replace_callback('/\[\[(.*?)\]\]/su', static function ($found) use ($about, &$number) {
            return self::pick(explode('|', $found[1]), 'word', $number++, ...$about);
        }, $text);
    }

    /** The story of a student, or an empty string. */
    public static function story(string $username): string {
        $number = (int) substr($username, 7);
        foreach (self::STORIES as $story => $numbers) {
            if (in_array($number, $numbers, true)) {
                return $story;
            }
        }
        return '';
    }

    /** How a student works in one subject. */
    public static function profile(string $username, string $code): \stdClass {
        $story = self::story($username);
        // The sum of three draws is close to a bell curve.
        $bell = (self::draw($username, 1) + self::draw($username, 2) + self::draw($username, 3)) / 3 - 0.5;
        $profile = (object) [
            'story' => $story,
            'ability' => 0.73 + 0.75 * $bell + 0.24 * (self::draw($username, $code, 'taste') - 0.5),
            'trend' => 0.1 * (self::draw($username, 'trend') - 0.4),
            'exam' => -0.12 * self::draw($username, 'exam'),
            'missing' => 0.03 + 0.05 * self::draw($username, 'missing'),
            'late' => 0.02 + 0.08 * self::draw($username, 'late'),
            'reading' => 0.55 + 0.4 * self::draw($username, 'reading'),
            'lastweek' => $story === 'away' ? 6 : 99,
        ];
        $weak = array_keys(semester::SUBJECTS)[(int) substr($username, 7) % 5];
        match ($story) {
            'steady' => [$profile->ability, $profile->missing, $profile->late] = [0.95, 0, 0],
            'improving' => [$profile->ability, $profile->trend] = [0.62, 0.45],
            'onesubject' => $profile->ability = $code === $weak ? 0.36 : 0.86,
            'missing' => [$profile->ability, $profile->missing] = [0.6, 0.32],
            'late' => $profile->late = 0.45,
            'exams' => [$profile->ability, $profile->exam] = [0.88, -0.38],
            'reviser' => $profile->ability = 0.6,
            'away' => $profile->ability = 0.5,
            default => null,
        };
        if ($username === 'student001') {
            $bias = ['MATH9' => 0.08, 'ENGL9' => 0.05, 'CHEM9' => 0, 'BIOL9' => 0.1, 'PHYS9' => -0.16][$code];
            [$profile->ability, $profile->trend, $profile->missing, $profile->late, $profile->reading, $profile->exam]
                = [0.8 + $bias, 0.06, 0, 0, 1, -0.04];
        }
        return $profile;
    }

    /** How likely a right answer is. */
    public static function chance(\stdClass $profile, int $week, bool $isexam = false): float {
        $chance = $profile->ability + $profile->trend * ($week - 4) / 4 + ($isexam ? $profile->exam : 0);
        return max(0.08, min(0.985, $chance));
    }

    /**
     * What a student does with one piece of homework.
     *
     * @param array $homework From the content file.
     * @return \stdClass Marks, answers and remarks for each question, and when and how the work is handed in.
     */
    public static function plan(string $username, string $code, int $week, array $homework): \stdClass {
        $profile = self::profile($username, $code);
        $fixed = self::FIXED[$username][$code][$week] ?? [];
        $chance = self::chance($profile, $week);
        $answers = [];
        foreach ($homework[3] as $number => [$question, $marks, $right, $praise, $mistakes]) {
            $draw = self::draw($username, $code, $week, $number);
            $mistake = isset($fixed['wrong']) ? ($fixed['wrong'][$number] ?? null)
                : ($draw < $chance ? null : self::pick(array_keys($mistakes), $username, $code, $week, $number, 'which'));
            $versions = (array) $right;
            $version = $fixed['version'] ?? (int) (self::draw($username, $code, $week, 'version') * 1000);
            [$text, $earned, $remark] = $mistake === null
                ? [$versions[$version % count($versions)], $marks, $praise] : $mistakes[$mistake];
            $answers[] = (object) [
                'question' => $question, 'marks' => $marks, 'earned' => $earned, 'remark' => $remark,
                'isright' => $mistake === null, 'text' => self::settle($text, $username, $code, $week),
                'corrected' => self::settle($versions[$version % count($versions)], $username, $code, $week),
            ];
        }
        $earned = array_sum(array_column($answers, 'earned'));
        $share = $earned / $homework[2];
        $ismissing = $fixed['missing'] ?? (!$fixed && ($week > $profile->lastweek
            || self::draw($username, $code, $week, 'missing') < $profile->missing));
        $islate = isset($fixed['late']) || !$fixed && self::draw($username, $code, $week, 'late') < $profile->late;
        return (object) [
            'answers' => $answers,
            'earned' => $earned,
            'share' => $share,
            'ismissing' => $ismissing,
            'late' => $islate ? ($fixed['late'] ?? 1 + (int) (3 * self::draw($username, $code, $week, 'howlate'))) : 0,
            'sent' => $fixed['sent'] ?? null,
            'extension' => $fixed['extension'] ?? null,
            'isreturned' => $fixed['returned'] ?? (!$fixed && $week >= 2 && $share < ($code === 'ENGL9' && $week === 7 ? 0.8 : 0.6)
                && self::draw($username, $code, $week, 'returned') < ($profile->story === 'reviser' ? 0.8 : ($code === 'ENGL9' && $week === 7 ? 0.5 : 0.12))),
            'format' => $fixed['format'] ?? self::format($username, $code, $week),
        ];
    }

    /** Whether work is typed, photographed or a file. */
    private static function format(string $username, string $code, int $week): string {
        $draw = self::draw($username, $code, $week, 'format');
        $isdrawing = $code === 'BIOL9' && $week === 2 || $code === 'CHEM9' && $week === 3;
        [$photo, $pdf] = match (true) {
            $isdrawing => [0.88, 0.12],
            $code === 'ENGL9' => [0.08, 0.27],
            in_array($code, ['MATH9', 'PHYS9']) => $week >= 6 ? [0.6, 0.18] : [0.15, 0.1],
            default => $week >= 7 ? [0.35, 0.15] : [0.12, 0.08],
        };
        return $draw < $photo ? 'photo' : ($draw < $photo + $pdf * 0.6 ? 'pdf' : ($draw < $photo + $pdf ? 'scan' : 'text'));
    }

    /** The written part of a grade: what was right, what was not and why, and what comes next. */
    public static function comment(array $answers, bool $hasquestions, string $teacher, string $extra, bool $isreturned): string {
        $label = static fn($number) => $hasquestions
            ? 'Question ' . ($number + 1) : preg_replace('/^(.*?)( \(.*)?$/', '$1', $answers[$number]->question);
        $parts = [];
        $right = array_filter($answers, static fn($answer) => $answer->isright);
        $wrong = array_diff_key($answers, $right);
        // Two remarks on what succeeded are enough, and one when there is much to say about the rest.
        foreach (array_slice($right, 0, count($wrong) > 1 ? 1 : 2, true) as $number => $answer) {
            $parts[] = $hasquestions ? 'In question ' . ($number + 1) . " you {$answer->remark}."
                : $label($number) . ": you {$answer->remark}.";
        }
        foreach ($wrong as $number => $answer) {
            $parts[] = $label($number) . ': ' . $answer->remark;
        }
        if ($isreturned) {
            $names = array_map(static fn($number) => $hasquestions ? 'question ' . ($number + 1) : '"' . $label($number) . '"', array_keys($wrong));
            $last = array_pop($names);
            $parts[] = ($hasquestions ? 'Please correct ' : 'Please improve the part ') . ($names ? implode(', ', $names) . ' and ' : '')
                . $last . ' and submit your work again.';
        } else if (!$wrong && $extra !== '') {
            $parts[] = self::pick(['If you want more:', 'For the weekend:', 'Something to think about:'], $teacher, $extra) . " $extra";
        }
        return implode("\n", $parts);
    }
}
