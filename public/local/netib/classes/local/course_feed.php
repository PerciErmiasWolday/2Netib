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

namespace local_netib\local;

/**
 * Announcements, today's events and coming quizzes for a set of courses.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_feed {
    /**
     * Latest announcements the current user may read.
     *
     * @param \stdClass[] $courses
     * @param int $limit
     * @return \stdClass[]
     */
    public static function get_announcements(array $courses, int $limit = 4): array {
        return announcements::latest($courses, $limit);
    }

    /**
     * Calendar entries that overlap the user's current day. Deadlines are left out: the work list shows them.
     *
     * @param \stdClass[] $courses
     * @param int $now
     * @return \stdClass[]
     */
    public static function get_today(array $courses, int $now): array {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/calendar/lib.php');

        $start = usergetmidnight($now);
        $groupids = [];
        foreach ($courses as $course) {
            $groupids = array_merge($groupids, groups_get_user_groups($course->id, $USER->id)[0]);
        }
        $courseids = array_merge(array_keys($courses), [SITEID]);
        $events = calendar_get_events($start, $start + DAYSECS - 1, [$USER->id], $groupids ?: false, $courseids);

        $today = [];
        foreach ($events as $event) {
            if (!empty($event->modulename)) {
                continue;
            }
            $today[] = (object) [
                'name' => format_string($event->name, true, ['escape' => false]),
                'time' => (int) $event->timestart,
                'coursename' => isset($courses[$event->courseid])
                    ? format_string($courses[$event->courseid]->fullname, true, ['escape' => false])
                    : '',
            ];
        }
        usort($today, static fn($a, $b) => $a->time <=> $b->time);
        return $today;
    }

    /**
     * Quizzes and tests with a date still to come, soonest first, without those the current user has finished.
     *
     * @param \stdClass[] $courses
     * @param int $now
     * @return \stdClass[]
     */
    public static function get_upcoming_quizzes(array $courses, int $now): array {
        global $DB, $USER;

        $quizzes = [];
        foreach ($courses as $course) {
            foreach (course_activities::visible($course, 'quiz') as $cm) {
                $open = (int) ($cm->customdata['timeopen'] ?? 0);
                $deadlines = array_filter(
                    [(int) ($cm->customdata['duedate'] ?? 0), (int) ($cm->customdata['timeclose'] ?? 0)],
                    static fn($time) => $time > $now,
                );
                if ($open <= $now && !$deadlines) {
                    continue;
                }
                $quizzes[$cm->instance] = (object) [
                    'name' => $cm->get_formatted_name(['escape' => false]),
                    'coursename' => format_string($course->fullname, true, ['context' => $cm->context, 'escape' => false]),
                    'time' => $open > $now ? $open : min($deadlines),
                    'isopen' => $open <= $now,
                    'url' => $cm->url->out(false),
                ];
            }
        }
        if ($quizzes) {
            [$insql, $params] = $DB->get_in_or_equal(array_keys($quizzes), SQL_PARAMS_NAMED);
            $finished = $DB->get_fieldset_select(
                'quiz_attempts',
                'DISTINCT quiz',
                "quiz $insql AND userid = :userid AND preview = 0 AND timefinish > 0",
                $params + ['userid' => $USER->id],
            );
            $quizzes = array_diff_key($quizzes, array_flip($finished));
        }
        usort($quizzes, static fn($a, $b) => $a->time <=> $b->time);
        return $quizzes;
    }
}
