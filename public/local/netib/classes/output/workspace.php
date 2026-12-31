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

use local_netib\local\grader;
use local_netib\local\handin;
use local_netib\local\plain_text;
use local_netib\local\roster;
use local_netib\local\rubric;
use local_netib\local\scope;

/**
 * One student's work beside the grade and feedback for it.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workspace implements \core\output\renderable, \core\output\templatable {
    /**
     * Constructor.
     *
     * @param \assign $assign
     * @param grader $grader
     * @param roster $roster
     * @param scope $scope
     * @param string $show Filter that "next" stays in.
     * @param int $userid The student.
     * @param int|null $attempt An earlier attempt to look at, counted from 0.
     * @param \stdClass|null $input What the teacher sent and the server refused.
     * @param string $error Why.
     */
    public function __construct(
        /** @var \assign The assignment. */
        private readonly \assign $assign,
        /** @var grader Saves grades. */
        private readonly grader $grader,
        /** @var roster Students in scope. */
        private readonly roster $roster,
        /** @var scope Sections in view. */
        private readonly scope $scope,
        /** @var string Filter that "next" stays in. */
        private readonly string $show,
        /** @var int The student. */
        private readonly int $userid,
        /** @var int|null An earlier attempt to look at. */
        private readonly ?int $attempt = null,
        /** @var \stdClass|null What the teacher sent and the server refused. */
        private readonly ?\stdClass $input = null,
        /** @var string Why. */
        private readonly string $error = '',
    ) {
    }

    #[\Override]
    public function export_for_template(\core\output\renderer_base $output): array {
        global $DB;

        $cm = $this->assign->get_course_module();
        $course = $this->assign->get_course();
        $context = $this->assign->get_context();
        $instance = $this->assign->get_instance();
        $student = $this->roster->students[$this->userid];
        $counts = $this->roster->counts();
        $handin = new handin($this->assign);

        $latest = $this->assign->get_user_submission($this->userid, false) ?: null;
        $latestnumber = (int) ($latest->attemptnumber ?? 0);
        $number = $this->attempt !== null && $this->attempt < $latestnumber ? $this->attempt : $latestnumber;
        $submission = $number === $latestnumber ? $latest
            : ($this->assign->get_user_submission($this->userid, false, $number) ?: null);
        $grade = $this->assign->get_user_grade($this->userid, false, $number) ?: null;
        $isold = $number !== $latestnumber;

        $base = ['id' => $cm->id, 'group' => $this->scope->selected, 'show' => $this->show];
        $url = static fn(array $params) => (new \core\url('/local/netib/grading.php', $params + $base))->out(false);
        $sections = array_map(
            static fn($group) => format_string($group->name, true, ['context' => $context, 'escape' => false]),
            groups_get_all_groups($course->id, $this->userid),
        );
        $files = attempt_presenter::files($handin->get_files($submission));
        $answer = attempt_presenter::answer($this->assign, $submission);
        $ishandedin = $submission && $submission->status === ASSIGN_SUBMISSION_STATUS_SUBMITTED;

        $options = [];
        foreach ($this->roster->students as $one) {
            $options[] = [
                'id' => $one->id,
                'label' => $one->name . ' – ' . get_string("rosterstate_$one->group", 'local_netib'),
                'iscurrent' => $one->id === $this->userid,
            ];
        }
        $attempts = [];
        for ($i = $latestnumber; $latestnumber && $i >= 0; $i--) {
            $attempts[] = [
                'label' => get_string($i === $latestnumber ? 'attemptlatest' : 'attemptnumber', 'local_netib', $i + 1),
                'iscurrent' => $i === $number,
                'url' => $url(['userid' => $this->userid] + ($i === $latestnumber ? [] : ['attempt' => $i])),
            ];
        }
        $previous = $this->roster->previous('all', $this->userid);
        $next = $this->roster->next($this->show, $this->userid);

        return [
            'cmid' => $cm->id,
            'name' => format_string($instance->name, true, ['context' => $context, 'escape' => false]),
            'coursename' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
            'scopename' => $this->scope->get_name(),
            'listurl' => (new \core\url('/local/netib/grading.php', $base))->out(false),
            'userid' => $this->userid,
            'group' => $this->scope->selected,
            'show' => $this->show,
            'filters' => array_map(fn($filter) => [
                'value' => $filter,
                'label' => get_string("rosterfilter_$filter", 'local_netib') . " ({$counts[$filter]})",
                'iscurrent' => $filter === $this->show,
            ], roster::FILTERS),
            'students' => $options,
            'position' => get_string('position', 'local_netib', [
                'number' => array_search($this->userid, array_keys($this->roster->students), true) + 1,
                'all' => $counts['all'],
                'remaining' => $counts['tograde'],
            ]),
            'previousurl' => $previous ? $url(['userid' => $previous]) : null,
            'nexturl' => $next ? $url(['userid' => $next]) : null,
            'studentname' => $student->name,
            'sections' => implode(', ', $sections),
            'time' => $ishandedin ? work_presenter::moment($submission->timemodified) : '',
            'status' => $isold ? null : work_presenter::status($student->state),
            'extended' => $student->extension ? work_presenter::moment($student->extension) : '',
            'islate' => !$isold && $student->state->islate,
            'attempts' => $attempts,
            'hasattempts' => (bool) $attempts,
            'files' => $files,
            'hasfiles' => (bool) $files,
            'haspages' => count(array_filter(array_column($files, 'isimage'))) > 0,
            'answer' => $answer,
            'isempty' => !$files && $answer === '',
            'emptytext' => get_string($submission && $submission->status === ASSIGN_SUBMISSION_STATUS_DRAFT
                ? 'nothinghandedindraft' : 'nothinghandedin', 'local_netib'),
            'isold' => $isold,
            'form' => !$isold && has_capability('mod/assign:grade', $context) ? $this->export_form($grade) : null,
            'result' => $isold || !has_capability('mod/assign:grade', $context)
                ? attempt_presenter::feedback($this->assign, $grade, false)
                    + ['score' => attempt_presenter::grade($this->assign, $grade ? (float) $grade->grade : null)] : null,
            // Only where files can be given back. Writing on pages needs a program that may be missing, so nothing promises it.
            'classicurl' => $this->takes_files() ? (new \core\url('/local/netib/grading.php', [
                'id' => $cm->id, 'group' => $this->scope->selected, 'userid' => $this->userid, 'classic' => 1,
            ]))->out(false) : null,
        ];
    }

    /**
     * The grade and feedback form.
     *
     * @param \stdClass|null $grade
     * @return array
     */
    private function export_form(?\stdClass $grade): array {
        global $USER;

        $instance = $this->assign->get_instance();
        $comment = $this->grader->get_comment($grade);
        $isplain = !$comment || plain_text::is_plain($comment->commenttext);
        $value = $this->input->grade ?? ($grade && $grade->grade !== null && $grade->grade >= 0
            ? format_float($grade->grade, 2, true, true) : '');

        $scale = [];
        if ($instance->grade < 0) {
            foreach (make_grades_menu($instance->grade) as $number => $word) {
                $scale[] = ['value' => $number, 'label' => $word, 'iscurrent' => $value !== '' && (int) $value === (int) $number];
            }
        }
        $criteria = [];
        if ($this->grader->controller) {
            $criteria = rubric::export($this->grader->controller, $grade->id ?? 0, false);
            foreach ($this->input ? array_keys($criteria) : [] as $index) {
                foreach ($criteria[$index]['levels'] as &$level) {
                    $level['ischosen'] = $level['id'] == ($this->input->criteria[$criteria[$index]['id']] ?? 0);
                }
                unset($level);
                $criteria[$index]['remark'] = $this->input->remarks[$criteria[$index]['id']] ?? '';
            }
        }
        $states = [];
        if ($instance->markingworkflow) {
            $flags = $this->assign->get_user_flags($this->userid, false);
            $current = $this->input->workflowstate ?? ($flags->workflowstate ?? '');
            $names = ['' => get_string('markingworkflowstatenotmarked', 'assign')]
                + $this->assign->get_marking_workflow_states_for_current_user();
            unset($names[ASSIGN_MARKING_WORKFLOW_STATE_NOTMARKED]);
            foreach ($names as $state => $name) {
                $states[] = ['value' => $state, 'label' => $name, 'iscurrent' => $state === $current];
            }
        }
        $gradername = '';
        if ($grade && $grade->grader > 0 && $grade->grader != $USER->id && $value !== '') {
            $gradername = fullname(\core_user::get_user($grade->grader));
        }

        return [
            'sesskey' => sesskey(),
            'token' => $this->grader->get_token($this->userid),
            'error' => $this->error,
            'islocked' => $this->grader->is_locked($this->userid),
            'haspoints' => $instance->grade > 0 && !$criteria,
            'value' => $value,
            'maximum' => format_float($instance->grade, 2, true, true),
            'scale' => $scale,
            'hasscale' => (bool) $scale,
            'criteria' => $criteria,
            'hasrubric' => (bool) $criteria,
            'rubrictotal' => $criteria && $value !== ''
                ? attempt_presenter::grade($this->assign, (float) $grade->grade) : '',
            'takescomments' => (bool) $this->grader->get_comment_plugin(),
            'isplain' => $isplain,
            'comment' => $this->input->comment ?? ($isplain && $comment ? plain_text::from_html($comment->commenttext) : ''),
            'richcomment' => $isplain ? '' : $this->grader->get_comment_plugin()->view($grade),
            'phrases' => $phrases = $this->grader->get_reusable_comments(),
            'hasphrases' => (bool) $phrases,
            'states' => $states,
            'hasstates' => (bool) $states,
            'canreturn' => $this->grader->can_return($this->userid),
            'returnchecked' => !empty($this->input->addattempt),
            'gradername' => $gradername,
            'files' => attempt_presenter::feedback($this->assign, $grade, false)['files'],
            'key' => "netib-grade-{$USER->id}-{$this->assign->get_course_module()->id}-{$this->userid}",
            'strings' => json_encode(array_map(
                static fn($key) => get_string($key, 'local_netib'),
                array_combine($keys = ['gradestate_saving', 'gradestate_saved', 'gradestate_unsaved', 'gradestate_kept',
                    'gradestate_restored', 'error_offline_grade', 'error_loggedout_grade'], $keys),
            )),
        ];
    }

    /**
     * Whether the teacher can give files back for this homework.
     *
     * @return bool
     */
    private function takes_files(): bool {
        $plugin = $this->assign->get_feedback_plugin_by_type('file');
        return $plugin && $plugin->is_enabled() && $plugin->is_visible();
    }
}
