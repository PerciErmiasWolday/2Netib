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

namespace local_netib\output;

/**
 * What every page inside a course has in common.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_page {
    /**
     * Prepares the page, after its script has checked the login.
     *
     * @param \stdClass $course
     * @param string $entry Entry of the course menu.
     * @param \core\url $url
     * @param string $title Name of the page. The course is added to it.
     */
    public static function open(
        \stdClass $course,
        string $entry,
        \core\url $url,
        string $title,
    ): void {
        global $PAGE;

        $PAGE->set_url($url);
        $PAGE->set_pagelayout('netib');
        $name = format_string($course->fullname, true, ['context' => \core\context\course::instance($course->id)]);
        $PAGE->set_title($title === '' ? $name : "$title: $name");
        $PAGE->set_primary_active_tab('netibcourses');
        $PAGE->set_secondary_navigation(false);
        $PAGE->set_show_navigation_footer(false);
        course_menu::choose($entry);
    }

    /**
     * Prints the page.
     *
     * @param string $template
     * @param array $data
     * @param bool $hasrichtext Whether it contains text that Moodle's filters worked on.
     */
    public static function show(string $template, array $data, bool $hasrichtext = false): void {
        global $OUTPUT, $PAGE;

        $html = $PAGE->get_renderer('core')->render_from_template($template, $data);
        if ($hasrichtext) {
            \theme_netib\output\light_layout::check_filters($html);
        }
        echo $OUTPUT->header();
        echo $html;
        echo $OUTPUT->footer();
    }
}
