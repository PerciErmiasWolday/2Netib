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
 * 2Netib theme functions.
 *
 * @package    theme_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Brand variables, placed before Boost's so that its !default values give way.
 *
 * @param \core\output\theme_config $theme
 * @return string
 */
function theme_netib_get_pre_scss($theme): string {
    $scss = file_get_contents(__DIR__ . '/scss/variables.scss');
    if (defined('BEHAT_SITE_RUNNING')) {
        $scss .= "\$behatsite: true;\n";
    }
    return $scss;
}

/**
 * Boost's default preset followed by the 2Netib rules.
 *
 * @param \core\output\theme_config $theme
 * @return string
 */
function theme_netib_get_main_scss_content($theme): string {
    global $CFG;
    return file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss')
        . "\n" . file_get_contents(__DIR__ . '/style/components.css')
        . "\n" . file_get_contents(__DIR__ . '/style/frame.css')
        . "\n" . file_get_contents(__DIR__ . '/scss/netib.scss');
}

/**
 * Prepares every page before its layout is drawn.
 *
 * @param \moodle_page $page
 */
function theme_netib_page_init(\moodle_page $page): void {
    // To decide on this one entry Moodle would build the navigation of the whole course, for students too. That is slow, and
    // fails for a moment while a teacher is adding an activity. The frame has its own entry.
    $page->theme->removedprimarynavitems = [...$page->theme->removedprimarynavitems ?? [], 'siteadminnode'];

    // These have no frame, or their own.
    $bare = ['embedded', 'frametop', 'login', 'maintenance', 'popup', 'print', 'redirect', 'secure'];
    if (isloggedin() && !isguestuser() && !in_array($page->pagelayout, $bare)) {
        $page->add_body_class('nb-framed');
    }

    if (!$page->get_primary_activate_tab() && $page->has_set_url() && str_starts_with($page->url->get_path(false), '/calendar/')) {
        $page->set_primary_active_tab('netibcalendar');
    }

    if ($page->course->id == SITEID || $page->pagelayout === 'netib' || !isloggedin()) {
        return;
    }
    if (!$page->get_primary_activate_tab()) {
        $page->set_primary_active_tab('netibcourses');
    }
    // The course menu has these already.
    if ($page->has_secondary_navigation() && !$page->cm) {
        foreach (['coursehome', 'participants', 'grades'] as $key) {
            $page->secondarynav->get($key)?->remove();
        }
    }
    // The course menu replaces the course index, except where a teacher arranges the course.
    if (!$page->user_is_editing()) {
        $page->set_show_course_index(false);
    }
}
