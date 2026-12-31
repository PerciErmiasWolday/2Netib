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
 * Grades that the current user may see, read from the gradebook.
 *
 * Not from assign_grades or quiz_grades: a grade reaches the gradebook only once it is released, and the gradebook is where
 * teachers hide grades.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class visible_grades {
    /**
     * Grades of one kind of activity.
     *
     * @param \stdClass[] $courses
     * @param string $modname For example assign.
     * @param int[] $instanceids
     * @return \stdClass[] Keyed by instance id: text (null while ungraded), hascomment, time, isexcused and isoverridden.
     */
    public static function get(array $courses, string $modname, array $instanceids): array {
        global $CFG, $DB, $USER;
        require_once($CFG->libdir . '/gradelib.php');

        $courseids = [];
        foreach ($courses as $course) {
            $context = \core\context\course::instance($course->id);
            if (get_course($course->id)->showgrades && has_capability('moodle/grade:view', $context)) {
                $courseids[] = $course->id;
            }
        }
        if (!$courseids || !$instanceids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($instanceids, SQL_PARAMS_NAMED);
        [$incourse, $courseparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c');
        $items = $DB->get_records_select(
            'grade_items',
            "itemtype = 'mod' AND itemmodule = :modname AND itemnumber = 0 AND iteminstance $insql AND courseid $incourse",
            $params + $courseparams + ['modname' => $modname],
        );
        if (!$items) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($items), SQL_PARAMS_NAMED);
        $records = $DB->get_records_select(
            'grade_grades',
            "itemid $insql AND userid = :userid AND (finalgrade IS NOT NULL OR excluded > 0)",
            $params + ['userid' => $USER->id],
        );

        $grades = [];
        foreach ($records as $record) {
            $item = new \grade_item($items[$record->itemid], false);
            $grade = new \grade_grade($record, false);
            $grade->grade_item = $item;
            if ($grade->is_hidden()) {
                continue;
            }
            $grades[$item->iteminstance] = (object) [
                'text' => $grade->finalgrade === null ? null : self::format((float) $grade->finalgrade, $item),
                'hascomment' => trim(strip_tags((string) $grade->feedback)) !== '',
                'time' => (int) $grade->timemodified,
                'isexcused' => $grade->is_excluded(),
                'isoverridden' => $grade->is_overridden(),
            ];
        }
        return $grades;
    }

    /**
     * A grade with its maximum, or the letter, percentage or word that the school shows instead.
     *
     * @param float $value
     * @param \grade_item $item
     * @return string
     */
    public static function format(float $value, \grade_item $item): string {
        if ($item->gradetype == GRADE_TYPE_VALUE && $item->get_displaytype() == GRADE_DISPLAY_TYPE_REAL) {
            $decimals = $item->get_decimals();
            return format_float($value, $decimals, true, true) . ' / ' . format_float($item->grademax, $decimals, true, true);
        }
        return grade_format_gradevalue($value, $item);
    }
}
