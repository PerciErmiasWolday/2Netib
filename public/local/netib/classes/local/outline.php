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
 * A course as a reader goes through it: units with their activities in order, where they are, and what comes next.
 *
 * What is hidden, locked or meant for another class section is decided by Moodle alone, separately for every unit and activity.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class outline {
    /** @var \stdClass[]|null Units, built once. */
    private ?array $units = null;
    /** @var \completion_info Moodle's record of what is done. */
    private readonly \completion_info $completion;
    /** @var bool Whether completion is recorded for the reader. */
    private readonly bool $istracked;

    /**
     * Constructor.
     *
     * @param \stdClass $course
     */
    public function __construct(
        /** @var \stdClass The course. */
        public readonly \stdClass $course,
    ) {
        global $CFG, $USER;
        require_once($CFG->libdir . '/completionlib.php');
        $this->completion = new \completion_info($course);
        $this->istracked = $this->completion->is_enabled() && $this->completion->is_tracked_user($USER->id)
            && !is_role_switched($course->id);
    }

    /**
     * The units that the reader may know about.
     *
     * @return \stdClass[] Keyed by number.
     */
    public function get_units(): array {
        if ($this->units !== null) {
            return $this->units;
        }
        $modinfo = get_fast_modinfo($this->course);
        $format = course_get_format($this->course);
        $saved = course_activities::saved($this->course);
        $canarrange = has_capability('moodle/course:update', \core\context\course::instance($this->course->id));
        $this->units = [];
        foreach ($modinfo->get_listed_section_info_all() as $section) {
            // A locked unit is listed with its conditions when the teacher chose to show them.
            if (!$section->uservisible && !$section->availableinfo) {
                continue;
            }
            $items = $section->uservisible ? $this->get_items($section, $saved) : [];
            if (!$section->sectionnum && !$items) {
                continue;
            }
            // An empty unit says something to those who are still filling it, and nothing to a student.
            if (!$items && !$section->availableinfo && !$canarrange && $this->get_summary($section) === '') {
                continue;
            }
            $this->units[(int) $section->sectionnum] = (object) [
                'id' => (int) $section->id,
                'number' => (int) $section->sectionnum,
                'name' => html_entity_decode($format->get_section_name($section), ENT_QUOTES, 'UTF-8'),
                'summary' => $section->uservisible ? $this->get_summary($section) : '',
                'isopen' => (bool) $section->uservisible,
                'ishidden' => !$section->visible,
                'lock' => $section->availableinfo
                    ? \core_availability\info::format_info($section->availableinfo, $this->course) : '',
                'iscurrent' => (bool) $format->is_section_current($section),
                'items' => $items,
            ];
        }
        return $this->units;
    }

    /**
     * What the teacher wrote about a unit.
     *
     * @param \section_info $section
     * @return string HTML.
     */
    private function get_summary(\section_info $section): string {
        if (trim(strip_tags((string) $section->summary, '<img>')) === '') {
            return '';
        }
        $context = \core\context\course::instance($this->course->id);
        $text = file_rewrite_pluginfile_urls(
            $section->summary,
            'pluginfile.php',
            $context->id,
            'course',
            'section',
            $section->id,
        );
        return format_text($text, $section->summaryformat, ['context' => $context]);
    }

    /**
     * The activities of a unit.
     *
     * @param \section_info $section
     * @param bool[] $saved Activities that are completely saved, keyed by id.
     * @return \stdClass[]
     */
    private function get_items(\section_info $section, array $saved): array {
        $items = [];
        foreach ($section->get_sequence_cm_infos() as $cm) {
            if (!isset($saved[$cm->id]) || !$cm->is_visible_on_course_page() || $cm->deletioninprogress) {
                continue;
            }
            $inner = $cm->get_delegated_section_info();
            if ($inner && $cm->uservisible) {
                // A section inside the unit: its name as a heading, then what it holds.
                $items[] = $this->get_item($cm);
                array_push($items, ...$this->get_items($inner, $saved));
                continue;
            }
            $items[] = $this->get_item($cm);
        }
        return $items;
    }

    /**
     * One activity.
     *
     * @param \cm_info $cm
     * @return \stdClass
     */
    private function get_item(\cm_info $cm): \stdClass {
        $done = null;
        $tracking = $this->istracked && $cm->uservisible ? $this->completion->is_enabled($cm) : COMPLETION_TRACKING_NONE;
        if ($tracking != COMPLETION_TRACKING_NONE) {
            $state = $this->completion->get_data($cm, true)->completionstate;
            $done = in_array($state, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS]);
        }
        $url = $cm->uservisible ? links::activity($cm) : null;
        return (object) [
            'cm' => $cm,
            'cmid' => (int) $cm->id,
            'name' => $cm->get_formatted_name(['escape' => false]),
            'kind' => $cm->get_delegated_section_info() ? 'heading' : ($cm->has_view() ? 'activity' : 'text'),
            'url' => $url,
            'text' => $cm->uservisible && !$cm->has_view()
                ? $cm->get_formatted_content(['overflowdiv' => true, 'noclean' => true]) : '',
            'isopen' => (bool) $cm->uservisible,
            'ishidden' => !$cm->visible,
            'lock' => $cm->availableinfo ? \core_availability\info::format_info($cm->availableinfo, $this->course) : '',
            // Null when the teacher asks for nothing in particular here.
            'done' => $done,
        ];
    }

    /**
     * Everything that can be opened, in the order of the course.
     *
     * @return \stdClass[] Keyed by course module id, each with the number of its unit.
     */
    public function get_sequence(): array {
        $sequence = [];
        foreach ($this->get_units() as $unit) {
            foreach ($unit->items as $item) {
                if ($item->kind === 'activity' && $item->url) {
                    $item->unit = $unit->number;
                    $sequence[$item->cmid] = $item;
                }
            }
        }
        return $sequence;
    }

    /**
     * What is before and after an activity.
     *
     * @param int $cmid
     * @return array previous and next, each an item or null.
     */
    public function get_neighbours(int $cmid): array {
        $sequence = $this->get_sequence();
        $order = array_keys($sequence);
        $position = array_search($cmid, $order, true);
        if ($position === false) {
            return ['previous' => null, 'next' => null];
        }
        return [
            'previous' => $position ? $sequence[$order[$position - 1]] : null,
            'next' => isset($order[$position + 1]) ? $sequence[$order[$position + 1]] : null,
        ];
    }

    /**
     * The activity of this course that the reader opened last, from Moodle's list of recent items.
     *
     * @return \stdClass|null
     */
    public function get_last_opened(): ?\stdClass {
        global $DB, $USER;
        $sequence = $this->get_sequence();
        $recent = $DB->get_records_select_menu(
            'block_recentlyaccesseditems',
            'userid = ? AND courseid = ?',
            [$USER->id, $this->course->id],
            'timeaccess DESC',
            'id, cmid',
        );
        foreach ($recent as $cmid) {
            // Forums, homework and quizzes have places of their own. To continue means to go on reading.
            if (isset($sequence[$cmid]) && self::is_material($sequence[$cmid]->cm)) {
                return $sequence[$cmid];
            }
        }
        return null;
    }

    /**
     * Where to go on: what was opened last, or what follows it once that is done, or the first thing that is not done.
     *
     * @return \stdClass|null
     */
    public function get_continuation(): ?\stdClass {
        $last = $this->get_last_opened();
        if ($last && $last->done !== true) {
            return $last;
        }
        $sequence = array_filter($this->get_sequence(), static fn($item) => self::is_material($item->cm) && $item->done !== true);
        if ($last) {
            $order = array_keys($this->get_sequence());
            $after = array_slice($order, array_search($last->cmid, $order, true) + 1);
            foreach ($after as $cmid) {
                if (isset($sequence[$cmid])) {
                    return $sequence[$cmid];
                }
            }
            return $last;
        }
        $current = $this->get_current();
        foreach ($sequence as $item) {
            if ($current && $item->unit === $current->number) {
                return $item;
            }
        }
        return reset($sequence) ?: null;
    }

    /**
     * The unit the class is in: the one the teacher marked or whose week it is, otherwise the one the reader is in.
     *
     * @return \stdClass|null
     */
    public function get_current(): ?\stdClass {
        $units = array_filter($this->get_units(), static fn($unit) => $unit->number && $unit->isopen);
        foreach ($units as $unit) {
            if ($unit->iscurrent) {
                return $unit;
            }
        }
        $last = $this->get_last_opened();
        if ($last && isset($units[$last->unit])) {
            return $units[$last->unit];
        }
        foreach ($units as $unit) {
            if ($unit->items && !self::is_done($unit)) {
                return $unit;
            }
        }
        return reset($units) ?: null;
    }

    /**
     * How many of the required activities are done.
     *
     * @param \stdClass|null $unit One unit, or null for the course.
     * @return \stdClass With done and all.
     */
    public function get_progress(?\stdClass $unit = null): \stdClass {
        $progress = (object) ['done' => 0, 'all' => 0];
        foreach ($unit ? [$unit] : $this->get_units() as $one) {
            foreach ($one->items as $item) {
                $progress->all += (int) ($item->done !== null);
                $progress->done += (int) ($item->done === true);
            }
        }
        return $progress;
    }

    /**
     * Whether everything required in a unit is done. False when nothing is required, because then nobody knows.
     *
     * @param \stdClass $unit
     * @return bool
     */
    public static function is_done(\stdClass $unit): bool {
        $states = array_filter(array_map(static fn($item) => $item->done, $unit->items), static fn($done) => $done !== null);
        return $states && !in_array(false, $states, true);
    }

    /**
     * Whether an activity is something to read, watch or download.
     *
     * @param \cm_info $cm
     * @return bool
     */
    public static function is_material(\cm_info $cm): bool {
        return in_array($cm->modname, \local_netib\output\course_menu::MATERIALS, true);
    }
}
