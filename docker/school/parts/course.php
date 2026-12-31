<?php
namespace netibschool;

use local_netib\local\{announcements, grader, handin, homework, material};

/**
 * One course of the semester. Everything that happened is put on a list with its time and then done in that order, by the person
 * who did it, through the functions behind the pages of 2Netib and Moodle.
 */
final class course {
    /** Every generated activity carries this in its ID number, so that it can be told from what people add. */
    public const MARK = 'SELAM-';

    private \stdClass $course;
    /** @var \stdClass[] The two teachers. The first has sections 9A and 9B, the second 9C and 9D. */
    private array $teachers;
    /** @var \stdClass[] Students by account name, with their section. */
    private array $students;
    /** @var array[] What happens, as [time, order, function]. */
    private array $agenda = [];
    /** @var int[] Course module ids: homework by week, materials by week, quizzes by key. */
    private array $homework = [];
    private array $materials = [];
    private array $quizzes = [];
    private array $gradecats = [];

    public function __construct(private readonly array $content, private readonly semester $semester) {
        global $DB;

        $this->course = $DB->get_record('course', ['idnumber' => "SELAM-2019-{$content['code']}"], '*', MUST_EXIST);
        $context = \core\context\course::instance($this->course->id);
        $role = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        $this->teachers = array_values(get_role_users($role, $context, false, 'u.*', 'u.username'));
        $this->students = [];
        foreach (groups_get_all_groups($this->course->id) as $group) {
            foreach (groups_get_members($group->id, 'u.*', 'u.username') as $user) {
                if (str_starts_with($user->username, 'student')) {
                    $user->section = substr($group->name, -2);
                    $user->groupid = (int) $group->id;
                    $this->students[$user->username] = $user;
                }
            }
        }
        if (count($this->teachers) !== 2 || count($this->students) !== 100) {
            throw new \RuntimeException("{$content['code']}: expected 2 teachers and 100 students.");
        }
    }

    /** Builds the whole course. */
    public function build(callable $log): void {
        $this->plan_course();
        $this->plan_announcements();
        usort($this->agenda, static fn($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $done = 0;
        // Homework and quizzes add to the list when they are created, because their ids are known only then.
        while ($this->agenda) {
            [$time, , $do] = array_shift($this->agenda);
            clock::set($time);
            $do();
            if (++$done % 500 === 0) {
                $log("{$this->content['code']}: $done steps, " . userdate($time, '%d %b'));
            }
        }
        rebuild_course_cache($this->course->id);
        $log("{$this->content['code']}: finished, $done steps");
    }

    /** Puts something on the list. What would be later than now has not happened. */
    private function at(int $time, callable $do): bool {
        static $order = 0;
        if ($time > $this->semester->now()) {
            return false;
        }
        $entry = [$time, $order++, $do];
        // The list is sorted, so the place is found by halving.
        [$low, $high] = [0, count($this->agenda)];
        while ($low < $high) {
            $middle = intdiv($low + $high, 2);
            [$low, $high] = $this->agenda[$middle][0] <= $time ? [$middle + 1, $high] : [$low, $middle];
        }
        array_splice($this->agenda, $low, 0, [$entry]);
        return true;
    }

    /** Acts as somebody, who is seen to have been in the course. */
    private function as(\stdClass $user): void {
        \core\session\manager::set_user($user);
        user_accesstime_log($this->course->id);
    }

    private function visit(\stdClass $user): void {
        $this->as($user);
        course_view(\core\context\course::instance($this->course->id));
    }

    private function teacher_of(\stdClass $student): \stdClass {
        return $this->teachers[in_array($student->section, ['9A', '9B']) ? 0 : 1];
    }

    /** The course page, the gradebook and the material of every week. */
    private function plan_course(): void {
        $semester = $this->semester;
        $this->at($semester->week(1, 1) - 10 * DAYSECS + 10 * HOURSECS, function () {
            $this->as($this->teachers[0]);
            $this->create_units();
            $this->create_gradebook();
            $this->create_syllabus();
        });
        foreach (array_keys($this->content['weeks']) as $week) {
            // Published on the Friday before. What comes next is there already, and opens on its day.
            $time = min($semester->week($week, 1) - 3 * DAYSECS + 15 * HOURSECS, $semester->day(-1, 15) + $week * MINSECS);
            $this->at($time, fn() => $this->create_week($week));
        }
    }

    private function create_units(): void {
        global $DB;

        course_create_sections_if_missing($this->course, range(0, count($this->content['weeks'])));
        foreach ($this->content['weeks'] as $week => $unit) {
            $section = $DB->get_record('course_sections', ['course' => $this->course->id, 'section' => $week], '*', MUST_EXIST);
            course_update_section($this->course, $section, [
                'name' => "Week $week: {$unit['name']}",
                'summary' => '<p>' . s($unit['about']) . '</p>',
                'summaryformat' => FORMAT_HTML,
            ]);
        }
        \core_courseformat\formatactions::section($this->course)->set_marker(
            get_fast_modinfo($this->course->id)->get_section_info(semester::NOW),
            true,
        );
        $this->course = get_course($this->course->id);
    }

    private function create_gradebook(): void {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        require_once($CFG->libdir . '/grade/grade_category.php');

        $root = \grade_category::fetch_course_category($this->course->id);
        $root->aggregation = GRADE_AGGREGATE_WEIGHTED_MEAN;
        $root->update();
        $total = $root->load_grade_item();
        $total->grademax = 100;
        $total->update();
        foreach (['homework' => ['Homework', 40], 'quiz' => ['Quizzes', 25], 'exam' => ['Mid-semester examination', 35]] as $key => $about) {
            $category = new \grade_category(['courseid' => $this->course->id, 'fullname' => $about[0]], false);
            $category->aggregation = GRADE_AGGREGATE_WEIGHTED_MEAN2;
            $category->aggregateonlygraded = 1;
            $category->insert();
            $item = $category->load_grade_item();
            $item->aggregationcoef = $about[1];
            $item->idnumber = self::MARK . $this->content['code'] . "-grade-$key";
            $item->update();
            $this->gradecats[$key] = $category->id;
        }
    }

    /** What the course is about, who teaches it and how it is marked. */
    private function create_syllabus(): void {
        $list = static fn($items) => '<ul><li>' . implode('</li><li>', array_map('s', $items)) . '</li></ul>';
        $rows = '';
        foreach ($this->content['weeks'] as $week => $unit) {
            $rows .= "<tr><td>$week</td><td>" . s($unit['name']) . '</td><td>' . s($unit['about']) . '</td></tr>';
        }
        $names = array_map(static fn($teacher) => s(fullname($teacher)), $this->teachers);
        $html = '<p>' . s($this->content['summary']) . '</p>'
            . "<h4>Teachers</h4><ul><li>{$names[0]}: sections 9A and 9B</li><li>{$names[1]}: sections 9C and 9D</li></ul>"
            . '<h4>What you will be able to do</h4>' . $list($this->content['objectives'])
            . '<h4>What you need</h4><p>' . s($this->content['materials']) . '</p>'
            . '<h4>The weeks</h4><table class="table"><thead><tr><th scope="col">Week</th><th scope="col">Topic</th>'
            . "<th scope=\"col\">What it is about</th></tr></thead><tbody>$rows</tbody></table>"
            . '<p>Weeks 11 and 12 are for revision and the end-of-semester examination.</p>'
            . '<h4>How your grade is made</h4><ul><li>Homework: 40 %</li><li>Quizzes: 25 %</li>'
            . '<li>Mid-semester examination: 35 %</li></ul>'
            . '<p>Homework is due every week. If you cannot finish it in time, write to your teacher before the deadline. Work that is '
            . 'returned to you can be improved and submitted again, and the better result counts.</p>';
        $this->create_text(0, 'Syllabus and learning objectives', $html, 'syllabus');
    }

    /** A page to read. The short form of 2Netib takes plain text; headings, lists and tables come from Moodle's own form. */
    private function create_text(int $unit, string $name, string $html, string $id): int {
        $module = create_module((object) [
            'modulename' => 'page', 'course' => $this->course->id, 'section' => $unit, 'visible' => 1,
            'cmidnumber' => $this->mark($id), 'groupmode' => NOGROUPS, 'name' => $name,
            'introeditor' => ['text' => '', 'format' => FORMAT_HTML, 'itemid' => 0],
            'content' => $html, 'contentformat' => FORMAT_HTML, 'display' => RESOURCELIB_DISPLAY_AUTO,
            'printintro' => 1, 'printlastmodified' => 0,
            'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => 1,
        ]);
        return (int) $module->coursemodule;
    }

    private function mark(string $id): string {
        return self::MARK . $this->content['code'] . "-$id";
    }

    private function set_mark(int $cmid, string $id): void {
        set_coursemodule_idnumber($cmid, $this->mark($id));
    }

    /** Lessons, worksheet, link, homework and quiz of one week. */
    private function create_week(int $week): void {
        global $USER;

        $this->as($this->teachers[0]);
        $unit = $this->content['weeks'][$week];
        $made = [];
        foreach ($unit['lessons'] as $number => [$title, $text]) {
            $made[] = $this->create_text($week, $title, self::to_html($text), "w$week-lesson" . ($number + 1));
        }
        if (isset($unit['practice'])) {
            $draftid = file_get_unused_draft_itemid();
            self::add_draft($USER, $draftid, "worksheet-week-$week.pdf", paper::worksheet(
                $this->course->fullname,
                "Week $week",
                $unit['practice'][0],
                $unit['practice'][1],
            ));
            $data = material::get_defaults($this->course, 'file', $week);
            $data->name = "Worksheet: {$unit['practice'][0]}";
            $data->description = 'Print it, or copy the questions into your exercise book. We go through it in class.';
            $made[] = $cmid = material::create($this->course, $data, $draftid);
            $this->set_mark($cmid, "w$week-worksheet");
        }
        if (isset($unit['link'])) {
            $data = material::get_defaults($this->course, 'link', $week);
            [$data->name, $data->address, $data->description] = $unit['link'];
            $made[] = $cmid = material::create($this->course, $data);
            $this->set_mark($cmid, "w$week-link");
        }
        $this->materials[$week] = $made;
        if ($week > semester::NOW) {
            foreach ($made as $cmid) {
                calendar::open_on($cmid, $this->semester->week($week, 1, 6));
            }
        }
        if (isset($unit['homework'])) {
            $this->create_homework($week, $unit['homework']);
        }
        foreach ([3 => 'first', 6 => 'exam', 7 => 'second', 8 => 'next'] as $at => $key) {
            if ($at === $week) {
                $this->create_quiz($week, $key, ...$this->content['quizzes'][$key]);
            }
        }
        $this->plan_reading($week);
    }

    /** Puts a file where an upload would be. */
    private static function add_draft(\stdClass $user, int $draftid, string $name, string $bytes): void {
        get_file_storage()->create_file_from_string([
            'contextid' => \core\context\user::instance($user->id)->id, 'component' => 'user', 'filearea' => 'draft',
            'itemid' => $draftid, 'filepath' => '/', 'filename' => $name, 'userid' => $user->id,
        ], $bytes);
    }

    /** Clears an upload that has been saved elsewhere. */
    private static function drop_draft(\stdClass $user, int $draftid): void {
        get_file_storage()->delete_area_files(\core\context\user::instance($user->id)->id, 'user', 'draft', $draftid);
    }

    /** The small markup of the content files: headings, lists, examples and bold words. */
    public static function to_html(string $text): string {
        $html = '';
        $kind = '';
        $items = [];
        $close = static function () use (&$html, &$kind, &$items) {
            $html .= match ($kind) {
                'p' => '<p>' . implode('<br>', $items) . '</p>',
                'ul', 'ol' => "<$kind><li>" . implode('</li><li>', $items) . "</li></$kind>",
                'quote' => '<blockquote><p>' . implode('<br>', $items) . '</p></blockquote>',
                default => '',
            };
            [$kind, $items] = ['', []];
        };
        foreach (explode("\n", trim($text)) as $line) {
            $line = trim($line);
            [$next, $rest] = match (true) {
                $line === '' => ['', ''],
                str_starts_with($line, '# ') => ['h', substr($line, 2)],
                str_starts_with($line, '- ') => ['ul', substr($line, 2)],
                str_starts_with($line, '> ') => ['quote', substr($line, 2)],
                (bool) preg_match('/^\d+\. (.*)$/u', $line, $found) => ['ol', $found[1]],
                default => ['p', $line],
            };
            if ($next !== $kind || $next === 'h') {
                $close();
            }
            $rest = preg_replace(['/\*\*(.+?)\*\*/u', '/\*(\S.*?\S)\*/u'], ['<strong>$1</strong>', '<em>$1</em>'], s($rest));
            if ($next === 'h') {
                $html .= "<h4>$rest</h4>";
            } else if ($next !== '') {
                $kind = $next;
                $items[] = $rest;
            }
        }
        $close();
        return $html;
    }

    /** Students open the material of a week on their own days. */
    private function plan_reading(int $week): void {
        if ($week > semester::NOW) {
            return;
        }
        $code = $this->content['code'];
        foreach ($this->students as $username => $student) {
            $profile = people::profile($username, $code);
            foreach ($this->materials[$week] as $position => $cmid) {
                $isreader = people::draw($username, $code, $week, $position, 'reads') < $profile->reading;
                if ($username === 'student001' && $week === semester::NOW) {
                    // The first lesson of this week is done, the second is next.
                    if (!$position) {
                        $this->at($this->semester->day(-1, 17.4), fn() => $this->read($student, $cmid));
                    }
                    continue;
                }
                if ($isreader && $week <= $profile->lastweek) {
                    $day = 1 + (int) (6 * people::draw($username, $code, $week, 'day')) + intdiv($position, 2);
                    $hour = 15.5 + 5.5 * people::draw($username, $code, $week, 'hour') + $position / 6;
                    $this->at($this->semester->week($week, $day, $hour), fn() => $this->read($student, $cmid));
                }
            }
        }
        if ($week === 1) {
            $syllabus = get_coursemodule_from_id('page', $this->find('syllabus'), 0, false, MUST_EXIST);
            foreach ($this->students as $username => $student) {
                $hour = 8 + 12 * people::draw($username, $code, 'syllabus');
                $this->at($this->semester->week(1, 1, $hour), fn() => $this->read($student, $syllabus->id));
            }
        }
    }

    private function find(string $id): int {
        global $DB;
        return (int) $DB->get_field('course_modules', 'id', ['course' => $this->course->id, 'idnumber' => $this->mark($id)], MUST_EXIST);
    }

    private function read(\stdClass $student, int $cmid): void {
        global $CFG, $DB;

        $this->visit($student);
        $cm = get_fast_modinfo($this->course)->get_cm($cmid);
        require_once("$CFG->dirroot/mod/$cm->modname/lib.php");
        $record = $DB->get_record($cm->modname, ['id' => $cm->instance], '*', MUST_EXIST);
        ("{$cm->modname}_view")($record, $this->course, $cm->get_course_module_record(true), $cm->context);
    }

    /** Homework, and what becomes of it. */
    private function create_homework(int $week, array $about): void {
        $code = $this->content['code'];
        $questions = $about[3] ?? [];
        // English homework is one text and says how it is marked. Other homework has questions.
        $isparts = $code === 'ENGL9' && $questions && !preg_match('/[?.]$/', $questions[0][0]);
        $lines = array_map(
            static fn($number, $question) => $isparts ? "$question[0]: $question[1] points"
                : ($number + 1) . ". $question[0]" . (isset($question[1]) ? " ($question[1] points)" : ''),
            array_keys($questions),
            $questions,
        );
        $data = homework::get_defaults($this->course, time());
        $data->name = "Homework $week: $about[0]";
        $data->instructions = $about[1] . ($isparts ? "\n\nHow your work is marked:" : '') . ($lines ? "\n\n" : '')
            . implode("\n", $lines);
        $data->topic = $week;
        $data->duedate = $this->semester->due($code, $week);
        $data->grade = $about[2];
        $data->gradecat = $this->gradecats['homework'];
        $data->classsections = array_keys(homework::get_class_sections($this->course->id));
        // One teacher grades a whole class first and releases the grades together.
        $data->holdgrades = $code === 'PHYS9' && $week === 7;
        $cmid = homework::create($this->course, $data)->id;
        $this->homework[$week] = $cmid;
        $this->set_mark($cmid, "w$week-homework");
        if (isset($questions[0][4])) {
            $this->plan_work($week, $about, !$isparts);
        }
    }

    /** What every student does with one piece of homework, and what the teacher answers. */
    private function plan_work(int $week, array $about, bool $hasquestions): void {
        $code = $this->content['code'];
        $semester = $this->semester;
        $due = $semester->due($code, $week);
        $isnow = $week === semester::NOW;
        $places = [];
        foreach ($this->students as $username => $student) {
            $plan = people::plan($username, $code, $week, $about);
            $plan->hasquestions = $hasquestions;
            $draw = static fn(string $what) => people::draw($username, $code, $week, $what);
            $teacher = $this->teacher_of($student);
            $place = $places[$teacher->username] = ($places[$teacher->username] ?? -1) + 1;

            if ($plan->extension !== null || $plan->late && $draw('asks') < 0.4 && !$isnow) {
                $until = $plan->extension !== null ? $semester->day($plan->extension + 1) - MINSECS : $due + 4 * DAYSECS;
                $granted = min($due - 6 * HOURSECS - (int) (20 * HOURSECS * $draw('granted')), $semester->day(-1, 16.9));
                $granted = $plan->extension !== null ? $semester->day($code === 'MATH9' ? -3 : -2, $code === 'MATH9' ? 19.9 : 16.9) : $granted;
                $this->at($granted, fn() => $this->extend($week, $student, $until));
            }
            if ($isnow) {
                $this->plan_current($week, $about, $student, $plan, $due);
                continue;
            }
            if ($plan->ismissing) {
                // Old work that never came counts as nothing. Newer work can still come.
                if ($week <= 4) {
                    $time = $due + 8 * DAYSECS - 7 * HOURSECS + $place * MINSECS;
                    $this->at($time, fn() => $this->grade($week, $student, 0, 'I have not received this homework, so it counts as 0 for '
                        . 'now. If you submit it, I will read it and change the grade.'));
                }
                continue;
            }
            // In the evening of one of the last three days, and never after the deadline unless the work is late.
            $sent = $due + MINSECS - (1 + (int) (3 * $draw('day') ** 2)) * DAYSECS + (int) ((16 + 7.2 * $draw('hour')) * HOURSECS);
            if ($plan->late) {
                $sent = $due + ($plan->late - 1) * DAYSECS + (int) ((14 + 8 * $draw('hour')) * HOURSECS);
            }
            if ($plan->sent !== null) {
                $sent = $semester->day($plan->sent, 18.3);
            }
            $this->at($sent, fn() => $this->hand_in($week, $about, $student, $plan, true));
            $graded = $this->get_grading_time($code, $week, $due, $sent, $place, $plan, $student);
            if ($graded) {
                $this->plan_grading($week, $about, $student, $plan, $graded);
            }
        }
    }

    /** This week's homework: some have finished, some have begun. */
    private function plan_current(int $week, array $about, \stdClass $student, \stdClass $plan, int $due): void {
        $code = $this->content['code'];
        $semester = $this->semester;
        $draw = people::draw($student->username, $code, $week, 'early');
        $days = intdiv($due - $semester->today, DAYSECS);
        $share = [0 => 0.5, 1 => 0.24, 2 => 0.16, 3 => 0.1][$days] ?? 0.05;
        if ($student->username === 'student001') {
            if ($code === 'ENGL9') {
                $plan->answers = array_slice($plan->answers, 0, 2);
                $plan->format = 'text';
                $this->at($semester->day(-1, 19.6), fn() => $this->hand_in($week, $about, $student, $plan, false));
            }
            return;
        }
        if ($plan->ismissing) {
            return;
        }
        // Between the beginning of the week and last night.
        $time = $semester->day(-1, 15.5 + 7 * people::draw($student->username, $code, $week, 'hour'));
        if ($draw < $share) {
            $this->at($time, fn() => $this->hand_in($week, $about, $student, $plan, true));
        } else if ($draw < $share + 0.05) {
            $plan->answers = array_slice($plan->answers, 0, 2);
            $this->at($time, fn() => $this->hand_in($week, $about, $student, $plan, false));
        }
    }

    /** When the teacher grades, or 0 when it has not come to that. */
    private function get_grading_time(
        string $code,
        int $week,
        int $due,
        int $sent,
        int $place,
        \stdClass $plan,
        \stdClass $student,
    ): int {
        $semester = $this->semester;
        $minutes = $place * 4 * MINSECS;
        if ($week === 7) {
            return match (true) {
                in_array($code, ['MATH9', 'BIOL9']) || $sent > $due => 0,
                $code === 'PHYS9' => $place % 5 < 3 ? $semester->day(-1, 16) + $minutes : 0,
                $code === 'ENGL9' && $student->username === 'student001' => $semester->day(-2, 14.8),
                $code === 'ENGL9' => $place % 10 < 7 ? $semester->day(-2, 16) + $minutes : 0,
                default => $semester->day(-1, 16) + $minutes,
            };
        }
        // Teachers sit down two to four days after the deadline. Late work waits for another day, and the latest still does.
        $day = $due + MINSECS + (1 + (int) (3 * people::draw($code, $week, $this->teacher_of($student)->username))) * DAYSECS;
        if ($sent > $due && $code === 'MATH9' && $week >= 5) {
            return 0;
        }
        $day = max($day, usergetmidnight($sent) + 2 * DAYSECS);
        return $day + 16 * HOURSECS + $minutes;
    }

    /** A grade, and for some work a second attempt with a second grade. */
    private function plan_grading(int $week, array $about, \stdClass $student, \stdClass $plan, int $time): void {
        $code = $this->content['code'];
        $teacher = $this->teacher_of($student)->username;
        $isheld = $code === 'PHYS9' && $week === 7;
        $wrong = array_filter($plan->answers, static fn($answer) => !$answer->isright);
        $isreturned = $plan->isreturned && $wrong && !$isheld;
        $comment = people::comment($plan->answers, $plan->hasquestions, $teacher, $about[4] ?? '', $isreturned);
        $this->at($time, fn() => $this->grade($week, $student, $plan->earned, $comment, $isreturned, $isheld));
        if (!$isreturned || $code === 'ENGL9' && $week === 7) {
            return;
        }

        $second = clone $plan;
        $fixed = [];
        $second->answers = [];
        foreach ($plan->answers as $number => $answer) {
            $answer = clone $answer;
            if (!$answer->isright && ($student->username === 'student001' || people::draw($student->username, $code, $week, $number, 'fix') < 0.75)) {
                [$answer->isright, $answer->earned, $answer->text] = [true, $answer->marks, $answer->corrected];
                $fixed[] = $number + 1;
            }
            $second->answers[] = $answer;
        }
        $earned = array_sum(array_column($second->answers, 'earned'));
        $sent = usergetmidnight($time) + (1 + (int) (2 * people::draw($student->username, $code, $week, 'again'))) * DAYSECS
            + (int) ((16 + 5 * people::draw($student->username, $code, $week, 'againhour')) * HOURSECS);
        $this->at($sent, fn() => $this->hand_in($week, $about, $student, $second, true));
        $parts = $fixed ? ['Thank you for working on this again. '
            . ($plan->hasquestions ? (count($fixed) > 1 ? 'Questions ' . implode(' and ', $fixed) . ' are right now.'
                : "Question $fixed[0] is right now.") : 'The parts that I marked are much clearer now.')]
            : ['Thank you for trying again.'];
        foreach ($second->answers as $number => $answer) {
            if (!$answer->isright) {
                $label = $plan->hasquestions ? 'Question ' . ($number + 1) : $answer->question;
                $parts[] = "$label is still not right: $answer->remark Come to me after the lesson and we will look at it together.";
            }
        }
        $this->at($sent + DAYSECS, fn() => $this->grade($week, $student, $earned, implode("\n", $parts)));
    }

    private function open_assignment(int $week): \assign {
        $cm = get_fast_modinfo($this->course)->get_cm($this->homework[$week]);
        return new \assign($cm->context, $cm, $this->course);
    }

    private function extend(int $week, \stdClass $student, int $until): void {
        $this->as($this->teacher_of($student));
        if (!$this->open_assignment($week)->save_user_extension($student->id, $until)) {
            throw new \RuntimeException("Extension for {$student->username} in week $week was refused.");
        }
    }

    /** Hands in work, or saves a draft of it, as the page of the student does. */
    private function hand_in(int $week, array $about, \stdClass $student, \stdClass $plan, bool $issubmitted): void {
        $code = $this->content['code'];
        $this->visit($student);
        $answers = [];
        foreach ($plan->answers as $number => $answer) {
            if ($answer->text !== '') {
                $answers[] = [$number + 1, $answer->question, $answer->text];
            }
        }
        $files = [];
        $text = '';
        $head = [fullname($student) . "   {$student->section}", "Homework $week: $about[0]"];
        $name = clean_filename(strtolower($student->firstname) . "-homework-$week");
        if ($plan->format === 'text') {
            $text = $plan->hasquestions
                ? implode("\n\n", array_map(static fn($answer) => "$answer[0]) $answer[2]", $answers))
                : implode("\n\n", array_column($answers, 2));
        } else if ($plan->format === 'pdf') {
            $files["$name.pdf"] = paper::typed("Homework $week", $head, $answers);
        } else {
            $photos = paper::photos($student->username, $head, $answers, $week >= 6);
            if ($plan->format === 'scan') {
                $files["$name.pdf"] = paper::scan("Homework $week", $photos);
            } else {
                foreach ($photos as $number => $photo) {
                    $files['page-' . ($number + 1) . '.jpg'] = $photo;
                }
            }
        }

        $handin = new handin($this->open_assignment($week));
        $draftid = file_get_unused_draft_itemid();
        foreach ($files as $filename => $bytes) {
            self::add_draft($student, $draftid, $filename, $bytes);
        }
        $attempt = (int) ($handin->get_submission()->attemptnumber ?? 0);
        $errors = $handin->save($draftid, array_keys($files), $text, $issubmitted, $attempt);
        if ($errors) {
            throw new \RuntimeException("$code week $week, {$student->username}: " . implode(' ', $errors));
        }
        self::drop_draft($student, $draftid);
    }

    /** Grades as the page of the teacher does. */
    private function grade(
        int $week,
        \stdClass $student,
        float $points,
        string $comment,
        bool $isreturned = false,
        bool $isheld = false,
    ): void {
        $this->as($this->teacher_of($student));
        $grader = new grader($this->open_assignment($week));
        $result = $grader->save($student->id, (object) [
            'grade' => (string) $points, 'comment' => $comment, 'criteria' => [], 'remarks' => [],
            'workflowstate' => $isheld ? ASSIGN_MARKING_WORKFLOW_STATE_READYFORRELEASE : null,
            'addattempt' => $isreturned, 'token' => $grader->get_token($student->id),
        ]);
        if ($result->error !== '') {
            throw new \RuntimeException("{$this->content['code']} week $week, {$student->username}: $result->error");
        }
    }

    /** A quiz that marks itself. */
    private function create_quiz(int $week, string $key, string $name, array $questions): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        require_once($CFG->libdir . '/questionlib.php');
        require_once($CFG->dirroot . '/question/format.php');
        require_once($CFG->dirroot . '/question/format/gift/format.php');

        $isexam = $key === 'exam';
        [$opens, $closes] = $this->semester->quiz($this->content['code'], $key);
        $settings = [
            'modulename' => 'quiz', 'course' => $this->course->id, 'section' => $week, 'visible' => 1,
            'cmidnumber' => $this->mark("quiz-$key"), 'groupmode' => SEPARATEGROUPS, 'name' => $name,
            'introeditor' => [
                'text' => $isexam ? '<p>Ten questions on weeks 1 to 5. You have 60 minutes and one attempt. You may use a calculator.</p>'
                    : '<p>' . count($questions) . ' short questions, 20 minutes, one attempt. You see your result at once, and the '
                    . 'right answers when the quiz has closed.</p>',
                'format' => FORMAT_HTML, 'itemid' => 0,
            ],
            'timeopen' => $opens, 'timeclose' => $closes, 'timelimit' => ($isexam ? 60 : 20) * MINSECS,
            'overduehandling' => 'autosubmit', 'graceperiod' => 0, 'grade' => $isexam ? 50 : 10,
            'gradecat' => $this->gradecats[$isexam ? 'exam' : 'quiz'],
            'attempts' => 1, 'attemptonlast' => 0, 'grademethod' => QUIZ_GRADEHIGHEST, 'preferredbehaviour' => 'deferredfeedback',
            'questionsperpage' => $isexam ? 5 : 1, 'navmethod' => QUIZ_NAVMETHOD_FREE, 'shuffleanswers' => 1, 'decimalpoints' => 1,
            'questiondecimalpoints' => -1, 'quizpassword' => '', 'subnet' => '', 'browsersecurity' => '-', 'delay1' => 0,
            'delay2' => 0, 'sumgrades' => 0,
        ];
        foreach (['attempt', 'maxmarks', 'marks', 'correctness'] as $field) {
            $settings["{$field}immediately"] = $settings["{$field}open"] = $settings["{$field}closed"] = 1;
        }
        $settings['rightanswerclosed'] = $settings['generalfeedbackclosed'] = $settings['specificfeedbackclosed'] = 1;
        $module = create_module((object) $settings);
        $this->quizzes[$key] = $module->instance;

        $context = \core\context\module::instance($module->coursemodule);
        $file = make_request_directory() . '/quiz.gift';
        file_put_contents($file, implode("\n\n", array_map(self::to_gift(...), $questions, array_keys($questions))));
        $format = new \qformat_gift();
        $format->setCategory(question_get_default_category($context->id, true));
        $format->setContexts([$context]);
        $format->setCourse($this->course);
        $format->setFilename($file);
        $format->setMatchgrades('error');
        $format->setCatfromfile(false);
        $format->setContextfromfile(false);
        $format->setStoponerror(true);
        $format->set_display_progress(false);
        if (!$format->importpreprocess() || !$format->importprocess() || count($format->questionids) !== count($questions)) {
            throw new \RuntimeException("{$this->content['code']}: the questions of $name were not imported.");
        }
        $quiz = $DB->get_record('quiz', ['id' => $module->instance], '*', MUST_EXIST);
        foreach ($format->questionids as $questionid) {
            quiz_add_quiz_question($questionid, $quiz, 0, 1);
        }
        \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        if ($key !== 'next') {
            $this->plan_attempts($week, $key, $questions, $opens, $closes);
        }
    }

    /** One question in Moodle's text format for questions. */
    private static function to_gift(array $question, int $number): string {
        $clean = static fn($text) => addcslashes((string) $text, '~=#{}:\\');
        [$type, $stem, $right, $wrong] = $question;
        $why = '####' . $clean(end($question));
        $answers = match ($type) {
            'mc' => '=' . $clean($right) . ' ~' . implode(' ~', array_map($clean, $wrong)) . $why,
            'num' => "#$right:0$why",
            'tf' => ($right ? 'TRUE' : 'FALSE') . $why,
            'sa' => '=' . implode(' =', array_map($clean, $right)) . $why,
        };
        return '::' . $clean(sprintf('%02d %s', $number + 1, shorten_text($stem, 60))) . '::' . $clean($stem) . " {{$answers}}";
    }

    private function plan_attempts(int $week, string $key, array $questions, int $opens, int $closes): void {
        $code = $this->content['code'];
        $isexam = $key === 'exam';
        foreach ($this->students as $username => $student) {
            $profile = people::profile($username, $code);
            $draw = static fn(string|int $what) => people::draw($username, $code, "quiz-$key", $what);
            if ($username !== 'student001' && ($draw('missing') < ($isexam ? 0.015 : $profile->missing) || $week > $profile->lastweek)) {
                continue;
            }
            $chance = people::chance($profile, $week, $isexam);
            $responses = [];
            foreach ($questions as $number => $question) {
                [$type, , $right, $wrong] = $question;
                // The announcement about the results says which question was the hardest.
                $isright = $draw($number) < $chance * ($code === 'MATH9' && $isexam && $number === 2 ? 0.55 : 1);
                if ($code === 'MATH9' && $username === 'student024') {
                    $isright = $isexam ? $number !== 6 : ($key === 'first' ? $number < 3 : $number !== 4);
                }
                $responses[$number + 1] = ['answer' => (string) match ($type) {
                    'mc' => $isright ? $right : people::pick($wrong, $username, $code, $key, $number, 'which'),
                    'num' => $isright ? $right : $wrong,
                    'tf' => (int) ($isright ? $right : !$right),
                    'sa' => $isright ? $right[0] : $wrong,
                }];
            }
            if ($isexam) {
                $start = $opens + (int) (5 * MINSECS * $draw('start'));
                $length = (int) ((24 + 30 * $draw('length')) * MINSECS);
            } else {
                $days = max(1, intdiv($closes - $opens, DAYSECS));
                $start = usergetmidnight($opens) + (int) ($days * $draw('day')) * DAYSECS + (int) ((15.5 + 6 * $draw('start')) * HOURSECS);
                $length = (int) ((5 + 12 * $draw('length')) * MINSECS);
            }
            $this->at($start, fn() => $this->attempt($key, $student, $responses, $start, $length));
        }
    }

    private function attempt(string $key, \stdClass $student, array $responses, int $start, int $length): void {
        $this->visit($student);
        $settings = \mod_quiz\quiz_settings::create($this->quizzes[$key], $student->id);
        $attempt = quiz_prepare_and_start_new_attempt($settings, 1, null);
        $end = $start + $length;
        clock::set($end);
        \mod_quiz\quiz_attempt::create($attempt->id)->process_submitted_actions($end - 5, false, $responses);
        $object = \mod_quiz\quiz_attempt::create($attempt->id);
        $object->process_submit($end, false);
        $object->process_grade_submission($end);
    }

    private function plan_announcements(): void {
        foreach ($this->content['announcements'] as [$when, $title, $text, $section]) {
            $this->at($this->semester->announced($when), function () use ($title, $text, $section) {
                $this->as($this->teachers[0]);
                $group = $section === '' ? -1 : groups_get_group_by_name($this->course->id, "Section $section");
                announcements::create(get_course($this->course->id), (object) [
                    'subject' => $title, 'message' => $text, 'groupid' => $group, 'draftid' => 0, 'starts' => 0,
                ]);
            });
        }
    }
}
