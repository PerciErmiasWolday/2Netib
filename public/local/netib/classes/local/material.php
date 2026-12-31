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
 * Creates and changes the things a teacher gives a class to read: texts, files and links.
 *
 * They are ordinary pages, files and links of Moodle, made with the same functions as Moodle's own forms.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class material {
    /** Kinds that the short form can make, with the activity each one is. */
    public const TYPES = ['text' => 'page', 'file' => 'resource', 'link' => 'url'];
    /** When a material counts as done. */
    public const TRACKING = [
        'opened' => COMPLETION_TRACKING_AUTOMATIC,
        'marked' => COMPLETION_TRACKING_MANUAL,
        'none' => COMPLETION_TRACKING_NONE,
    ];
    /** Activities that can be copied between courses without anything of a student. */
    public const REUSABLE = ['assign', 'book', 'folder', 'page', 'quiz', 'resource', 'url'];

    /**
     * Whether the current user may add one kind.
     *
     * @param \stdClass $course
     * @param string $type One of TYPES.
     */
    public static function require_can_add(\stdClass $course, string $type): void {
        $context = \core\context\course::instance($course->id);
        require_capability('moodle/course:manageactivities', $context);
        require_capability('mod/' . self::TYPES[$type] . ':addinstance', $context);
    }

    /**
     * Values of a new material.
     *
     * @param \stdClass $course
     * @param string $type
     * @param int $unit
     * @return \stdClass
     */
    public static function get_defaults(\stdClass $course, string $type, int $unit): \stdClass {
        return (object) [
            'type' => $type,
            'name' => '',
            'description' => '',
            'text' => '',
            'address' => '',
            'unit' => $unit,
            'tracking' => $course->enablecompletion ? 'opened' : 'none',
            'published' => true,
            'iseditable' => true,
            'isplain' => true,
        ];
    }

    /**
     * Reads a material for the short form.
     *
     * @param \cm_info $cm
     * @return \stdClass
     */
    public static function read(\cm_info $cm): \stdClass {
        global $DB;

        $record = $DB->get_record($cm->modname, ['id' => $cm->instance], '*', MUST_EXIST);
        $intro = (string) $record->intro;
        $text = (string) ($record->content ?? '');
        $isautomatic = $cm->completion == COMPLETION_TRACKING_AUTOMATIC;
        return (object) [
            'type' => array_search($cm->modname, self::TYPES, true),
            'name' => $cm->name,
            'description' => plain_text::is_plain($intro) ? plain_text::from_html($intro) : '',
            'text' => plain_text::is_plain($text) ? plain_text::from_html($text) : '',
            'address' => $record->externalurl ?? '',
            'unit' => (int) $cm->sectionnum,
            'tracking' => (string) array_search((int) $cm->completion, self::TRACKING),
            'published' => (bool) $cm->visible,
            // What the short form cannot show it must not change: Moodle's own form opens instead.
            'iseditable' => plain_text::is_plain($intro)
                && empty(unserialize_array($record->parameters ?? 'a:0:{}'))
                && ($record->display ?? 0) != RESOURCELIB_DISPLAY_POPUP
                && (!$isautomatic || ($cm->completionview && $cm->completiongradeitemnumber === null)),
            // A text with formatting stays as it is, while its title and place can change here.
            'isplain' => plain_text::is_plain($text),
        ];
    }

    /**
     * What is wrong with the values.
     *
     * @param \stdClass $data
     * @param int $filecount Files in the draft area.
     * @return string[] Messages keyed by field.
     */
    public static function validate(\stdClass $data, int $filecount): array {
        global $CFG;
        require_once($CFG->dirroot . '/mod/url/locallib.php');

        $errors = [];
        if (trim($data->name) === '') {
            $errors['name'] = get_string('error_materialname', 'local_netib');
        } else if (\core_text::strlen(trim($data->name)) > 255) {
            $errors['name'] = get_string('maximumchars', '', 255);
        }
        if ($data->type === 'text' && $data->isplain && trim($data->text) === '') {
            $errors['text'] = get_string('error_materialtext', 'local_netib');
        }
        if ($data->type === 'file' && !$filecount) {
            $errors['files'] = get_string('error_materialfile', 'local_netib');
        }
        if ($data->type === 'link' && (!preg_match('~^https?://~i', $data->address) || !url_appears_valid_url($data->address))) {
            $errors['address'] = get_string('error_materiallink', 'local_netib');
        }
        return $errors;
    }

    /**
     * Saves a new material.
     *
     * @param \stdClass $course
     * @param \stdClass $data
     * @param int $draftid Files, for the kind that has them.
     * @return int Course module id.
     */
    public static function create(\stdClass $course, \stdClass $data, int $draftid = 0): int {
        self::require_can_add($course, $data->type);
        // Moodle would make an empty unit for a number that it does not know.
        get_fast_modinfo($course)->get_section_info($data->unit, MUST_EXIST);
        $module = (object) [
            'modulename' => self::TYPES[$data->type],
            'course' => $course->id,
            'section' => $data->unit,
            'cmidnumber' => '',
            'groupmode' => NOGROUPS,
            'introeditor' => ['text' => '', 'format' => FORMAT_HTML, 'itemid' => 0],
            'display' => RESOURCELIB_DISPLAY_AUTO,
            'printintro' => 1,
            'printlastmodified' => 0,
            'showsize' => 1,
            'showtype' => 1,
            'contentformat' => FORMAT_HTML,
            'page' => ['text' => '', 'format' => FORMAT_HTML, 'itemid' => 0],
        ];
        self::apply($module, $data, $draftid);
        $module->content = $module->page['text'];
        return (int) create_module($module)->coursemodule;
    }

    /**
     * Changes a material.
     *
     * @param \cm_info $cm
     * @param \stdClass $data
     * @param int $draftid Files, for the kind that has them.
     */
    public static function update(\cm_info $cm, \stdClass $data, int $draftid = 0): void {
        global $CFG;
        $course = $cm->get_course();
        require_capability('moodle/course:manageactivities', $cm->context);
        $current = self::read($cm);
        if (!$current->iseditable) {
            throw new \moodle_exception('error_fullform', 'local_netib');
        }
        // Starts from everything that core's full form would load, and changes only what the short form shows.
        [$record, , , $module] = get_moduleinfo_data($cm->get_course_module_record(true), $course);
        foreach (unserialize_array($module->displayoptions ?? 'a:0:{}') ?: [] as $name => $value) {
            $module->$name = $value;
        }
        $itemid = 0;
        if ($data->type === 'text') {
            // Core's own form loads this. Its function to save a page counts on it.
            require_once($CFG->dirroot . '/mod/page/locallib.php');
            $text = file_prepare_draft_area(
                $itemid,
                $cm->context->id,
                'mod_page',
                'content',
                0,
                ['subdirs' => true],
                $module->content,
            );
            $module->page = ['text' => $text, 'format' => $module->contentformat, 'itemid' => $itemid];
        }
        $data->isplain = $current->isplain;
        self::apply($module, $data, $draftid);
        update_moduleinfo($record, $module, $course, null);
        if ($data->unit != $current->unit) {
            $target = get_fast_modinfo($course)->get_section_info($data->unit, MUST_EXIST);
            \core_courseformat\formatactions::cm($course)->move_end_section($cm->id, $target->id);
        }
    }

    /**
     * Puts the values of the short form into the ones of Moodle.
     *
     * @param \stdClass $module
     * @param \stdClass $data
     * @param int $draftid
     */
    private static function apply(\stdClass $module, \stdClass $data, int $draftid): void {
        $module->name = trim($data->name);
        $module->introeditor['text'] = plain_text::to_html($data->description);
        $module->introeditor['format'] = FORMAT_HTML;
        $module->visible = (int) $data->published;
        $module->completion = self::TRACKING[$data->tracking];
        $module->completionview = (int) ($data->tracking === 'opened');
        $module->completionunlocked = 1;
        if ($data->type === 'text' && $data->isplain) {
            $module->page['text'] = plain_text::to_html($data->text);
            $module->page['format'] = FORMAT_HTML;
        } else if ($data->type === 'file') {
            $module->files = $draftid;
        } else if ($data->type === 'link') {
            $module->externalurl = $data->address;
        }
    }

    /**
     * Activities of the teacher's other courses that can be used again.
     *
     * @param \stdClass $course The course that wants them.
     * @param int $sourceid The course to look in.
     * @return \cm_info[]
     */
    public static function get_reusable(\stdClass $course, int $sourceid): array {
        $sources = self::get_sources($course);
        if (!isset($sources[$sourceid])) {
            return [];
        }
        $saved = course_activities::saved($sources[$sourceid]);
        return array_filter(
            get_fast_modinfo($sources[$sourceid])->get_cms(),
            static fn($cm) => isset($saved[$cm->id]) && in_array($cm->modname, self::REUSABLE) && $cm->uservisible,
        );
    }

    /**
     * The courses from which the current user may take material.
     *
     * @param \stdClass $course The course that wants it.
     * @return \stdClass[]
     */
    public static function get_sources(\stdClass $course): array {
        return array_filter(enrol_get_my_courses(), static fn($one) => $one->id != $course->id && has_all_capabilities(
            ['moodle/course:manageactivities', 'moodle/backup:backuptargetimport'],
            \core\context\course::instance($one->id),
        ));
    }

    /**
     * Copies an activity into a unit of another course, without anything of a student, and unpublished.
     *
     * Moodle's import does the work. What one course says about its own class sections means nothing in another, so the copy starts
     * without conditions.
     *
     * @param \cm_info $cm
     * @param \stdClass $course
     * @param int $unit
     * @return int Course module id of the copy.
     */
    public static function reuse(\cm_info $cm, \stdClass $course, int $unit): int {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $context = \core\context\course::instance($course->id);
        require_all_capabilities(['moodle/course:manageactivities', 'moodle/restore:restoretargetimport'], $context);
        if (!isset(self::get_reusable($course, (int) $cm->course)[$cm->id])) {
            throw new \moodle_exception('nopermissions', 'error', '', get_string('reusematerial', 'local_netib'));
        }
        $target = get_fast_modinfo($course)->get_section_info($unit, MUST_EXIST);

        $backup = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $cm->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
        );
        $backupid = $backup->get_backupid();
        $path = $backup->get_plan()->get_basepath();
        $backup->execute_plan();
        $backup->destroy();

        $restore = new \restore_controller(
            $backupid,
            $course->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_CURRENT_ADDING,
        );
        $copyid = 0;
        try {
            if (!$restore->execute_precheck() && !empty($restore->get_precheck_results()['errors'])) {
                throw new \moodle_exception('error_notsaved', 'local_netib');
            }
            $restore->execute_plan();
            foreach ($restore->get_plan()->get_tasks() as $task) {
                if ($task instanceof \restore_activity_task && $task->get_old_contextid() == $cm->context->id) {
                    $copyid = (int) $task->get_moduleid();
                }
            }
        } finally {
            $restore->destroy();
            fulldelete($path);
        }
        if (!$copyid) {
            throw new \moodle_exception('error_notsaved', 'local_netib');
        }
        $DB->set_field('course_modules', 'availability', null, ['id' => $copyid]);
        rebuild_course_cache($course->id, true);
        $actions = \core_courseformat\formatactions::cm($course);
        $actions->set_visibility($copyid, 0);
        $actions->move_end_section($copyid, $target->id);
        return $copyid;
    }
}
