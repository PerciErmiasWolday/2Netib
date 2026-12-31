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
 * Lists the activities of a course that are completely saved.
 *
 * While an activity is being added, Moodle puts it in the shared course cache a moment before its database transaction ends
 * (course/modlib.php). Until then other people's pages know its number but cannot load it, and stop with "Can't find data
 * record in database". An activity without a context does not exist yet for the reader, so it is left out until it does.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_activities {
    /**
     * Activities of one type that the current user can see.
     *
     * @param \stdClass $course
     * @param string $modname For example assign.
     * @return \cm_info[] Keyed by instance id.
     */
    public static function visible(\stdClass $course, string $modname): array {
        global $DB;

        $instances = get_fast_modinfo($course)->get_instances_of($modname);
        if (!$instances) {
            return [];
        }
        $cmids = array_map(static fn($cm) => (int) $cm->id, $instances);
        [$insql, $params] = $DB->get_in_or_equal($cmids, SQL_PARAMS_NAMED);
        $saved = $DB->get_records_select_menu(
            'context',
            "contextlevel = :level AND instanceid $insql",
            $params + ['level' => CONTEXT_MODULE],
            '',
            'instanceid, id',
        );
        return array_filter($instances, static fn($cm) => isset($saved[$cm->id]) && $cm->uservisible);
    }

    /**
     * The activities of a course that are completely saved.
     *
     * @param \stdClass $course
     * @return bool[] Keyed by course module id.
     */
    public static function saved(\stdClass $course): array {
        global $DB;

        $cmids = array_map('intval', array_keys(get_fast_modinfo($course)->get_cms()));
        if (!$cmids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($cmids, SQL_PARAMS_NAMED);
        $params['level'] = CONTEXT_MODULE;
        $saved = $DB->get_fieldset_select('context', 'instanceid', "contextlevel = :level AND instanceid $insql", $params);
        return array_fill_keys(array_map('intval', $saved), true);
    }

    /**
     * Whether every activity of a course is completely saved, which Moodle's own reports take for granted.
     *
     * @param \stdClass $course
     * @return bool
     */
    public static function is_settled(\stdClass $course): bool {
        return count(self::saved($course)) === count(get_fast_modinfo($course)->get_cms());
    }
}
