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

use core_courseformat\formatactions;

/**
 * Adds, names, orders, shows and hides the units and activities of a course, with Moodle's own functions and permissions.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class arrange {
    /**
     * Constructor.
     *
     * @param \stdClass $course
     */
    public function __construct(
        /** @var \stdClass The course. */
        private readonly \stdClass $course,
    ) {
    }

    /**
     * Does one thing.
     *
     * @param string $action
     * @param int $unitid
     * @param int $cmid
     * @param string $name
     * @param string|null $text
     * @param int $target A unit to move something to.
     * @return \stdClass With message, anchor and iserror.
     */
    public function run(string $action, int $unitid, int $cmid, string $name, ?string $text, int $target): \stdClass {
        $modinfo = get_fast_modinfo($this->course);
        $unit = $unitid ? $modinfo->get_section_info_by_id($unitid, MUST_EXIST) : null;
        $cm = $cmid ? $modinfo->get_cm($cmid) : null;
        $result = (object) ['message' => '', 'iserror' => false,
            'anchor' => $cm ? "item-$cmid" : ($unit ? "unit-$unitid" : '')];
        match (true) {
            $action === 'addunit' => $this->add_unit($name, $result),
            $unit && $action === 'saveunit' => $this->save_unit($unit, $name, $text, $result),
            $unit && in_array($action, ['unitup', 'unitdown']) => $this->move_unit($unit, $action === 'unitup'),
            $unit && in_array($action, ['showunit', 'hideunit']) => $this->show_unit($unit, $action === 'showunit', $result),
            $unit && $action === 'setcurrent' => $this->set_current($unit, $result),
            $unit && $action === 'deleteunit' => $this->delete_unit($unit, $result),
            $cm && in_array($action, ['up', 'down']) => $this->move($cm, $action === 'up'),
            $cm && $action === 'moveto' => $this->move_to($cm, $target, $result),
            $cm && in_array($action, ['show', 'hide']) => $this->show($cm, $action === 'show', $result),
            $cm && $action === 'copy' => $this->copy($cm, $result),
            default => throw new \moodle_exception('invalidaction'),
        };
        return $result;
    }

    /**
     * Requires a permission in the course.
     *
     * @param string $capability
     */
    private function require(string $capability): void {
        require_capability($capability, \core\context\course::instance($this->course->id));
    }

    /**
     * Adds a unit at the end.
     *
     * @param string $name
     * @param \stdClass $result
     */
    private function add_unit(string $name, \stdClass $result): void {
        $this->require('moodle/course:update');
        if ($name === '') {
            $result->message = get_string('error_unitname', 'local_netib');
            $result->iserror = true;
            return;
        }
        $actions = formatactions::section($this->course);
        $record = $actions->create();
        $unit = get_fast_modinfo($this->course)->get_section_info_by_id($record->id, MUST_EXIST);
        $actions->update($unit, ['name' => $name]);
        $result->anchor = "unit-$record->id";
        $result->message = get_string('unitadded', 'local_netib', $name);
    }

    /**
     * Names and describes a unit.
     *
     * @param \section_info $unit
     * @param string $name
     * @param string|null $text Null when the description has formatting that a text box would lose.
     * @param \stdClass $result
     */
    private function save_unit(\section_info $unit, string $name, ?string $text, \stdClass $result): void {
        $this->require('moodle/course:update');
        $fields = ['name' => $name === '' ? null : $name];
        if ($text !== null) {
            $fields += ['summary' => plain_text::to_html($text), 'summaryformat' => FORMAT_HTML];
        }
        formatactions::section($this->course)->update($unit, $fields);
        $result->message = get_string('changessaved');
    }

    /**
     * Moves a unit one place.
     *
     * @param \section_info $unit
     * @param bool $isup
     */
    private function move_unit(\section_info $unit, bool $isup): void {
        $this->require('moodle/course:movesections');
        $place = $unit->sectionnum + ($isup ? -1 : 1);
        if ($unit->sectionnum && $place >= 1 && get_fast_modinfo($this->course)->get_section_info($place)) {
            formatactions::section($this->course)->move_at($unit, $place);
        }
    }

    /**
     * Shows a unit to students or hides it.
     *
     * @param \section_info $unit
     * @param bool $isvisible
     * @param \stdClass $result
     */
    private function show_unit(\section_info $unit, bool $isvisible, \stdClass $result): void {
        $this->require('moodle/course:sectionvisibility');
        formatactions::section($this->course)->set_visibility($unit, $isvisible);
        $result->message = get_string($isvisible ? 'unitshown' : 'unithidden', 'local_netib');
    }

    /**
     * Marks the unit that the class is in.
     *
     * @param \section_info $unit
     * @param \stdClass $result
     */
    private function set_current(\section_info $unit, \stdClass $result): void {
        $this->require('moodle/course:setcurrentsection');
        formatactions::section($this->course)->set_marker($unit, true);
        $result->message = get_string('unitcurrentset', 'local_netib');
    }

    /**
     * Removes a unit that holds nothing.
     *
     * @param \section_info $unit
     * @param \stdClass $result
     */
    private function delete_unit(\section_info $unit, \stdClass $result): void {
        $this->require('moodle/course:update');
        $result->anchor = '';
        // Never together with its content: what students handed in would go with it.
        if ($unit->get_sequence_cm_infos() || !formatactions::section($this->course)->delete($unit, false)) {
            $result->message = get_string('error_unitnotempty', 'local_netib');
            $result->iserror = true;
            return;
        }
        $result->message = get_string('unitdeleted', 'local_netib');
    }

    /**
     * Moves an activity one place within its unit.
     *
     * @param \cm_info $cm
     * @param bool $isup
     */
    private function move(\cm_info $cm, bool $isup): void {
        require_capability('moodle/course:manageactivities', $cm->context);
        $order = array_map(static fn($one) => (int) $one->id, array_values($cm->get_section_info()->get_sequence_cm_infos()));
        $position = array_search((int) $cm->id, $order, true);
        $actions = formatactions::cm($this->course);
        if ($isup && $position > 0) {
            $actions->move_before($cm->id, $order[$position - 1]);
        } else if (!$isup && isset($order[$position + 2])) {
            $actions->move_before($cm->id, $order[$position + 2]);
        } else if (!$isup && isset($order[$position + 1])) {
            $actions->move_end_section($cm->id, $cm->get_section_info()->id);
        }
    }

    /**
     * Moves an activity to the end of another unit.
     *
     * @param \cm_info $cm
     * @param int $target
     * @param \stdClass $result
     */
    private function move_to(\cm_info $cm, int $target, \stdClass $result): void {
        require_capability('moodle/course:manageactivities', $cm->context);
        $unit = get_fast_modinfo($this->course)->get_section_info_by_id($target, MUST_EXIST);
        formatactions::cm($this->course)->move_end_section($cm->id, $unit->id);
        $result->message = get_string('itemmoved', 'local_netib', course_get_format($this->course)->get_section_name($unit));
    }

    /**
     * Shows an activity to students or hides it.
     *
     * @param \cm_info $cm
     * @param bool $isvisible
     * @param \stdClass $result
     */
    private function show(\cm_info $cm, bool $isvisible, \stdClass $result): void {
        require_all_capabilities(['moodle/course:manageactivities', 'moodle/course:activityvisibility'], $cm->context);
        formatactions::cm($this->course)->set_visibility($cm->id, (int) $isvisible);
        $result->message = get_string($isvisible ? 'itemshown' : 'itemhidden', 'local_netib');
    }

    /**
     * Copies an activity, unpublished, below the original.
     *
     * @param \cm_info $cm
     * @param \stdClass $result
     */
    private function copy(\cm_info $cm, \stdClass $result): void {
        require_all_capabilities(['moodle/course:manageactivities', 'moodle/backup:backuptargetimport'], $cm->context);
        $this->require('moodle/restore:restoretargetimport');
        $actions = formatactions::cm($this->course);
        $copy = $actions->duplicate($cm->id);
        $actions->set_visibility($copy->id, 0);
        $result->anchor = "item-$copy->id";
        $result->message = get_string('itemcopied', 'local_netib');
    }
}
