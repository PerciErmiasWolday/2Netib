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
 * Works out what a course total would become with other grades. Never writes anything.
 *
 * Moodle has no such calculation without saving it, but the arithmetic of each aggregation method is public:
 * grade_category::aggregate_values_and_adjust_bounds() and apply_limit_rules(). This class repeats only the preparation around
 * them, from grade_category::aggregate_grades(). As proof that it did so correctly for a course, is_available() first
 * calculates the total from the real grades and compares it with the official one.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class whatif {
    /** @var \grade_item[] Every grade item of the course. */
    private array $items;
    /** @var \grade_grade[] The student's grades by item. */
    private array $grades = [];

    /**
     * Constructor.
     *
     * @param int $courseid
     * @param int $userid
     */
    public function __construct(
        /** @var int The course. */
        private readonly int $courseid,
        int $userid,
    ) {
        global $CFG, $DB;
        require_once($CFG->libdir . '/gradelib.php');

        $this->items = \grade_item::fetch_all(['courseid' => $courseid]) ?: [];
        if ($this->items) {
            [$insql, $params] = $DB->get_in_or_equal(array_keys($this->items), SQL_PARAMS_NAMED);
            $records = $DB->get_records_select('grade_grades', "itemid $insql AND userid = :user", $params + ['user' => $userid]);
            foreach ($records as $record) {
                $grade = new \grade_grade($record, false);
                $grade->grade_item = $this->items[$grade->itemid];
                $this->grades[$grade->itemid] = $grade;
            }
        }
    }

    /**
     * Whether this course's total can be reproduced exactly from what the student may see.
     *
     * Hidden work is left out of the calculation whether or not it has a grade. If the calculator were missing only once there is
     * a hidden grade, that alone would tell the student about it.
     *
     * @param \stdClass|null $official The course total from course_grades.
     * @return bool
     */
    public function is_available(?\stdClass $official): bool {
        global $CFG;

        if (!$official || !$official->isvalue) {
            return false;
        }
        foreach ($this->items as $item) {
            $grade = $this->grades[$item->id] ?? null;
            $istotal = $item->is_category_item() || $item->is_course_item();
            if (
                $item->needsupdate || ($istotal && $this->is_hidden($item))
                || $item->is_calculated() || $item->is_outcome_item()
                || ($item->gradetype == GRADE_TYPE_SCALE && ($istotal || !empty($CFG->grade_includescalesinaggregation)))
                || ($istotal && ($item->is_locked() || ($grade && ($grade->is_locked() || $grade->is_overridden()))))
            ) {
                return false;
            }
        }
        $real = $this->calculate([]);
        return ($real->value === null) === ($official->value === null)
            && !grade_floats_different($real->value, $official->value)
            && ($real->value === null || !grade_floats_different($real->max, $official->max));
    }

    /**
     * Whether the student may not see the grade for something.
     *
     * @param \grade_item $item
     * @return bool
     */
    private function is_hidden(\grade_item $item): bool {
        return $item->is_hidden() || (isset($this->grades[$item->id]) && $this->grades[$item->id]->is_hidden());
    }

    /**
     * The course total with some grades replaced.
     *
     * @param float[] $changes Grades by item id.
     * @return \stdClass value, min and max.
     */
    public function calculate(array $changes): \stdClass {
        // Read again for each calculation: Moodle's method changes the category it works on.
        $categories = \grade_category::fetch_all(['courseid' => $this->courseid]) ?: [];
        foreach ($categories as $category) {
            if ($category->is_course_category()) {
                return $this->aggregate($category, $categories, $changes);
            }
        }
        return (object) ['value' => null, 'min' => 0.0, 'max' => 0.0];
    }

    /**
     * The total of one category, categories inside it first.
     *
     * @param \grade_category $category
     * @param \grade_category[] $categories All of the course.
     * @param float[] $changes Grades by item id.
     * @return \stdClass value, min and max.
     */
    private function aggregate(\grade_category $category, array $categories, array $changes): \stdClass {
        $category->apply_forced_settings();
        $total = $category->load_grade_item();
        $nothing = (object) ['value' => null, 'min' => (float) $total->grademin, 'max' => (float) $total->grademax];

        $items = [];
        $values = [];
        $excluded = [];
        $mins = [];
        $maxs = [];
        foreach ($total->depends_on() as $itemid) {
            $item = $items[$itemid] = clone $this->items[$itemid];
            $grade = $this->grades[$itemid] ?? null;
            if (($grade && $grade->is_excluded()) || ($this->is_hidden($item) && !array_key_exists($itemid, $changes))) {
                $excluded[] = $itemid;
            }
            if ($item->is_category_item()) {
                $inner = $this->aggregate($categories[$item->iteminstance], $categories, $changes);
                [$values[$itemid], $mins[$itemid], $maxs[$itemid]] = [$inner->value, $inner->min, $inner->max];
            } else if (array_key_exists($itemid, $changes) || !$grade || $grade->finalgrade === null) {
                $values[$itemid] = $changes[$itemid] ?? null;
                [$mins[$itemid], $maxs[$itemid]] = [(float) $item->grademin, (float) $item->grademax];
            } else {
                $values[$itemid] = (float) $grade->finalgrade;
                [$mins[$itemid], $maxs[$itemid]] = [(float) $grade->get_grade_min(), (float) $grade->get_grade_max()];
            }
        }
        if (!$items) {
            return $nothing;
        }

        // From here on in the order of grade_category::aggregate_grades().
        $issum = $category->aggregation == GRADE_AGGREGATE_SUM;
        $used = [];
        $hasgrade = false;
        foreach ($values as $itemid => $value) {
            if (in_array($itemid, $excluded) || ($value === null && $category->aggregateonlygraded)) {
                continue;
            }
            $hasgrade = $hasgrade || $value !== null;
            $used[$itemid] = $value === null
                ? 0 : \grade_grade::standardise_score($value, $issum ? 0 : $mins[$itemid], $maxs[$itemid], 0, 1);
        }
        if ($category->can_apply_limit_rules()) {
            $category->apply_limit_rules($used, $items);
        }
        asort($used, SORT_NUMERIC);
        if (!$used || !$hasgrade) {
            return $nothing;
        }
        $weights = [];
        $result = $category->aggregate_values_and_adjust_bounds($used, $items, $weights, $mins, $maxs);
        if ($result['grade'] === null) {
            // Nothing that has a grade has a weight.
            return $nothing;
        }
        $total->grademin = $result['grademin'];
        $total->grademax = $result['grademax'];
        $min = $issum ? 0 : $result['grademin'];
        return (object) [
            // Moodle stores every subtotal with five decimals before it goes into the next total.
            'value' => round($total->bounded_grade(
                \grade_grade::standardise_score($result['grade'], 0, 1, $min, $result['grademax']),
            ), 5),
            'min' => (float) $min,
            'max' => (float) $result['grademax'],
        ];
    }
}
