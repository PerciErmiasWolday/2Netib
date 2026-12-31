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
 * A teacher uses material from another course again.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\material;
use local_netib\output\course_page;

$course = get_course(required_param('id', PARAM_INT));
$unit = optional_param('unit', 0, PARAM_INT);
$sourceid = optional_param('from', 0, PARAM_INT);
require_login($course, false);
$url = new \core\url('/local/netib/reuse.php', ['id' => $course->id, 'unit' => $unit]);
course_page::open($course, 'lessons', $url, get_string('reusematerial', 'local_netib'));
$context = \core\context\course::instance($course->id);
require_all_capabilities(['moodle/course:manageactivities', 'moodle/restore:restoretargetimport'], $context);
$section = get_fast_modinfo($course)->get_section_info($unit, MUST_EXIST);

$sources = material::get_sources($course);
$items = $sourceid ? material::get_reusable($course, $sourceid) : [];
if (data_submitted() && confirm_sesskey()) {
    $chosen = array_intersect_key($items, array_flip(optional_param_array('items', [], PARAM_INT)));
    \core_php_time_limit::raise(300);
    foreach ($chosen as $cm) {
        $id = material::reuse($cm, $course, $unit);
    }
    if ($chosen) {
        redirect(
            new \core\url('/local/netib/content.php', ['id' => $course->id], "item-$id"),
            get_string('materialreused', 'local_netib', count($chosen)),
            null,
            \core\output\notification::NOTIFY_SUCCESS,
        );
    }
}
course_page::show('local_netib/reuse', [
    'id' => $course->id,
    'unit' => $unit,
    'unitname' => html_entity_decode(course_get_format($course)->get_section_name($section), ENT_QUOTES, 'UTF-8'),
    'from' => $sourceid,
    'sesskey' => sesskey(),
    'sources' => array_values(array_map(static fn($one) => [
        'id' => $one->id,
        'name' => format_string($one->fullname, true, ['context' => \core\context\course::instance($one->id), 'escape' => false]),
        'isselected' => $one->id == $sourceid,
    ], $sources)),
    'hassources' => (bool) $sources,
    'items' => array_values(array_map(static fn($cm) => [
        'id' => $cm->id,
        'name' => $cm->get_formatted_name(['escape' => false]),
        'type' => \local_netib\output\item_presenter::type($cm),
    ], $items)),
    'hasitems' => (bool) $items,
    'isempty' => $sourceid && !$items,
    'backurl' => (new \core\url('/local/netib/content.php', ['id' => $course->id]))->out(false),
    'importurl' => (new \core\url('/backup/import.php', ['id' => $course->id]))->out(false),
]);
