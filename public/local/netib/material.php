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
 * A teacher adds or changes a text lesson, a file or a link.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\material;
use local_netib\local\uploads;
use local_netib\output\course_page;

$cmid = optional_param('edit', 0, PARAM_INT);
$cm = null;
if ($cmid) {
    [$course, $cm] = get_course_and_cm_from_cmid($cmid);
} else {
    $course = get_course(required_param('id', PARAM_INT));
}
require_login($course, false, $cm);
if ($cm) {
    require_capability('moodle/course:manageactivities', $cm->context);
    $current = in_array($cm->modname, material::TYPES, true) ? material::read($cm) : null;
    if (!$current?->iseditable) {
        redirect(new \core\url('/course/modedit.php', ['update' => $cm->id, 'return' => 0]));
    }
    $data = clone $current;
} else {
    $type = required_param('type', PARAM_ALPHA);
    if (!isset(material::TYPES[$type])) {
        throw new \moodle_exception('invalidparameter', 'debug');
    }
    material::require_can_add($course, $type);
    $data = material::get_defaults($course, $type, optional_param('unit', -1, PARAM_INT));
    if ($data->unit < 0) {
        $data->unit = (new \local_netib\local\outline($course))->get_current()?->number ?? 0;
    }
}
$url = new \core\url('/local/netib/material.php', $cm ? ['edit' => $cm->id] : ['id' => $course->id, 'type' => $data->type]);
$title = get_string($cm ? "edit_$data->type" : "add_$data->type", 'local_netib');
course_page::open($course, 'lessons', $url, $title);
$context = \core\context\course::instance($course->id);

$draftid = optional_param('draftid', 0, PARAM_INT);
$errors = [];
if (data_submitted() && confirm_sesskey()) {
    $data->name = optional_param('name', '', PARAM_TEXT);
    $data->description = optional_param('description', '', PARAM_RAW);
    $data->text = optional_param('text', '', PARAM_RAW);
    $data->address = optional_param('address', '', PARAM_RAW_TRIMMED);
    $data->unit = optional_param('unit', $data->unit, PARAM_INT);
    $data->tracking = optional_param('tracking', $data->tracking, PARAM_ALPHA);
    $data->published = optional_param('action', '', PARAM_ALPHA) === 'publish';
    if (!isset(material::TRACKING[$data->tracking])) {
        $data->tracking = 'none';
    }
    if (!get_fast_modinfo($course)->get_section_info($data->unit)) {
        throw new \moodle_exception('sectionnotexist');
    }
    if ($data->type === 'file') {
        $files = uploads::draft_files($draftid);
        foreach (optional_param_array('removefiles', [], PARAM_FILE) as $name) {
            if (isset($files[$name])) {
                $files[$name]->delete();
            }
        }
        foreach (uploads::from_form('files') as $file) {
            try {
                $saved = uploads::receive($file, $draftid, $file['name'], $context, (int) get_max_upload_file_size(
                    $CFG->maxbytes,
                    $course->maxbytes,
                ));
                // The name of the file is a title until the teacher writes a better one.
                $data->name = trim($data->name) === '' ? pathinfo($saved, PATHINFO_FILENAME) : $data->name;
            } catch (\moodle_exception $exception) {
                $errors['files'] = $exception->getMessage();
            }
        }
    }
    $errors += material::validate($data, count(uploads::draft_files($draftid)));
    if (!$errors) {
        // As for homework: a second click finds what the first one made.
        $lock = \core\lock\lock_config::get_lock_factory('local_netib')->get_lock("material_{$USER->id}", 20);
        try {
            $last = $DB->get_field('user_preferences', 'value', ['userid' => $USER->id, 'name' => 'local_netib_lastmaterial']);
            [$lasttoken, $lastid] = explode(',', "$last,");
            if ($cm) {
                material::update($cm, $data, $draftid);
                $id = $cm->id;
            } else if ($draftid && $lasttoken === (string) $draftid) {
                $id = (int) $lastid;
            } else {
                $id = material::create($course, $data, $draftid);
                set_user_preference('local_netib_lastmaterial', "$draftid,$id");
            }
        } finally {
            if ($lock) {
                $lock->release();
            }
        }
        redirect(
            new \core\url('/local/netib/content.php', ['id' => $course->id], "item-$id"),
            get_string($data->published ? 'materialpublished' : 'materialsaved', 'local_netib', trim($data->name)),
            null,
            \core\output\notification::NOTIFY_SUCCESS,
        );
    }
} else {
    if ($data->type === 'file') {
        file_prepare_draft_area($draftid, $cm?->context->id, 'mod_resource', 'content', $cm ? 0 : null, ['subdirs' => true]);
    } else {
        $draftid = file_get_unused_draft_itemid();
    }
}

$format = course_get_format($course);
$units = [];
foreach (get_fast_modinfo($course)->get_listed_section_info_all() as $section) {
    $units[] = [
        'number' => $section->sectionnum,
        'name' => html_entity_decode($format->get_section_name($section), ENT_QUOTES, 'UTF-8'),
        'ischosen' => $section->sectionnum == $data->unit,
    ];
}
$files = $data->type === 'file' ? array_map(static fn($file) => [
    'name' => $file->get_filename(), 'size' => display_size($file->get_filesize(), 0),
], array_values(uploads::draft_files($draftid))) : [];
course_page::show('local_netib/material', [
    'title' => $title,
    'action' => $url->out(false),
    'sesskey' => sesskey(),
    'draftid' => $draftid,
    'istext' => $data->type === 'text',
    'isfile' => $data->type === 'file',
    'islink' => $data->type === 'link',
    'name' => $data->name,
    'description' => $data->description,
    'text' => $data->text,
    'isplain' => $data->isplain,
    'address' => $data->address,
    'units' => $units,
    'cantrack' => (bool) $course->enablecompletion,
    'tracking' => array_map(static fn($value) => [
        'value' => $value,
        'label' => get_string("tracking_$value", 'local_netib'),
        'ischosen' => $value === $data->tracking,
    ], array_keys(material::TRACKING)),
    'files' => $files,
    'hasfiles' => (bool) $files,
    'ispublished' => $cm && $current->published,
    'errors' => array_map(
        static fn($field, $message) => ['field' => $field, 'message' => $message],
        array_keys($errors),
        $errors
    ),
    'haserrors' => (bool) $errors,
    'error' => $errors,
    'backurl' => (new \core\url('/local/netib/content.php', ['id' => $course->id]))->out(false),
    'fullurl' => (new \core\url('/course/modedit.php', $cm ? ['update' => $cm->id, 'return' => 0] : [
        'add' => material::TYPES[$data->type], 'course' => $course->id, 'section' => $data->unit, 'return' => 0,
    ]))->out(false),
]);
