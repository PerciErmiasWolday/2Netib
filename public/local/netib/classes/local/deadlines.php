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
 * The dates that really apply to each student: assignment, then section override, then personal override, then extension.
 *
 * Same rules as assign::override_exists() and assign::submissions_open(), for many students or assignments at once.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class deadlines {
    /** @var \stdClass[][] Dates keyed by assignment id, then user id. */
    private array $dates = [];

    /**
     * Loads the dates.
     *
     * @param \stdClass[] $assignments Rows of the assign table, keyed by id.
     * @param int[] $userids
     */
    public function __construct(array $assignments, array $userids) {
        global $DB;

        if (!$assignments || !$userids) {
            return;
        }
        [$inassign, $assignparams] = $DB->get_in_or_equal(array_keys($assignments), SQL_PARAMS_NAMED, 'a');
        [$inuser, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');

        // A section's override with the lowest sort order wins.
        $sections = $DB->get_recordset_sql(
            "SELECT o.*, gm.userid AS memberid
               FROM {assign_overrides} o
               JOIN {groups_members} gm ON gm.groupid = o.groupid
              WHERE o.assignid $inassign AND gm.userid $inuser
           ORDER BY o.sortorder DESC, o.id DESC",
            $assignparams + $userparams,
        );
        $bysection = [];
        foreach ($sections as $override) {
            $bysection[$override->assignid][$override->memberid] = $override;
        }
        $sections->close();

        $personal = [];
        $where = "assignid $inassign AND userid $inuser";
        foreach ($DB->get_records_select('assign_overrides', $where, $assignparams + $userparams) as $override) {
            $personal[$override->assignid][$override->userid] = $override;
        }
        $flags = [];
        $records = $DB->get_records_select(
            'assign_user_flags',
            "assignment $inassign AND userid $inuser",
            $assignparams + $userparams,
            '',
            'id, assignment, userid, locked, extensionduedate',
        );
        foreach ($records as $flag) {
            $flags[$flag->assignment][$flag->userid] = $flag;
        }

        foreach ($assignments as $id => $assignment) {
            foreach ($userids as $userid) {
                $layers = [$personal[$id][$userid] ?? null, $bysection[$id][$userid] ?? null, $assignment];
                $first = static function (string $field) use ($layers): int {
                    foreach ($layers as $layer) {
                        if (isset($layer->$field)) {
                            return (int) $layer->$field;
                        }
                    }
                    return 0;
                };
                $extension = (int) ($flags[$id][$userid]->extensionduedate ?? 0);
                $duedate = $first('duedate');
                $cutoff = $first('cutoffdate');
                $this->dates[$id][$userid] = (object) [
                    'opens' => $first('allowsubmissionsfromdate'),
                    'duedate' => $duedate ? max($duedate, $extension) : 0,
                    'closes' => $cutoff ? max($cutoff, $extension) : 0,
                    'extension' => $extension,
                    'locked' => !empty($flags[$id][$userid]->locked),
                ];
            }
        }
    }

    /**
     * One student's dates for one assignment.
     *
     * @param int $assignmentid
     * @param int $userid
     * @return \stdClass opens, duedate, closes, extension (times, 0 for none) and locked.
     */
    public function get(int $assignmentid, int $userid): \stdClass {
        return $this->dates[$assignmentid][$userid];
    }
}
