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
require_once($CFG->dirroot . '/lib/gradelib.php');

/**
 * Saves a teacher's grade and feedback through Moodle's assignment code, without overwriting what somebody else saved.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class grader {
    /** Longest comment that is offered for reuse. */
    private const REUSABLE_LENGTH = 200;

    /** @var \gradingform_controller|null Advanced grading method, such as a rubric. */
    public readonly ?\gradingform_controller $controller;

    /**
     * Constructor.
     *
     * @param \assign $assign
     */
    public function __construct(
        /** @var \assign The assignment. */
        private readonly \assign $assign,
    ) {
        $this->controller = rubric::get_controller($assign);
    }

    /**
     * Whether the grading page can do everything that this assignment asks for. Moodle's own grader takes the rest.
     *
     * @return bool
     */
    public function is_supported(): bool {
        $instance = $this->assign->get_instance();
        return !$instance->teamsubmission && !$instance->markingallocation && !$this->assign->is_marking()
            && ($instance->markercount ?? 1) + ($instance->optionalmarkercount ?? 0) <= 1
            && (!$this->controller || $this->controller instanceof \gradingform_rubric_controller);
    }

    /**
     * The stored grade of the latest attempt.
     *
     * @param int $userid
     * @return \stdClass|null
     */
    public function get_grade(int $userid): ?\stdClass {
        return $this->assign->get_user_grade($userid, false) ?: null;
    }

    /**
     * The stored comment on a grade.
     *
     * @param \stdClass|null $grade
     * @return \stdClass|null commenttext and commentformat.
     */
    public function get_comment(?\stdClass $grade): ?\stdClass {
        $plugin = $this->get_comment_plugin();
        return $grade && $plugin ? ($plugin->get_feedback_comments($grade->id) ?: null) : null;
    }

    /**
     * The comments plugin, if the assignment uses it.
     *
     * @return \assign_feedback_plugin|null
     */
    public function get_comment_plugin(): ?\assign_feedback_plugin {
        $plugin = $this->assign->get_feedback_plugin_by_type('comments');
        return $plugin && $plugin->is_enabled() && $plugin->is_visible() ? $plugin : null;
    }

    /**
     * Marks what a teacher had on screen. It changes when anybody saves a grade, or the student hands in again.
     *
     * @param int $userid
     * @return string
     */
    public function get_token(int $userid): string {
        $grade = $this->get_grade($userid);
        $submission = $this->assign->get_user_submission($userid, false);
        $flags = $this->assign->get_user_flags($userid, false);
        return sha1(json_encode([
            $submission->attemptnumber ?? 0,
            $submission->status ?? '',
            $submission->timemodified ?? 0,
            $grade ? (float) $grade->grade : null,
            $grade->grader ?? 0,
            $this->get_comment($grade)->commenttext ?? '',
            $flags->workflowstate ?? '',
        ]));
    }

    /**
     * Whether the gradebook or the workflow stops changes to this student's grade.
     *
     * @param int $userid
     * @return bool
     */
    public function is_locked(int $userid): bool {
        return $this->assign->grading_disabled($userid) || $this->assign->grading_locked($userid);
    }

    /**
     * Whether the teacher may return the latest attempt for another one.
     *
     * @param int $userid
     * @return bool
     */
    public function can_return(int $userid): bool {
        $instance = $this->assign->get_instance();
        $submission = $this->assign->get_user_submission($userid, false);
        return $instance->attemptreopenmethod === ASSIGN_ATTEMPT_REOPEN_METHOD_MANUAL
            && $submission && $submission->status === ASSIGN_SUBMISSION_STATUS_SUBMITTED
            && ($instance->maxattempts == ASSIGN_UNLIMITED_ATTEMPTS || $submission->attemptnumber + 1 < $instance->maxattempts);
    }

    /**
     * Saves one student's grade. Safe to repeat.
     *
     * @param int $userid
     * @param \stdClass $input grade (as typed), comment (plain text, or null to leave it), criteria (criterion id => level id),
     *     remarks (criterion id => text), workflowstate (or null), addattempt and token.
     * @return \stdClass error (message or empty) and isconflict.
     */
    public function save(int $userid, \stdClass $input): \stdClass {
        require_capability('mod/assign:grade', $this->assign->get_context());

        $id = $this->assign->get_instance()->id;
        $lock = \core\lock\lock_config::get_lock_factory('local_netib')->get_lock("grade_{$id}_{$userid}", 15);
        if (!$lock) {
            return self::failure(get_string('error_busygrade', 'local_netib'));
        }
        try {
            if ($this->is_locked($userid) && $input->workflowstate === null) {
                return self::failure(get_string('error_gradelocked', 'local_netib'));
            }
            [$value, $error] = $this->parse_grade($input);
            if ($error !== '') {
                return self::failure($error);
            }
            if ($input->token !== $this->get_token($userid)) {
                // The answer to an earlier try may have been lost. Then everything is already as the teacher wants it.
                return $this->is_same($userid, $input, $value) ? self::success()
                    : self::failure(get_string('error_conflict', 'local_netib'), true);
            }

            $grade = $this->get_grade($userid);
            $submission = $this->assign->get_user_submission($userid, false);
            $stored = $this->get_comment($grade);
            $data = (object) [
                'grade' => $value === null ? '' : format_float($value, 5, true, true),
                'attemptnumber' => -1,
                'addattempt' => (int) (!empty($input->addattempt) && $this->can_return($userid)),
                'applytoall' => 0,
                'sendstudentnotifications' => (int) $this->assign->get_instance()->sendstudentnotifications,
                'assignfeedbackcomments_editor' => [
                    'text' => $this->is_comment_unchanged($stored, $input->comment)
                        ? (string) ($stored->commenttext ?? '') : plain_text::to_html($input->comment),
                    'format' => FORMAT_HTML,
                ],
            ];
            if ($input->workflowstate !== null) {
                $data->workflowstate = $input->workflowstate;
            }
            if ($this->controller) {
                $criteria = [];
                foreach ($input->criteria as $criterionid => $levelid) {
                    $criteria[$criterionid] = ['levelid' => $levelid, 'remark' => $input->remarks[$criterionid] ?? ''];
                }
                $data->advancedgrading = ['criteria' => $criteria];
            }
            $this->assign->save_grade($userid, $data);

            // What counts is what the database says now. A returned attempt has moved on, so look at the attempt just graded.
            $attempt = (int) ($submission->attemptnumber ?? 0);
            $saved = $this->assign->get_user_grade($userid, false, $attempt);
            if (!$this->controller && $value !== null && (!$saved || abs($saved->grade - $value) > 0.00001)) {
                return self::failure(get_string('error_gradenotsaved', 'local_netib'));
            }
            return self::success();
        } finally {
            $lock->release();
        }
    }

    /**
     * Shows graded work to students whose grades are held back.
     *
     * @param int[] $userids
     * @return int Number of students whose grade was released.
     */
    public function release(array $userids): int {
        global $DB;
        require_capability('mod/assign:releasegrades', $this->assign->get_context());

        $released = 0;
        foreach ($userids as $userid) {
            $flags = $this->assign->get_user_flags($userid, true);
            $grade = $this->get_grade($userid);
            if (
                !$grade || $grade->grade === null || $grade->grade < 0
                    || $flags->workflowstate === ASSIGN_MARKING_WORKFLOW_STATE_RELEASED
            ) {
                continue;
            }
            $flags->workflowstate = ASSIGN_MARKING_WORKFLOW_STATE_RELEASED;
            $this->assign->update_user_flags($flags);
            \mod_assign\event\workflow_state_updated::create_from_user(
                $this->assign,
                $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST),
                $flags->workflowstate,
            )->trigger();
            $assign = clone $this->assign->get_instance();
            $assign->cmidnumber = $this->assign->get_course_module()->idnumber;
            assign_update_grades($assign, $userid);
            $this->assign->notify_grade_modified($grade, true);
            $released++;
        }
        return $released;
    }

    /**
     * Short comments that this teacher wrote before in the course, the latest first.
     *
     * @param int $limit
     * @return string[]
     */
    public function get_reusable_comments(int $limit = 6): array {
        global $DB, $USER;

        $rows = $DB->get_records_sql(
            "SELECT c.id, c.commenttext
               FROM {assignfeedback_comments} c
               JOIN {assign_grades} g ON g.id = c.grade
               JOIN {assign} a ON a.id = c.assignment
              WHERE a.course = :course AND g.grader = :grader
           ORDER BY g.timemodified DESC, c.id DESC",
            ['course' => $this->assign->get_course()->id, 'grader' => $USER->id],
            0,
            200,
        );
        $counts = [];
        foreach ($rows as $row) {
            $text = plain_text::is_plain((string) $row->commenttext) ? plain_text::from_html($row->commenttext) : '';
            if ($text !== '' && \core_text::strlen($text) <= self::REUSABLE_LENGTH) {
                $counts[$text] = ($counts[$text] ?? 0) + 1;
            }
        }
        // Stable order: equally common comments stay with the latest first.
        arsort($counts);
        return array_map('strval', array_slice(array_keys($counts), 0, $limit));
    }

    /**
     * Reads the typed grade.
     *
     * @param \stdClass $input
     * @return array The value or null for no grade, and an error message or an empty string.
     */
    private function parse_grade(\stdClass $input): array {
        $maximum = $this->assign->get_instance()->grade;
        if ($this->controller) {
            $chosen = array_filter($input->criteria);
            return [null, count($chosen) === count($this->controller->get_definition()->rubric_criteria)
                ? '' : get_string('error_rubricincomplete', 'local_netib')];
        }
        $typed = trim((string) $input->grade);
        if ($typed === '' || !$maximum || ($maximum < 0 && $typed === '-1')) {
            return [null, ''];
        }
        // Accepts 7.5 and 7,5 whatever the language.
        $number = str_replace(',', '.', $typed);
        $limit = $maximum > 0 ? $maximum : count(make_grades_menu($maximum));
        if (!is_numeric($number) || $number < 0 || $number > $limit) {
            return [null, get_string('error_graderange', 'local_netib', format_float($limit, 2, true, true))];
        }
        return [(float) $number, ''];
    }

    /**
     * Whether the comment in the text box says the same as the stored one.
     *
     * @param \stdClass|null $stored
     * @param string|null $typed Null when the text box was not shown.
     * @return bool
     */
    private function is_comment_unchanged(?\stdClass $stored, ?string $typed): bool {
        return $typed === null
            || plain_text::from_html($stored->commenttext ?? '') === trim(str_replace("\r\n", "\n", $typed));
    }

    /**
     * Whether the same teacher already saved exactly this.
     *
     * @param int $userid
     * @param \stdClass $input
     * @param float|null $value
     * @return bool
     */
    private function is_same(int $userid, \stdClass $input, ?float $value): bool {
        global $USER;

        $submission = $this->assign->get_user_submission($userid, false);
        $grade = $this->get_grade($userid);
        if (!empty($input->addattempt)) {
            // The first try returned the work: compare with the attempt before the new one.
            $isreturned = ($submission->status ?? '') === ASSIGN_SUBMISSION_STATUS_REOPENED;
            $grade = $isreturned ? $this->assign->get_user_grade($userid, false, $submission->attemptnumber - 1) : null;
        }
        if (!$grade || $grade->grader != $USER->id || !$this->is_comment_unchanged($this->get_comment($grade), $input->comment)) {
            return false;
        }
        if ($this->controller) {
            foreach (rubric::export($this->controller, $grade->id, false) as $criterion) {
                if (($criterion['chosen']['id'] ?? 0) != ($input->criteria[$criterion['id']] ?? 0)) {
                    return false;
                }
            }
            return true;
        }
        $stored = $grade->grade !== null && $grade->grade >= 0 ? (float) $grade->grade : null;
        return $stored === $value || ($stored !== null && $value !== null && abs($stored - $value) < 0.00001);
    }

    /**
     * A refusal.
     *
     * @param string $message
     * @param bool $isconflict
     * @return \stdClass
     */
    private static function failure(string $message, bool $isconflict = false): \stdClass {
        return (object) ['error' => $message, 'isconflict' => $isconflict];
    }

    /**
     * A success.
     *
     * @return \stdClass
     */
    private static function success(): \stdClass {
        return (object) ['error' => '', 'isconflict' => false];
    }
}
