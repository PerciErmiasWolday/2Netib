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

/**
 * Pieces that several pages show in the same way.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class parts {
    /**
     * The latest results of assignments and quizzes together.
     *
     * @param \stdClass[] $courses Keyed by id.
     * @param \local_netib\local\student_work $work
     * @param int $limit
     * @return array
     */
    public static function feedback(array $courses, \local_netib\local\student_work $work, int $limit): array {
        $rows = [];
        foreach ($work->recently_graded() as $item) {
            $rows[] = ['time' => $item->timegraded, 'isquiz' => false] + work_presenter::student_item($item);
        }
        $quizzes = [];
        foreach ($courses as $course) {
            $quizzes += \local_netib\local\course_activities::visible($course, 'quiz');
        }
        $grades = \local_netib\local\visible_grades::get($courses, 'quiz', array_keys($quizzes));
        foreach ($grades as $quizid => $grade) {
            if ($grade->text === null) {
                continue;
            }
            $cm = $quizzes[$quizid];
            $rows[] = [
                'time' => $grade->time,
                'isquiz' => true,
                'name' => $cm->get_formatted_name(['escape' => false]),
                'coursename' => format_string($cm->get_course()->fullname, true, ['context' => $cm->context, 'escape' => false]),
                'url' => $cm->url->out(false),
                'grade' => $grade->text,
                'action' => ['label' => get_string('action_viewresult', 'local_netib')],
            ];
        }
        usort($rows, static fn($a, $b) => $b['time'] <=> $a['time']);
        $rows = array_slice($rows, 0, $limit);
        foreach ($rows as &$row) {
            $row['when'] = userdate($row['time'], get_string('strftimedateshortmonthabbr', 'langconfig'));
        }
        return ['hasrows' => (bool) $rows, 'rows' => $rows];
    }

    /**
     * Names of a course's teachers, from Moodle's cached course contacts: those of the reader's own class section, if it has any.
     *
     * @param \stdClass $course
     * @return string
     */
    public static function teachers(\stdClass $course): string {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/course/lib.php');
        $contacts = (new \core_course_list_element($course))->get_course_contacts();
        $sections = static fn(int $userid): array => groups_get_user_groups($course->id, $userid)[0];
        if (count($contacts) > 1 && ($mine = $sections((int) $USER->id))) {
            $contacts = array_filter(
                $contacts,
                static fn($userid) => array_intersect($mine, $sections((int) $userid)),
                ARRAY_FILTER_USE_KEY,
            ) ?: $contacts;
        }
        return implode(', ', array_column($contacts, 'username'));
    }

    /**
     * Where to send a form that shows the course as a student sees it, with Moodle's own switch of roles.
     *
     * @param \core\context\course $context
     * @param \core\url $return
     * @return string|null
     */
    public static function student_view_url(\core\context\course $context, \core\url $return): ?string {
        global $DB;
        if (!has_capability('moodle/role:switchroles', $context) || is_role_switched($context->instanceid)) {
            return null;
        }
        $student = $DB->get_field('role', 'id', ['shortname' => 'student']);
        return isset(get_switchable_roles($context)[$student]) ? (new \core\url('/course/switchrole.php', [
            'id' => $context->instanceid,
            'switchrole' => $student,
            'returnurl' => $return->out_as_local_url(false),
        ]))->out(false) : null;
    }

    /**
     * The activities before and after one, for the end of a page.
     *
     * @param \local_netib\local\outline $outline
     * @param int $cmid
     * @return array|null
     */
    public static function steps(\local_netib\local\outline $outline, int $cmid): ?array {
        $sequence = $outline->get_sequence();
        if (!isset($sequence[$cmid])) {
            return null;
        }
        $unit = $outline->get_units()[$sequence[$cmid]->unit];
        $steps = ['unit' => $unit->name, 'uniturl' => (new \core\url(
            '/local/netib/lessons.php',
            ['id' => $outline->course->id, 'unit' => $unit->number],
            "unit-$unit->number",
        ))->out(false)];
        foreach ($outline->get_neighbours($cmid) as $which => $item) {
            $steps[$which] = $item ? ['name' => $item->name, 'url' => $item->url->out(false)] : null;
        }
        return $steps;
    }
}
