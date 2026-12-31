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
use local_netib\local\my_courses;

/**
 * The reader's courses: the ones they open most first, then all of them by term.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class courses implements \core\output\renderable, \core\output\templatable {
    /** Recently opened courses in the panel. */
    private const RECENT = 3;
    /** With fewer courses than this everything is in view, and a search field would only take room. */
    private const SEARCHABLE = 5;

    /**
     * Constructor.
     *
     * @param string $search
     * @param bool $ispanel Whether it opens beside another page.
     * @param int $currentid The course of that page.
     */
    public function __construct(
        /** @var string Words to look for. */
        private readonly string $search = '',
        /** @var bool Whether it opens beside another page. */
        private readonly bool $ispanel = false,
        /** @var int The course of that page. */
        private readonly int $currentid = 0,
    ) {
    }

    #[\Override]
    public function export_for_template(\core\output\renderer_base $output): array {
        $all = my_courses::get_all();
        $found = $this->search === '' ? $all : array_filter($all, fn($course) => str_contains(
            \core_text::strtolower("$course->name $course->code $course->term $course->sections"),
            \core_text::strtolower($this->search),
        ));

        $favourites = array_filter($found, static fn($course) => $course->isfavourite);
        $recent = array_filter($found, static fn($course) => $course->visited && !$course->isfavourite);
        usort($recent, static fn($a, $b) => $b->visited <=> $a->visited);
        // A list of five courses does not need two of them repeated at its top.
        $recent = count($all) > self::SEARCHABLE ? array_slice($recent, 0, self::RECENT) : [];

        $groups = [];
        $add = function (string $title, array $courses) use (&$groups): void {
            if ($courses) {
                $groups[] = ['title' => $title, 'courses' => array_map($this->export_course(...), array_values($courses))];
            }
        };
        $add(get_string('favouritecourses', 'local_netib'), $favourites);
        $add(get_string('recentcourses', 'local_netib'), $recent);
        $rest = array_udiff($found, $favourites, $recent, static fn($a, $b) => $a->id <=> $b->id);
        foreach ([COURSE_TIMELINE_INPROGRESS, COURSE_TIMELINE_FUTURE, COURSE_TIMELINE_PAST] as $when) {
            $terms = [];
            foreach ($rest as $course) {
                if ($course->when === $when) {
                    $terms[$course->term][] = $course;
                }
            }
            foreach ($terms as $term => $courses) {
                $add($when === COURSE_TIMELINE_INPROGRESS ? $term : get_string("courses_$when", 'local_netib', $term), $courses);
            }
        }

        return [
            'groups' => $groups,
            // In the panel a title stands above the list, on the page the title of the page.
            'level' => $this->ispanel ? 3 : 2,
            'hasgroups' => (bool) $groups,
            'isempty' => !$all,
            'search' => $this->search,
            'issearchable' => count($all) >= self::SEARCHABLE || $this->search !== '',
            'allurl' => (new \core\url('/local/netib/courses.php'))->out(false),
            'sesskey' => sesskey(),
        ];
    }

    /**
     * One course.
     *
     * @param \stdClass $course
     * @return array
     */
    private function export_course(\stdClass $course): array {
        return [
            'url' => links::course($course->id)->out(false),
            'iscurrent' => $course->id === $this->currentid,
            'nextfavourite' => (int) !$course->isfavourite,
            // Each course once: nothing here depends on which list it stands in.
        ] + (array) $course;
    }
}
