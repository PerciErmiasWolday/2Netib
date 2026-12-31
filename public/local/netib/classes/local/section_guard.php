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
 * Keeps staff who work with some class sections out of the work of the others, on Moodle's own pages too.
 *
 * Teaching assistants work with their own class sections. This applies the same rule to every request that asks for the work of one
 * person: whose work is it, and may this reader work with that person?
 * It only ever refuses. Everything it lets through still meets Moodle's own checks.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class section_guard {
    /** Report pages about one person: the names of their course and user parameters. */
    private const PERSON_PAGES = [
        '/course/user.php' => ['id', 'user'],
        '/grade/report/user/index.php' => ['id', 'userid'],
        '/report/completion/user.php' => ['course', 'id'],
        '/report/log/user.php' => ['course', 'id'],
        '/report/outline/user.php' => ['course', 'id'],
        '/report/stats/user.php' => ['course', 'id'],
    ];

    /** Addresses that serve stored files. The last two identify the reader by a key instead of a session. */
    private const FILE_PAGES = ['/pluginfile.php', '/tokenpluginfile.php', '/webservice/pluginfile.php'];

    /** Web service functions that return the work of a whole course. */
    private const WHOLE_COURSE_FUNCTIONS = [
        'mod_assign_get_grades',
        'mod_assign_get_submissions',
        'mod_assign_get_user_flags',
        'mod_assign_get_user_mappings',
    ];

    /**
     * Whether a reader may see and change the work of a person in a course.
     *
     * @param \core\context $context Course or activity.
     * @param int $userid Whose work it is.
     * @param int $readerid
     * @return bool
     */
    public static function allows(\core\context $context, int $userid, int $readerid): bool {
        if ($userid === $readerid || !self::is_limited($context, $readerid)) {
            return true;
        }
        $courseid = $context->get_course_context()->instanceid;
        return (bool) array_intersect(
            groups_get_user_groups($courseid, $readerid)[0],
            groups_get_user_groups($courseid, $userid)[0],
        );
    }

    /**
     * Whether a reader is a member of staff who works with their own class sections only.
     *
     * Students and parents are not: Moodle's own rules already keep them to themselves and their child.
     *
     * @param \core\context $context Course or activity.
     * @param int $readerid
     * @return bool
     */
    public static function is_limited(\core\context $context, int $readerid): bool {
        $coursecontext = $context->get_course_context(false);
        return $coursecontext
            && has_any_capability(['mod/assign:grade', 'mod/assign:viewgrades', 'moodle/grade:viewall'], $context, $readerid)
            && !has_capability('moodle/site:accessallgroups', $context, $readerid)
            && groups_get_all_groups($coursecontext->instanceid);
    }

    /**
     * Whether a request for a page or a file may go on.
     *
     * @param string $script Address of the page, from the web root.
     * @param int $readerid The person logged in.
     * @return bool
     */
    public static function allows_page(string $script, int $readerid): bool {
        if (in_array($script, self::FILE_PAGES)) {
            $path = get_file_argument();
            if (!$path) {
                return true;
            }
            $readerid = self::get_file_reader($script, $path) ?? $readerid;
            return self::allows_file($path, $readerid);
        }
        if (!$readerid) {
            return true;
        }
        if (isset(self::PERSON_PAGES[$script])) {
            [$course, $person] = self::PERSON_PAGES[$script];
            $context = \core\context\course::instance(optional_param($course, 0, PARAM_INT), IGNORE_MISSING);
            $userid = optional_param($person, 0, PARAM_INT);
            return !$context || !$userid || self::allows($context, $userid, $readerid);
        }
        [$context, $userids] = match ($script) {
            '/mod/assign/view.php' => self::get_assignment_request(),
            '/mod/assign/feedback/editpdf/ajax.php' => [
                self::get_assignment_context(optional_param('assignmentid', 0, PARAM_INT)),
                [optional_param('userid', 0, PARAM_INT)],
            ],
            '/comment/comment_ajax.php' => self::get_comment_request(
                optional_param('contextid', 0, PARAM_INT),
                optional_param('component', '', PARAM_COMPONENT),
                optional_param('itemid', 0, PARAM_INT),
            ),
            default => [null, []],
        };
        return self::allows_all($context, $userids, $readerid);
    }

    /**
     * Whether a stored file may be sent. Only files that belong to one person's work are looked at.
     *
     * @param string $path Context, component, file area, item and name, as in the address of the file.
     * @param int $readerid
     * @return bool
     */
    public static function allows_file(string $path, int $readerid): bool {
        global $DB;

        // Split exactly as file_pluginfile() does.
        $parts = explode('/', ltrim($path, '/'));
        if (count($parts) < 4) {
            return true;
        }
        $component = clean_param($parts[1], PARAM_COMPONENT);
        $context = self::get_context((int) $parts[0]);
        $iswork = preg_match('/^assign(submission|feedback)_/', $component, $kind);
        if (!$context || $context->contextlevel != CONTEXT_MODULE || !$iswork) {
            return true;
        }
        $itemid = (int) $parts[3];
        if ($kind[1] === 'submission') {
            return self::allows_all($context, self::get_authors($itemid), $readerid);
        }
        // Files of one marker among several are kept under the number of the mark, not of the grade.
        if (str_ends_with(clean_param($parts[2], PARAM_AREA), '_marker')) {
            $itemid = (int) $DB->get_field('assign_mark', 'gradeid', ['id' => $itemid]);
        }
        return self::allows_all($context, self::get_graded($itemid), $readerid);
    }

    /**
     * Whether a web service function, which Moodle's scripts use as well, may run.
     *
     * @param string $function
     * @param array $arguments By name.
     * @param int $readerid
     * @return bool
     */
    public static function allows_function(string $function, array $arguments, int $readerid): bool {
        if (in_array($function, self::WHOLE_COURSE_FUNCTIONS)) {
            foreach ($arguments['assignmentids'] ?? [] as $assignmentid) {
                $context = self::get_assignment_context((int) $assignmentid);
                if ($context && self::is_limited($context, $readerid)) {
                    return false;
                }
            }
            return true;
        }
        if ($function === 'core_get_fragment') {
            $given = array_column($arguments['args'] ?? [], 'value', 'name');
            $context = self::get_context((int) ($arguments['contextid'] ?? 0));
            return ($arguments['component'] ?? '') !== 'mod_assign'
                || self::allows_all($context, [(int) ($given['userid'] ?? 0)], $readerid);
        }
        if (str_starts_with($function, 'core_comment_')) {
            $context = ($arguments['contextlevel'] ?? '') === 'module'
                ? \core\context\module::instance((int) $arguments['instanceid'], IGNORE_MISSING) : null;
            [$context, $userids] = self::get_comment_request(
                $context ? $context->id : 0,
                (string) ($arguments['component'] ?? ''),
                (int) ($arguments['itemid'] ?? 0),
            );
            return self::allows_all($context, $userids, $readerid);
        }
        if (!preg_match('/^(mod_assign|core_grades|gradereport_\w+?)_/', $function)) {
            return true;
        }
        $context = match (true) {
            isset($arguments['assignmentid']) => self::get_assignment_context((int) $arguments['assignmentid']),
            isset($arguments['assignid']) => self::get_assignment_context((int) $arguments['assignid']),
            isset($arguments['contextid']) => self::get_context((int) $arguments['contextid']),
            isset($arguments['courseid']) => \core\context\course::instance((int) $arguments['courseid'], IGNORE_MISSING) ?: null,
            default => null,
        };
        $userids = [$arguments['userid'] ?? 0, $arguments['gradeduserid'] ?? 0, ...($arguments['userids'] ?? [])];
        foreach (['grades', 'userflags'] as $list) {
            $userids = [...$userids, ...array_column($arguments[$list] ?? [], 'userid')];
        }
        return self::allows_all($context, $userids, $readerid);
    }

    /**
     * Whether a reader may work with every one of these people.
     *
     * @param \core\context|null $context
     * @param array $userids Zeros are ignored. A nested list is the members of one group that handed in together: knowing one of
     *      them is enough.
     * @param int $readerid
     * @return bool
     */
    private static function allows_all(?\core\context $context, array $userids, int $readerid): bool {
        $userids = array_filter($userids);
        if (!$context || !$userids || !$context->get_course_context(false)) {
            return true;
        }
        foreach ($userids as $userid) {
            $known = array_filter((array) $userid, static fn($id) => self::allows($context, (int) $id, $readerid));
            if (!$known) {
                return false;
            }
        }
        return true;
    }

    /**
     * Whose work a request to Moodle's assignment page is about.
     *
     * @return array Context and user ids.
     */
    private static function get_assignment_request(): array {
        global $DB;

        $context = \core\context\module::instance(optional_param('id', 0, PARAM_INT), IGNORE_MISSING) ?: null;
        if (!$context) {
            return [null, []];
        }
        $userids = [
            optional_param('userid', 0, PARAM_INT),
            ...explode(',', optional_param('selectedusers', '', PARAM_SEQUENCE)),
            ...self::get_authors(optional_param('sid', 0, PARAM_INT)),
            ...self::get_graded(optional_param('gid', 0, PARAM_INT)),
        ];
        if ($blindid = optional_param('blindid', 0, PARAM_INT)) {
            $userids[] = (int) $DB->get_field('assign_user_mapping', 'userid', ['id' => $blindid]);
        }
        return [$context, $userids];
    }

    /**
     * Whose work a request for comments is about.
     *
     * @param int $contextid
     * @param string $component
     * @param int $itemid
     * @return array Context and user ids.
     */
    private static function get_comment_request(int $contextid, string $component, int $itemid): array {
        if ($component !== 'assignsubmission_comments') {
            return [null, []];
        }
        return [self::get_context($contextid), self::get_authors($itemid)];
    }

    /**
     * Who handed in a submission.
     *
     * @param int $submissionid
     * @return array One user id, or a list holding the members of the group that handed in together.
     */
    private static function get_authors(int $submissionid): array {
        global $DB;

        $submission = $submissionid ? $DB->get_record('assign_submission', ['id' => $submissionid], 'userid, groupid') : null;
        if (!$submission) {
            return [];
        }
        return $submission->userid ? [(int) $submission->userid]
            : array_filter([$DB->get_fieldset('groups_members', 'userid', ['groupid' => $submission->groupid])]);
    }

    /**
     * Who received a grade.
     *
     * @param int $gradeid
     * @return int[]
     */
    private static function get_graded(int $gradeid): array {
        global $DB;
        return $gradeid ? [(int) $DB->get_field('assign_grades', 'userid', ['id' => $gradeid])] : [];
    }

    /**
     * A context by its number, which comes from the request and may be anything.
     *
     * @param int $contextid
     * @return \core\context|null
     */
    private static function get_context(int $contextid): ?\core\context {
        return $contextid > 0 ? (\core\context::instance_by_id($contextid, IGNORE_MISSING) ?: null) : null;
    }

    /**
     * Context of an assignment.
     *
     * @param int $assignmentid Number of the assignment, not of the course module.
     * @return \core\context|null
     */
    private static function get_assignment_context(int $assignmentid): ?\core\context {
        $cm = $assignmentid ? get_coursemodule_from_instance('assign', $assignmentid) : false;
        return $cm ? \core\context\module::instance($cm->id) : null;
    }

    /**
     * Who asks for a file with a key in its address. Moodle logs these readers in after this check.
     *
     * @param string $script
     * @param string $path Loses the key, if it was in there.
     * @return int|null User id, 0 for an unknown key, null when the session decides.
     */
    private static function get_file_reader(string $script, string &$path): ?int {
        global $DB;

        if ($script === '/pluginfile.php') {
            return null;
        }
        $token = optional_param('token', '', PARAM_ALPHANUM);
        if ($script === '/webservice/pluginfile.php') {
            return (int) $DB->get_field('external_tokens', 'userid', ['token' => $token]);
        }
        if (!$token) {
            [$token, $rest] = explode('/', ltrim($path, '/'), 2) + ['', ''];
            $path = "/$rest";
        }
        return (int) $DB->get_field('user_private_key', 'userid', ['script' => 'core_files', 'value' => $token]);
    }
}
