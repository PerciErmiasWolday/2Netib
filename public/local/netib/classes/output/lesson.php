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
use local_netib\local\outline;

/**
 * One lesson as a student reads it.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lesson implements \core\output\renderable, \core\output\templatable {
    /** @var \stdClass Row of the activity. */
    private readonly \stdClass $record;

    /**
     * Constructor.
     *
     * @param \stdClass $course
     * @param \cm_info $cm A page, file or link.
     * @param int $now Current time.
     */
    public function __construct(
        /** @var \stdClass The course. */
        private readonly \stdClass $course,
        /** @var \cm_info The activity. */
        private readonly \cm_info $cm,
        /** @var int Current time. */
        private readonly int $now,
    ) {
        global $DB;
        $this->record = $DB->get_record($cm->modname, ['id' => $cm->instance], '*', MUST_EXIST);
    }

    /**
     * Tells Moodle that the reader opened it, with the function that Moodle's own page uses. Completion follows from that.
     */
    public function record_view(): void {
        global $CFG;
        require_once("$CFG->dirroot/mod/{$this->cm->modname}/lib.php");
        ("{$this->cm->modname}_view")(
            $this->record,
            $this->course,
            $this->cm->get_course_module_record(true),
            $this->cm->context,
        );
    }

    #[\Override]
    public function export_for_template(\core\output\renderer_base $output): array {
        $cm = $this->cm;
        $outline = new outline($this->course);
        $presenter = new item_presenter($this->course, $this->now);
        $item = $outline->get_sequence()[$cm->id] ?? null;
        $unit = $item ? $outline->get_units()[$item->unit] : null;
        $isstudent = \local_netib\local\contact::can_write_to_teachers($this->course);

        // What belongs to the lesson: the homework and quizzes of the same unit.
        $related = array_filter(
            $unit->items ?? [],
            static fn($one) => $one->url && in_array($one->cm->modname, ['assign', 'quiz']),
        );
        $ismanual = $item && $item->done !== null && $cm->completion == COMPLETION_TRACKING_MANUAL;

        return [
            'cmid' => $cm->id,
            'name' => $cm->get_formatted_name(['escape' => false]),
            'type' => item_presenter::type($cm),
            'ishidden' => !$cm->visible,
            'intro' => trim(strip_tags((string) $this->record->intro, '<img><video><audio><iframe>')) === '' ? ''
                : format_module_intro($cm->modname, $this->record, $cm->id, false),
            'steps' => parts::steps($outline, (int) $cm->id),
            'status' => $item && $item->done !== null ? item_presenter::completion_status($item->done) : null,
            'ismanual' => $ismanual,
            'isdone' => $item?->done === true,
            'sesskey' => sesskey(),
            'hasrelated' => (bool) $related,
            'related' => array_map($presenter->row(...), array_values($related)),
            'editurl' => has_capability('moodle/course:manageactivities', $cm->context)
                ? (new \core\url('/local/netib/material.php', ['edit' => $cm->id]))->out(false) : null,
            'contacturl' => $isstudent ? links::contact($this->course->id, (int) $cm->id)->out(false) : null,
        ] + match ($cm->modname) {
            'page' => ['content' => $this->get_text()],
            'resource' => $this->export_files(),
            'url' => $this->export_link(),
        };
    }

    /**
     * The text of a page.
     *
     * @return string HTML.
     */
    private function get_text(): string {
        $text = file_rewrite_pluginfile_urls(
            $this->record->content,
            'pluginfile.php',
            $this->cm->context->id,
            'mod_page',
            'content',
            $this->record->revision,
        );
        return format_text($text, $this->record->contentformat, [
            'noclean' => true, 'overflowdiv' => true, 'context' => $this->cm->context,
        ]);
    }

    /**
     * The files, the main one first.
     *
     * @return array
     */
    private function export_files(): array {
        $files = array_values(get_file_storage()->get_area_files(
            $this->cm->context->id,
            'mod_resource',
            'content',
            0,
            'sortorder DESC, id ASC',
            false,
        ));
        // A small website keeps its pages together: only the main file is meant to be opened.
        if ($files && $files[0]->get_mimetype() === 'text/html') {
            $files = [$files[0]];
        }
        $rows = [];
        foreach ($files as $index => $file) {
            $url = \core\url::make_pluginfile_url(
                $file->get_contextid(),
                'mod_resource',
                'content',
                $this->record->revision,
                $file->get_filepath(),
                $file->get_filename(),
            );
            $type = explode('/', (string) $file->get_mimetype())[0];
            $rows[] = [
                'isvideo' => $type === 'video',
                'isaudio' => $type === 'audio',
                'mimetype' => $file->get_mimetype(),
                'downloadurl' => (new \core\url($url, ['forcedownload' => 1]))->out(false),
            ] + attempt_presenter::file($file, $index, $url);
        }
        return ['files' => $rows, 'hasfiles' => (bool) $rows, 'nofiles' => !$rows];
    }

    /**
     * The address of a link.
     *
     * @return array
     */
    private function export_link(): array {
        global $CFG;
        require_once($CFG->dirroot . '/mod/url/locallib.php');
        $address = trim($this->record->externalurl);
        // Moodle's check lets other schemes pass, and some of those run as a script.
        if (!preg_match('~^https?://~i', $address) || !url_appears_valid_url($address)) {
            return ['badlink' => true];
        }
        $url = html_entity_decode(
            url_get_full_url($this->record, $this->cm->get_course_module_record(true), $this->course),
            ENT_QUOTES,
            'UTF-8',
        );
        return ['link' => ['url' => $url, 'host' => parse_url($url, PHP_URL_HOST) ?: $url]];
    }
}
