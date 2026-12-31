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

/**
 * Removes what the browser checks in docker/e2e leave behind. Development only.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

if (getenv('NETIB_ENV') !== 'development') {
    cli_error('This only runs when NETIB_ENV is "development".');
}
\core\session\manager::set_user(get_admin());

// Courses of a check that was interrupted. They are tools of the check, so they do not go to the recycle bin.
$CFG->forced_plugin_settings['tool_recyclebin']['categorybinenable'] = 0;
$courses = $DB->get_records_select('course', "idnumber LIKE 'homework-check-%' OR shortname = 'HWCHECK'");
foreach ($courses as $course) {
    delete_course($course, false);
}

// Homework and materials made by the checks.
$cmids = [];
foreach (['assign', 'page', 'resource', 'url'] as $module) {
    array_push($cmids, ...$DB->get_fieldset_sql(
        "SELECT cm.id
           FROM {course_modules} cm
           JOIN {modules} m ON m.id = cm.module AND m.name = :module
           JOIN {{$module}} a ON a.id = cm.instance
          WHERE a.name LIKE 'Homework check %'",
        ['module' => $module],
    ));
}
foreach ($cmids as $cmid) {
    course_delete_module($cmid);
}

// Units, announcements and messages of the checks.
$units = $DB->get_records_select('course_sections', "name LIKE 'Homework check %'", null, 'section DESC');
foreach ($units as $unit) {
    course_delete_section($unit->course, $unit->section, true);
}
require_once($CFG->dirroot . '/mod/forum/lib.php');
$discussions = $DB->get_records_select('forum_discussions', "name LIKE 'Homework check %'");
foreach ($discussions as $discussion) {
    [$course, $cm] = get_course_and_cm_from_instance($discussion->forum, 'forum');
    forum_delete_discussion($discussion, true, $course, $cm, $DB->get_record('forum', ['id' => $discussion->forum]));
}
$DB->delete_records_select('messages', $DB->sql_like('fullmessage', ':text'), ['text' => '%Homework check%']);

// Notifications about them.
foreach (['Homework check', 'Solving linear equations'] as $name) {
    $about = $DB->sql_like('subject', ':name');
    $params = ['name' => '%' . $DB->sql_like_escape($name) . '%'];
    $DB->delete_records_select(
        'message_popup_notifications',
        "notificationid IN (SELECT id FROM {notifications} WHERE $about)",
        $params,
    );
    $DB->delete_records_select('notifications', $about, $params);
}

// Accounts imported by the checks.
$users = $DB->get_records_select('user', "deleted = 0 AND username LIKE 'csvcheck%'");
foreach ($users as $user) {
    delete_user($user);
}

// Quiz attempts made by the accounts that the checks use.
$attempts = $DB->get_records_sql(
    "SELECT qa.* FROM {quiz_attempts} qa JOIN {user} u ON u.id = qa.userid WHERE u.username IN ('student049', 'student100')",
);
foreach ($attempts as $attempt) {
    quiz_delete_attempt($attempt, $DB->get_record('quiz', ['id' => $attempt->quiz], '*', MUST_EXIST));
}
// What the account of permissions.js has read, so that its locked lesson is locked again.
$reader = $DB->get_field('user', 'id', ['username' => 'student100']);
if ($reader) {
    $DB->delete_records('course_modules_completion', ['userid' => $reader]);
    $DB->delete_records('course_modules_viewed', ['userid' => $reader]);
    \core_cache\cache::make('core', 'completion')->purge();
}
mtrace(sprintf(
    'Removed %d courses, %d activities, %d units, %d announcements, %d accounts, %d quiz attempts.',
    count($courses),
    count($cmids),
    count($units),
    count($discussions),
    count($users),
    count($attempts),
));
