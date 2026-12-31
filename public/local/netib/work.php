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
 * One assignment for its student: instructions, handing in, feedback.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');

$cmid = required_param('id', PARAM_INT);
$ispreview = optional_param('preview', 0, PARAM_BOOL);
$isajax = optional_param('ajax', 0, PARAM_BOOL);
$action = optional_param('action', '', PARAM_ALPHA);

[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'assign');
require_login($course, false, $cm);
$context = $cm->context;
$url = new \core\url('/local/netib/work.php', ['id' => $cm->id]);
$classicurl = new \core\url('/mod/assign/view.php', ['id' => $cm->id, 'classic' => 1]);

$isstaff = has_any_capability(['mod/assign:grade', 'mod/assign:viewgrades'], $context);
if ($isstaff && !$ispreview) {
    redirect(new \core\url('/local/netib/grading.php', ['id' => $cm->id]));
}
$ispreview = $ispreview && $isstaff;
if (!$ispreview && !has_capability('mod/assign:submit', $context, null, false)) {
    redirect($classicurl);
}

$assign = new assign($context, $cm, $course);
$handin = new \local_netib\local\handin($assign);
if (!$ispreview && !$handin->is_supported()) {
    redirect($classicurl);
}

$PAGE->set_url($url);
$PAGE->set_pagelayout('netib');
$PAGE->set_title(format_string($cm->name, true, ['context' => $context]));
$PAGE->set_primary_active_tab('netibcourses');

$errors = [];
if (!$ispreview && $action && data_submitted() && confirm_sesskey()) {
    $draftid = optional_param('draftid', 0, PARAM_INT);
    $order = array_values(array_diff(
        optional_param_array('order', [], PARAM_FILE),
        optional_param_array('remove', [], PARAM_FILE),
    ));
    // Files chosen in a browser without scripts arrive together with the form.
    foreach (\local_netib\local\uploads::from_form('files') as $file) {
        try {
            $order[] = $handin->receive($file, $draftid, 'k' . strtolower(random_string(8)) . '-' . $file['name']);
        } catch (\moodle_exception $exception) {
            $errors[] = $exception->getMessage();
        }
    }
    if (!$errors) {
        $errors = $handin->save(
            draftid: $draftid,
            order: $order,
            text: optional_param('answer', '', PARAM_RAW),
            submit: $action === 'submit',
            attempt: required_param('attempt', PARAM_INT),
        );
    }
    $next = new \core\url($url, $action === 'submit' ? ['done' => 1] : []);
    if ($isajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => !$errors,
            'error' => implode(' ', $errors),
            'names' => array_keys($handin->get_draft_files($draftid)),
            'time' => userdate(time(), get_string('strftimetime24', 'langconfig')),
            'url' => $next->out(false),
        ]);
        die;
    }
    if (!$errors) {
        redirect($next);
    }
}

if (!$ispreview) {
    $assign->set_module_viewed();
}
$PAGE->set_secondary_navigation(false);
$PAGE->set_show_navigation_footer(false);
\theme_netib\output\light_layout::add_scripts('/local/netib/js/viewer.js', '/local/netib/js/keep.js', '/local/netib/js/work.js');
$work = new \local_netib\output\work(
    assign: $assign,
    handin: $handin,
    now: \core\di::get(\core\clock::class)->time(),
    ispreview: $ispreview,
    isdone: optional_param('done', 0, PARAM_BOOL),
    errors: $errors,
);
// Built before the header, which needs to know what the text on the page depends on.
$renderer = $PAGE->get_renderer('core');
$data = $work->export_for_template($renderer);
\theme_netib\output\light_layout::check_filters($data['instructions']);
$html = $renderer->render_from_template('local_netib/work', $data);

echo $OUTPUT->header();
echo $html;
echo $OUTPUT->footer();
