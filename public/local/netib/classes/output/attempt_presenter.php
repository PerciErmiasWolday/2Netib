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

use local_netib\local\handin;
use local_netib\local\rubric;

/**
 * One attempt with its files, answer and feedback, for the student and for the teacher.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class attempt_presenter {
    /**
     * Files as template data. Addresses go through Moodle's own access checks.
     *
     * @param \stored_file[] $files
     * @return array
     */
    public static function files(array $files): array {
        $rows = [];
        foreach (array_values($files) as $index => $file) {
            $url = \core\url::make_pluginfile_url(
                $file->get_contextid(),
                $file->get_component(),
                $file->get_filearea(),
                $file->get_itemid(),
                $file->get_filepath(),
                $file->get_filename(),
            );
            $rows[] = self::file($file, $index, $url);
        }
        return $rows;
    }

    /**
     * One file.
     *
     * @param \stored_file $file
     * @param int $index Position, counted from 0.
     * @param \core\url $url
     * @return array
     */
    public static function file(\stored_file $file, int $index, \core\url $url): array {
        $isimage = $file->is_valid_image();
        return [
            'number' => $index + 1,
            'name' => $file->get_filename(),
            'label' => $isimage ? get_string('page_number', 'local_netib', $index + 1) : handin::plain_name($file->get_filename()),
            'url' => $url->out(false),
            'thumb' => $isimage ? (new \core\url($url, ['preview' => 'bigthumb']))->out(false) : null,
            'isimage' => $isimage,
            'ispdf' => $file->get_mimetype() === 'application/pdf',
            'type' => \core_text::strtoupper(pathinfo($file->get_filename(), PATHINFO_EXTENSION)),
            'size' => display_size($file->get_filesize(), 0),
        ];
    }

    /**
     * Typed answer, filtered and with working file links.
     *
     * @param \assign $assign
     * @param \stdClass|null $submission
     * @return string
     */
    public static function answer(\assign $assign, ?\stdClass $submission): string {
        global $DB;
        $answer = $submission
            ? $DB->get_record('assignsubmission_onlinetext', ['submission' => $submission->id]) : null;
        if (!$answer || trim(strip_tags($answer->onlinetext, '<img><video><audio>')) === '') {
            return '';
        }
        $text = file_rewrite_pluginfile_urls(
            $answer->onlinetext,
            'pluginfile.php',
            $assign->get_context()->id,
            'assignsubmission_onlinetext',
            'submissions_onlinetext',
            $submission->id,
        );
        return format_text($text, $answer->onlineformat, ['context' => $assign->get_context()]);
    }

    /**
     * Comments, files and rubric that belong to a grade. The caller decides whether the reader may see them.
     *
     * @param \assign $assign
     * @param \stdClass|null $grade Row of assign_grades.
     * @param bool $forstudent
     * @return array
     */
    public static function feedback(\assign $assign, ?\stdClass $grade, bool $forstudent): array {
        global $PAGE;

        $result = ['comment' => '', 'files' => [], 'rubric' => [], 'otherresult' => ''];
        if ($grade) {
            $comments = $assign->get_feedback_plugin_by_type('comments');
            if ($comments && $comments->is_enabled() && $comments->is_visible() && !$comments->is_empty($grade)) {
                $result['comment'] = $comments->view($grade);
            }
            $files = [];
            foreach (['file' => 'feedback_files', 'editpdf' => 'download'] as $type => $area) {
                $plugin = $assign->get_feedback_plugin_by_type($type);
                if ($plugin && $plugin->is_enabled() && $plugin->is_visible()) {
                    $files += get_file_storage()->get_area_files(
                        $assign->get_context()->id,
                        "assignfeedback_$type",
                        $area,
                        $grade->id,
                        'filename',
                        false,
                    );
                }
            }
            $result['files'] = self::files($files);
            $controller = $grade->grade >= 0 ? rubric::get_controller($assign) : null;
            if ($controller instanceof \gradingform_rubric_controller) {
                $result['rubric'] = $controller->get_active_instances($grade->id)
                    ? rubric::export($controller, $grade->id, $forstudent) : [];
            } else if ($controller) {
                // Marking guides and other methods bring their own view of a result.
                $result['otherresult'] = $controller->render_grade($PAGE, $grade->id, null, '', !$forstudent);
            }
        }
        $result['hasfiles'] = (bool) $result['files'];
        $result['hasrubric'] = (bool) $result['rubric'];
        $result['hasany'] = $result['comment'] !== '' || $result['files'] || $result['rubric'] || $result['otherresult'] !== '';
        return $result;
    }

    /**
     * An assignment grade with its maximum, or the word of a scale.
     *
     * @param \assign $assign
     * @param float|null $value
     * @return string|null
     */
    public static function grade(\assign $assign, ?float $value): ?string {
        if ($value === null || $value < 0 || !$assign->get_instance()->grade) {
            return null;
        }
        $maximum = $assign->get_instance()->grade;
        return $maximum > 0
            ? format_float($value, 2, true, true) . ' / ' . format_float($maximum, 2, true, true)
            : trim(strip_tags($assign->display_grade($value, false)));
    }
}
