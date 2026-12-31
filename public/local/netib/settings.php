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
 * Settings that differ between institutions.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_netib', new \core\lang_string('pluginname', 'local_netib'));
    $settings->add(new admin_setting_configselect(
        'local_netib/studentmessages',
        new \core\lang_string('studentmessages', 'local_netib'),
        new \core\lang_string('studentmessages_desc', 'local_netib'),
        0,
        [
            0 => new \core\lang_string('studentmessages_no', 'local_netib'),
            1 => new \core\lang_string('studentmessages_yes', 'local_netib'),
        ],
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_netib/classicassign',
        new \core\lang_string('classicassign', 'local_netib'),
        new \core\lang_string('classicassign_desc', 'local_netib'),
        0,
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_netib/classiccourse',
        new \core\lang_string('classiccourse', 'local_netib'),
        new \core\lang_string('classiccourse_desc', 'local_netib'),
        0,
    ));
    $ADMIN->add('localplugins', $settings);
}
