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

use local_netib\local\contact as messages;
use local_netib\local\links;
use local_netib\local\scope;

/**
 * The form for a message, with the people it can go to, and the preview before it is sent.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class contact implements \core\output\renderable, \core\output\templatable {
    /** @var string[] Everybody it could go to: names keyed by user id. */
    private readonly array $people;
    /** @var int[] The people chosen. */
    private readonly array $chosen;
    /** @var scope|null The class sections of a teacher. */
    private readonly ?scope $scope;
    /** @var string One of the audiences. */
    private readonly string $audience;
    /** @var int One person that the page was opened for. */
    private readonly int $single;
    /** @var string What it is about. */
    private readonly string $subject;
    /** @var string What the sender wrote. */
    private readonly string $text;
    /** @var string[] Messages keyed by field. */
    private readonly array $errors;

    /**
     * Reads what the browser sent and works out who can be written to.
     *
     * @param \stdClass $course
     * @param \cm_info|null $cm What the message is about.
     * @param bool $isstaff Whether a teacher writes.
     * @param int $now Current time.
     */
    public function __construct(
        /** @var \stdClass The course. */
        private readonly \stdClass $course,
        /** @var \cm_info|null What the message is about. */
        private readonly ?\cm_info $cm,
        /** @var bool Whether a teacher writes. */
        private readonly bool $isstaff,
        /** @var int Current time. */
        private readonly int $now,
    ) {
        $this->single = optional_param('to', 0, PARAM_INT);
        $context = \core\context\course::instance($course->id);
        $ishomework = $cm && $cm->modname === 'assign';
        $wanted = optional_param('audience', 'section', PARAM_ALPHA);
        $this->audience = in_array($wanted, messages::AUDIENCES) && ($ishomework || $wanted === 'section') ? $wanted : 'section';

        if ($isstaff) {
            $this->scope = scope::resolve($context, $course->id, optional_param('group', null, PARAM_INT));
            $people = $this->single
                // One student is looked for in every section the teacher works with.
                ? messages::get_students($course, scope::resolve($context, $course->id, scope::EVERYONE), 'section', null, $now)
                : messages::get_students($course, $this->scope, $this->audience, $ishomework ? $cm : null, $now);
        } else {
            $this->scope = null;
            $people = array_map(fullname(...), messages::get_teachers($course));
        }
        if ($this->single) {
            $people = array_intersect_key($people, [$this->single => 1]);
        }
        $this->people = $people;

        $issent = optional_param('chosensent', 0, PARAM_BOOL);
        $ids = array_map('intval', optional_param_array('to_ids', [], PARAM_INT));
        if ($issent) {
            $this->chosen = array_values(array_intersect(array_keys($people), $ids));
        } else if ($isstaff) {
            $this->chosen = array_keys($people);
        } else {
            // A student starts with their one teacher, assistants aside, or chooses.
            $teachers = array_intersect_key($people, get_users_by_capability($context, 'moodle/course:manageactivities', 'u.id'));
            $this->chosen = match (1) {
                count($people) => array_keys($people),
                count($teachers) => array_keys($teachers),
                default => [],
            };
        }
        $this->subject = optional_param('subject', $this->get_usual_subject(), PARAM_TEXT);
        $this->text = trim(str_replace("\r\n", "\n", optional_param('text', '', PARAM_RAW)));

        $errors = [];
        if (!$this->chosen) {
            $errors['people'] = get_string('error_recipients', 'local_netib');
        }
        if ($this->text === '') {
            $errors['text'] = get_string('error_message', 'local_netib');
        } else if (\core_text::strlen($this->get_message()) > messages::LONGEST) {
            $errors['text'] = get_string('error_messagelong', 'local_netib', messages::LONGEST);
        }
        $this->errors = $errors;
    }

    /**
     * What a message is usually about when it is started from here.
     *
     * @return string
     */
    private function get_usual_subject(): string {
        $name = $this->cm ? $this->cm->get_formatted_name(['escape' => false]) : format_string($this->course->fullname, true, [
            'context' => \core\context\course::instance($this->course->id), 'escape' => false,
        ]);
        $topic = optional_param('topic', '', PARAM_ALPHA);
        $key = in_array($topic, ['grade', 'feedback']) ? "subject_$topic" : 'subject_about';
        return get_string($key, 'local_netib', $name);
    }

    /**
     * Whether it can be sent.
     *
     * @return bool
     */
    public function is_ready(): bool {
        return !$this->errors;
    }

    /**
     * The people it goes to.
     *
     * @return int[]
     */
    public function get_recipient_ids(): array {
        return $this->chosen;
    }

    /**
     * The whole message.
     *
     * @return string
     */
    public function get_message(): string {
        $url = $this->cm ? links::activity($this->cm) : links::course($this->course->id);
        return messages::compose($this->subject, $url, $this->text);
    }

    /**
     * Where the sender came from.
     *
     * @return \core\url
     */
    public function get_return_url(): \core\url {
        return ($this->cm ? links::activity($this->cm) : null) ?? links::course($this->course->id);
    }

    #[\Override]
    public function export_for_template(\core\output\renderer_base $output): array {
        $issent = optional_param('action', '', PARAM_ALPHA) !== '';
        $people = [];
        foreach ($this->people as $id => $name) {
            $people[] = ['id' => $id, 'name' => $name, 'ischosen' => in_array($id, $this->chosen)];
        }
        $audiences = [];
        $ishomework = $this->cm && $this->cm->modname === 'assign';
        foreach ($this->isstaff && $ishomework && !$this->single ? messages::AUDIENCES : [] as $audience) {
            $audiences[] = [
                'value' => $audience,
                'label' => get_string("audience_$audience", 'local_netib'),
                'isselected' => $audience === $this->audience,
            ];
        }
        $scopes = [];
        foreach ($this->scope && !$this->single ? $this->scope->options : [] as $value => $label) {
            $scopes[] = ['value' => $value, 'label' => $label, 'isselected' => $value === $this->scope->selected];
        }
        $homework = [];
        if ($this->isstaff && !$this->single) {
            foreach (\local_netib\local\course_activities::visible($this->course, 'assign') as $cm) {
                $homework[] = [
                    'value' => $cm->id,
                    'label' => $cm->get_formatted_name(['escape' => false]),
                    'isselected' => $this->cm && $cm->id == $this->cm->id,
                ];
            }
        }
        $errors = $issent ? $this->errors : [];
        return [
            'title' => get_string($this->isstaff ? 'writetostudents' : 'writetoteacher', 'local_netib'),
            'isstaff' => $this->isstaff,
            'people' => $people,
            'haspeople' => (bool) $people,
            'issingle' => count($people) === 1,
            'nobody' => get_string($this->isstaff ? 'nobody_students' : 'nobody_teachers', 'local_netib'),
            'peoplecount' => count($people),
            'audiences' => $audiences,
            'hasaudiences' => (bool) $audiences,
            'scopes' => $scopes,
            'hasscopes' => count($scopes) > 1,
            'homework' => $homework,
            'haschoices' => count($scopes) > 1 || $homework,
            'subject' => $this->subject,
            'text' => $this->text,
            'errors' => array_map(
                static fn($field, $message) => ['field' => $field, 'message' => $message],
                array_keys($errors),
                $errors,
            ),
            'haserrors' => (bool) $errors,
            'error' => $errors,
        ] + $this->export_common();
    }

    /**
     * The message and everybody who will get it, to check before sending.
     *
     * @param string $token Lets it be sent once.
     * @return array
     */
    public function export_preview(string $token): array {
        $people = [];
        foreach ($this->chosen as $id) {
            $people[] = ['id' => $id, 'name' => $this->people[$id]];
        }
        return [
            'token' => $token,
            'people' => $people,
            'peoplecount' => count($people),
            'ismany' => count($people) > 1,
            'subject' => $this->subject,
            'text' => $this->text,
            'message' => $this->get_message(),
            'sendlabel' => count($people) > 1 ? get_string('sendtomany', 'local_netib', count($people))
                : get_string('sendtoone', 'local_netib', reset($people)['name']),
        ] + $this->export_common();
    }

    /**
     * What both forms carry along.
     *
     * @return array
     */
    private function export_common(): array {
        return [
            'courseid' => $this->course->id,
            'cmid' => $this->cm ? $this->cm->id : 0,
            'single' => $this->single,
            'group' => $this->scope->selected ?? 0,
            'audience' => $this->audience,
            'sesskey' => sesskey(),
            'backurl' => $this->get_return_url()->out(false),
            'backname' => $this->cm ? $this->cm->get_formatted_name(['escape' => false])
                : get_string('coursehome', 'local_netib'),
        ];
    }
}
