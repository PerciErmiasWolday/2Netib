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
 * Messages between students and their teachers, with what they are about.
 *
 * They are ordinary messages of Moodle. Every student gets one of their own, so nobody learns who else was written to. Who may
 * write to whom is decided by Moodle's settings and by the school's rule about messages, never here.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class contact {
    /** Groups of students a teacher can write to. All but the first belong to one homework. */
    public const AUDIENCES = ['section', 'notsubmitted', 'overdue', 'returned'];
    /** Longest message, as in Moodle's own message window. */
    public const LONGEST = 4096;

    /**
     * Whether the current user works with the students of a course, rather than being one.
     *
     * @param \stdClass $course
     * @return bool
     */
    public static function is_staff(\stdClass $course): bool {
        return has_capability('mod/assign:grade', \core\context\course::instance($course->id));
    }

    /**
     * Whether a student can write to a teacher of the course.
     *
     * @param \stdClass $course
     * @return bool
     */
    public static function can_write_to_teachers(\stdClass $course): bool {
        global $CFG;
        return !empty($CFG->messaging) && !self::is_staff($course)
            && is_enrolled(\core\context\course::instance($course->id), null, '', true)
            && has_capability('moodle/site:sendmessage', \core\context\system::instance())
            && self::get_teachers($course);
    }

    /**
     * The teachers to whom the current user can write: those of their own class section, or all when the section has none.
     *
     * @param \stdClass $course
     * @return \stdClass[] Users keyed by id.
     */
    public static function get_teachers(\stdClass $course): array {
        global $USER;

        $context = \core\context\course::instance($course->id);
        $teachers = get_enrolled_users($context, 'mod/assign:grade', 0, 'u.*', null, 0, 0, true);
        unset($teachers[$USER->id]);
        $mine = groups_get_user_groups($course->id, $USER->id)[0];
        $own = array_filter(
            $teachers,
            static fn($teacher) => array_intersect($mine, groups_get_user_groups($course->id, $teacher->id)[0]),
        );
        return array_filter($own ?: $teachers, static fn($teacher) => self::allows((int) $USER->id, (int) $teacher->id));
    }

    /**
     * Whether one person may write to another.
     *
     * @param int $senderid
     * @param int $recipientid
     * @return bool
     */
    public static function allows(int $senderid, int $recipientid): bool {
        return message_policy::allows($senderid, $recipientid)
            && \core_message\api::can_send_message($recipientid, $senderid);
    }

    /**
     * The students in one audience, within the class sections the current user works with.
     *
     * @param \stdClass $course
     * @param scope $scope
     * @param string $audience One of AUDIENCES.
     * @param \cm_info|null $cm The homework it is about.
     * @param int $now Current time.
     * @return string[] Names keyed by user id.
     */
    public static function get_students(\stdClass $course, scope $scope, string $audience, ?\cm_info $cm, int $now): array {
        global $CFG;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');

        if ($cm && $audience !== 'section') {
            $assign = new \assign($cm->context, $cm, $course);
            if ($assign->is_blind_marking()) {
                // A message would say whose anonymous work it is about.
                return [];
            }
            $students = array_filter((new roster($assign, $scope, $now))->students, static fn($student) => match ($audience) {
                'notsubmitted' => in_array($student->group, ['waiting', 'missing'])
                    && $student->state->status !== work_state::RETURNED,
                'overdue' => $student->group === 'missing',
                'returned' => $student->state->status === work_state::RETURNED,
            });
            return array_map(static fn($student) => $student->name, $students);
        }
        $context = $cm->context ?? \core\context\course::instance($course->id);
        $students = $scope->filter(get_enrolled_users($context, 'mod/assign:submit', 0, 'u.*', null, 0, 0, true));
        return array_map(fullname(...), $students);
    }

    /**
     * The whole message: what it is about, where that is, and what the sender wrote.
     *
     * @param string $subject
     * @param \core\url|null $url
     * @param string $text
     * @return string
     */
    public static function compose(string $subject, ?\core\url $url, string $text): string {
        $head = array_filter([trim($subject), $url?->out(false)]);
        return implode("\n", $head) . ($head ? "\n\n" : '') . trim($text);
    }

    /**
     * Sends one message to each person.
     *
     * @param int[] $userids The caller has checked that they are in reach of the sender.
     * @param string $message
     * @return \stdClass With sent (a number) and refused (names).
     */
    public static function send(array $userids, string $message): \stdClass {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/message/lib.php');

        $result = (object) ['sent' => 0, 'refused' => []];
        foreach ($DB->get_records_list('user', 'id', $userids, 'lastname, firstname') as $user) {
            if ($user->deleted || !self::allows((int) $USER->id, (int) $user->id)) {
                $result->refused[] = fullname($user);
                continue;
            }
            if (message_post_message($USER, $user, $message, FORMAT_PLAIN)) {
                $result->sent++;
            } else {
                $result->refused[] = fullname($user);
            }
        }
        return $result;
    }
}
