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
 * Header, main navigation and course menu. The light pages and Moodle's own pages print the same ones.
 *
 * @package    theme_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class frame {
    /** Drawings for the destinations, keyed by navigation node. Others get the last one. */
    private const ICONS = [
        'netibdashboard' => 'M4 11l8-7 8 7v9h-5v-6H9v6H4z',
        'netibcourses' => 'M4 5h7v15H4zM13 5h7v15h-7zM6.5 9h2M15.5 9h2',
        'netibassignments' => 'M6 4h12v16H6zM9 9h6M9 13h6M9 17h3',
        'netibgrading' => 'M4 12.5l5 5L20 6.5',
        'netibcalendar' => 'M4 6h16v14H4zM4 10h16M8 3v5M16 3v5',
        'netibgrades' => 'M5 20V11M12 20V4M19 20v-6M3 20h18',
        'admin' => 'M4 7h10M18 7h2M4 17h2M10 17h10M14 4.5v5M10 14.5v5',
        '' => 'M12 5a7 7 0 1 0 0 14a7 7 0 1 0 0-14z',
    ];

    /**
     * Everything that the frame shows.
     *
     * @param \moodle_page $page
     * @param \core\output\renderer_base $output
     * @return array
     */
    public static function export(\moodle_page $page, \core\output\renderer_base $output): array {
        global $CFG, $SITE, $USER;

        $nav = [];
        foreach ($page->primarynav->children as $node) {
            if ($node->display && $node->has_action()) {
                $nav[] = [
                    'key' => $node->key,
                    'text' => html_entity_decode($node->get_content(), ENT_QUOTES, 'UTF-8'),
                    'url' => $node->action()->out(false),
                    'isactive' => (bool) $node->isactive,
                    'iscourses' => $node->key === 'netibcourses',
                    'icon' => self::ICONS[$node->key] ?? self::ICONS[''],
                ];
            }
        }
        if (has_capability('moodle/site:configview', \core\context\system::instance())) {
            $nav[] = [
                'text' => get_string('administration', 'theme_netib'),
                'url' => (new \core\url('/admin/search.php'))->out(false),
                'isactive' => $page->pagelayout === 'admin',
                'icon' => self::ICONS['admin'],
            ];
        }
        $logo = $output->should_display_navbar_logo() ? $output->get_compact_logo_url() : null;
        $path = $page->has_set_url() ? $page->url->get_path(false) : '';
        $ismessages = str_starts_with($path, '/message/');
        $isnotifications = str_starts_with($path, '/message/output/');

        return [
            'sitename' => format_string($SITE->shortname, true, ['escape' => false]),
            'logo' => $logo ? $logo->out(false) : '',
            'homeurl' => (new \core\url('/local/netib/index.php'))->out(false),
            'nav' => $nav,
            'hasnav' => (bool) $nav,
            'count' => count($nav),
            'fullname' => fullname($USER),
            'initials' => \core_user::get_initials($USER),
            'loginas' => \core\session\manager::is_loggedinas()
                ? get_string('loggedinas', 'theme_netib', fullname($USER)) : '',
            'account' => self::account(),
            'languages' => $languages = self::languages($page),
            'haslanguages' => (bool) $languages,
            'unreadnotifications' => \message_popup\api::count_unread_popup_notifications($USER->id),
            'notificationsurl' => (new \core\url('/message/output/popup/notifications.php'))->out(false),
            'isnotifications' => $isnotifications,
            'hasmessaging' => !empty($CFG->messaging),
            'unreadmessages' => empty($CFG->messaging) ? 0 : \core_message\api::count_unread_conversations($USER),
            'messagesurl' => (new \core\url('/message/index.php'))->out(false),
            'ismessages' => $ismessages && !$isnotifications,
            'script' => "$CFG->wwwroot/lib/javascript.php/" . $page->requires->get_jsrev() . '/theme/netib/js/frame.js',
        ];
    }

    /**
     * The course that the page belongs to, with its menu.
     *
     * @param \moodle_page $page
     * @return array|null Null outside courses.
     */
    public static function export_course(\moodle_page $page): ?array {
        if ($page->course->id == SITEID || !isloggedin() || isguestuser()) {
            return null;
        }
        return class_exists(\local_netib\output\course_menu::class) ? \local_netib\output\course_menu::export($page) : null;
    }

    /**
     * Entries of the account menu.
     *
     * @return array
     */
    private static function account(): array {
        $entries = [
            ['text' => get_string('profile'), 'url' => new \core\url('/user/profile.php')],
            ['text' => get_string('preferences'), 'url' => new \core\url('/user/preferences.php')],
        ];
        if (has_capability('moodle/user:manageownfiles', \core\context\user::instance($GLOBALS['USER']->id))) {
            $entries[] = ['text' => get_string('privatefiles'), 'url' => new \core\url('/user/files.php')];
        }
        $entries[] = ['text' => get_string('logout'), 'url' => new \core\url('/login/logout.php', ['sesskey' => sesskey()])];
        return array_map(static fn($entry) => ['url' => $entry['url']->out(false)] + $entry, $entries);
    }

    /**
     * Languages to choose from, when there is a choice.
     *
     * @param \moodle_page $page
     * @return array
     */
    private static function languages(\moodle_page $page): array {
        global $CFG;
        $installed = empty($CFG->langmenu) ? [] : get_string_manager()->get_list_of_translations();
        if (count($installed) < 2 || !$page->has_set_url()) {
            return [];
        }
        $languages = [];
        foreach ($installed as $code => $name) {
            $languages[] = [
                'code' => str_replace('_', '-', $code),
                'name' => $name,
                'url' => (new \core\url($page->url, ['lang' => $code]))->out(false),
                'iscurrent' => $code === current_language(),
            ];
        }
        return $languages;
    }
}
