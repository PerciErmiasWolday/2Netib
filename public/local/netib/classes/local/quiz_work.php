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
 * Quiz answers that wait for a teacher. Moodle marks the rest itself.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class quiz_work {
    /**
     * Finished attempts with an answer that somebody has to read, in the class sections of the current user.
     *
     * @param \stdClass $course
     * @param \cm_info[] $cms Quizzes of the course, keyed by instance.
     * @return int[] Keyed by instance.
     */
    public static function count_to_grade(\stdClass $course, array $cms): array {
        global $DB;

        $cms = array_filter($cms, static fn($cm) => has_capability('mod/quiz:grade', $cm->context));
        if (!$cms) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($cms));
        // A quiz attempt has no total while one of its answers waits for a mark.
        $attempts = $DB->get_records_select(
            'quiz_attempts',
            "state = 'finished' AND preview = 0 AND sumgrades IS NULL AND quiz $insql",
            $params,
            '',
            'id, quiz, userid',
        );
        if (!$attempts) {
            return [];
        }
        $scope = scope::resolve(\core\context\course::instance($course->id), $course->id);
        $people = $scope->filter(array_fill_keys(array_column($attempts, 'userid'), (object) []));
        $counts = [];
        foreach ($attempts as $attempt) {
            if (isset($people[$attempt->userid])) {
                $counts[$attempt->quiz] = ($counts[$attempt->quiz] ?? 0) + 1;
            }
        }
        return $counts;
    }
}
