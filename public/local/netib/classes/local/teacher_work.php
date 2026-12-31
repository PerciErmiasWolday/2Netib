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
 * Homework that the current user can grade, with counts for their own class sections.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class teacher_work {
    /**
     * All assignments, ordered by deadline with undated work last.
     *
     * @param \stdClass[] $courses Courses in which the user can grade.
     * @param int $now Current time.
     * @param bool $onlywaiting Whether assignments in which nothing can be waiting for a grade are left out.
     * @return \stdClass[] Each with counts from roster and the name of the scope they were counted in.
     */
    public static function get_items(array $courses, int $now, bool $onlywaiting = false): array {
        global $CFG;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');

        $items = [];
        foreach ($courses as $course) {
            $activities = course_activities::visible($course, 'assign');
            if ($onlywaiting) {
                $activities = array_intersect_key($activities, self::find_unfinished((int) $course->id));
            }
            foreach ($activities as $cm) {
                if (!has_capability('mod/assign:grade', $cm->context)) {
                    continue;
                }
                $assign = new \assign($cm->context, $cm, $course);
                $scope = scope::resolve($cm->context, $course->id);
                $duedate = (int) $assign->get_instance()->duedate;
                $items[] = (object) [
                    'cmid' => (int) $cm->id,
                    'courseid' => (int) $course->id,
                    'name' => $cm->get_formatted_name(['escape' => false]),
                    'coursename' => format_string($course->fullname, true, ['context' => $cm->context, 'escape' => false]),
                    'ispublished' => (bool) $cm->visible,
                    'duedate' => $duedate,
                    'ispastdue' => $duedate && $duedate < $now,
                    'scope' => $scope->get_name(),
                    'counts' => (new roster($assign, $scope, $now))->counts(),
                ];
            }
        }
        usort($items, static fn($a, $b) => ($a->duedate ?: PHP_INT_MAX) <=> ($b->duedate ?: PHP_INT_MAX));
        return $items;
    }

    /**
     * Assignments that may have work waiting for a grade: every one that does, and some that do not.
     *
     * One question to the database spares loading the class for each assignment that is finished. The roster decides.
     *
     * @param int $courseid
     * @return array Keyed by assignment id.
     */
    private static function find_unfinished(int $courseid): array {
        global $DB;

        return $DB->get_records_sql(
            "SELECT a.id
               FROM {assign} a
              WHERE a.course = :course AND (a.nosubmissions = 1 OR a.teamsubmission = 1 OR EXISTS (
                    SELECT 1
                      FROM {assign_submission} s
                 LEFT JOIN {assign_grades} g ON g.assignment = s.assignment AND g.userid = s.userid
                           AND g.attemptnumber = s.attemptnumber
                     WHERE s.assignment = a.id AND s.latest = 1 AND s.status = :status
                           AND (g.grade IS NULL OR g.grade < 0 OR s.timemodified >= g.timemodified)))",
            ['course' => $courseid, 'status' => 'submitted'],
        );
    }
}
