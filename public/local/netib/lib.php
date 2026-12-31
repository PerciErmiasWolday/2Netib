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
 * Callbacks that Moodle looks up by name.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Applies the section, account and message rules to web service functions, which Moodle's own scripts use too.
 *
 * @param \stdClass $function Description of the function, from Moodle.
 * @param array $params Its arguments, in order.
 * @return mixed False to let Moodle run the function, otherwise its answer.
 */
function local_netib_override_webservice_execution(\stdClass $function, array $params) {
    global $USER;

    $names = array_keys($function->parameters_desc->keys);
    $arguments = array_combine($names, array_pad($params, count($names), null));
    if (!\local_netib\local\section_guard::allows_function($function->name, $arguments, (int) $USER->id)) {
        throw new \core\exception\moodle_exception('notyoursection', 'local_netib');
    }
    \local_netib\local\message_policy::check($function->name, $arguments, (int) $USER->id);
    if (\local_netib\local\message_policy::describes($function->name)) {
        $answer = call_user_func_array([$function->classname, $function->methodname], $params);
        return \local_netib\local\message_policy::describe($answer, (int) $USER->id);
    }
    return false;
}
