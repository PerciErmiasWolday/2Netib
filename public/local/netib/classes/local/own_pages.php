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

namespace local_netib\local;

/**
 * Finds the 2Netib page for an address of Moodle.
 *
 * It decides on the address alone. Whether the reader may see the page is checked by the page itself.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class own_pages {
    /**
     * The page that shows the same thing.
     *
     * @param string $script Path of the script that was asked for.
     * @param array $params What the address contains.
     * @param string $referer The page before, or an empty string.
     * @return \core\url|null Null when Moodle's page should open.
     */
    public static function find(string $script, array $params, string $referer = ''): ?\core\url {
        global $USER;

        $names = match ($script) {
            '/mod/assign/view.php', '/mod/page/view.php', '/mod/resource/view.php', '/mod/url/view.php' => ['id', 'forceview'],
            '/course/view.php' => ['id', 'section'],
            '/course/section.php', '/mod/forum/view.php', '/user/index.php' => ['id'],
            '/mod/forum/discuss.php' => ['d'],
            '/my/courses.php' => [],
            default => null,
        };
        if ($names === null || array_diff(array_keys($params), $names)) {
            return null;
        }
        $id = (int) ($params[$names[0] ?? ''] ?? 0);
        if ($names && $id <= 0) {
            return null;
        }
        if ($script === '/mod/assign/view.php') {
            return get_config('local_netib', 'classicassign') ? null : new \core\url('/local/netib/work.php', ['id' => $id]);
        }
        if (get_config('local_netib', 'classiccourse')) {
            return null;
        }
        if ($script === '/my/courses.php') {
            return new \core\url('/local/netib/courses.php');
        }
        if (!empty($USER->editing)) {
            return null;
        }
        return match ($script) {
            '/course/view.php' => self::course($id, $params, $referer),
            '/course/section.php' => self::section($id),
            '/mod/forum/view.php' => self::forum($id),
            '/mod/forum/discuss.php' => self::discussion($id),
            '/user/index.php' => self::people($id),
            default => self::lesson($id),
        };
    }

    /**
     * A course.
     *
     * @param int $id
     * @param array $params
     * @param string $referer
     * @return \core\url|null
     */
    private static function course(int $id, array $params, string $referer): ?\core\url {
        if (!self::supports('c.id = ?', $id)) {
            return null;
        }
        if (isset($params['section'])) {
            return new \core\url('/local/netib/lessons.php', ['id' => $id, 'unit' => (int) $params['section']]);
        }
        // A teacher who saved something in one of Moodle's forms goes back to where they were arranging the course.
        $from = parse_url($referer, PHP_URL_PATH) ?: '';
        $isarranging = str_ends_with($from, '/course/modedit.php') || str_ends_with($from, '/course/mod.php');
        $context = \core\context\course::instance($id, IGNORE_MISSING);
        return $isarranging && $context && has_capability('moodle/course:manageactivities', $context)
            ? new \core\url('/local/netib/content.php', ['id' => $id]) : links::course($id);
    }

    /**
     * One unit of a course.
     *
     * @param int $id
     * @return \core\url|null
     */
    private static function section(int $id): ?\core\url {
        global $DB;
        // Sections that belong to an activity are shown by Moodle.
        $section = $DB->get_record('course_sections', ['id' => $id], 'course, section, component');
        return $section && !$section->component && self::supports('c.id = ?', $section->course)
            ? new \core\url('/local/netib/lessons.php', ['id' => $section->course, 'unit' => $section->section]) : null;
    }

    /**
     * A text, a file or a link.
     *
     * @param int $cmid
     * @return \core\url|null
     */
    private static function lesson(int $cmid): ?\core\url {
        return self::supports('c.id = (SELECT course FROM {course_modules} WHERE id = ?)', $cmid)
            ? new \core\url('/local/netib/lesson.php', ['id' => $cmid]) : null;
    }

    /**
     * The announcements of a course.
     *
     * @param int $cmid
     * @return \core\url|null
     */
    private static function forum(int $cmid): ?\core\url {
        global $DB;
        $courseid = $DB->get_field_sql("SELECT cm.course FROM {course_modules} cm
                JOIN {modules} m ON m.id = cm.module AND m.name = 'forum'
                JOIN {forum} f ON f.id = cm.instance AND f.type = 'news'
               WHERE cm.id = ?", [$cmid]);
        return $courseid && $courseid != SITEID ? new \core\url('/local/netib/announcements.php', ['id' => $courseid]) : null;
    }

    /**
     * One announcement.
     *
     * @param int $discussionid
     * @return \core\url|null
     */
    private static function discussion(int $discussionid): ?\core\url {
        global $DB;
        return $DB->record_exists_sql("SELECT 1 FROM {forum_discussions} d
                JOIN {forum} f ON f.id = d.forum AND f.type = 'news'
               WHERE d.id = ? AND d.course <> ?", [$discussionid, SITEID]) ? announcements::url($discussionid) : null;
    }

    /**
     * The people of a course. Somebody who manages enrolment keeps Moodle's list.
     *
     * @param int $courseid
     * @return \core\url|null
     */
    private static function people(int $courseid): ?\core\url {
        $context = $courseid == SITEID ? null : \core\context\course::instance($courseid, IGNORE_MISSING);
        return $context && !has_capability('moodle/course:enrolreview', $context)
            ? new \core\url('/local/netib/people.php', ['id' => $courseid]) : null;
    }

    /**
     * Whether our pages can show the course.
     *
     * @param string $where Condition with one placeholder.
     * @param int $value
     * @return bool
     */
    private static function supports(string $where, int $value): bool {
        global $DB;
        $course = $DB->get_record_sql("SELECT c.id, c.format FROM {course} c WHERE $where", [$value]);
        return $course && links::supports($course);
    }
}
