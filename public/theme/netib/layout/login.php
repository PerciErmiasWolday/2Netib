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
 * Layout of the login page: the first page everybody opens, so it is as small as the pages behind it.
 *
 * The other pages with Moodle's "login" layout, such as "Forgot password", keep Boost's file. So does the login page when it has
 * something that needs Moodle's scripts.
 *
 * @package    theme_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($PAGE->pagetype !== 'login-index' || isloggedin() && !isguestuser() || login_captcha_enabled()) {
    require($CFG->dirroot . '/theme/boost/layout/login.php');
    return;
}

$templatecontext = \theme_netib\output\light_layout::export_login($PAGE, $OUTPUT);
echo $OUTPUT->render_from_template('theme_netib/light_login', $templatecontext);
