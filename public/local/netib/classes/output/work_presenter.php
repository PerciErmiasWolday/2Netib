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

use local_netib\local\work_state;

/**
 * Turns work items into template data.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class work_presenter {
    /** Style of each status. The word is always shown; the style adds a shape and a colour. */
    private const STYLES = [
        work_state::NOTOPEN => 'closed',
        work_state::TODO => 'open',
        work_state::DRAFT => 'partial',
        work_state::RETURNED => 'partial',
        work_state::SUBMITTED => 'done',
        work_state::GRADED => 'done',
        work_state::MISSING => 'urgent',
        work_state::EXCUSED => 'closed',
        work_state::OFFLINE => 'open',
    ];

    /**
     * The status of a student's work in words.
     *
     * @param work_state $state
     * @return array label and style.
     */
    public static function status(work_state $state): array {
        $key = $state->isoverdue ? ($state->status === work_state::DRAFT ? 'overduedraft' : 'overdue') : $state->status;
        if ($state->status === work_state::SUBMITTED && $state->islate) {
            $key = 'submittedlate';
        }
        return [
            'label' => get_string('status_' . $key, 'local_netib'),
            'style' => $state->isoverdue ? 'urgent' : self::STYLES[$state->status],
        ];
    }

    /**
     * One student item.
     *
     * @param \stdClass $item From student_work.
     * @return array
     */
    public static function student_item(\stdClass $item): array {
        $state = $item->state;
        $action = match (true) {
            $state->status === work_state::TODO && $state->isoverdue => 'submitwork',
            $state->status === work_state::TODO => 'starthomework',
            $state->status === work_state::DRAFT => 'continuedraft',
            $state->status === work_state::RETURNED => 'resubmit',
            $state->status === work_state::SUBMITTED => 'viewsubmission',
            $state->status === work_state::GRADED => $item->hascomment ? 'reviewfeedback' : 'viewresult',
            default => 'viewdetails',
        };
        return [
            'name' => $item->name,
            'coursename' => $item->coursename,
            'url' => $item->url,
            'due' => $item->duedate ? get_string('dueon', 'local_netib', self::moment($item->duedate)) : '',
            'points' => $item->maxpoints && $item->grade === null
                ? get_string('pointscount', 'local_netib', format_float($item->maxpoints, 2, true, true)) : '',
            'status' => self::status($state),
            'grade' => $item->grade,
            'action' => [
                'label' => get_string("action_$action", 'local_netib'),
                'isprimary' => $state->is_outstanding(),
            ],
        ];
    }

    /**
     * One teacher item.
     *
     * @param \stdClass $item From teacher_work.
     * @return array
     */
    public static function teacher_item(\stdClass $item): array {
        $counts = $item->counts;
        $url = static fn(array $params = []) => (new \core\url(
            '/local/netib/grading.php',
            ['id' => $item->cmid] + $params,
        ))->out(false);
        $graded = $counts['graded'];
        return [
            'name' => $item->name,
            'coursename' => $item->coursename,
            'scope' => $item->scope,
            'url' => $url(),
            'due' => $item->duedate ? get_string('dueon', 'local_netib', self::moment($item->duedate)) : '',
            'isunpublished' => !$item->ispublished,
            'figures' => [
                get_string('count_submitted', 'local_netib', ['count' => $counts['submitted'], 'all' => $counts['all']]),
                get_string('count_tograde', 'local_netib', $counts['tograde']),
                get_string('count_graded', 'local_netib', $graded),
                get_string('count_missing', 'local_netib', $counts['missing']),
            ],
            'missing' => $counts['missing'] ? get_string('count_missing', 'local_netib', $counts['missing']) : '',
            'missingurl' => $url(['show' => 'missing']),
            'gradeurl' => $counts['tograde']
                ? (new \core\url('/local/netib/grade.php', ['id' => $item->cmid]))->out(false) : null,
            'gradelabel' => get_string($graded ? 'continuegrading' : 'startgrading', 'local_netib'),
        ];
    }

    /**
     * A date and time in the user's own calendar and timezone.
     *
     * @param int $time
     * @return string
     */
    public static function moment(int $time): string {
        return userdate($time, get_string('strftimemoment', 'local_netib'));
    }

    /**
     * How long is left, or how long ago it was, in the largest useful unit.
     *
     * @param int $time
     * @param int $now
     * @return string
     */
    public static function distance(int $time, int $now): string {
        $seconds = abs($time - $now);
        [$unit, $count] = match (true) {
            $seconds >= 2 * DAYSECS => ['days', intdiv($seconds, DAYSECS)],
            $seconds >= 2 * HOURSECS => ['hours', intdiv($seconds, HOURSECS)],
            default => ['minutes', max(1, intdiv($seconds, MINSECS))],
        };
        return get_string($time >= $now ? "left_$unit" : "ago_$unit", 'local_netib', $count);
    }
}
