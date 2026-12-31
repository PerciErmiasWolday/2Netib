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

namespace local_netib;

/**
 * Callbacks for core hooks.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Adds the 2Netib destinations to the main navigation.
     *
     * Inbox, notifications and profile are already in the page header, provided by core.
     *
     * @param \core\hook\navigation\primary_extend $hook
     */
    public static function extend_primary_navigation(\core\hook\navigation\primary_extend $hook): void {
        if (!isloggedin() || isguestuser()) {
            return;
        }
        $view = $hook->get_primaryview();
        $add = static function (string $key, string $label, string $url, ?string $before = null) use ($view): void {
            $node = \navigation_node::create(
                $label,
                new \core\url($url),
                \navigation_node::TYPE_ROOTNODE,
                null,
                $key,
            );
            $view->add_node($node, $before);
        };

        $first = $view->get_children_key_list()[0] ?? null;
        $add('netibdashboard', get_string('dashboard', 'local_netib'), '/local/netib/index.php', $first);
        if (local\my_courses::exist()) {
            $add('netibcourses', get_string('courses'), '/local/netib/courses.php');
        }
        // Someone with no courses, such as a school administrator, has no assignments or grades of their own.
        $courses = enrol_get_my_courses(['showgrades']);
        if ($courses) {
            $add('netibassignments', get_string('assignments', 'local_netib'), '/local/netib/assignments.php');
        }
        $grades = array_filter($courses, static fn($course) => has_capability(
            'mod/assign:grade',
            \core\context\course::instance($course->id),
        ));
        if ($grades) {
            $add('netibgrading', get_string('grading', 'local_netib'), '/local/netib/marking.php');
        }
        $add('netibcalendar', get_string('calendar', 'calendar'), '/calendar/view.php?view=month');
        if (count($courses) > count($grades)) {
            $add('netibgrades', get_string('grades'), '/local/netib/grades.php');
        }
    }

    /**
     * Asks before logging out while homework on this device has not reached the school.
     *
     * @param \core\hook\output\before_standard_top_of_body_html_generation $hook
     */
    public static function add_logout_guard(
        \core\hook\output\before_standard_top_of_body_html_generation $hook,
    ): void {
        global $USER;

        // These layouts have no menu to log out from. Our own pages print the guard themselves.
        $bare = ['embedded', 'frametop', 'login', 'maintenance', 'netib', 'popup', 'print', 'redirect', 'secure'];
        if (!isloggedin() || isguestuser() || in_array($hook->renderer->get_page()->pagelayout, $bare)) {
            return;
        }
        $hook->add_html($hook->renderer->render_from_template('local_netib/logout_guard', ['userid' => $USER->id]));
    }

    /**
     * Stops slow connections from downloading core's script bundle twice.
     *
     * Core answers a request for any AMD module with one bundle of all of them, and asks for core/first first so that this
     * happens once. Its React menu does not wait for that: when the bundle is still on its way, it asks for
     * core/menu_navigation and the same 700 KB are sent again. This tells RequireJS where that module will come from.
     *
     * @param \core\hook\output\before_standard_footer_html_generation $hook
     */
    public static function avoid_second_script_bundle(
        \core\hook\output\before_standard_footer_html_generation $hook,
    ): void {
        global $CFG;
        // Without script caching every module is served on its own.
        if (empty($CFG->cachejs)) {
            return;
        }
        $config = json_encode(['bundles' => ['core/first' => ['core/menu_navigation']]], JSON_UNESCAPED_SLASHES);
        // Printed after the loader and before React, whose scripts wait for the end of the page.
        $hook->renderer->get_page()->requires->js_init_code("requirejs.config($config);");
    }

    /**
     * Applies the section and account rules to Moodle's own pages, before they run.
     *
     * @param \core\hook\after_config $hook
     */
    public static function guard_request(\core\hook\after_config $hook): void {
        global $CFG, $SCRIPT, $USER;

        if (CLI_SCRIPT || during_initial_install() || !$SCRIPT) {
            return;
        }
        $userid = isloggedin() ? (int) $USER->id : 0;
        if (!local\section_guard::allows_page($SCRIPT, $userid)) {
            if (str_ends_with($SCRIPT, 'pluginfile.php')) {
                require_once($CFG->libdir . '/filelib.php');
                send_file_not_found();
            }
            throw new \core\exception\moodle_exception('notyoursection', 'local_netib');
        }
        if (!$userid) {
            return;
        }
        // This page sets a password without passing the hook below. The other profile page changes everything else.
        $edited = $SCRIPT === '/user/editadvanced.php' ? optional_param('id', 0, PARAM_INT) : 0;
        if ($edited > 0 && !is_siteadmin($edited) && local\separation::is_protected($edited, $userid)) {
            redirect(
                new \core\url('/user/edit.php', ['id' => $edited]),
                get_string('signinprotected', 'local_netib'),
                null,
                \core\output\notification::NOTIFY_INFO,
            );
        }
        // Moodle's import shows every password on the screen. Ours is the same import without that.
        if ($SCRIPT === '/admin/tool/uploaduser/index.php') {
            redirect(new \core\url('/local/netib/import.php'));
        }
    }

    /**
     * Keeps the password, address and username of people who grade out of a school administrator's reach.
     *
     * @param \core_user\hook\before_user_updated $hook
     */
    public static function keep_sign_in(\core_user\hook\before_user_updated $hook): void {
        global $USER;
        local\separation::keep_sign_in($hook->user, $hook->currentuserdata, (int) ($USER->id ?? 0));
    }

    /**
     * Sends links to Moodle's pages, from the calendar, a message or an old bookmark, to the 2Netib page for the same thing.
     *
     * Only the plain address is redirected. Moodle's own page stays available with classic=1, while editing is on and for all its
     * actions, and a site can keep it everywhere with the settings classicassign and classiccourse.
     *
     * @param \core\hook\after_config $hook
     */
    public static function open_own_page(\core\hook\after_config $hook): void {
        global $CFG, $SCRIPT;

        if (
            CLI_SCRIPT || !$SCRIPT || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || during_initial_install()
                || !isloggedin() || isguestuser() || ($CFG->theme ?? '') !== 'netib'
        ) {
            return;
        }
        $url = local\own_pages::find($SCRIPT, $_GET, $_SERVER['HTTP_REFERER'] ?? '');
        if ($url) {
            redirect($url);
        }
    }

    /**
     * Offers the 2Netib dashboard as a home page.
     *
     * @param \core_user\hook\extend_default_homepage $hook
     */
    public static function extend_default_homepage(\core_user\hook\extend_default_homepage $hook): void {
        $hook->add_option(new \core\url('/local/netib/index.php'), new \core\lang_string('homepageoption', 'local_netib'));
    }
}
