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

use local_netib\local\outline;

/**
 * Turns an activity of a course into a row: what it is, where it leads, and how far the reader is with it.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class item_presenter {
    /** @var \stdClass[] The reader's homework, keyed by course module id. */
    private readonly array $work;

    /**
     * Constructor.
     *
     * @param \stdClass $course
     * @param int $now Current time.
     * @param \local_netib\local\student_work|null $work The reader's homework in this course.
     */
    public function __construct(
        \stdClass $course,
        /** @var int Current time. */
        private readonly int $now,
        ?\local_netib\local\student_work $work = null,
    ) {
        $work ??= new \local_netib\local\student_work([$course->id => $course], $now);
        $this->work = array_column($work->get_items(), null, 'cmid');
    }

    /**
     * One row.
     *
     * @param \stdClass $item From outline.
     * @return array
     */
    public function row(\stdClass $item): array {
        $cm = $item->cm;
        $row = [
            'cmid' => $item->cmid,
            'name' => $item->name,
            'url' => $item->url?->out(false),
            'isheading' => $item->kind === 'heading',
            'istext' => $item->kind === 'text',
            'text' => $item->text,
            'type' => self::type($cm),
            'dates' => $item->isopen ? $this->get_dates($cm) : '',
            'status' => null,
            'lock' => $item->lock,
            'ishidden' => $item->ishidden,
        ];
        $work = $this->work[$item->cmid] ?? null;
        if ($work) {
            $row['status'] = work_presenter::status($work->state);
            $row['dates'] = $work->duedate ? get_string('dueon', 'local_netib', work_presenter::moment($work->duedate)) : '';
        } else if ($item->done !== null) {
            $row['status'] = self::completion_status($item->done);
        }
        return $row;
    }

    /**
     * Whether something is done, in words.
     *
     * @param bool $isdone
     * @return array
     */
    public static function completion_status(bool $isdone): array {
        return [
            'label' => get_string($isdone ? 'lesson_done' : 'lesson_todo', 'local_netib'),
            'style' => $isdone ? 'done' : 'open',
        ];
    }

    /**
     * What kind of thing an activity is, in the words of a school.
     *
     * @param \cm_info $cm
     * @return string
     */
    public static function type(\cm_info $cm): string {
        if ($cm->modname === 'resource' && preg_match('~f/(\w+)~', (string) $cm->icon, $match)) {
            $name = "filetype_$match[1]";
            return get_string(
                get_string_manager()->string_exists($name, 'local_netib') ? $name : 'filetype_file',
                'local_netib',
            );
        }
        $own = ['assign' => 'homework', 'page' => 'textlesson', 'url' => 'weblink', 'quiz' => 'quiz', 'folder' => 'folder',
            'forum' => 'discussion'];
        return isset($own[$cm->modname]) ? get_string($own[$cm->modname], 'local_netib') : (string) $cm->modfullname;
    }

    /**
     * Opening and closing of an activity that has dates.
     *
     * @param \cm_info $cm
     * @return string
     */
    private function get_dates(\cm_info $cm): string {
        if ($cm->modname !== 'quiz') {
            return '';
        }
        $opens = (int) ($cm->customdata['timeopen'] ?? 0);
        $closes = (int) ($cm->customdata['timeclose'] ?? 0);
        return match (true) {
            $opens > $this->now => get_string('openson', 'local_netib', work_presenter::moment($opens)),
            $closes > $this->now => get_string('closeson', 'local_netib', work_presenter::moment($closes)),
            $closes > 0 => get_string('closedon', 'local_netib', work_presenter::moment($closes)),
            default => '',
        };
    }

    /**
     * One unit with its rows.
     *
     * @param outline $outline
     * @param \stdClass $unit
     * @param int $openunit The unit to show opened.
     * @return array
     */
    public function unit(outline $outline, \stdClass $unit, int $openunit): array {
        $progress = $outline->get_progress($unit);
        $isdone = outline::is_done($unit);
        return [
            'id' => $unit->id,
            'number' => $unit->number,
            'name' => $unit->name,
            'summary' => $unit->summary,
            'lock' => $unit->lock,
            'ishidden' => $unit->ishidden,
            'isopen' => $unit->number === $openunit,
            'iscurrent' => $unit->number && $unit->number === $outline->get_current()?->number,
            'isdone' => $isdone,
            'progress' => $progress->all ? get_string('progress_unit', 'local_netib', (array) $progress) : '',
            'items' => array_map($this->row(...), $unit->items),
            'hasitems' => (bool) $unit->items,
        ];
    }
}
