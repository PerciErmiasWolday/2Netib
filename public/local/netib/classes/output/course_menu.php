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

use local_netib\local\links;

/**
 * The menu of one course, printed on every page that belongs to it: our own pages and Moodle's.
 *
 * It lists only what the course has and the reader may open.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_menu {
    /** Kinds of activity that hold something to read or download. */
    public const MATERIALS = ['book', 'folder', 'page', 'resource', 'url'];

    /** @var string|null Entry chosen by one of our pages. */
    private static ?string $chosen = null;

    /**
     * Says which entry the page belongs to.
     *
     * @param string $entry For example lessons.
     */
    public static function choose(string $entry): void {
        self::$chosen = $entry;
    }

    /**
     * Name of the course and its menu.
     *
     * @param \moodle_page $page
     * @return array|null Null when the reader cannot open the course.
     */
    public static function export(\moodle_page $page): ?array {
        global $USER;

        $course = $page->course;
        $context = \core\context\course::instance($course->id);
        if (!can_access_course($course, null, '', true)) {
            return null;
        }
        $chosen = self::$chosen ?? self::guess($page);
        $items = [];
        foreach (self::entries($course, $context) as $key => [$text, $url]) {
            $items[] = ['key' => $key, 'text' => $text, 'url' => $url->out(false), 'iscurrent' => $key === $chosen];
        }
        $current = array_column($items, 'text', 'key')[$chosen] ?? get_string('coursemenu', 'local_netib');

        // The sections of a teacher are shown beside the numbers they belong to. A student has one, which says who they are.
        $isstaff = has_any_capability(['mod/assign:grade', 'mod/assign:viewgrades'], $context);
        $sections = $isstaff ? [] : array_intersect_key(
            \local_netib\local\homework::get_class_sections($course->id),
            array_flip(groups_get_user_groups($course->id, $USER->id)[0]),
        );

        return [
            'name' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
            'section' => implode(', ', $sections),
            'homeurl' => links::course($course->id)->out(false),
            'current' => $current,
            'items' => $items,
            'roleswitched' => is_role_switched($course->id) ? [
                'text' => get_string('seeingas', 'local_netib', role_get_name(
                    $GLOBALS['DB']->get_record('role', ['id' => $USER->access['rsw'][$context->path]]),
                    $context,
                )),
                'url' => (new \core\url('/course/switchrole.php', [
                    'id' => $course->id,
                    'switchrole' => 0,
                    'returnurl' => links::course($course->id)->out_as_local_url(false),
                ]))->out(false),
                'sesskey' => sesskey(),
            ] : null,
        ];
    }

    /**
     * What this course offers to the reader.
     *
     * @param \stdClass $course
     * @param \core\context\course $context
     * @return array[] Text and address, keyed by entry.
     */
    private static function entries(\stdClass $course, \core\context\course $context): array {
        $modinfo = get_fast_modinfo($course);
        $canmanage = has_capability('moodle/course:manageactivities', $context);
        $saved = \local_netib\local\course_activities::saved($course);
        $has = static function (array $names, ?callable $matches = null) use ($modinfo, $saved): bool {
            foreach ($names as $name) {
                foreach ($modinfo->get_instances_of($name) as $cm) {
                    if (isset($saved[$cm->id]) && (!$matches || $matches($cm)) && $cm->uservisible) {
                        return true;
                    }
                }
            }
            return false;
        };
        $isnews = static fn($cm) => in_array($cm->instance, \local_netib\local\announcements::forum_ids($course->id));
        $page = static fn(string $name) => new \core\url("/local/netib/$name.php", ['id' => $course->id]);

        $entries = ['home' => [get_string('coursehome', 'local_netib'), links::course($course->id)]];
        $entries['lessons'] = [get_string('lessons', 'local_netib'), $page('lessons')];
        if ($canmanage || $has(['assign'])) {
            $entries['assignments'] = [
                get_string('assignments', 'local_netib'),
                new \core\url('/local/netib/assignments.php', ['course' => $course->id]),
            ];
        }
        if ($canmanage || $has(['forum'], $isnews)) {
            $entries['announcements'] = [get_string('announcements', 'local_netib'), $page('announcements')];
        }
        if ($has(['quiz'])) {
            $entries['quizzes'] = [get_string('quizzes', 'local_netib'), $page('quizzes')];
        }
        if (has_capability('gradereport/grader:view', $context)) {
            $entries['grades'] = [get_string('gradebook', 'local_netib'),
                new \core\url('/grade/report/grader/index.php', ['id' => $course->id])];
        } else if (is_enrolled($context, null, '', true) && \local_netib\local\course_grades::can_view($course)) {
            $entries['grades'] = [get_string('mygrades', 'local_netib'), $page('grades')];
        }
        if ($has(self::MATERIALS)) {
            $entries['resources'] = [get_string('resources', 'local_netib'), $page('resources')];
        }
        if ($has(['forum'], static fn($cm) => !$isnews($cm))) {
            $entries['discussions'] = [get_string('discussions', 'local_netib'), $page('discussions')];
        }
        if (course_can_view_participants($context)) {
            $entries['people'] = [get_string('people', 'local_netib'), $page('people')];
        }
        return $entries;
    }

    /**
     * The entry that one of Moodle's own pages belongs to.
     *
     * @param \moodle_page $page
     * @return string
     */
    private static function guess(\moodle_page $page): string {
        if ($page->cm) {
            return match (true) {
                $page->cm->modname === 'assign' => 'assignments',
                $page->cm->modname === 'quiz' => 'quizzes',
                $page->cm->modname === 'forum' => in_array(
                    $page->cm->instance,
                    \local_netib\local\announcements::forum_ids($page->course->id),
                ) ? 'announcements' : 'discussions',
                default => 'lessons',
            };
        }
        $path = $page->has_set_url() ? $page->url->get_path(false) : '';
        return match (true) {
            str_starts_with($path, '/grade/') => 'grades',
            str_starts_with($path, '/user/'), str_starts_with($path, '/enrol/'), str_starts_with($path, '/group/') => 'people',
            $path === '/course/view.php' => 'home',
            $path === '/course/section.php' => 'lessons',
            default => '',
        };
    }
}
