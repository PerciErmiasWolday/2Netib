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

use local_netib\local\uploads;

/**
 * The short form for setting and changing homework.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class homework implements \core\output\renderable, \core\output\templatable {
    /**
     * Constructor.
     *
     * @param \stdClass $course
     * @param \stdClass $data From the homework class, or what the teacher sent.
     * @param int $draftid Draft area with the attachments.
     * @param string[] $errors Messages keyed by field.
     * @param \cm_info|null $cm The assignment that is being changed.
     * @param \stdClass|null $current Its settings, from homework::read().
     */
    public function __construct(
        /** @var \stdClass The course. */
        private readonly \stdClass $course,
        /** @var \stdClass Values to show. */
        private readonly \stdClass $data,
        /** @var int Draft area with the attachments. */
        private readonly int $draftid,
        /** @var string[] Messages keyed by field. */
        private readonly array $errors = [],
        /** @var \cm_info|null The assignment that is being changed. */
        private readonly ?\cm_info $cm = null,
        /** @var \stdClass|null Its settings. */
        private readonly ?\stdClass $current = null,
    ) {
    }

    /**
     * Reads the form that the browser sent.
     *
     * @param \stdClass $defaults Values of fields that the form does not show.
     * @param string[] $sections Class sections of the course.
     * @return \stdClass
     */
    public static function from_request(\stdClass $defaults, array $sections): \stdClass {
        $dates = [];
        foreach (array_keys($sections) as $groupid) {
            $dates[$groupid] = self::read_moment("section$groupid");
        }
        return (object) [
            'name' => optional_param('name', '', PARAM_TEXT),
            'instructions' => optional_param('instructions', $defaults->instructions, PARAM_RAW),
            'sectionsoffered' => optional_param('sectionsoffered', 0, PARAM_BOOL),
            'classsections' => optional_param('sectionsoffered', 0, PARAM_BOOL)
                ? array_values(array_intersect(array_keys($sections), optional_param_array('classsections', [], PARAM_INT)))
                : $defaults->classsections,
            'topic' => optional_param('topic', $defaults->topic, PARAM_INT),
            'duedate' => self::read_moment('due'),
            'grade' => optional_param('grade', $defaults->grade, PARAM_INT),
            'acceptfiles' => optional_param('acceptfiles', 0, PARAM_BOOL),
            'accepttext' => optional_param('accepttext', 0, PARAM_BOOL),
            'opens' => self::read_moment('opens'),
            'closes' => self::read_moment('closes'),
            'resubmit' => optional_param('resubmit', 0, PARAM_BOOL),
            'holdgrades' => optional_param('holdgrades', 0, PARAM_BOOL),
            'gradecat' => optional_param('gradecat', 0, PARAM_INT),
            'sectiondates' => $dates,
            'published' => optional_param('action', '', PARAM_ALPHA) === 'publish',
        ];
    }

    /**
     * A date field and a time field together, in the user's time zone.
     *
     * @param string $name
     * @return int 0 when no date was given.
     */
    public static function read_moment(string $name): int {
        $date = optional_param("{$name}date", '', PARAM_RAW_TRIMMED);
        $time = optional_param("{$name}time", '', PARAM_RAW_TRIMMED);
        if (!preg_match('~^(\d{4})-(\d\d)-(\d\d)$~', $date, $day) || !checkdate((int) $day[2], (int) $day[3], (int) $day[1])) {
            return 0;
        }
        [$hour, $minute] = preg_match('~^([01]\d|2[0-3]):([0-5]\d)~', $time, $clock) ? [$clock[1], $clock[2]] : [23, 59];
        return make_timestamp((int) $day[1], (int) $day[2], (int) $day[3], (int) $hour, (int) $minute);
    }

    /**
     * A moment as the values of a date field and a time field.
     *
     * @param int $time 0 for empty fields.
     * @param string $usual Time of day while no date is chosen.
     * @return array
     */
    public static function moment(int $time, string $usual = '23:59'): array {
        return [
            'date' => $time ? userdate($time, '%Y-%m-%d', 99, false, false) : '',
            'time' => $time ? userdate($time, '%H:%M', 99, false, false) : $usual,
        ];
    }

    #[\Override]
    public function export_for_template(\core\output\renderer_base $output): array {
        global $CFG, $DB;

        $data = $this->data;
        $course = $this->course;
        $context = \core\context\course::instance($course->id);
        $coursename = format_string($course->fullname, true, ['context' => $context, 'escape' => false]);

        $sections = [];
        foreach (\local_netib\local\homework::get_class_sections($course->id) as $id => $name) {
            $sections[] = [
                'id' => $id,
                'name' => $name,
                'ischosen' => in_array($id, $data->classsections),
                'due' => self::moment($data->sectiondates[$id] ?? 0, self::moment($data->duedate)['time']),
            ];
        }
        $topics = [];
        foreach (get_fast_modinfo($course)->get_section_info_all() as $section) {
            if ($section->uservisible && !$section->is_delegated()) {
                $topics[] = [
                    'number' => $section->section,
                    'name' => html_entity_decode(get_section_name($course, $section), ENT_QUOTES, 'UTF-8'),
                    'ischosen' => $section->section == $data->topic,
                ];
            }
        }
        require_once($CFG->libdir . '/gradelib.php');
        $categories = [];
        foreach (grade_get_categories_menu($course->id) as $id => $name) {
            $categories[] = [
                'id' => $id,
                'name' => html_entity_decode($name, ENT_QUOTES, 'UTF-8'),
                'ischosen' => $id == $data->gradecat,
            ];
        }
        $files = array_map(static fn($file) => [
            'name' => $file->get_filename(),
            'size' => display_size($file->get_filesize(), 0),
        ], array_values(uploads::draft_files($this->draftid)));

        $errors = [];
        foreach ($this->errors as $field => $message) {
            $errors[] = ['field' => $field, 'message' => $message];
        }
        $isadvanced = $data->opens || $data->closes || $data->holdgrades || !$data->resubmit || array_filter($data->sectiondates)
            || array_intersect(array_keys($this->errors), ['opens', 'closes', 'sectiondates']);
        return [
            'courseid' => $course->id,
            'cmid' => $this->cm?->id,
            'coursename' => $coursename,
            'courseurl' => \local_netib\local\links::course($course->id)->out(false),
            'cancelurl' => $this->cm ? (new \core\url('/local/netib/grading.php', ['id' => $this->cm->id]))->out(false)
                : (new \core\url('/local/netib/index.php'))->out(false),
            'title' => get_string($this->cm ? 'edithomework' : 'newhomework', 'local_netib'),
            'courses' => $this->cm ? [] : $this->export_courses(),
            'sesskey' => sesskey(),
            'draftid' => $this->draftid,
            'errors' => $errors,
            'haserrors' => (bool) $errors,
            // Field name => message, for the message beside the field.
            'error' => $this->errors,
            'name' => $data->name,
            'instructions' => $data->instructions,
            'isplain' => $this->current->isplain ?? true,
            'introhtml' => ($this->current->isplain ?? true) ? '' : format_module_intro(
                'assign',
                $DB->get_record('assign', ['id' => $this->cm->instance], '*', MUST_EXIST),
                $this->cm->id,
                false,
            ),
            'hassections' => (bool) $sections,
            'hasownrules' => $this->current->hasownrules ?? false,
            'sections' => $sections,
            'topics' => $topics,
            'categories' => $categories,
            'hascategories' => count($categories) > 1,
            'files' => $files,
            'hasfiles' => (bool) $files,
            'due' => self::moment($data->duedate),
            'opens' => self::moment($data->opens, '08:00'),
            'closes' => self::moment($data->closes),
            'grade' => $data->grade,
            'maxgrade' => $CFG->gradepointmax,
            'isgradelocked' => $this->current->isgradelocked ?? false,
            'acceptfiles' => (bool) $data->acceptfiles,
            'accepttext' => (bool) $data->accepttext,
            'resubmit' => (bool) $data->resubmit,
            'holdgrades' => (bool) $data->holdgrades,
            'isadvanced' => (bool) $isadvanced,
            'ispublished' => $this->cm && $data->published,
            'fullformurl' => (new \core\url('/course/modedit.php', $this->cm ? ['update' => $this->cm->id, 'return' => 1]
                : ['add' => 'assign', 'course' => $course->id, 'section' => 0, 'return' => 0]))->out(false),
        ];
    }

    /**
     * The teacher's courses, when there is a choice.
     *
     * @return array
     */
    private function export_courses(): array {
        $courses = array_filter(enrol_get_my_courses(), \local_netib\local\homework::can_create(...));
        if (count($courses) < 2) {
            return [];
        }
        return ['options' => array_values(array_map(fn($course) => [
            'id' => $course->id,
            'name' => format_string($course->fullname, true, ['escape' => false]),
            'ischosen' => $course->id == $this->course->id,
        ], $courses))];
    }
}
