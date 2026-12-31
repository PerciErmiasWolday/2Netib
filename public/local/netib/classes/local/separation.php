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
 * Keeps running the school apart from grading.
 *
 * A school administrator does not grade, and cannot become someone who does without another person's approval. Moodle decides who
 * may give which role; the roles are set up in \local_netib\setup so that school administrators cannot give a teaching role to
 * anyone. This class closes the ways around that: roles that arrive by themselves (class sections, enrolment keys, restored
 * courses), an obliging teacher, and signing in as a teacher after changing that teacher's password or address.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class separation {
    /** Whoever holds one of these can change grades, or decides who can. */
    private const GRADING = [
        'local/netib:approveteaching',
        'mod/assign:grade',
        'mod/quiz:grade',
        'moodle/grade:edit',
        'moodle/grade:manage',
    ];

    /** How a person signs in. */
    private const SIGN_IN_FIELDS = ['auth', 'email', 'username'];

    /** @var string[] Names of the accounts whose sign-in details were kept during this request. */
    private static array $kept = [];

    /**
     * Whether someone runs the school.
     *
     * @param int $userid
     * @return bool
     */
    public static function is_school_administrator(int $userid): bool {
        global $DB;
        return $DB->record_exists_sql(
            "SELECT 1 FROM {role_assignments} ra JOIN {role} r ON r.id = ra.roleid WHERE ra.userid = ? AND r.shortname = ?",
            [$userid, 'schooladmin'],
        );
    }

    /**
     * Whether someone may approve that a school administrator teaches.
     *
     * @param int $userid
     * @param \core\context $context
     * @return bool
     */
    public static function may_approve(int $userid, \core\context $context): bool {
        return is_siteadmin($userid)
            || (has_capability('local/netib:approveteaching', $context, $userid) && !self::is_school_administrator($userid));
    }

    /**
     * Takes back a teaching role that involves a school administrator and was not approved.
     *
     * @param \core\event\role_assigned $event
     */
    public static function review(\core\event\role_assigned $event): void {
        $userid = (int) $event->relateduserid;
        $actorid = (int) $event->userid;
        if (!in_array($event->objectid, self::get_grading_roles())) {
            return;
        }
        if (!self::is_school_administrator($userid) && !self::is_school_administrator($actorid)) {
            return;
        }
        $context = $event->get_context();
        // Roles with a component come from a rule, such as a class section, that nobody looked at for this person.
        if (!$event->other['component'] && $actorid !== $userid && self::may_approve($actorid, $context)) {
            return;
        }
        role_unassign($event->objectid, $userid, $context->id, $event->other['component'], $event->other['itemid']);
        if (!CLI_SCRIPT || PHPUNIT_TEST) {
            \core\notification::error(get_string('teachingneedsapproval', 'local_netib'));
        }
    }

    /**
     * Whether the sign-in details of an account are out of reach for someone.
     *
     * @param int $userid Whose account.
     * @param int $actorid Who wants to change it. Zero for the system itself, for example a person using "forgotten password".
     * @return bool
     */
    public static function is_protected(int $userid, int $actorid): bool {
        global $DB;

        if (!$actorid || $actorid === $userid || is_siteadmin($actorid)) {
            return false;
        }
        [$insql, $params] = $DB->get_in_or_equal(self::get_grading_roles(), SQL_PARAMS_QM, 'param', true, 0);
        return $DB->record_exists_select('role_assignments', "roleid $insql AND userid = ?", [...$params, $userid]);
    }

    /**
     * Keeps the sign-in details of someone who grades, whichever page, file or web service wants to change them.
     *
     * @param \stdClass $user The values about to be saved. Changed in place.
     * @param \stdClass $current The values in use.
     * @param int $actorid
     */
    public static function keep_sign_in(\stdClass $user, \stdClass $current, int $actorid): void {
        if (!self::is_protected((int) $current->id, $actorid)) {
            return;
        }
        $changed = isset($user->password) && $user->password !== $current->password;
        foreach (self::SIGN_IN_FIELDS as $field) {
            if (isset($user->$field) && $user->$field !== $current->$field) {
                $user->$field = $current->$field;
                $changed = true;
            }
        }
        // Removed, not restored: some callers pass a new password in plain text, others its hash.
        unset($user->password);
        if ($changed) {
            self::$kept[$current->id] = fullname($current);
        }
    }

    /**
     * Names of the accounts whose sign-in details were kept, once.
     *
     * @return string[]
     */
    public static function take_kept(): array {
        $kept = self::$kept;
        self::$kept = [];
        return $kept;
    }

    /**
     * Roles that can change grades, or decide who can.
     *
     * @return int[]
     */
    private static function get_grading_roles(): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal(self::GRADING);
        return $DB->get_fieldset_select(
            'role_capabilities',
            'DISTINCT roleid',
            "capability $insql AND permission = ? AND contextid = ?",
            [...$params, CAP_ALLOW, SYSCONTEXTID],
        );
    }
}
