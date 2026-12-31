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
 * Where things are. Activities with a page of ours lead there, all others to Moodle's.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class links {
    /** Course formats that our course pages show completely. Others keep Moodle's course page. */
    private const FORMATS = ['topics', 'weeks'];

    /**
     * Whether our pages can show a course.
     *
     * @param \stdClass $course
     * @return bool
     */
    public static function supports(\stdClass $course): bool {
        return $course->id != SITEID && in_array($course->format, self::FORMATS, true)
            && !get_config('local_netib', 'classiccourse');
    }

    /**
     * The home page of a course.
     *
     * @param int $courseid
     * @return \core\url
     */
    public static function course(int $courseid): \core\url {
        return new \core\url('/local/netib/course.php', ['id' => $courseid]);
    }

    /**
     * Moodle's own page of a course, with everything it can do.
     *
     * @param int $courseid
     * @return \core\url
     */
    public static function classic_course(int $courseid): \core\url {
        return new \core\url('/course/view.php', ['id' => $courseid, 'classic' => 1]);
    }

    /**
     * One activity.
     *
     * @param \cm_info $cm
     * @return \core\url|null Null for something without a page, such as a text between activities.
     */
    public static function activity(\cm_info $cm): ?\core\url {
        return match (true) {
            in_array($cm->modname, ['page', 'resource', 'url'], true)
                => new \core\url('/local/netib/lesson.php', ['id' => $cm->id]),
            $cm->modname === 'assign' => new \core\url('/local/netib/work.php', ['id' => $cm->id]),
            $cm->modname === 'forum' && in_array($cm->instance, announcements::forum_ids((int) $cm->course))
                => new \core\url('/local/netib/announcements.php', ['id' => $cm->course]),
            default => $cm->url,
        };
    }

    /**
     * A form in which the reader writes to a teacher, or a teacher to students.
     *
     * @param int $courseid
     * @param int $cmid What it is about, or 0 for the course.
     * @param array $params More parameters.
     * @return \core\url
     */
    public static function contact(int $courseid, int $cmid = 0, array $params = []): \core\url {
        return new \core\url('/local/netib/contact.php', ['id' => $courseid] + ($cmid ? ['about' => $cmid] : []) + $params);
    }
}
