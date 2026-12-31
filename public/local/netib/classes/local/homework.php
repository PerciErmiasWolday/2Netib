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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');

/**
 * Creates and changes ordinary homework as a standard Moodle assignment, through core's own calls, so that calendar, gradebook
 * and notifications all follow.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class homework {
    /** Preference that remembers a teacher's usual choices in one course. */
    public const PREFERENCE = 'local_netib_homework_';

    /** Assignment plugins whose settings this class carries over when an assignment is changed. */
    private const PLUGINS = [
        'assignsubmission' => ['comments', 'file', 'onlinetext'],
        'assignfeedback' => ['comments', 'editpdf', 'file', 'offline'],
    ];

    /**
     * Whether the current user may add an assignment to the course.
     *
     * @param \stdClass $course
     * @return bool
     */
    public static function can_create(\stdClass $course): bool {
        return has_all_capabilities(
            ['moodle/course:manageactivities', 'mod/assign:addinstance'],
            \core\context\course::instance($course->id),
        );
    }

    /**
     * Stops unless the current user may add an assignment to the course.
     *
     * @param \stdClass $course
     */
    public static function require_can_create(\stdClass $course): void {
        $context = \core\context\course::instance($course->id);
        require_capability('moodle/course:manageactivities', $context);
        require_capability('mod/assign:addinstance', $context);
    }

    /**
     * Class sections (groups) in a course, by name.
     *
     * @param int $courseid
     * @return string[] Keyed by group id.
     */
    public static function get_class_sections(int $courseid): array {
        $context = \core\context\course::instance($courseid);
        return array_map(
            static fn($group) => format_string($group->name, true, ['context' => $context, 'escape' => false]),
            groups_get_all_groups($courseid),
        );
    }

    /**
     * Values for a new assignment: what this teacher chose last time in this course.
     *
     * @param \stdClass $course
     * @param int $now
     * @return \stdClass In the form that create() expects.
     */
    public static function get_defaults(\stdClass $course, int $now): \stdClass {
        global $CFG, $USER;

        $last = json_decode((string) get_user_preferences(self::PREFERENCE . $course->id, ''), true) ?: [];
        $sections = array_keys(self::get_class_sections($course->id));
        $mine = array_values(array_intersect($sections, groups_get_user_groups($course->id, $USER->id)[0]));
        [$hour, $minute] = explode(':', $last['time'] ?? '23:59');
        return (object) [
            'name' => '',
            'instructions' => '',
            'classsections' => array_values(array_intersect($sections, $last['sections'] ?? [])) ?: ($mine ?: $sections),
            'topic' => self::find_topic($course, (int) ($last['topic'] ?? $course->marker ?? 0)),
            'duedate' => usergetmidnight($now) + WEEKSECS + $hour * HOURSECS + $minute * MINSECS,
            'grade' => (int) ($last['grade'] ?? $CFG->gradepointdefault),
            'acceptfiles' => $last['files'] ?? true,
            'accepttext' => $last['text'] ?? true,
            'opens' => 0,
            'closes' => 0,
            'resubmit' => true,
            'holdgrades' => false,
            'gradecat' => 0,
            'sectiondates' => [],
            'published' => true,
        ];
    }

    /**
     * A unit that exists. Moodle would make an empty one for a number that it does not know, such as that of a deleted unit.
     *
     * @param \stdClass $course
     * @param int $number
     * @return int
     */
    private static function find_topic(\stdClass $course, int $number): int {
        return get_fast_modinfo($course)->get_section_info($number) ? $number : 0;
    }

    /**
     * Remembers the choices that are likely to be the same next time.
     *
     * @param \stdClass $course
     * @param \stdClass $data
     */
    public static function remember(\stdClass $course, \stdClass $data): void {
        set_user_preference(self::PREFERENCE . $course->id, json_encode([
            'grade' => (int) $data->grade,
            'files' => !empty($data->acceptfiles),
            'text' => !empty($data->accepttext),
            'time' => userdate($data->duedate, '%H:%M', 99, false, false),
            'topic' => (int) $data->topic,
            'sections' => array_map('intval', $data->classsections),
        ]));
    }

    /**
     * Checks the input of the form.
     *
     * @param \stdClass $data In the form that create() expects.
     * @param int $now
     * @param \stdClass|null $current From read(), when an existing assignment is changed.
     * @return string[] Messages keyed by field.
     */
    public static function validate(\stdClass $data, int $now, ?\stdClass $current = null): array {
        global $CFG;

        $errors = [];
        if (trim($data->name) === '') {
            $errors['name'] = get_string('error_title', 'local_netib');
        } else if (\core_text::strlen(trim($data->name)) > 255) {
            $errors['name'] = get_string('maximumchars', '', 255);
        }
        if (!$data->duedate) {
            $errors['duedate'] = get_string('error_duedate', 'local_netib');
        } else if ($data->duedate <= $now && $data->duedate !== ($current->duedate ?? null)) {
            $errors['duedate'] = get_string('duedateinpast', 'local_netib');
        }
        if (empty($current->isgradelocked) && ($data->grade < 1 || $data->grade > $CFG->gradepointmax)) {
            $errors['grade'] = get_string('maxpointsrange', 'local_netib', $CFG->gradepointmax);
        }
        if (empty($data->acceptfiles) && empty($data->accepttext) && empty($current->hasothertypes)) {
            $errors['accept'] = get_string('acceptone', 'local_netib');
        }
        if (!empty($data->sectionsoffered) && !$data->classsections) {
            $errors['classsections'] = get_string('error_sections', 'local_netib');
        }
        if ($data->opens && $data->duedate && $data->opens >= $data->duedate) {
            $errors['opens'] = get_string('error_opens', 'local_netib');
        }
        if ($data->closes && $data->duedate && $data->closes < $data->duedate) {
            $errors['closes'] = get_string('error_closes', 'local_netib');
        }
        foreach ($data->sectiondates ?? [] as $time) {
            if ($time && ($data->opens && $time <= $data->opens || $data->closes && $time > $data->closes)) {
                $errors['sectiondates'] = get_string('error_sectiondates', 'local_netib');
            }
        }
        return $errors;
    }

    /**
     * Creates the assignment.
     *
     * @param \stdClass $course
     * @param \stdClass $data name, instructions, duedate, grade, acceptfiles and accepttext; optionally topic, classsections,
     *     attachments (draft item id), opens, closes, resubmit, holdgrades, gradecat, sectiondates and published.
     * @return \stdClass Module information; id is the course module id.
     */
    public static function create(\stdClass $course, \stdClass $data): \stdClass {
        self::require_can_create($course);

        $sections = self::get_class_sections($course->id);
        $module = (object) ([
            'modulename' => 'assign',
            'course' => $course->id,
            'section' => self::find_topic($course, (int) ($data->topic ?? 0)),
            'visible' => (int) ($data->published ?? true),
            'cmidnumber' => '',
            'groupmode' => $sections ? SEPARATEGROUPS : NOGROUPS,
            'availabilityconditionsjson' => self::sections_to_availability($sections, $data->classsections ?? []),
            'name' => trim($data->name),
            'introeditor' => [
                'text' => plain_text::to_html($data->instructions ?? ''),
                'format' => FORMAT_HTML,
                'itemid' => 0,
            ],
            'introattachments' => $data->attachments ?? 0,
            'alwaysshowdescription' => 1,
            'allowsubmissionsfromdate' => $data->opens ?? 0,
            'duedate' => $data->duedate,
            'cutoffdate' => $data->closes ?? 0,
            'gradingduedate' => 0,
            'grade' => $data->grade,
            'submissiondrafts' => 1,
            'requiresubmissionstatement' => 0,
            'sendnotifications' => 0,
            'sendlatenotifications' => 0,
            'sendstudentnotifications' => 1,
            'teamsubmission' => 0,
            'requireallteammemberssubmit' => 0,
            'blindmarking' => 0,
            'markingworkflow' => (int) !empty($data->holdgrades),
            'markingallocation' => 0,
            'maxattempts' => ($data->resubmit ?? true) ? ASSIGN_UNLIMITED_ATTEMPTS : 1,
            'attemptreopenmethod' => ASSIGN_ATTEMPT_REOPEN_METHOD_MANUAL,
            'assignsubmission_file_enabled' => (int) !empty($data->acceptfiles),
            'assignsubmission_onlinetext_enabled' => (int) !empty($data->accepttext),
            'assignfeedback_comments_enabled' => 1,
        ] + self::get_file_settings());
        if (!empty($data->gradecat)) {
            $module->gradecat = $data->gradecat;
        }
        $module = create_module($module);
        $result = (object) ['id' => $module->coursemodule, 'instance' => $module->instance];
        self::save_section_dates($result->id, $data->sectiondates ?? []);
        return $result;
    }

    /**
     * Reads an existing assignment for the short form, and what of it the form must leave alone.
     *
     * @param \cm_info $cm
     * @return \stdClass In the form that create() expects, with the flags iseditable, isgradelocked, isplain, hasownrules and
     *     hasothertypes.
     */
    public static function read(\cm_info $cm): \stdClass {
        global $DB;

        $assign = new \assign($cm->context, $cm, $cm->get_course());
        $instance = $assign->get_instance();
        $sections = array_keys(self::get_class_sections($cm->course));
        $chosen = self::availability_to_sections($cm->availability, $sections);
        $isenabled = static function (string $type) use ($assign): bool {
            $plugin = $assign->get_submission_plugin_by_type($type);
            return $plugin && $plugin->is_enabled();
        };
        $hasgrades = $DB->record_exists_select('assign_grades', 'assignment = ? AND grade >= 0', [$instance->id]);
        return (object) [
            'name' => $instance->name,
            'instructions' => plain_text::from_html($instance->intro),
            'classsections' => $chosen ?? $sections,
            'topic' => (int) $cm->sectionnum,
            'duedate' => (int) $instance->duedate,
            'grade' => (int) $instance->grade,
            'acceptfiles' => $isenabled('file'),
            'accepttext' => $isenabled('onlinetext'),
            'opens' => (int) $instance->allowsubmissionsfromdate,
            'closes' => (int) $instance->cutoffdate,
            'resubmit' => $instance->maxattempts != 1,
            'holdgrades' => (bool) $instance->markingworkflow,
            'gradecat' => (int) $DB->get_field('grade_items', 'categoryid', [
                'itemtype' => 'mod', 'itemmodule' => 'assign', 'iteminstance' => $instance->id, 'itemnumber' => 0,
            ]),
            'sectiondates' => self::get_section_dates((int) $instance->id),
            'published' => (bool) $cm->visible,
            'iseditable' => self::knows_all_plugins($assign),
            // A new maximum would change the meaning of grades that were already given. Core's form asks what to do with them.
            'isgradelocked' => $hasgrades || $instance->grade <= 0,
            'isplain' => plain_text::is_plain($instance->intro) && !str_contains($instance->intro, '@@PLUGINFILE@@'),
            'hasownrules' => $chosen === null,
            'hasothertypes' => (bool) $instance->nosubmissions,
        ];
    }

    /**
     * Deadlines of class sections that have one of their own.
     *
     * @param int $assignid
     * @return int[] Times keyed by group id.
     */
    public static function get_section_dates(int $assignid): array {
        global $DB;

        return array_map('intval', $DB->get_records_select_menu(
            'assign_overrides',
            'assignid = ? AND groupid IS NOT NULL AND duedate IS NOT NULL',
            [$assignid],
            'sortorder',
            'groupid, duedate',
        ));
    }

    /**
     * Changes an assignment and leaves every setting that is not in the short form as it was.
     *
     * @param \cm_info $cm
     * @param \stdClass $data As for create().
     */
    public static function update(\cm_info $cm, \stdClass $data): void {
        $course = $cm->get_course();
        require_capability('moodle/course:manageactivities', $cm->context);
        require_capability('mod/assign:addinstance', $cm->context);
        $current = self::read($cm);
        if (!$current->iseditable) {
            throw new \moodle_exception('error_fullform', 'local_netib');
        }

        // Starts from everything that core's full form would load, and changes only what differs.
        $assign = new \assign($cm->context, $cm, $course);
        [$record, , , $module] = get_moduleinfo_data($cm->get_course_module_record(true), $course);
        foreach (self::get_plugin_settings($assign) as $name => $value) {
            $module->$name = $value;
        }
        $draftid = 0;
        file_prepare_draft_area(
            $draftid,
            $cm->context->id,
            'mod_assign',
            ASSIGN_INTROATTACHMENT_FILEAREA,
            0,
            ['subdirs' => 0],
        );
        $module->introattachments = $data->attachments ?? $draftid;

        $module->name = trim($data->name);
        if ($current->isplain && trim($data->instructions) !== $current->instructions) {
            $module->introeditor['text'] = plain_text::to_html($data->instructions);
            $module->introeditor['format'] = FORMAT_HTML;
        }
        $module->duedate = $data->duedate;
        $module->allowsubmissionsfromdate = $data->opens;
        $module->cutoffdate = $data->closes;
        if (!$current->isgradelocked) {
            $module->grade = $data->grade;
        }
        if ((bool) $data->resubmit !== $current->resubmit) {
            $module->maxattempts = $data->resubmit ? ASSIGN_UNLIMITED_ATTEMPTS : 1;
            $module->attemptreopenmethod = ASSIGN_ATTEMPT_REOPEN_METHOD_MANUAL;
        }
        if ((bool) $data->holdgrades !== $current->holdgrades) {
            $module->markingworkflow = (int) $data->holdgrades;
        }
        if (!empty($data->gradecat) && $data->gradecat != $current->gradecat) {
            $module->gradecat = $data->gradecat;
        }
        foreach (['acceptfiles' => 'file', 'accepttext' => 'onlinetext'] as $field => $type) {
            if ((bool) $data->$field !== $current->$field) {
                $module->{"assignsubmission_{$type}_enabled"} = (int) $data->$field;
                if ($type === 'file' && $data->$field) {
                    foreach (self::get_file_settings() as $name => $value) {
                        $module->$name = $value;
                    }
                }
            }
        }
        $sections = self::get_class_sections($course->id);
        $moved = array_diff($data->classsections, $current->classsections)
            + array_diff($current->classsections, $data->classsections);
        if (!$current->hasownrules && $moved) {
            $module->availabilityconditionsjson = self::sections_to_availability($sections, $data->classsections);
        }
        $module->visible = (int) $data->published;

        update_moduleinfo($record, $module, $course, null);
        if ($data->topic != $current->topic) {
            $target = get_fast_modinfo($course)->get_section_info($data->topic, MUST_EXIST);
            \core_courseformat\formatactions::cm($course)->move_end_section($cm->id, $target->id);
        }
        self::save_section_dates($cm->id, $data->sectiondates ?? []);
    }

    /**
     * Copies an assignment as an unpublished draft for the teacher to finish.
     *
     * @param \cm_info $cm
     * @return int Course module id of the copy.
     */
    public static function duplicate(\cm_info $cm): int {
        $course = $cm->get_course();
        self::require_can_create($course);
        require_capability('moodle/backup:backuptargetimport', $cm->context);
        $actions = \core_courseformat\formatactions::cm($course);
        $copy = $actions->duplicate($cm->id);
        $actions->set_visibility($copy->id, 0);
        return (int) $copy->id;
    }

    /**
     * Shows an assignment to students, or hides it.
     *
     * @param \cm_info $cm
     * @param bool $published
     */
    public static function publish(\cm_info $cm, bool $published): void {
        require_all_capabilities(['moodle/course:manageactivities', 'moodle/course:activityvisibility'], $cm->context);
        \core_courseformat\formatactions::cm($cm->get_course())->set_visibility($cm->id, (int) $published);
    }

    /**
     * Settings of the file submissions of new homework: photographs of twenty pages, any type, the site's own size limit.
     *
     * @return array
     */
    private static function get_file_settings(): array {
        return [
            'assignsubmission_file_maxfiles' => min(20, (int) get_config('assignsubmission_file', 'maxfiles') ?: 20),
            'assignsubmission_file_maxsizebytes' => 0,
            'assignsubmission_file_filetypes' => '',
        ];
    }

    /**
     * Whether the settings of all enabled plugins can be carried over.
     *
     * @param \assign $assign
     * @return bool
     */
    private static function knows_all_plugins(\assign $assign): bool {
        $all = ['assignsubmission' => $assign->get_submission_plugins(), 'assignfeedback' => $assign->get_feedback_plugins()];
        foreach ($all as $subtype => $plugins) {
            foreach ($plugins as $plugin) {
                if ($plugin->is_enabled() && !in_array($plugin->get_type(), self::PLUGINS[$subtype], true)) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * Current plugin settings under the names that core's form uses.
     *
     * @param \assign $assign
     * @return array
     */
    private static function get_plugin_settings(\assign $assign): array {
        $settings = [];
        $all = ['assignsubmission' => $assign->get_submission_plugins(), 'assignfeedback' => $assign->get_feedback_plugins()];
        foreach ($all as $subtype => $plugins) {
            foreach ($plugins as $plugin) {
                // The stored setting. For some plugins is_enabled() answers for the whole site.
                $settings["{$subtype}_{$plugin->get_type()}_enabled"] = (int) $plugin->get_config('enabled');
            }
        }
        $value = static fn(string $subtype, string $type, string $name) => ($subtype === 'submission'
            ? $assign->get_submission_plugin_by_type($type) : $assign->get_feedback_plugin_by_type($type))?->get_config($name);
        return $settings + [
            'assignsubmission_file_maxfiles' => $value('submission', 'file', 'maxfilesubmissions'),
            'assignsubmission_file_maxsizebytes' => $value('submission', 'file', 'maxsubmissionsizebytes'),
            'assignsubmission_file_filetypes' => $value('submission', 'file', 'filetypeslist'),
            'assignsubmission_onlinetext_wordlimit' => $value('submission', 'onlinetext', 'wordlimit'),
            'assignsubmission_onlinetext_wordlimit_enabled' => $value('submission', 'onlinetext', 'wordlimitenabled'),
            'assignfeedback_comments_commentinline' => $value('feedback', 'comments', 'commentinline'),
        ];
    }

    /**
     * Access rule for some of the sections, in the form of Moodle's "restrict access". None when everybody gets the work.
     *
     * @param string[] $sections All sections, keyed by group id.
     * @param int[] $chosen
     * @return string|null
     */
    private static function sections_to_availability(array $sections, array $chosen): ?string {
        $chosen = array_values(array_intersect(array_keys($sections), $chosen));
        if (!$chosen || count($chosen) === count($sections)) {
            return null;
        }
        return json_encode(\core_availability\tree::get_root_json(
            array_map(static fn($id) => \availability_group\condition::get_json($id), $chosen),
            \core_availability\tree::OP_OR,
            false,
        ));
    }

    /**
     * Sections in an access rule that this class wrote.
     *
     * @param string|null $availability
     * @param int[] $sections All sections.
     * @return int[]|null Null when the rule says something else, which only the full form can show.
     */
    private static function availability_to_sections(?string $availability, array $sections): ?array {
        $rule = json_decode((string) $availability);
        if (!$rule || empty($rule->c)) {
            return $sections;
        }
        $groups = array_filter($rule->c, static fn($condition) => ($condition->type ?? '') === 'group' && isset($condition->id));
        if (count($groups) !== count($rule->c) || ($rule->op !== \core_availability\tree::OP_OR && count($groups) > 1)) {
            return null;
        }
        return array_map(static fn($condition) => (int) $condition->id, array_values($groups));
    }

    /**
     * Gives sections their own due dates, as Moodle group overrides. Other parts of an existing override are kept.
     *
     * @param int $cmid
     * @param int[] $dates Due dates keyed by group id. 0 for the usual date.
     */
    private static function save_section_dates(int $cmid, array $dates): void {
        global $DB;

        [$course, $cm] = get_course_and_cm_from_cmid($cmid, 'assign');
        $assign = $DB->get_record('assign', ['id' => $cm->instance], '*', MUST_EXIST);
        $current = [];
        foreach ($DB->get_records_select('assign_overrides', 'assignid = ? AND groupid IS NOT NULL', [$assign->id]) as $override) {
            $current[$override->groupid] = $override;
        }
        $manager = new \mod_assign\override_manager($assign, $cm->context);
        foreach (array_intersect_key($dates, self::get_class_sections($course->id)) as $groupid => $duedate) {
            $override = $current[$groupid] ?? null;
            // The usual date is not an exception.
            $duedate = $duedate == $assign->duedate ? 0 : $duedate;
            if ((int) ($override->duedate ?? 0) === (int) $duedate) {
                continue;
            }
            $manager->require_manage_capability();
            $rest = array_filter(
                ['cutoffdate' => $override->cutoffdate ?? null,
                    'allowsubmissionsfromdate' => $override->allowsubmissionsfromdate ?? null,
                    'timelimit' => $override->timelimit ?? null],
                static fn($value) => $value !== null,
            );
            if (!$duedate && !$rest) {
                $manager->delete_overrides_by_id([$override->id]);
                continue;
            }
            $manager->save_overrides([
                ($override ? ['id' => $override->id] : [])
                    + ['groupid' => $groupid, 'duedate' => $duedate ?: null]
                    + $rest + ['cutoffdate' => null, 'allowsubmissionsfromdate' => null, 'timelimit' => null],
            ]);
        }
    }
}
