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
 * Decides the state of one student's work on one assignment.
 *
 * Every list and every count in 2Netib asks this class, so that a dashboard, a course page and a grading list cannot
 * disagree about the same piece of work.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class work_state {
    /** Submissions have not opened yet. */
    public const NOTOPEN = 'notopen';
    /** Nothing saved, and work is still accepted. */
    public const TODO = 'todo';
    /** Saved on the server but not handed in. */
    public const DRAFT = 'draft';
    /** The teacher asked for another attempt, which has not been handed in. */
    public const RETURNED = 'returned';
    /** Handed in; the student can see no grade yet. */
    public const SUBMITTED = 'submitted';
    /** A grade is visible to the student. */
    public const GRADED = 'graded';
    /** Nothing was handed in and work is no longer accepted. */
    public const MISSING = 'missing';
    /** The teacher excused the student in the gradebook. */
    public const EXCUSED = 'excused';

    /** Done outside 2Netib, such as an oral test: nothing to hand in, no grade yet. */
    public const OFFLINE = 'offline';

    /** States in which the student still has something to do. */
    public const OUTSTANDING = [self::TODO, self::DRAFT, self::RETURNED];

    /**
     * Constructor.
     *
     * @param string $status One of the constants above.
     * @param bool $isoverdue The deadline has passed and the student can and should still hand in work.
     * @param bool $islate Handed in after the student's own deadline.
     * @param bool $accepting The student can hand in work now.
     * @param int $duedate The student's own deadline, extension included. 0 for none.
     * @param int $closes When work stops being accepted. 0 for never.
     */
    private function __construct(
        /** @var string One of the constants above. */
        public readonly string $status,
        /** @var bool Past the deadline, still accepted, not handed in. */
        public readonly bool $isoverdue,
        /** @var bool Handed in after the deadline. */
        public readonly bool $islate,
        /** @var bool The student can hand in work now. */
        public readonly bool $accepting,
        /** @var int The student's own deadline, or 0. */
        public readonly int $duedate,
        /** @var int When work stops being accepted, or 0. */
        public readonly int $closes,
    ) {
    }

    /**
     * Applies the rules.
     *
     * @param \stdClass $dates From deadlines: opens, duedate, closes, locked.
     * @param \stdClass|null $submission The latest attempt: status, attemptnumber, timemodified.
     * @param bool $hasgrade A grade for the latest attempt exists, as far as the reader may know.
     * @param bool $isexcused Excluded from the gradebook for this student.
     * @param int $now Current time.
     * @param bool $isoffline The assignment takes no submissions.
     * @return self
     */
    public static function decide(
        \stdClass $dates,
        ?\stdClass $submission,
        bool $hasgrade,
        bool $isexcused,
        int $now,
        bool $isoffline = false,
    ): self {
        global $CFG;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');

        $handedin = $submission && $submission->status === ASSIGN_SUBMISSION_STATUS_SUBMITTED;
        $accepting = !$handedin && !$dates->locked && $dates->opens <= $now && (!$dates->closes || $now <= $dates->closes);
        $isreturned = $submission && $submission->status === ASSIGN_SUBMISSION_STATUS_REOPENED;
        // A draft of a later attempt: the teacher asked for it and the student has begun.
        $isnewattempt = $isreturned || ($submission && !$handedin && $submission->attemptnumber > 0);

        $status = match (true) {
            $hasgrade && !$isnewattempt => self::GRADED,
            $handedin => self::SUBMITTED,
            $isexcused => self::EXCUSED,
            $isoffline => self::OFFLINE,
            !$accepting && $dates->opens > $now => self::NOTOPEN,
            !$accepting => self::MISSING,
            $submission && $submission->status === ASSIGN_SUBMISSION_STATUS_DRAFT => self::DRAFT,
            $isreturned => self::RETURNED,
            default => self::TODO,
        };
        return new self(
            status: $status,
            // The first deadline does not apply to an attempt that the teacher allowed after it.
            isoverdue: in_array($status, [self::TODO, self::DRAFT]) && !$isnewattempt
                && $dates->duedate && $dates->duedate < $now,
            islate: $handedin && !$submission->attemptnumber && $dates->duedate
                && $submission->timemodified > $dates->duedate,
            accepting: $accepting,
            duedate: $dates->duedate,
            closes: $dates->closes,
        );
    }

    /**
     * Whether the student still has something to do.
     *
     * @return bool
     */
    public function is_outstanding(): bool {
        return in_array($this->status, self::OUTSTANDING, true);
    }
}
