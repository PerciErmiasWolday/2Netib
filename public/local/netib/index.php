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
 * The 2Netib dashboard: shows a student, teacher or school administrator what needs attention.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

require_login(null, false);
if (isguestuser()) {
    redirect(new \core\url('/'));
}

$PAGE->set_context(\core\context\user::instance($USER->id));
$PAGE->set_url('/local/netib/index.php');
$PAGE->set_pagelayout('netib');
$PAGE->set_title(get_string('dashboard', 'local_netib'));
$PAGE->set_primary_active_tab('netibdashboard');
$PAGE->set_secondary_navigation(false);

$dashboard = new \local_netib\output\dashboard(\core\di::get(\core\clock::class)->time());

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_netib/dashboard', $dashboard->export_for_template($OUTPUT));
echo $OUTPUT->footer();
