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
 * The students of one assignment, in one scope, with the state of each student's work.
 *
 * The teacher's dashboard, the submissions list and the grading workspace all count from here.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class roster {
    /** Ways to narrow the list, in the order they are offered. */
    public const FILTERS = ['tograde', 'graded', 'waiting', 'missing', 'all'];

    /** @var \stdClass[] Students by name, keyed by user id. */
    public readonly array $students;

    /**
     * Loads the students.
     *
     * @param \assign $assign
     * @param scope $scope
     * @param int $now Current time.
     */
    public function __construct(\assign $assign, scope $scope, int $now) {
        global $DB;

        $instance = $assign->get_instance();
        $participants = $scope->filter($assign->list_participants(0, false));
        if (!$participants) {
            $this->students = [];
            return;
        }
        $userids = array_keys($participants);
        $deadlines = new deadlines([$instance->id => $instance], $userids);
        $item = $assign->get_grade_item();
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
        $rows = $DB->get_records_sql(
            "SELECT u.id, s.id AS submissionid, s.status, s.attemptnumber, s.timemodified,
                    g.grade, g.timemodified AS timegraded, gg.excluded
               FROM {user} u
          LEFT JOIN {assign_submission} s ON s.userid = u.id AND s.assignment = :a1 AND s.latest = 1
          LEFT JOIN {assign_grades} g ON g.userid = u.id AND g.assignment = :a2 AND g.attemptnumber = COALESCE(s.attemptnumber, 0)
          LEFT JOIN {grade_grades} gg ON gg.userid = u.id AND gg.itemid = :itemid
              WHERE u.id $insql",
            $params + ['a1' => $instance->id, 'a2' => $instance->id, 'itemid' => $item->id ?? 0],
        );

        $isblind = $assign->is_blind_marking();
        $students = [];
        foreach ($participants as $userid => $user) {
            $row = $rows[$userid];
            $submission = $row->submissionid ? $row : null;
            if ($instance->teamsubmission) {
                $submission = $assign->get_group_submission($userid, 0, false) ?: null;
            }
            $hasgrade = $row->grade !== null && $row->grade >= 0;
            $state = work_state::decide(
                $deadlines->get($instance->id, $userid),
                $submission,
                $hasgrade,
                !empty($row->excluded),
                $now,
                (bool) $instance->nosubmissions,
            );
            $handedin = $submission && $submission->status === ASSIGN_SUBMISSION_STATUS_SUBMITTED;
            // As in assign::count_submissions_need_grading(): also work changed after it was graded.
            $tograde = $handedin && (!$hasgrade || $submission->timemodified >= $row->timegraded);
            // An oral test has nothing to hand in: it waits for grades once its date has passed.
            $tograde = $tograde || ($state->status === work_state::OFFLINE && $state->duedate && $state->duedate < $now);
            $students[$userid] = (object) [
                'id' => (int) $userid,
                'name' => $isblind
                    ? get_string('hiddenuser', 'assign') . $assign->get_uniqueid_for_user($userid)
                    : fullname($user),
                'state' => $state,
                'extension' => $deadlines->get($instance->id, $userid)->extension,
                'submitted' => $handedin ? (int) $submission->timemodified : 0,
                'grade' => $hasgrade ? (float) $row->grade : null,
                'group' => match (true) {
                    $tograde => 'tograde',
                    $hasgrade => 'graded',
                    $state->status === work_state::MISSING, $state->isoverdue => 'missing',
                    default => 'waiting',
                },
            ];
        }
        if ($isblind) {
            // The usual order, by surname, would give the names away.
            \core_collator::asort_objects_by_property($students, 'name', \core_collator::SORT_NATURAL);
        }
        $this->students = $students;
    }

    /**
     * Students in one filter, by name.
     *
     * @param string $filter One of FILTERS.
     * @return \stdClass[] Keyed by user id.
     */
    public function filter(string $filter): array {
        return $filter === 'all' ? $this->students
            : array_filter($this->students, static fn($student) => $student->group === $filter);
    }

    /**
     * How many students each filter shows, and how many have handed work in.
     *
     * @return int[]
     */
    public function counts(): array {
        $counts = array_count_values(array_column($this->students, 'group'));
        $result = [];
        foreach (self::FILTERS as $filter) {
            $result[$filter] = $filter === 'all' ? count($this->students) : $counts[$filter] ?? 0;
        }
        $result['submitted'] = count(array_filter($this->students, static fn($student) => $student->submitted));
        return $result;
    }

    /**
     * The next student in a filter, going round to the beginning.
     *
     * @param string $filter
     * @param int $after The current student.
     * @return int User id, or 0 when there is nobody else.
     */
    public function next(string $filter, int $after = 0): int {
        $order = array_keys($this->students);
        $position = array_search($after, $order, true);
        $rest = $position === false ? $order
            : [...array_slice($order, $position + 1), ...array_slice($order, 0, $position)];
        $wanted = $this->filter($filter);
        foreach ($rest as $userid) {
            if (isset($wanted[$userid])) {
                return $userid;
            }
        }
        return 0;
    }

    /**
     * The student before this one in a filter.
     *
     * @param string $filter
     * @param int $before
     * @return int User id, or 0 at the beginning.
     */
    public function previous(string $filter, int $before): int {
        $found = 0;
        $wanted = $this->filter($filter);
        foreach (array_keys($this->students) as $userid) {
            if ($userid === $before) {
                return $found;
            }
            if (isset($wanted[$userid])) {
                $found = $userid;
            }
        }
        return 0;
    }
}
