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
 * Short form for setting ordinary homework, and for changing, copying and publishing it.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\homework;
use local_netib\local\uploads;

$courseid = optional_param('course', 0, PARAM_INT);
$cmid = optional_param('edit', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);

$cm = null;
if ($cmid) {
    [$course, $cm] = get_course_and_cm_from_cmid($cmid, 'assign');
} else {
    require_login(null, false);
    if (!$courseid) {
        $courses = array_filter(enrol_get_my_courses(), homework::can_create(...));
        if (!$courses) {
            throw new \moodle_exception('nopermissions', 'error', '', get_string('createhomework', 'local_netib'));
        }
        $courseid = reset($courses)->id;
    }
    $course = get_course($courseid);
}
require_login($course, false, $cm);
homework::require_can_create($course);
$now = \core\di::get(\core\clock::class)->time();

$url = new \core\url('/local/netib/homework.php', $cm ? ['edit' => $cm->id] : ['course' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_pagelayout('netib');
$PAGE->set_title(get_string($cm ? 'edithomework' : 'newhomework', 'local_netib'));
$PAGE->set_primary_active_tab('netibcourses');
$PAGE->set_secondary_navigation(false);
\local_netib\output\course_menu::choose('assignments');
$PAGE->set_show_navigation_footer(false);
$issent = $action && data_submitted() && confirm_sesskey();

if ($cm && $issent && $action === 'duplicate') {
    $copy = homework::duplicate($cm);
    redirect(
        new \core\url('/local/netib/homework.php', ['edit' => $copy]),
        get_string('homeworkcopied', 'local_netib'),
        null,
        \core\output\notification::NOTIFY_SUCCESS,
    );
}
if ($cm && $issent && in_array($action, ['show', 'hide'])) {
    homework::publish($cm, $action === 'show');
    redirect(
        new \core\url('/local/netib/grading.php', ['id' => $cm->id]),
        get_string($action === 'show' ? 'homeworkpublished' : 'homeworkhidden', 'local_netib'),
        null,
        \core\output\notification::NOTIFY_SUCCESS,
    );
}

$current = $cm ? homework::read($cm) : null;
if ($current && !$current->iseditable) {
    redirect(new \core\url('/course/modedit.php', ['update' => $cm->id, 'return' => 1]));
}
$data = $current ?? homework::get_defaults($course, $now);
$errors = [];
$draftid = optional_param('draftid', 0, PARAM_INT);

if ($issent) {
    $data = \local_netib\output\homework::from_request($data, homework::get_class_sections($course->id));
    $errors = homework::validate($data, $now, $current);
    $files = uploads::draft_files($draftid);
    foreach (optional_param_array('removefiles', [], PARAM_FILE) as $name) {
        if (isset($files[$name])) {
            $files[$name]->delete();
        }
    }
    foreach (uploads::from_form('attachments') as $file) {
        try {
            uploads::receive($file, $draftid, $file['name'], $PAGE->context, (int) get_max_upload_file_size(
                $CFG->maxbytes,
                $course->maxbytes,
            ));
        } catch (\moodle_exception $exception) {
            $errors['attachments'] = $exception->getMessage();
        }
    }
    if (!$errors) {
        $data->attachments = $draftid;
        // The form carries a one-time number: a second click finds the first click's result instead of setting homework twice.
        $lock = \core\lock\lock_config::get_lock_factory('local_netib')->get_lock("homework_{$USER->id}", 20);
        try {
            // From the database: the copy in the session may be older than the first click.
            $last = $DB->get_records_menu('user_preferences', ['userid' => $USER->id], '', 'name, value');
            $issecond = ($last['local_netib_lasthomework'] ?? '') === (string) $draftid;
            $createdid = $cm ? $cm->id : ($issecond ? (int) ($last['local_netib_lasthomework_cm'] ?? 0) : 0);
            if ($cm) {
                homework::update($cm, $data);
            } else if (!$createdid) {
                $createdid = homework::create($course, $data)->id;
                homework::remember($course, $data);
                set_user_preferences(['local_netib_lasthomework' => $draftid, 'local_netib_lasthomework_cm' => $createdid]);
            }
        } finally {
            if ($lock) {
                $lock->release();
            }
        }
        // In the address, because Moodle closes the session when it receives a file and would forget a message.
        redirect(new \core\url('/local/netib/grading.php', ['id' => $createdid, 'saved' => match (true) {
            (bool) $cm => 'changes',
            $data->published => 'published',
            default => 'unpublished',
        }]));
    }
} else {
    file_prepare_draft_area(
        $draftid,
        $cm?->context->id,
        'mod_assign',
        ASSIGN_INTROATTACHMENT_FILEAREA,
        $cm ? 0 : null,
        ['subdirs' => 0],
    );
}

$renderer = $PAGE->get_renderer('core');
$form = new \local_netib\output\homework($course, $data, $draftid, $errors, $cm, $current);
$html = $renderer->render_from_template('local_netib/homework', $form->export_for_template($renderer));

echo $OUTPUT->header();
echo $html;
echo $OUTPUT->footer();
