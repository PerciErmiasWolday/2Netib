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
 * Homework and lessons of a whole class, counted per student from the same facts as the lists of each homework.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class class_progress {
    /** @var int Lessons for which Moodle records completion. */
    public readonly int $lessons;
    /** @var \stdClass[] Students keyed by id. */
    private array $students = [];

    /**
     * Counts.
     *
     * @param \stdClass $course
     * @param scope $scope
     * @param int $now Current time.
     */
    public function __construct(\stdClass $course, scope $scope, int $now) {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        require_once($CFG->libdir . '/completionlib.php');

        $context = \core\context\course::instance($course->id);
        $people = $scope->filter(get_enrolled_users($context, 'mod/assign:submit', 0, 'u.*', null, 0, 0, true));
        foreach ($people as $person) {
            $this->students[$person->id] = (object) [
                'id' => (int) $person->id, 'name' => fullname($person),
                'all' => 0, 'handedin' => 0, 'missing' => 0, 'lessons' => 0,
            ];
        }
        foreach ($people ? course_activities::visible($course, 'assign') : [] as $cm) {
            if (!$cm->visible) {
                continue;
            }
            $assign = new \assign($cm->context, $cm, $course);
            if ($assign->is_blind_marking() || !empty($assign->get_instance()->nosubmissions)) {
                continue;
            }
            foreach ((new roster($assign, $scope, $now))->students as $student) {
                if (isset($this->students[$student->id]) && $student->state->status !== work_state::EXCUSED) {
                    $this->students[$student->id]->all++;
                    $this->students[$student->id]->handedin += (int) (bool) $student->submitted;
                    $this->students[$student->id]->missing += (int) ($student->group === 'missing');
                }
            }
        }

        // Only what is there to read or watch: homework is counted above.
        $saved = course_activities::saved($course);
        $cmids = [];
        foreach ($course->enablecompletion ? get_fast_modinfo($course)->get_cms() : [] as $cm) {
            if (isset($saved[$cm->id]) && $cm->visible && $cm->completion && outline::is_material($cm)) {
                $cmids[] = (int) $cm->id;
            }
        }
        $this->lessons = count($cmids);
        if ($cmids && $this->students) {
            [$insql, $params] = $DB->get_in_or_equal($cmids, SQL_PARAMS_NAMED);
            $done = $DB->get_records_sql_menu(
                "SELECT userid, COUNT(*) FROM {course_modules_completion}
                  WHERE coursemoduleid $insql AND completionstate IN (:complete, :pass) GROUP BY userid",
                $params + ['complete' => COMPLETION_COMPLETE, 'pass' => COMPLETION_COMPLETE_PASS],
            );
            foreach (array_intersect_key($done, $this->students) as $userid => $count) {
                $this->students[$userid]->lessons = (int) $count;
            }
        }
    }

    /**
     * The students, by name.
     *
     * @return \stdClass[] Keyed by id, with all, handedin, missing and lessons.
     */
    public function get_students(): array {
        return $this->students;
    }
}
