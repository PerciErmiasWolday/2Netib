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
 * Hook registrations.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\after_config::class,
        'callback' => [\local_netib\hook_callbacks::class, 'guard_request'],
        // Before anything that redirects.
        'priority' => 900,
    ],
    [
        'hook' => \core_user\hook\before_user_updated::class,
        'callback' => [\local_netib\hook_callbacks::class, 'keep_sign_in'],
    ],
    [
        'hook' => \core\hook\after_config::class,
        'callback' => [\local_netib\hook_callbacks::class, 'open_own_page'],
    ],
    [
        'hook' => \core\hook\output\before_standard_footer_html_generation::class,
        'callback' => [\local_netib\hook_callbacks::class, 'avoid_second_script_bundle'],
    ],
    [
        'hook' => \core\hook\output\before_standard_top_of_body_html_generation::class,
        'callback' => [\local_netib\hook_callbacks::class, 'add_logout_guard'],
    ],
    [
        'hook' => \core\hook\navigation\primary_extend::class,
        'callback' => [\local_netib\hook_callbacks::class, 'extend_primary_navigation'],
    ],
    [
        'hook' => \core_user\hook\extend_default_homepage::class,
        'callback' => [\local_netib\hook_callbacks::class, 'extend_default_homepage'],
    ],
];
