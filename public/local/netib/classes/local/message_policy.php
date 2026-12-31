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
 * Whether two people may write to each other privately.
 *
 * Each institution decides about messages between students in the setting local_netib/studentmessages. It is off until someone
 * switches it on. Students and staff can always write to each other, within Moodle's own rules.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class message_policy {
    /** Functions that send, or open the way to sending. */
    private const SENDING = [
        'core_message_confirm_contact_request',
        'core_message_create_contact_request',
        'core_message_send_instant_messages',
        'core_message_send_messages_to_conversation',
    ];

    /** Functions whose answer tells the message window whether to show a text box. */
    private const DESCRIBING = [
        'core_message_get_conversation',
        'core_message_get_conversation_between_users',
        'core_message_get_conversation_members',
        'core_message_get_conversations',
        'core_message_get_member_info',
    ];

    /**
     * Whether one person may write to another.
     *
     * @param int $senderid
     * @param int $recipientid
     * @return bool
     */
    public static function allows(int $senderid, int $recipientid): bool {
        return $senderid === $recipientid
            || get_config('local_netib', 'studentmessages')
            || self::is_staff($senderid)
            || self::is_staff($recipientid)
            || self::is_child_of($senderid, $recipientid)
            || self::is_child_of($recipientid, $senderid);
    }

    /**
     * Refuses a web service function that would carry a message the school does not allow.
     *
     * Moodle's message window and app send only through these functions.
     *
     * @param string $function
     * @param array $arguments By name.
     * @param int $userid The person logged in.
     */
    public static function check(string $function, array $arguments, int $userid): void {
        global $DB;

        if (!in_array($function, self::SENDING) || get_config('local_netib', 'studentmessages')) {
            return;
        }
        $pairs = match ($function) {
            'core_message_send_instant_messages' => array_map(
                static fn($message) => [$userid, (int) $message['touserid']],
                $arguments['messages'],
            ),
            'core_message_send_messages_to_conversation' => array_map(
                static fn($member) => [$userid, (int) $member],
                $DB->get_fieldset('message_conversation_members', 'userid', ['conversationid' => $arguments['conversationid']]),
            ),
            default => [[(int) $arguments['userid'], (int) $arguments['requesteduserid']]],
        };
        foreach ($pairs as [$senderid, $recipientid]) {
            if (!self::allows($senderid, $recipientid)) {
                throw new \core\exception\moodle_exception('studentmessagesoff', 'local_netib');
            }
        }
    }

    /**
     * Whether the answer of a function needs describe().
     *
     * @param string $function
     * @return bool
     */
    public static function describes(string $function): bool {
        return in_array($function, self::DESCRIBING) && !get_config('local_netib', 'studentmessages');
    }

    /**
     * Marks the people whom a person may not write to, so that the message window says so instead of failing afterwards.
     *
     * @param mixed $answer What Moodle's function returned.
     * @param int $userid
     * @return mixed
     */
    public static function describe(mixed $answer, int $userid): mixed {
        if (!is_array($answer) && !is_object($answer)) {
            return $answer;
        }
        $values = (array) $answer;
        if (array_key_exists('canmessage', $values) && !self::allows($userid, (int) $values['id'])) {
            $refused = ['canmessage' => false, 'canmessageevenifblocked' => false, 'cancreatecontact' => false];
            $values = array_merge($values, array_intersect_key($refused, $values));
        }
        if (!empty($values['cansendmessagetoconversation'])) {
            // For a conversation that exists the window asks this instead.
            foreach ($values['members'] as $member) {
                if (!self::allows($userid, (int) ((array) $member)['id'])) {
                    $values['cansendmessagetoconversation'] = false;
                }
            }
        }
        $values = array_map(static fn($value) => self::describe($value, $userid), $values);
        return is_array($answer) ? $values : (object) $values;
    }

    /**
     * Whether someone works for the institution anywhere on this site.
     *
     * @param int $userid
     * @return bool
     */
    private static function is_staff(int $userid): bool {
        global $DB;
        static $known = [];

        if (!isset($known[$userid]) || PHPUNIT_TEST) {
            // Teachers, assistants, department heads and administrators see hidden activities. Students and parents do not.
            $known[$userid] = is_siteadmin($userid) || $DB->record_exists_sql(
                "SELECT 1
                   FROM {role_assignments} ra
                   JOIN {role_capabilities} rc ON rc.roleid = ra.roleid
                  WHERE ra.userid = ? AND rc.contextid = ? AND rc.permission = ?
                        AND rc.capability IN (?, ?)",
                [$userid, SYSCONTEXTID, CAP_ALLOW, 'moodle/course:viewhiddenactivities', 'local/netib:approveteaching'],
            );
        }
        return $known[$userid];
    }

    /**
     * Whether someone holds a role over another person's account, as a parent does.
     *
     * @param int $childid
     * @param int $parentid
     * @return bool
     */
    private static function is_child_of(int $childid, int $parentid): bool {
        global $DB;
        $context = \core\context\user::instance($childid, IGNORE_MISSING);
        return $context && $DB->record_exists('role_assignments', ['userid' => $parentid, 'contextid' => $context->id]);
    }
}
