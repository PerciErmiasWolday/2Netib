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
 * Everything in a course to read, watch or download, in one list.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\outline;
use local_netib\output\course_page;

$course = get_course(required_param('id', PARAM_INT));
$search = trim(optional_param('q', '', PARAM_TEXT));
require_login($course, false);
$url = new \core\url('/local/netib/resources.php', ['id' => $course->id]);
course_page::open($course, 'resources', $url, get_string('resources', 'local_netib'));

$outline = new outline($course);
$presenter = new \local_netib\output\item_presenter($course, \core\di::get(\core\clock::class)->time());
$units = [];
foreach ($outline->get_units() as $unit) {
    $items = array_filter($unit->items, static fn($item) => $item->kind === 'activity' && outline::is_material($item->cm)
        && ($search === '' || str_contains(\core_text::strtolower($item->name), \core_text::strtolower($search))));
    if ($items) {
        $units[] = ['name' => $unit->name, 'items' => array_map($presenter->row(...), array_values($items))];
    }
}
course_page::show('local_netib/resources', [
    'id' => $course->id,
    'units' => $units,
    'hasunits' => (bool) $units,
    'search' => $search,
    'addurl' => has_capability('moodle/course:manageactivities', $PAGE->context)
        ? (new \core\url('/local/netib/material.php', ['id' => $course->id, 'type' => 'file']))->out(false) : null,
]);
