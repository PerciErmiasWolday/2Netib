<?php
// This file is part of 2Netib, which is built on Moodle - http://moodle.org/
//
// 2Netib is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// 2Netib is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with 2Netib.  If not, see <http://www.gnu.org/licenses/>.

namespace local_netib\output;

use local_netib\local\work_state;

/**
 * Dashboard data for each kind of user.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dashboard implements \core\output\renderable, \core\output\templatable {
    /** Rows shown per list; the assignments page has the rest. */
    private const LIMIT = 5;
    /** How long homework that closed without any work stays on the dashboard. */
    private const MISSED_DAYS = 14;

    /**
     * Constructor.
     *
     * @param int $now Current time.
     */
    public function __construct(
        /** @var int Current time. */
        private readonly int $now,
    ) {
    }

    #[\Override]
    public function export_for_template(\core\output\renderer_base $output): array {
        global $USER;

        $courses = enrol_get_my_courses(['enablecompletion', 'showgrades', 'marker']);
        $teaching = array_filter(
            $courses,
            static fn($course) => has_capability('mod/assign:grade', \core\context\course::instance($course->id)),
        );
        $learning = array_diff_key($courses, $teaching);
        $isadmin = has_capability('moodle/site:viewreports', \core\context\system::instance())
            && has_capability('moodle/user:create', \core\context\system::instance());

        // A department head is not enrolled in the courses they oversee.
        $overseen = !$isadmin && !$courses ? $this->export_overseen() : [];

        return [
            'greeting' => get_string('greeting', 'local_netib', $USER->firstname),
            'today' => userdate($this->now, get_string('strftimedaydate', 'langconfig')),
            'student' => $learning ? $this->export_student($learning) : null,
            'teacher' => $teaching ? $this->export_teacher($teaching) : null,
            'admin' => $isadmin ? $this->export_admin() : null,
            'overseen' => $overseen,
            'hasoverseen' => (bool) $overseen,
            'isempty' => !$courses && !$isadmin && !$overseen,
            'aside' => $courses ? $this->export_aside($courses) : null,
        ];
    }

    /**
     * What a student needs: what to act on, what is next, what came back.
     *
     * @param \stdClass[] $courses
     * @return array
     */
    private function export_student(array $courses): array {
        $work = new \local_netib\local\student_work($courses, $this->now);
        $counts = $work->counts();
        $present = static fn(array $items) => array_map(work_presenter::student_item(...), array_slice($items, 0, self::LIMIT));

        $midnight = usergetmidnight($this->now);
        // Ends of calendar days, not multiples of 24 hours: clocks change in some countries.
        $days = [];
        foreach ([1, 2, 7] as $number) {
            $days[$number] = make_timestamp(
                (int) userdate($midnight, '%Y'),
                (int) userdate($midnight, '%m'),
                (int) userdate($midnight, '%d') + $number,
            );
        }

        $urgent = [];
        $upcoming = ['today' => [], 'tomorrow' => [], 'week' => [], 'later' => []];
        $duetoday = 0;
        foreach ($work->get_items() as $item) {
            $state = $item->state;
            if ($state->is_outstanding() && $item->duedate >= $this->now && $item->duedate < $days[1]) {
                $duetoday++;
            }
            $isrecentlymissed = $state->status === work_state::MISSING
                && max($state->closes, $state->duedate) > $this->now - self::MISSED_DAYS * DAYSECS;
            if ($state->isoverdue || $isrecentlymissed || in_array($state->status, [work_state::DRAFT, work_state::RETURNED])) {
                $urgent[] = $item;
            } else if ($state->status === work_state::TODO) {
                $upcoming[match (true) {
                    $item->duedate && $item->duedate < $days[1] => 'today',
                    $item->duedate && $item->duedate < $days[2] => 'tomorrow',
                    $item->duedate && $item->duedate < $days[7] => 'week',
                    default => 'later',
                }][] = $item;
            }
        }
        // Work that can still be handed in comes before work that cannot.
        usort($urgent, static fn($a, $b) => $b->state->is_outstanding() <=> $a->state->is_outstanding());

        $groups = [];
        $room = self::LIMIT + 1;
        foreach ($upcoming as $key => $items) {
            $shown = array_slice($items, 0, $room);
            $room -= count($shown);
            if ($shown) {
                $groups[] = [
                    'title' => get_string("due_$key", 'local_netib'),
                    'items' => array_map(work_presenter::student_item(...), $shown),
                ];
            }
        }

        $listurl = static fn(array $params = []) => (new \core\url('/local/netib/assignments.php', $params))->out(false);
        $summary = [];
        foreach (['overdue' => $counts['overdue'], 'duetoday' => $duetoday, 'todo' => $counts['todo']] as $key => $count) {
            $summary[] = [
                'label' => get_string("summary_$key", 'local_netib'),
                'value' => $count,
                'url' => $listurl(['show' => $key === 'overdue' ? 'overdue' : 'todo']),
            ];
        }

        return [
            'summary' => $summary,
            'hasurgent' => (bool) $urgent,
            'urgentcount' => count($urgent),
            'urgent' => array_map(work_presenter::student_item(...), $urgent),
            'hasupcoming' => (bool) $groups,
            'upcoming' => $groups,
            'feedback' => parts::feedback($courses, $work, self::LIMIT),
            'assignmentsurl' => $listurl(),
            'gradesurl' => (new \core\url('/local/netib/grades.php'))->out(false),
            'continue' => $this->get_last_course($courses),
            'courses' => $this->export_learning($courses, $work),
        ];
    }

    /**
     * A student's courses, with the teacher, the next deadline and the work still to do.
     *
     * @param \stdClass[] $courses
     * @param \local_netib\local\student_work $work
     * @return array
     */
    private function export_learning(array $courses, \local_netib\local\student_work $work): array {
        $rows = [];
        foreach ($courses as $course) {
            $todo = array_filter($work->filter('todo'), static fn($item) => $item->courseid == $course->id);
            $next = current(array_filter($todo, fn($item) => $item->duedate > $this->now)) ?: null;
            $rows[] = $this->export_course($course) + [
                'teachers' => parts::teachers($course),
                'next' => $next ? get_string('nextdeadline', 'local_netib', work_presenter::moment($next->duedate)) : '',
                'outstanding' => $todo ? get_string('count_todo', 'local_netib', count($todo)) : '',
                'workurl' => (new \core\url('/local/netib/assignments.php', ['course' => $course->id]))->out(false),
            ];
        }
        return $rows;
    }

    /**
     * What a teacher needs: what to grade, who has not submitted, and a quick way to set work.
     *
     * @param \stdClass[] $courses
     * @return array
     */
    private function export_teacher(array $courses): array {
        $items = \local_netib\local\teacher_work::get_items($courses, $this->now);
        $tograde = array_values(array_filter($items, static fn($item) => $item->counts['tograde'] > 0));
        $missing = array_reverse(array_values(array_filter($items, static fn($item) => $item->counts['missing'] > 0)));

        $rows = [];
        foreach ($courses as $course) {
            $context = \core\context\course::instance($course->id);
            $scope = \local_netib\local\scope::resolve($context, $course->id);
            $canadd = has_capability('mod/assign:addinstance', $context)
                && has_capability('moodle/course:manageactivities', $context);
            $students = $scope->filter(get_enrolled_users($context, 'mod/assign:submit', 0, 'u.id', null, 0, 0, true));
            $rows[] = $this->export_course($course) + [
                'sections' => $scope->get_name(),
                'students' => get_string('studentcount', 'local_netib', count($students)),
                'homeworkurl' => $canadd
                    ? (new \core\url('/local/netib/homework.php', ['course' => $course->id]))->out(false) : null,
                'gradebookurl' => has_capability('gradereport/grader:view', $context)
                    ? (new \core\url('/grade/report/grader/index.php', ['id' => $course->id]))->out(false) : null,
            ];
        }
        $creating = array_filter(array_column($rows, 'homeworkurl'));

        return [
            'homeworkurl' => $creating ? (new \core\url('/local/netib/homework.php'))->out(false) : null,
            'hastograde' => (bool) $tograde,
            'togradecount' => array_sum(array_map(static fn($item) => $item->counts['tograde'], $tograde)),
            'tograde' => array_map(work_presenter::teacher_item(...), array_slice($tograde, 0, self::LIMIT)),
            'hasmissing' => (bool) $missing,
            'missing' => array_map(work_presenter::teacher_item(...), array_slice($missing, 0, self::LIMIT)),
            'courses' => $rows,
            'assignmentsurl' => (new \core\url('/local/netib/assignments.php'))->out(false),
        ];
    }

    /**
     * School-wide figures and the existing pages an administrator uses most.
     *
     * @return array
     */
    private function export_admin(): array {
        global $DB;

        $system = \core\context\system::instance();
        $countrole = static fn(string $archetype) => $DB->count_records_sql(
            "SELECT COUNT(DISTINCT ra.userid)
               FROM {role_assignments} ra
               JOIN {role} r ON r.id = ra.roleid
               JOIN {user} u ON u.id = ra.userid AND u.deleted = 0 AND u.suspended = 0
              WHERE r.archetype = :archetype",
            ['archetype' => $archetype],
        );

        $links = [
            ['adduser', '/user/editadvanced.php?id=-1', 'moodle/user:create'],
            ['importusers', '/admin/tool/uploaduser/index.php', 'moodle/site:uploadusers'],
            ['managesections', '/cohort/index.php?showall=1', 'moodle/cohort:view'],
            ['managecourses', '/course/management.php', 'moodle/category:manage'],
        ];
        $actions = [];
        foreach ($links as [$name, $url, $capability]) {
            if (has_capability($capability, $system)) {
                $actions[] = [
                    'label' => get_string('admin_' . $name, 'local_netib'),
                    'url' => (new \core\url($url))->out(false),
                ];
            }
        }

        $courses = $this->export_overseen();

        return [
            'figures' => [
                ['label' => get_string('students'), 'value' => $countrole('student')],
                ['label' => get_string('teachers'), 'value' => $countrole('editingteacher')],
                ['label' => get_string('courses'), 'value' => $DB->count_records_select('course', 'id <> ?', [SITEID])],
                ['label' => get_string('classsections', 'local_netib'), 'value' => $DB->count_records('cohort')],
                [
                    'label' => get_string('activethisweek', 'local_netib'),
                    'value' => $DB->count_records_select(
                        'user',
                        'deleted = 0 AND lastaccess > ?',
                        [$this->now - WEEKSECS],
                    ),
                ],
            ],
            'actions' => $actions,
            'hasoverseen' => (bool) $courses,
            'overseen' => $courses,
        ];
    }

    /**
     * Courses that the user follows without teaching them, with links to what they do there: read grades, or appoint teachers.
     *
     * @return array
     */
    private function export_overseen(): array {
        $find = static fn($capability) => get_user_capability_course($capability, null, true, 'fullname, visible', 'fullname ASC')
            ?: [];
        $overseen = array_column([...$find('moodle/grade:export'), ...$find('local/netib:approveteaching')], null, 'id');
        $courses = [];
        foreach ($overseen as $course) {
            if ($course->id == SITEID) {
                continue;
            }
            $context = \core\context\course::instance($course->id);
            $seesgrades = has_capability('moodle/grade:export', $context);
            $average = $seesgrades ? self::get_average($course->id) : null;
            $sections = count(groups_get_all_groups($course->id));
            $courses[] = [
                'details' => array_values(array_filter([
                    $sections ? get_string('sectioncount', 'local_netib', $sections) : '',
                    parts::teachers($course),
                    $average === null ? '' : get_string('averagetotal', 'local_netib', format_float($average, 0)),
                ])),
                'name' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
                'url' => \local_netib\local\links::course($course->id)->out(false),
                'students' => get_string(
                    'studentcount',
                    'local_netib',
                    count_enrolled_users($context, 'mod/assign:submit', 0, true),
                ),
                'peopleurl' => has_capability('local/netib:approveteaching', $context)
                    ? (new \core\url('/user/index.php', ['id' => $course->id]))->out(false) : '',
                'gradebookurl' => $seesgrades
                    ? (new \core\url('/grade/report/grader/index.php', ['id' => $course->id]))->out(false) : '',
                'exporturl' => $seesgrades
                    ? (new \core\url('/grade/export/ods/index.php', ['id' => $course->id]))->out(false) : '',
            ];
        }
        return $courses;
    }

    /**
     * Mean of the course totals in the gradebook, over the students who have one.
     *
     * @param int $courseid
     * @return float|null In percent.
     */
    private static function get_average(int $courseid): ?float {
        global $DB;

        $average = $DB->get_field_sql(
            "SELECT AVG(g.finalgrade / i.grademax) * 100
               FROM {grade_items} i
               JOIN {grade_grades} g ON g.itemid = i.id AND g.finalgrade IS NOT NULL AND g.excluded = 0
              WHERE i.itemtype = 'course' AND i.courseid = :courseid AND i.grademax > 0
                    AND EXISTS (SELECT 1 FROM {user_enrolments} ue JOIN {enrol} e ON e.id = ue.enrolid
                                 WHERE ue.userid = g.userid AND e.courseid = i.courseid AND ue.status = :active)",
            ['courseid' => $courseid, 'active' => ENROL_USER_ACTIVE],
        );
        return $average === null || $average === false ? null : (float) $average;
    }

    /**
     * Announcements, today's events and coming quizzes.
     *
     * @param \stdClass[] $courses
     * @return array
     */
    private function export_aside(array $courses): array {
        $feed = \local_netib\local\course_feed::class;
        $withmoment = static function (\stdClass $entry): array {
            return ['moment' => work_presenter::moment($entry->time)] + (array) $entry;
        };
        $today = array_map(static function (\stdClass $event): array {
            return ['moment' => userdate($event->time, get_string('strftimetime24', 'langconfig'))] + (array) $event;
        }, $feed::get_today($courses, $this->now));
        $quizzes = array_slice($feed::get_upcoming_quizzes($courses, $this->now), 0, self::LIMIT);
        $quizzes = array_map(static function (\stdClass $quiz): array {
            $key = $quiz->isopen ? 'closeson' : 'openson';
            return ['moment' => get_string($key, 'local_netib', work_presenter::moment($quiz->time))] + (array) $quiz;
        }, $quizzes);
        $announcements = array_map($withmoment, $feed::get_announcements($courses));

        return [
            'hastoday' => (bool) $today,
            'today' => $today,
            'hasquizzes' => (bool) $quizzes,
            'quizzes' => $quizzes,
            'hasannouncements' => (bool) $announcements,
            'announcements' => $announcements,
            'showcourse' => true,
            'announcementsurl' => (new \core\url('/local/netib/announcements.php'))->out(false),
        ];
    }

    /**
     * Name and link of a course.
     *
     * @param \stdClass $course
     * @return array
     */
    private function export_course(\stdClass $course): array {
        $context = \core\context\course::instance($course->id);
        return [
            'name' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
            'url' => \local_netib\local\links::course($course->id)->out(false),
        ];
    }

    /**
     * The course the user opened last.
     *
     * @param \stdClass[] $courses
     * @return array|null
     */
    private function get_last_course(array $courses): ?array {
        global $DB, $USER;
        [$insql, $params] = $DB->get_in_or_equal(array_keys($courses), SQL_PARAMS_NAMED);
        $last = $DB->get_records_select(
            'user_lastaccess',
            "userid = :userid AND courseid $insql",
            $params + ['userid' => $USER->id],
            'timeaccess DESC',
            'courseid',
            0,
            1,
        );
        return $last ? $this->export_course($courses[reset($last)->courseid]) : null;
    }
}
