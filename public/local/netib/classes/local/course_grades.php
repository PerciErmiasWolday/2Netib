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
 * The current user's grades in one course, exactly as Moodle's user report gives them.
 *
 * The report decides what a student may see: hidden grades, held grades and totals that contain them. Nothing here adds up
 * grades itself.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_grades {
    /**
     * Constructor.
     *
     * @param \stdClass|null $total The course total, or null when the student may not see one.
     * @param \stdClass[] $categories Category totals by category id, the course's own category excluded.
     * @param \stdClass[] $items Everything that can be graded, in gradebook order.
     * @param int $rootid The course's own category.
     * @param bool $onlygraded Whether the total ignores work without a grade.
     */
    private function __construct(
        /** @var \stdClass|null The course total. */
        public readonly ?\stdClass $total,
        /** @var \stdClass[] Category totals by category id. */
        public readonly array $categories,
        /** @var \stdClass[] Everything that can be graded. */
        public readonly array $items,
        /** @var int The course's own category. */
        public readonly int $rootid,
        /** @var bool Whether the total ignores work without a grade. */
        public readonly bool $onlygraded,
    ) {
    }

    /**
     * Whether the current user may see their own grades in a course.
     *
     * @param \stdClass $course
     * @return bool
     */
    public static function can_view(\stdClass $course): bool {
        return get_course($course->id)->showgrades
            && has_all_capabilities(['gradereport/user:view', 'moodle/grade:view'], \core\context\course::instance($course->id));
    }

    /**
     * Whether there are grades, but the school's settings keep the total back.
     *
     * @return bool
     */
    public function is_total_withheld(): bool {
        return ($this->total->value ?? null) === null
            && array_filter($this->items, static fn($item) => $item->value !== null);
    }

    /**
     * Reads the report.
     *
     * @param \stdClass $course One that passed can_view().
     * @param bool $log Record that the user looked at the report, as Moodle's own page does.
     * @return self|null Null while a teacher is adding an activity and Moodle cannot build the report.
     */
    public static function read(\stdClass $course, bool $log = false): ?self {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/grade/lib.php');
        require_once($CFG->dirroot . '/grade/report/user/lib.php');

        if (!course_activities::is_settled($course)) {
            return null;
        }
        grade_regrade_final_grades($course->id);
        $context = \core\context\course::instance($course->id);
        $return = new \grade_plugin_return([
            'type' => 'report', 'plugin' => 'user', 'courseid' => $course->id, 'userid' => $USER->id,
        ]);
        $report = new \gradereport_user\report\user($course->id, $return, $context, $USER->id);
        $report->fill_table();
        if ($log) {
            $report->viewed();
        }

        $gradeitems = \grade_item::fetch_all(['courseid' => $course->id]) ?: [];
        $total = null;
        $categories = [];
        $items = [];
        foreach ($report->gradeitemsdata as $data) {
            $row = self::read_row($data, $gradeitems[$data['id']]);
            if ($data['itemtype'] === 'course') {
                $total = $row;
            } else if ($data['itemtype'] === 'category') {
                $categories[(int) $data['iteminstance']] = $row;
            } else {
                $items[] = $row;
            }
        }
        $root = \grade_category::fetch_course_category($course->id);
        return new self($total, $categories, $items, (int) $root->id, (bool) $root->aggregateonlygraded);
    }

    /**
     * One line of the report.
     *
     * @param array $data From the report.
     * @param \grade_item $gradeitem
     * @return \stdClass
     */
    private static function read_row(array $data, \grade_item $gradeitem): \stdClass {
        $value = isset($data['graderaw']) ? (float) $data['graderaw'] : null;
        // The report narrows a total's range to what the student may see and what has been graded.
        $gradeitem->grademin = (float) ($data['grademin'] ?? $gradeitem->grademin);
        $gradeitem->grademax = (float) ($data['grademax'] ?? $gradeitem->grademax);
        $isvalue = $gradeitem->gradetype == GRADE_TYPE_VALUE;
        $range = $gradeitem->grademax - $gradeitem->grademin;
        // A total whose range the school hides has no maximum to show: the one in the database is not the student's own.
        $hasrange = isset($data['grademax']) || !in_array($data['itemtype'], ['course', 'category']);
        $letter = trim(strip_tags($data['lettergradeformatted'] ?? ''));
        return (object) [
            'id' => (int) $data['id'],
            'name' => $data['itemname'] === null ? '' : format_string($data['itemname'], true, ['escape' => false]),
            'type' => $data['itemtype'],
            'module' => $data['itemmodule'],
            'instance' => (int) $data['iteminstance'],
            'cmid' => (int) ($data['cmid'] ?? 0),
            'categoryid' => (int) ($data['parentcategoryid'] ?? $data['categoryid']),
            'value' => $value,
            'min' => $gradeitem->grademin,
            'max' => $gradeitem->grademax,
            'isvalue' => $isvalue,
            'text' => match (true) {
                $value === null => null,
                $hasrange => visible_grades::format($value, $gradeitem),
                default => grade_format_gradevalue($value, $gradeitem),
            },
            // Absent when the school switched percentages off.
            'percentage' => $value !== null && $isvalue && $hasrange && $range > 0 && isset($data['percentageformatted'])
                ? 100 * ($value - $gradeitem->grademin) / $range : null,
            'letter' => $value === null || in_array($letter, ['', '-'], true) ? null : $letter,
            'weight' => isset($data['weightraw']) ? (float) $data['weightraw'] : null,
            'hint' => $data['status'] ?? 'used',
            'feedback' => (string) ($data['feedback'] ?? ''),
            'feedbackformat' => (int) ($data['feedbackformat'] ?? FORMAT_HTML),
            'timegraded' => (int) ($data['gradedategraded'] ?? 0),
        ];
    }
}
