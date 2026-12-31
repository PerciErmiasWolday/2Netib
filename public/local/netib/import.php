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
 * Adds people from a CSV file. Moodle's own import, except that no password is ever sent back to the screen.
 *
 * This is admin/tool/uploaduser/index.php with a different preview and results table. That page leads here.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->libdir . '/csvlib.class.php');
require_once($CFG->dirroot . '/admin/tool/uploaduser/locallib.php');
require_once($CFG->dirroot . '/admin/tool/uploaduser/user_form.php');

use local_netib\local\import_preview;
use local_netib\local\import_tracker;
use local_netib\local\separation;

$iid = optional_param('iid', 0, PARAM_INT);
$previewrows = optional_param('previewrows', 10, PARAM_INT);

core_php_time_limit::raise(HOURSECS);
raise_memory_limit(MEMORY_HUGE);

$url = new \core\url('/local/netib/import.php');
admin_externalpage_setup('tooluploaduser', '', null, $url);

if (!$iid) {
    $form = new admin_uploaduser_form1($url);
    $data = $form->get_data();
    if (!$data) {
        echo $OUTPUT->header();
        echo $OUTPUT->heading_with_help(get_string('uploadusers', 'tool_uploaduser'), 'uploadusers', 'tool_uploaduser');
        $form->display();
        echo $OUTPUT->footer();
        exit;
    }
    $iid = csv_import_reader::get_new_iid('uploaduser');
    $reader = new csv_import_reader($iid, 'uploaduser');
    $reader->load_csv_content($form->get_file_content('userfile'), $data->encoding, $data->delimiter_name);
    // The upload would otherwise stay in the administrator's unsaved files for days, with everyone's first password in it.
    get_file_storage()->delete_area_files(\core\context\user::instance($USER->id)->id, 'user', 'draft', $data->userfile);
    if ($error = $reader->get_error()) {
        throw new moodle_exception('csvloaderror', '', $url, $error);
    }
} else {
    $reader = new csv_import_reader($iid, 'uploaduser');
}

$process = new \tool_uploaduser\process($reader, import_tracker::class);
$columns = $process->get_file_columns();
$form = new admin_uploaduser_form2(
    $url,
    ['columns' => $columns, 'data' => ['iid' => $iid, 'previewrows' => $previewrows]],
);

if ($form->is_cancelled()) {
    $reader->cleanup(true);
    redirect($url);
}

if ($data = $form->get_data()) {
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('uploadusersresult', 'tool_uploaduser'));
    $process->set_form_data($data);
    $process->process();
    $reader->close();
    $reader->cleanup(true);
    if ($kept = separation::take_kept()) {
        echo $OUTPUT->notification(get_string('signinkept', 'local_netib', s(implode(', ', $kept))), 'warning');
    }
    echo $OUTPUT->box(html_writer::tag('p', implode('<br />', $process->get_stats())), 'generalbox', 'uploadresults');
    echo $OUTPUT->continue_button($process->get_bulk() ? new \core\url('/admin/user/user_bulk.php') : $url);
    echo $OUTPUT->footer();
    exit;
}

$preview = new import_preview($reader, $columns, $previewrows);
echo $OUTPUT->header();
if (!$preview->get_no_error()) {
    echo $OUTPUT->notification(get_string('csvcontainserrors', 'tool_uploaduser'), 'warning');
}
echo $OUTPUT->heading(get_string('uploaduserspreview', 'tool_uploaduser'));
echo html_writer::div(html_writer::table($preview), 'flexible-wrap');
$form->display();
echo $OUTPUT->footer();
