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
 * Reads a rubric and one student's result on it, through Moodle's advanced grading.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rubric {
    /**
     * The advanced grading method of an assignment.
     *
     * @param \assign $assign
     * @return \gradingform_controller|null
     */
    public static function get_controller(\assign $assign): ?\gradingform_controller {
        global $CFG;
        require_once($CFG->dirroot . '/grade/grading/lib.php');

        $controller = get_grading_manager($assign->get_context(), 'mod_assign', 'submissions')->get_active_controller();
        if (!$controller || !$controller->is_form_available()) {
            return null;
        }
        $points = $assign->get_instance()->grade;
        $controller->set_grade_range(make_grades_menu($points), $points > 0);
        return $controller;
    }

    /**
     * Criteria with their levels and, where a grade exists, the chosen level and remark.
     *
     * @param \gradingform_rubric_controller $controller
     * @param int $gradeid Row of assign_grades, or 0.
     * @param bool $forstudent Follows the rubric's settings on what students see.
     * @return array
     */
    public static function export(\gradingform_rubric_controller $controller, int $gradeid, bool $forstudent): array {
        $instances = $gradeid ? $controller->get_active_instances($gradeid) : [];
        $filling = $instances ? reset($instances)->get_rubric_filling()['criteria'] : [];
        $options = $controller->get_options();
        $showscores = !$forstudent || !empty($options['showscorestudent']);

        $criteria = [];
        foreach ($controller->get_definition()->rubric_criteria as $id => $criterion) {
            $chosen = $filling[$id]['levelid'] ?? 0;
            $levels = [];
            foreach ($criterion['levels'] as $levelid => $level) {
                $levels[] = [
                    'id' => $levelid,
                    'field' => "criterion[$id]",
                    'definition' => format_string($level['definition'], true, ['escape' => false]),
                    'score' => $showscores ? format_float($level['score'], 2, true, true) : null,
                    'ischosen' => $levelid == $chosen,
                ];
            }
            $criteria[] = [
                'id' => $id,
                'description' => format_string($criterion['description'], true, ['escape' => false]),
                'levels' => $levels,
                'chosen' => current(array_filter($levels, static fn($level) => $level['ischosen'])) ?: null,
                'remark' => !$forstudent || !empty($options['showremarksstudent'])
                    ? (string) ($filling[$id]['remark'] ?? '') : '',
            ];
        }
        return $criteria;
    }
}
