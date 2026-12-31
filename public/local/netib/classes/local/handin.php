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
require_once($CFG->dirroot . '/mod/assign/locallib.php');

/**
 * The current user's own work on one assignment: pages, typed answer, saving and handing in.
 *
 * Files travel through Moodle's draft area and are saved by the assignment's own code. The order of the pages is kept in the
 * file names (01-..., 02-...), so every other part of Moodle shows them in the same order.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class handin {
    /** Submission plugins that this page can show. Anything else is left to Moodle's own page. */
    private const PLUGINS = ['comments', 'file', 'onlinetext'];

    /**
     * Constructor.
     *
     * @param \assign $assign
     */
    public function __construct(
        /** @var \assign The assignment. */
        private readonly \assign $assign,
    ) {
    }

    /**
     * Whether this page can do everything that the assignment asks for.
     *
     * @return bool False when the student needs Moodle's own page.
     */
    public function is_supported(): bool {
        $instance = $this->assign->get_instance();
        if ($instance->teamsubmission || $instance->requiresubmissionstatement || $instance->timelimit) {
            return false;
        }
        foreach ($this->assign->get_submission_plugins() as $plugin) {
            if ($plugin->is_enabled() && $plugin->is_visible() && !in_array($plugin->get_type(), self::PLUGINS, true)) {
                return false;
            }
        }
        // An answer formatted in Moodle's editor would lose its formatting in a plain text box.
        return !$this->can_edit() || plain_text::is_plain($this->get_answer_html($this->get_submission()));
    }

    /**
     * The latest attempt.
     *
     * @return \stdClass|null
     */
    public function get_submission(): ?\stdClass {
        global $USER;
        return $this->assign->get_user_submission($USER->id, false) ?: null;
    }

    /**
     * Whether the student can change their work now.
     *
     * @return bool
     */
    public function can_edit(): bool {
        global $USER;
        return !$this->assign->get_instance()->nosubmissions && $this->assign->can_edit_submission($USER->id);
    }

    /**
     * What the teacher accepts.
     *
     * @return \stdClass|null maxfiles, maxbytes and extensions (empty for any), or null when files are not accepted.
     */
    public function get_file_rules(): ?\stdClass {
        global $CFG;

        $plugin = $this->assign->get_submission_plugin_by_type('file');
        if (!$plugin || !$plugin->is_enabled() || !$plugin->is_visible()) {
            return null;
        }
        $util = new \core_form\filetypes_util();
        $types = $util->normalize_file_types((string) $plugin->get_config('filetypeslist'));
        return (object) [
            'maxfiles' => (int) $plugin->get_config('maxfilesubmissions'),
            'maxbytes' => (int) get_user_max_upload_file_size(
                $this->assign->get_context(),
                $CFG->maxbytes,
                $this->assign->get_course()->maxbytes,
                (int) $plugin->get_config('maxsubmissionsizebytes') ?: (int) get_config('assignsubmission_file', 'maxbytes'),
            ),
            'extensions' => in_array('*', $types) ? [] : array_values($util->expand($types)),
        ];
    }

    /**
     * Whether a typed answer is accepted.
     *
     * @return bool
     */
    public function accepts_text(): bool {
        $plugin = $this->assign->get_submission_plugin_by_type('onlinetext');
        return $plugin && $plugin->is_enabled() && $plugin->is_visible();
    }

    /**
     * Files of an attempt, in page order.
     *
     * @param \stdClass|null $submission
     * @return \stored_file[]
     */
    public function get_files(?\stdClass $submission): array {
        return $submission ? uploads::area_files(
            $this->assign->get_context()->id,
            'assignsubmission_file',
            ASSIGNSUBMISSION_FILE_FILEAREA,
            $submission->id,
        ) : [];
    }

    /**
     * Typed answer of an attempt as HTML.
     *
     * @param \stdClass|null $submission
     * @return string
     */
    public function get_answer_html(?\stdClass $submission): string {
        global $DB;
        return $submission ? (string) $DB->get_field(
            'assignsubmission_onlinetext',
            'onlinetext',
            ['submission' => $submission->id],
        ) : '';
    }

    /**
     * Typed answer of the latest attempt for a plain text box.
     *
     * @return string
     */
    public function get_answer_text(): string {
        return plain_text::from_html($this->get_answer_html($this->get_submission()));
    }

    /**
     * Copies the saved files to a new draft area for editing.
     *
     * @return int Draft item id.
     */
    public function prepare_draft(): int {
        $draftid = 0;
        file_prepare_draft_area(
            $draftid,
            $this->assign->get_context()->id,
            'assignsubmission_file',
            ASSIGNSUBMISSION_FILE_FILEAREA,
            $this->get_submission()->id ?? null,
            ['subdirs' => 0],
        );
        return $draftid;
    }

    /**
     * Files in the current user's draft area, in page order.
     *
     * @param int $draftid
     * @return \stored_file[] Keyed by file name.
     */
    public function get_draft_files(int $draftid): array {
        return uploads::draft_files($draftid);
    }

    /**
     * Receives one file into the draft area, through the checks of Moodle's own upload code.
     *
     * Sending the same name again replaces the file. A phone that lost the answer can therefore simply try again.
     *
     * @param array $file One entry in the form of $_FILES.
     * @param int $draftid
     * @param string $name Name to save it under.
     * @return string The name it was saved under.
     */
    public function receive(array $file, int $draftid, string $name): string {
        $rules = $this->get_file_rules();
        if (!$rules || !$this->can_edit()) {
            throw new \moodle_exception('error_closed', 'local_netib');
        }
        $others = $this->get_draft_files($draftid);
        unset($others[$name]);
        if ($rules->maxfiles > 0 && count($others) >= $rules->maxfiles) {
            throw new \moodle_exception('error_toomanyfiles', 'local_netib', '', $rules->maxfiles);
        }
        return uploads::receive(
            $file,
            $draftid,
            $name,
            $this->assign->get_context(),
            $rules->maxbytes,
            $rules->extensions,
        );
    }

    /**
     * Saves the work and, if asked, hands it in. Safe to repeat.
     *
     * @param int $draftid
     * @param string[] $order Names of the files to keep, in page order. Others in the draft area are dropped.
     * @param string $text Typed answer.
     * @param bool $submit
     * @param int $attempt Number of the attempt that the student had on screen, counted from 0.
     * @return string[] Error messages. Empty when the server has everything.
     */
    public function save(int $draftid, array $order, string $text, bool $submit, int $attempt): array {
        global $USER;

        $instance = $this->assign->get_instance();
        $lock = \core\lock\lock_config::get_lock_factory('local_netib')->get_lock("handin_{$instance->id}_{$USER->id}", 15);
        if (!$lock) {
            return [get_string('error_busy', 'local_netib')];
        }
        try {
            $submission = $this->get_submission();
            if (($submission->attemptnumber ?? 0) != $attempt) {
                return [get_string('error_otherattempt', 'local_netib')];
            }
            if ($instance->submissiondrafts && ($submission->status ?? '') === ASSIGN_SUBMISSION_STATUS_SUBMITTED) {
                // The second of two clicks, or a retry whose first answer was lost.
                return $submit ? [] : [get_string('error_closed', 'local_netib')];
            }
            if (!$this->can_edit()) {
                return [get_string('error_closed', 'local_netib')];
            }
            if ($error = $this->arrange($draftid, $order)) {
                return [$error];
            }

            $text = trim($text);
            if (!$order && $text === '') {
                if (!$submit && $submission && $submission->status === ASSIGN_SUBMISSION_STATUS_DRAFT) {
                    $this->assign->remove_submission($USER->id);
                    return [];
                }
                return $submit ? [get_string('error_empty', 'local_netib')] : [];
            }

            $data = (object) ['userid' => $USER->id];
            if ($this->get_file_rules()) {
                $data->files_filemanager = $draftid;
            }
            if ($this->accepts_text()) {
                $data->onlinetext_editor = [
                    'text' => plain_text::to_html($text),
                    'format' => FORMAT_HTML,
                    'itemid' => file_get_unused_draft_itemid(),
                ];
            }
            $notices = [];
            if (!$this->assign->save_submission($data, $notices)) {
                return array_map(static fn($notice) => strip_tags((string) $notice), $notices)
                    ?: [get_string('error_notsaved', 'local_netib')];
            }
            if ($submit && $instance->submissiondrafts) {
                $this->assign->submit_for_grading((object) ['userid' => $USER->id], $notices);
            }
            // What counts is what the database says now.
            $saved = $this->get_submission();
            $expected = $submit ? [ASSIGN_SUBMISSION_STATUS_SUBMITTED]
                : [ASSIGN_SUBMISSION_STATUS_SUBMITTED, ASSIGN_SUBMISSION_STATUS_DRAFT];
            return in_array($saved->status ?? '', $expected, true) && count($this->get_files($saved)) === count($order)
                ? [] : [get_string('error_notsaved', 'local_netib')];
        } finally {
            $lock->release();
        }
    }

    /**
     * Gives the files of a draft area names that sort in page order, and drops the files that are not listed.
     *
     * @param int $draftid
     * @param string[] $order
     * @return string An error, or an empty string.
     */
    private function arrange(int $draftid, array $order): string {
        $files = $this->get_draft_files($draftid);
        if (count(array_unique($order)) !== count($order) || array_diff($order, array_keys($files))) {
            return get_string('error_missingpages', 'local_netib');
        }
        $rules = $this->get_file_rules();
        if ($order && (!$rules || ($rules->maxfiles > 0 && count($order) > $rules->maxfiles))) {
            return get_string('error_toomanyfiles', 'local_netib', $rules->maxfiles ?? 0);
        }
        foreach (array_diff_key($files, array_flip($order)) as $file) {
            $file->delete();
        }
        // First out of the way, then to the final name, so that two files can change places.
        $wanted = [];
        foreach (array_values($order) as $index => $name) {
            $wanted[$name] = sprintf('%02d-%s', $index + 1, self::plain_name($name));
        }
        $moving = array_filter($wanted, static fn($new, $old) => $new !== $old, ARRAY_FILTER_USE_BOTH);
        foreach (array_keys($moving) as $index => $name) {
            $files[$name]->rename('/', "moving-$index");
        }
        foreach ($moving as $name => $new) {
            $files[$name]->rename('/', $new);
        }
        return '';
    }

    /**
     * A file name without the page number and the upload key in front of it.
     *
     * @param string $name
     * @return string
     */
    public static function plain_name(string $name): string {
        return preg_replace('~^(\d{2}-|k[a-z0-9]{8}-)+(?=.)~', '', $name);
    }
}
