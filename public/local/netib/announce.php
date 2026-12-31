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
 * A teacher writes an announcement.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\announcements;
use local_netib\local\uploads;
use local_netib\output\course_page;

$course = get_course(required_param('id', PARAM_INT));
require_login($course, false);
$url = new \core\url('/local/netib/announce.php', ['id' => $course->id]);
$listurl = new \core\url('/local/netib/announcements.php', ['id' => $course->id]);
course_page::open($course, 'announcements', $url, get_string('newannouncement', 'local_netib'));
$place = announcements::get_place($course);
if (!$place) {
    throw new \moodle_exception('nopermissions', 'error', $listurl, get_string('newannouncement', 'local_netib'));
}

$draftid = optional_param('draftid', 0, PARAM_INT) ?: file_get_unused_draft_itemid();
$data = (object) [
    'subject' => optional_param('subject', '', PARAM_TEXT),
    'message' => optional_param('message', '', PARAM_RAW),
    'groupid' => optional_param('audience', (int) array_key_first($place->audiences), PARAM_INT),
    'starts' => optional_param('later', 0, PARAM_BOOL) ? \local_netib\output\homework::read_moment('starts') : 0,
    'draftid' => $draftid,
];
$canattach = has_capability('mod/forum:createattachment', $place->cm->context) && $place->forum->maxattachments;
$maxbytes = (int) get_max_upload_file_size($CFG->maxbytes, $course->maxbytes, $place->forum->maxbytes);
$errors = [];
if (data_submitted() && confirm_sesskey()) {
    $islater = optional_param('later', 0, PARAM_BOOL);
    if (trim($data->subject) === '') {
        $errors['subject'] = get_string('error_subject', 'local_netib');
    }
    if (trim($data->message) === '') {
        $errors['message'] = get_string('error_message', 'local_netib');
    }
    if ($islater && $data->starts <= time()) {
        $errors['starts'] = get_string('error_starts', 'local_netib');
    }
    if (!isset($place->audiences[$data->groupid])) {
        $errors['audience'] = get_string('error_audience', 'local_netib');
    }
    $files = uploads::draft_files($draftid);
    foreach (optional_param_array('removefiles', [], PARAM_FILE) as $name) {
        if (isset($files[$name])) {
            $files[$name]->delete();
            unset($files[$name]);
        }
    }
    $new = $canattach ? uploads::from_form('attachments') : [];
    if (count($files) + count($new) > $place->forum->maxattachments) {
        $errors['attachments'] = get_string('error_toomanyfiles', 'local_netib', $place->forum->maxattachments);
        $new = [];
    }
    foreach ($new as $file) {
        try {
            uploads::receive($file, $draftid, $file['name'], $place->cm->context, $maxbytes);
        } catch (\moodle_exception $exception) {
            $errors['attachments'] = $exception->getMessage();
        }
    }
    if (!$errors) {
        // The form carries a one-time number, so that a second click does not announce the same thing twice.
        $lock = \core\lock\lock_config::get_lock_factory('local_netib')->get_lock("announce_{$USER->id}", 20);
        try {
            $last = $DB->get_field('user_preferences', 'value', [
                'userid' => $USER->id, 'name' => 'local_netib_lastannouncement',
            ]);
            if ($last !== (string) $draftid) {
                announcements::create($course, $data);
                set_user_preference('local_netib_lastannouncement', $draftid);
            }
        } finally {
            if ($lock) {
                $lock->release();
            }
        }
        redirect(
            $listurl,
            get_string($data->starts ? 'announcementscheduled' : 'announcementpublished', 'local_netib'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
}

$audiences = [];
foreach ($place->audiences as $id => $name) {
    $audiences[] = ['id' => $id, 'name' => $name, 'ischosen' => $id === $data->groupid];
}
$files = array_map(static fn($file) => [
    'name' => $file->get_filename(), 'size' => display_size($file->get_filesize(), 0),
], array_values(uploads::draft_files($draftid)));
course_page::show('local_netib/announce', [
    'id' => $course->id,
    'sesskey' => sesskey(),
    'draftid' => $draftid,
    'subject' => $data->subject,
    'message' => $data->message,
    'audiences' => $audiences,
    'canattach' => $canattach,
    'files' => $files,
    'hasfiles' => (bool) $files,
    'canschedule' => !empty($CFG->forum_enabletimedposts),
    'islater' => optional_param('later', 0, PARAM_BOOL),
    'starts' => \local_netib\output\homework::moment($data->starts, '08:00'),
    'errors' => array_map(
        static fn($field, $message) => ['field' => $field, 'message' => $message],
        array_keys($errors),
        $errors
    ),
    'haserrors' => (bool) $errors,
    'error' => $errors,
    'listurl' => $listurl->out(false),
]);
