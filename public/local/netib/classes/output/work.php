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
use local_netib\local\kept_work;
use local_netib\local\links;
use local_netib\local\student_work;
use local_netib\local\work_state;

/**
 * One assignment as its student sees it.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class work implements \core\output\renderable, \core\output\templatable {
    /**
     * Constructor.
     *
     * @param \assign $assign
     * @param handin $handin
     * @param int $now Current time.
     * @param bool $ispreview A teacher looks at the student's page.
     * @param bool $isdone The student has just handed in.
     * @param string[] $errors Messages about the last action.
     */
    public function __construct(
        /** @var \assign The assignment. */
        private readonly \assign $assign,
        /** @var handin The student's work. */
        private readonly handin $handin,
        /** @var int Current time. */
        private readonly int $now,
        /** @var bool A teacher looks at the student's page. */
        private readonly bool $ispreview = false,
        /** @var bool The student has just handed in. */
        private readonly bool $isdone = false,
        /** @var string[] Messages about the last action. */
        private readonly array $errors = [],
    ) {
    }

    #[\Override]
    public function export_for_template(\core\output\renderer_base $output): array {
        global $CFG, $USER;

        $cm = $this->assign->get_course_module();
        $course = $this->assign->get_course();
        $context = $this->assign->get_context();
        $instance = $this->assign->get_instance($this->ispreview ? null : $USER->id);
        $submission = $this->ispreview ? null : $this->handin->get_submission();
        $item = $this->ispreview ? null : (new student_work([$course->id => $course], $this->now))->find($cm->id);
        $state = $item->state ?? $this->get_preview_state($instance);

        require_once($CFG->dirroot . '/course/lib.php');
        $canedit = !$this->ispreview && $this->handin->can_edit();
        $attempts = $this->ispreview ? [] : $this->export_attempts($submission, $item);
        $latest = array_shift($attempts);
        $ishandedin = in_array($state->status, [work_state::SUBMITTED, work_state::GRADED], true);

        $assignmentsurl = (new \core\url('/local/netib/assignments.php', ['course' => $course->id]))->out(false);
        $canwrite = !$this->ispreview && \local_netib\local\contact::can_write_to_teachers($course);

        return [
            'cmid' => $cm->id,
            'name' => format_string($instance->name, true, ['context' => $context, 'escape' => false]),
            'coursename' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
            'courseurl' => links::course($course->id)->out(false),
            'backurl' => $this->ispreview
                ? (new \core\url('/local/netib/grading.php', ['id' => $cm->id]))->out(false)
                : $assignmentsurl,
            'assignmentsurl' => $assignmentsurl,
            'steps' => $this->ispreview ? null : parts::steps(new \local_netib\local\outline($course), (int) $cm->id),
            'contacturl' => $canwrite ? links::contact($course->id, $cm->id)->out(false) : null,
            'feedbackurl' => $canwrite ? links::contact($course->id, $cm->id, ['topic' => 'feedback'])->out(false) : null,
            'teachers' => parts::teachers($course),
            'ispreview' => $this->ispreview,
            'due' => $state->duedate ? work_presenter::moment($state->duedate) : '',
            // Time left matters while there is something to hand in; after that it only worries people.
            'distance' => $state->duedate && $state->is_outstanding() && $state->status !== work_state::RETURNED
                ? work_presenter::distance($state->duedate, $this->now) : '',
            'closes' => $state->closes && $state->closes != $state->duedate && $state->accepting
                ? work_presenter::moment($state->closes) : '',
            'opens' => $state->status === work_state::NOTOPEN
                ? work_presenter::moment((int) $instance->allowsubmissionsfromdate) : '',
            'points' => $instance->grade > 0 ? format_float($instance->grade, 2, true, true) : '',
            'status' => work_presenter::status($state),
            'errors' => $this->errors,
            'haserrors' => (bool) $this->errors,
            'instructions' => $this->assign->show_intro() ? format_module_intro('assign', $instance, $cm->id, false) : '',
            'attachments' => $attachments = $this->export_attachments(),
            'hasattachments' => (bool) $attachments,
            'done' => $this->isdone && $ishandedin ? $this->export_confirmation($submission) : null,
            'form' => $canedit ? $this->export_form($submission) : null,
            'kept' => $this->ispreview ? null : $this->export_kept($submission),
            'latest' => $canedit && !$ishandedin ? null : $latest,
            'result' => $latest['result'] ?? null,
            // What to improve comes before the form of the new attempt.
            'returned' => $canedit && $attempts ? $attempts[0] : null,
            'attempts' => $attempts,
            'hasattempts' => (bool) $attempts,
            'isclosed' => $state->status === work_state::MISSING,
            'details' => $this->export_details($instance, $submission),
            'classicurl' => (new \core\url('/mod/assign/view.php', ['id' => $cm->id, 'classic' => 1]))->out(false),
        ];
    }

    /**
     * The state that a student without any work would see.
     *
     * @param \stdClass $instance
     * @return work_state
     */
    private function get_preview_state(\stdClass $instance): work_state {
        return work_state::decide((object) [
            'opens' => (int) $instance->allowsubmissionsfromdate,
            'duedate' => (int) $instance->duedate,
            'closes' => (int) $instance->cutoffdate,
            'locked' => false,
        ], null, false, false, $this->now, (bool) $instance->nosubmissions);
    }

    /**
     * Worksheets that the teacher attached.
     *
     * @return array
     */
    private function export_attachments(): array {
        global $USER;
        if (!$this->assign->should_provide_intro_attachments($USER->id)) {
            return [];
        }
        return attempt_presenter::files(get_file_storage()->get_area_files(
            $this->assign->get_context()->id,
            'mod_assign',
            ASSIGN_INTROATTACHMENT_FILEAREA,
            0,
            'filename',
            false,
        ));
    }

    /**
     * What a student wants to be sure of after handing in, read back from the database.
     *
     * @param \stdClass $submission
     * @return array
     */
    private function export_confirmation(\stdClass $submission): array {
        $files = count($this->handin->get_files($submission));
        return [
            'time' => userdate($submission->timemodified, get_string('strftimereceived', 'local_netib')),
            'files' => $files,
            'hasanswer' => trim(strip_tags($this->handin->get_answer_html($submission))) !== '',
            'attempt' => $submission->attemptnumber + 1,
            'assignmentsurl' => (new \core\url('/local/netib/assignments.php'))->out(false),
        ];
    }

    /**
     * What the hand-in script needs to keep unsent work on this device, and to recognise what has arrived since.
     *
     * @param \stdClass|null $submission
     * @return array
     */
    private function export_kept(?\stdClass $submission): array {
        global $USER;
        return [
            'user' => $USER->id,
            'place' => $this->assign->get_course_module()->id,
            'secret' => kept_work::get_secret($USER->id),
            'hashes' => json_encode(array_values(array_map(
                static fn($file) => $file->get_contenthash(),
                $this->handin->get_files($submission),
            ))),
            'answer' => $this->handin->get_answer_text(),
            'strings' => json_encode([
                'typedanswer' => get_string('typedanswer', 'local_netib'),
                'kept_leftover' => get_string('kept_leftover', 'local_netib'),
                'kept_add' => get_string('kept_add', 'local_netib'),
                'kept_delete' => get_string('kept_delete', 'local_netib'),
            ]),
        ];
    }

    /**
     * The form for handing in.
     *
     * @param \stdClass|null $submission
     * @return array
     */
    private function export_form(?\stdClass $submission): array {
        $rules = $this->handin->get_file_rules();
        $draftid = $rules ? $this->handin->prepare_draft() : 0;
        $pages = [];
        foreach (array_values($this->handin->get_draft_files($draftid)) as $index => $file) {
            $url = \core\url::make_draftfile_url($draftid, '/', $file->get_filename());
            $pages[] = attempt_presenter::file($file, $index, $url) + ['hash' => $file->get_contenthash()];
        }
        $extensions = $rules->extensions ?? [];
        $hasdrafts = (bool) $this->assign->get_instance()->submissiondrafts;
        $strings = [];
        foreach (
            ['page_number', 'state_waiting', 'state_uploading', 'state_arrived', 'state_failed', 'state_preparing',
            'photo_unreadable',
                'error_toolarge', 'error_toomanyfiles', 'error_unfinished', 'error_offline', 'error_loggedout', 'error_empty',
                'confirm_removepage', 'savestate_saving', 'savestate_saved', 'savestate_unsaved', 'savestate_uploading',
                'savestate_failed', 'savestate_submitting', 'savestate_ready', 'status_draft', 'savestate_kept',
                'savestate_failedkept', 'savestate_readykept', 'state_failedkept', 'state_saved', 'error_loggedout_kept',
                'loginagain'] as $key
        ) {
            $strings[$key] = get_string($key, 'local_netib', '{a}');
        }

        return [
            'sesskey' => sesskey(),
            'draftid' => $draftid,
            'attempt' => $submission->attemptnumber ?? 0,
            'acceptsfiles' => (bool) $rules,
            // The camera makes JPEG files, so it is offered only where those are accepted.
            'acceptsphotos' => $rules && (!$extensions || in_array('.jpg', $extensions)),
            'accept' => implode(',', $extensions),
            'maxfiles' => $rules->maxfiles ?? 0,
            'maxbytes' => $rules->maxbytes ?? 0,
            'limits' => $rules ? get_string($rules->maxfiles > 0 ? 'filelimits' : 'filelimitsize', 'local_netib', [
                'count' => $rules->maxfiles,
                'size' => display_size($rules->maxbytes, 0),
            ]) : '',
            'types' => $extensions ? implode(', ', $extensions) : '',
            'pages' => $pages,
            'acceptstext' => $this->handin->accepts_text(),
            'text' => $text = $this->handin->accepts_text() ? $this->handin->get_answer_text() : '',
            'opentext' => $text !== '' || !$rules,
            'hasdrafts' => $hasdrafts,
            'savedat' => $submission && $submission->status === ASSIGN_SUBMISSION_STATUS_DRAFT
                ? userdate($submission->timemodified, get_string('strftimemoment', 'local_netib')) : '',
            'strings' => json_encode($strings),
            'newsheet' => ['name' => '', 'label' => '', 'isimage' => true],
        ];
    }

    /**
     * Every attempt that was handed in, the latest first, with the feedback the student may see.
     *
     * @param \stdClass|null $latest
     * @param \stdClass $item From student_work, which decides whether the latest attempt has a grade.
     * @return array
     */
    private function export_attempts(?\stdClass $latest, \stdClass $item): array {
        global $CFG, $DB, $USER;
        require_once($CFG->libdir . '/gradelib.php');

        $instance = $this->assign->get_instance();
        $grades = $DB->get_records(
            'assign_grades',
            ['assignment' => $instance->id, 'userid' => $USER->id],
            '',
            'attemptnumber, id, grade, grader, timemodified, assignment, userid',
        );
        $book = grade_get_grades($this->assign->get_course()->id, 'mod', 'assign', $instance->id, $USER->id);
        $ishidden = !empty($book->items[0]->grades[$USER->id]->hidden);
        $released = !$instance->markingworkflow
            || $this->assign->get_grading_status($USER->id) === ASSIGN_MARKING_WORKFLOW_STATE_RELEASED;

        $submissions = array_reverse($this->assign->get_all_submissions($USER->id));
        if (!$submissions && $item->grade !== null) {
            // Graded without anything handed in, for example an oral test.
            $submissions = [(object) [
                'id' => 0, 'attemptnumber' => 0, 'status' => ASSIGN_SUBMISSION_STATUS_NEW, 'timemodified' => 0,
            ]];
        }
        $attempts = [];
        foreach ($submissions as $submission) {
            $islatest = !$latest || $submission->attemptnumber == $latest->attemptnumber;
            $grade = $grades[$submission->attemptnumber] ?? null;
            $isvisible = !$ishidden && ($released || !$islatest);
            $score = $islatest ? $item->grade
                : ($isvisible && $grade ? attempt_presenter::grade($this->assign, (float) $grade->grade) : null);
            $feedback = attempt_presenter::feedback($this->assign, $isvisible ? $grade : null, true);
            $isnew = in_array($submission->status, [ASSIGN_SUBMISSION_STATUS_NEW, ASSIGN_SUBMISSION_STATUS_REOPENED], true);
            $attempts[] = [
                'number' => $submission->attemptnumber + 1,
                'time' => $isnew ? '' : work_presenter::moment($submission->timemodified),
                'files' => $files = attempt_presenter::files($this->handin->get_files($submission)),
                'hasfiles' => (bool) $files,
                'answer' => attempt_presenter::answer($this->assign, $submission),
                'result' => $score !== null || $feedback['hasany'] ? $feedback + ['score' => $score] : null,
            ];
        }
        return $attempts;
    }

    /**
     * Facts that few students need.
     *
     * @param \stdClass $instance
     * @param \stdClass|null $submission
     * @return array
     */
    private function export_details(\stdClass $instance, ?\stdClass $submission): array {
        $rows = [];
        $add = static function (string $key, string $value) use (&$rows): void {
            if ($value !== '') {
                $rows[] = ['label' => get_string("detail_$key", 'local_netib'), 'value' => $value];
            }
        };
        $attempt = ($submission->attemptnumber ?? 0) + 1;
        $add('attempt', $instance->maxattempts > 0
            ? get_string('attemptof', 'local_netib', ['number' => $attempt, 'all' => $instance->maxattempts]) : (string) $attempt);
        $opened = (int) $instance->allowsubmissionsfromdate;
        $add('opened', $opened ? work_presenter::moment($opened) : '');
        $add('closes', $instance->cutoffdate ? work_presenter::moment((int) $instance->cutoffdate) : get_string('never'));
        $add('changed', $submission && $submission->status !== ASSIGN_SUBMISSION_STATUS_NEW
            ? work_presenter::moment((int) $submission->timemodified) : '');
        return $rows;
    }
}
