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

namespace theme_netib\output;

/**
 * Puts the 2Netib frame around Moodle's own pages.
 *
 * @package    theme_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {
    /**
     * Header, main navigation and course menu, for the template that would print Boost's navigation bar.
     *
     * @return string HTML.
     */
    public function site_frame(): string {
        if (!isloggedin() || isguestuser()) {
            return $this->render_from_template('theme_netib/frame_guest', [
                'sitename' => format_string($GLOBALS['SITE']->shortname, true, ['escape' => false]),
                'homeurl' => (new \core\url('/'))->out(false),
                'loginurl' => get_login_url(),
            ]);
        }
        $course = frame::export_course($this->page);
        return $this->render_from_template('theme_netib/frame', frame::export($this->page, $this))
            . ($course ? $this->render_from_template('theme_netib/coursebar', $course) : '');
    }

    /**
     * The way back.
     *
     * @return string HTML.
     */
    #[\Override]
    public function navbar(): string {
        return $this->render_from_template('core/navbar', new breadcrumbs($this->page));
    }

    /**
     * An error that ends the page. What is not there, and what the reader may not know about, gets the same plain words.
     *
     * @param string $message
     * @param string $moreinfourl
     * @param string $link Where the button leads.
     * @param array $backtrace
     * @param string|null $debuginfo
     * @param string $errorcode
     * @return string HTML.
     */
    #[\Override]
    public function fatal_error($message, $moreinfourl, $link, $backtrace, $debuginfo = null, $errorcode = '') {
        $missing = ['invalidrecord', 'invalidrecordunknown', 'invalidcoursemodule', 'invalidcoursemoduleid', 'invalidcourseid',
            'invaliduserid', 'invaliddiscussionid'];
        if (in_array($errorcode, $missing)) {
            $message = get_string('pagemissing', 'theme_netib');
        }
        return parent::fatal_error($message, $moreinfourl, $link, $backtrace, $debuginfo, $errorcode);
    }

    /**
     * Title of the page. Boost keeps search, colours and the switch for editing in its navigation bar; here they stand beside
     * the title of the page they work on.
     *
     * @return string HTML.
     */
    #[\Override]
    public function full_header() {
        $tools = [$this->search_box(), $this->colour_mode_menu(), (string) $this->edit_switch(), $this->page_heading_menu()];
        foreach ($tools as $tool) {
            if (trim((string) $tool) !== '') {
                $this->page->add_header_action($tool);
            }
        }
        return parent::full_header();
    }
}
