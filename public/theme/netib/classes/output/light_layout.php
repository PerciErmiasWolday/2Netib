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
 * Data for the light page layout.
 *
 * @package    theme_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class light_layout {
    /** @var string[] Scripts of this page, as paths from the web root. */
    private static array $scripts = [];
    /** @var bool Whether something on the page depends on Moodle's scripts. */
    private static bool $needsmoodle = false;

    /**
     * Adds plain scripts to the page. They run after the page is readable.
     *
     * @param string ...$paths From the web root, for example /local/netib/js/work.js.
     */
    public static function add_scripts(string ...$paths): void {
        self::$scripts = array_unique([...self::$scripts, ...$paths]);
    }

    /**
     * Loads Moodle's own scripts too when formatted text cannot be shown without them.
     *
     * @param string $html Text that went through Moodle's filters.
     */
    public static function check_filters(string $html): void {
        if (preg_match('~filter_mathjaxloader_equation|mediaplugin|class="[^"]*\bvideo-js~', $html)) {
            self::$needsmoodle = true;
        }
    }

    /**
     * Header, navigation and scripts of a page.
     *
     * @param \moodle_page $page
     * @param \core\output\renderer_base $output
     * @return array
     */
    public static function export(\moodle_page $page, \core\output\renderer_base $output): array {
        global $CFG, $USER;

        $scripts = [];
        foreach (self::$scripts as $path) {
            $scripts[] = "$CFG->wwwroot/lib/javascript.php/" . $page->requires->get_jsrev() . $path;
        }

        // Messages from the previous page, such as "Changes saved".
        $notices = '';
        foreach (\core\notification::fetch() as $notification) {
            $notices .= $output->render($notification);
        }

        $footer = self::footer($output);

        // Mathematical notation and similar filters need Moodle's own scripts. They are loaded only for pages that use them.
        // The layout has its own <main>, and a page has only one.
        $main = str_replace('<div role="main">', '<div class="nb-main">', $output->main_content());
        $head = $end = '';
        if (self::$needsmoodle) {
            $head = $page->requires->get_head_code($page, $output);
            $end = $page->requires->get_top_of_body_code($output) . $page->requires->get_end_code();
        }

        return [
            'headcode' => $head,
            'endcode' => $end,
            'doctype' => $output->doctype(),
            'htmlattributes' => $output->htmlattributes(),
            'title' => $output->page_title(),
            'bodyattributes' => $output->body_attributes(['netib-light']),
            'csshref' => "$CFG->wwwroot/theme/netib/css.php/" . theme_get_revision(),
            'favicon' => $output->favicon()->out(false),
            'userid' => $USER->id,
            'frame' => frame::export($page, $output),
            'course' => frame::export_course($page),
            'maintenance' => $output->maintenance_warning(),
            'notices' => $notices,
            'scripts' => $scripts,
            'session' => self::session($page),
            'footerhtml' => $footer,
        ] + self::additional_html() + [
            'maincontent' => $main,
        ];
    }

    /**
     * The login page.
     *
     * @param \moodle_page $page
     * @param \core\output\renderer_base $output
     * @return array
     */
    public static function export_login(\moodle_page $page, \core\output\renderer_base $output): array {
        global $CFG;

        $languages = [];
        if (!empty($CFG->langmenu)) {
            foreach (get_string_manager()->get_list_of_translations() as $code => $name) {
                $languages[] = [
                    'code' => str_replace('_', '-', $code),
                    'name' => $name,
                    'url' => (new \core\url('/login/index.php', ['lang' => $code]))->out(false),
                    'iscurrent' => $code === current_language(),
                ];
            }
        }
        return [
            'doctype' => $output->doctype(),
            'htmlattributes' => $output->htmlattributes(),
            'title' => $output->page_title(),
            'bodyattributes' => $output->body_attributes(['netib-light']),
            'csshref' => "$CFG->wwwroot/theme/netib/css.php/" . theme_get_revision(),
            'favicon' => $output->favicon()->out(false),
            'maincontent' => str_replace('<div role="main">', '<div>', $output->main_content()),
            'haslanguages' => count($languages) > 1,
            'languages' => $languages,
            'maintenance' => $output->maintenance_warning(),
            'footerhtml' => self::footer($output),
            'script' => "$CFG->wwwroot/lib/javascript.php/" . $page->requires->get_jsrev() . '/theme/netib/js/login.js',
            'cleaner' => "$CFG->wwwroot/lib/javascript.php/" . $page->requires->get_jsrev() . '/local/netib/js/keep.js',
        ] + self::additional_html();
    }

    /**
     * What Moodle's own tools print at the bottom of every page, such as links to the school's policies.
     *
     * @param \core\output\renderer_base $output
     * @return string
     */
    private static function footer(\core\output\renderer_base $output): string {
        $hook = new \core\hook\output\before_standard_footer_html_generation($output);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get_output();
    }

    /**
     * Text that the administrator adds to every page under Site administration > Appearance > Additional HTML.
     *
     * @return string[]
     */
    private static function additional_html(): array {
        global $CFG;
        return [
            'additionalhead' => $CFG->additionalhtmlhead ?? '',
            'additionaltop' => $CFG->additionalhtmltopofbody ?? '',
            'additionalbottom' => ($CFG->additionalhtmlbottomofbody ?? '') . ($CFG->additionalhtmlfooter ?? ''),
        ];
    }

    /**
     * Settings of the warning before the login runs out.
     *
     * @param \moodle_page $page
     * @return array
     */
    private static function session(\moodle_page $page): array {
        global $CFG;
        return [
            'script' => "$CFG->wwwroot/lib/javascript.php/" . $page->requires->get_jsrev() . '/theme/netib/js/session.js',
            'service' => "$CFG->wwwroot/lib/ajax/service.php",
            'sesskey' => sesskey(),
            'timeout' => (int) $CFG->sessiontimeout,
            'warning' => (int) $CFG->sessiontimeoutwarning,
            'texts' => json_encode([
                'soon' => get_string('norecentactivity'),
                'soontext' => get_string('sessiontimeoutsoon'),
                'extend' => get_string('extendsession'),
                'cancel' => get_string('cancel'),
                'expired' => get_string('sessionexpired', 'error'),
                'expiredtext' => get_string('sessionerroruser', 'error'),
                'loginagain' => get_string('loginagain'),
            ]),
        ];
    }
}
