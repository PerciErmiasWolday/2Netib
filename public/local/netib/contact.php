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
 * A student writes to a teacher, or a teacher to students. Shows who will get the message before it is sent.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\contact;
use local_netib\local\links;
use local_netib\output\course_page;

$course = get_course(required_param('id', PARAM_INT));
$about = optional_param('about', 0, PARAM_INT);
require_login($course, false);
if (empty($CFG->messaging)) {
    throw new \moodle_exception('disabled', 'message');
}
require_capability('moodle/site:sendmessage', \core\context\system::instance());

// Something the reader cannot open is not named to them either.
$cm = $about ? get_fast_modinfo($course)->get_cms()[$about] ?? null : null;
$cm = $cm && $cm->uservisible ? $cm : null;
$isstaff = contact::is_staff($course);
$url = links::contact($course->id, $cm ? (int) $cm->id : 0);
course_page::open($course, 'people', $url, get_string($isstaff ? 'writetostudents' : 'writetoteacher', 'local_netib'));

$page = new \local_netib\output\contact($course, $cm, $isstaff, \core\di::get(\core\clock::class)->time());
$action = optional_param('action', '', PARAM_ALPHA);
if ($action === 'send' && data_submitted() && confirm_sesskey() && $page->is_ready()) {
    // A second click on the button finds the message sent already.
    $token = required_param('token', PARAM_ALPHANUM);
    if (!empty($SESSION->local_netib_messages[$token])) {
        unset($SESSION->local_netib_messages[$token]);
        $result = contact::send($page->get_recipient_ids(), $page->get_message());
        if ($result->sent) {
            \core\notification::success($result->sent === 1
                ? get_string('messagesentone', 'local_netib') : get_string('messagesent', 'local_netib', $result->sent));
        }
        if ($result->refused) {
            \core\notification::warning(get_string('messagerefused', 'local_netib', implode(', ', $result->refused)));
        }
    }
    redirect($page->get_return_url());
}
if ($action === 'preview' && data_submitted() && confirm_sesskey() && $page->is_ready()) {
    $token = random_string(20);
    $SESSION->local_netib_messages = array_slice($SESSION->local_netib_messages ?? [], -9) + [$token => 1];
    course_page::show('local_netib/contact_preview', $page->export_preview($token));
    die;
}
course_page::show('local_netib/contact', $page->export_for_template($PAGE->get_renderer('core')));
