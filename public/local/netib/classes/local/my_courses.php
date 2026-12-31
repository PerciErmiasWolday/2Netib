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
 * The courses of a reader, with what tells one from another and what they opened last.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class my_courses {
    /**
     * Whether there is any course to list.
     *
     * @return bool
     */
    public static function exist(): bool {
        return enrol_get_my_courses('id', null, 1) || self::get_overseen();
    }

    /**
     * Courses that the reader follows without teaching or learning in them.
     *
     * @return \stdClass[] Keyed by id.
     */
    public static function get_overseen(): array {
        $courses = [];
        foreach (['moodle/grade:export', 'local/netib:approveteaching'] as $capability) {
            $fields = 'fullname, shortname, visible, category, startdate, enddate';
            $found = get_user_capability_course($capability, null, true, $fields, 'fullname ASC') ?: [];
            $courses += array_column($found, null, 'id');
        }
        unset($courses[SITEID]);
        return array_diff_key($courses, enrol_get_my_courses('id'));
    }

    /**
     * All courses of the reader.
     *
     * @return \stdClass[] Keyed by id, each with the fields used by export().
     */
    public static function get_all(): array {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/course/lib.php');

        $enrolled = enrol_get_my_courses(['enddate', 'enablecompletion']);
        $courses = $enrolled + self::get_overseen();
        if (!$courses) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($courses));
        $visits = $DB->get_records_select_menu(
            'user_lastaccess',
            "userid = ? AND courseid $insql",
            [$USER->id, ...$params],
            '',
            'courseid, timeaccess',
        );
        $service = \core_favourites\service_factory::get_service_for_user_context(\core\context\user::instance($USER->id));
        $favourites = array_column($service->find_favourites_by_type('core_course', 'courses'), 'itemid');
        $terms = \core_course_category::get_many(array_unique(array_column($courses, 'category')));
        $groups = $DB->get_records_sql(
            "SELECT g.id, g.courseid, g.name FROM {groups} g JOIN {groups_members} m ON m.groupid = g.id
              WHERE m.userid = ? AND g.courseid $insql ORDER BY g.name",
            [$USER->id, ...$params],
        );

        $all = [];
        foreach ($courses as $course) {
            $context = \core\context\course::instance($course->id);
            $sections = array_filter($groups, static fn($group) => $group->courseid == $course->id);
            $term = $terms[$course->category] ?? null;
            $all[$course->id] = (object) [
                'id' => (int) $course->id,
                'name' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
                'code' => format_string($course->shortname, true, ['context' => $context, 'escape' => false]),
                'term' => $term ? $term->get_formatted_name(['escape' => false]) : '',
                'sections' => implode(', ', array_map(static fn($group) => format_string(
                    $group->name,
                    true,
                    ['context' => $context, 'escape' => false],
                ), $sections)),
                'visited' => (int) ($visits[$course->id] ?? 0),
                'isfavourite' => in_array($course->id, $favourites),
                'isenrolled' => isset($enrolled[$course->id]),
                'ishidden' => !$course->visible,
                'when' => course_classify_for_timeline((object) (['enablecompletion' => 0] + (array) $course + ['enddate' => 0])),
            ];
        }
        return $all;
    }

    /**
     * Adds a course to the favourites of the reader, or removes it. Moodle keeps them.
     *
     * @param int $courseid
     * @param bool $isfavourite
     */
    public static function set_favourite(int $courseid, bool $isfavourite): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/externallib.php');
        \core_course_external::set_favourite_courses([['id' => $courseid, 'favourite' => $isfavourite]]);
    }
}
