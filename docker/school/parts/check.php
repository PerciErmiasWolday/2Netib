<?php
namespace netibschool;

/**
 * Compares the generated records with each other. Only reads.
 */
final class check {
    private int $failed = 0;
    private \Closure $log;

    public function __construct(private readonly semester $semester) {
    }

    /** Numbers for the report, all from the tables that the pages read. */
    public static function count(): array {
        global $DB;
        $one = static fn($sql, $params = []) => (int) $DB->count_records_sql($sql, $params);
        $enrolled = "SELECT COUNT(DISTINCT ra.userid) FROM {role_assignments} ra JOIN {role} r ON r.id = ra.roleid
            JOIN {user} u ON u.id = ra.userid AND u.deleted = 0 WHERE r.shortname = ?";
        $made = "SELECT COUNT(*) FROM {course_modules} cm JOIN {modules} m ON m.id = cm.module WHERE cm.idnumber LIKE 'SELAM-%' AND m.name = ?";
        return [
            'students' => $one($enrolled, ['student']),
            'teachers' => $one($enrolled, ['editingteacher']),
            'teaching assistants' => $one($enrolled, ['teacher']),
            'department heads' => $one($enrolled, ['departmenthead']),
            'school administrators' => $one($enrolled, ['schooladmin']),
            'class sections' => $one('SELECT COUNT(*) FROM {cohort}'),
            'courses' => $one('SELECT COUNT(*) FROM {course} WHERE id <> ?', [SITEID]),
            'lessons (pages to read)' => $one("SELECT COUNT(*) FROM {course_modules} WHERE idnumber LIKE 'SELAM-%-lesson%'"),
            'worksheets (PDF)' => $one($made, ['resource']),
            'links' => $one($made, ['url']),
            'homework assignments' => $one($made, ['assign']),
            'submissions handed in' => $one("SELECT COUNT(*) FROM {assign_submission} WHERE status = 'submitted'"),
            'drafts' => $one("SELECT COUNT(*) FROM {assign_submission} WHERE status = 'draft'"),
            'work returned and waiting for the student' => $one("SELECT COUNT(*) FROM {assign_submission} WHERE status = 'reopened' AND latest = 1"),
            'files handed in' => $one("SELECT COUNT(*) FROM {files} WHERE component = 'assignsubmission_file' AND filename <> '.'"),
            'extensions' => $one('SELECT COUNT(*) FROM {assign_user_flags} WHERE extensionduedate > 0'),
            'homework grades with comments' => $one("SELECT COUNT(*) FROM {assign_grades} g JOIN {assignfeedback_comments} c ON c.grade = g.id
                WHERE g.grade >= 0 AND c.commenttext <> ''"),
            'quizzes and examinations' => $one($made, ['quiz']),
            'quiz questions' => $one('SELECT COUNT(*) FROM {quiz_slots}'),
            'quiz and examination attempts' => $one("SELECT COUNT(*) FROM {quiz_attempts} WHERE state = 'finished'"),
            'announcements' => $one("SELECT COUNT(*) FROM {forum_discussions} d JOIN {forum} f ON f.id = d.forum WHERE f.type = 'news'"),
            'messages' => $one('SELECT COUNT(*) FROM {messages}'),
            'calendar entries' => $one('SELECT COUNT(*) FROM {event}'),
            'lessons, worksheets and links opened by students' => $one('SELECT COUNT(*) FROM {course_modules_completion} WHERE completionstate > 0'),
        ];
    }

    private function expect(string $what, bool $isright, string $detail = ''): void {
        $this->failed += $isright ? 0 : 1;
        ($this->log)(($isright ? 'ok    ' : 'WRONG ') . $what . ($isright || $detail === '' ? '' : ": $detail"));
    }

    /** Expects a query to find nothing. */
    private function none(string $what, string $sql, array $params = []): void {
        global $DB;
        $rows = $DB->get_records_sql("SELECT ROW_NUMBER() OVER () AS nr, q.* FROM ($sql) q", $params, 0, 5);
        $this->expect($what, !$rows, json_encode(array_values($rows)));
    }

    public function run(\Closure $log): bool {
        global $DB;
        $this->log = $log;
        $counts = self::count();
        $this->expect('100 students, 10 teachers, 2 assistants, 2 department heads, 1 administrator, 4 sections, 5 courses',
            array_slice(array_values($counts), 0, 7) === [100, 10, 2, 2, 1, 4, 5], json_encode($counts));

        $made = "cm.idnumber LIKE 'SELAM-%'";
        $this->none('Every grade of homework is the grade in the gradebook', "SELECT g.userid, g.assignment, g.grade, gg.finalgrade
            FROM {assign_submission} s
            JOIN {assign_grades} g ON g.assignment = s.assignment AND g.userid = s.userid AND g.attemptnumber = s.attemptnumber
            JOIN {assign} a ON a.id = g.assignment AND a.markingworkflow = 0
            JOIN {grade_items} i ON i.itemmodule = 'assign' AND i.iteminstance = a.id
            LEFT JOIN {grade_grades} gg ON gg.itemid = i.id AND gg.userid = g.userid
            WHERE s.latest = 1 AND g.grade >= 0 AND ABS(COALESCE(gg.finalgrade, -99) - g.grade) > 0.001");
        $this->none('Every result of a quiz is the grade in the gradebook', "SELECT qg.userid, qg.quiz, qg.grade, gg.finalgrade
            FROM {quiz_grades} qg JOIN {grade_items} i ON i.itemmodule = 'quiz' AND i.iteminstance = qg.quiz
            LEFT JOIN {grade_grades} gg ON gg.itemid = i.id AND gg.userid = qg.userid
            WHERE ABS(COALESCE(gg.finalgrade, -99) - qg.grade) > 0.001");
        $this->none('Every course total is out of 100', "SELECT courseid, grademax FROM {grade_items} WHERE itemtype = 'course' AND grademax <> 100
            AND courseid <> " . SITEID);
        $this->none('Every quiz result is the sum of its questions', "SELECT qa.id, qa.sumgrades FROM {quiz_attempts} qa WHERE qa.state = 'finished'
            AND ABS(qa.sumgrades - (SELECT SUM(COALESCE(s.fraction, 0) * a.maxmark) FROM {question_attempts} a
                JOIN {question_attempt_steps} s ON s.questionattemptid = a.id AND s.sequencenumber =
                    (SELECT MAX(l.sequencenumber) FROM {question_attempt_steps} l WHERE l.questionattemptid = a.id)
                WHERE a.questionusageid = qa.uniqueid)) > 0.001");
        $this->none('Grades that are not released are not in the gradebook of the student', "SELECT g.userid, g.assignment FROM {assign} a
            JOIN {assign_grades} g ON g.assignment = a.id AND g.grade >= 0
            JOIN {assign_user_flags} f ON f.assignment = a.id AND f.userid = g.userid AND f.workflowstate <> 'released'
            JOIN {grade_items} i ON i.itemmodule = 'assign' AND i.iteminstance = a.id
            JOIN {grade_grades} gg ON gg.itemid = i.id AND gg.userid = g.userid AND gg.finalgrade IS NOT NULL
            WHERE a.markingworkflow = 1");
        $this->none('No grade is older than the work it is for', "SELECT g.id, s.timemodified AS sent, g.timemodified AS graded FROM {assign_grades} g
            JOIN {assign_submission} s ON s.assignment = g.assignment AND s.userid = g.userid AND s.attemptnumber = g.attemptnumber
            WHERE g.grade >= 0 AND s.status = 'submitted' AND g.timemodified < s.timemodified");
        // Work that somebody has changed keeps its date when "today" moves the homework around it.
        $theirs = implode(', ', records::get('kept')['assign_submission'] ?? [0]);
        $this->none('Nothing was submitted before the homework was set or later than now', "SELECT s.id FROM {assign_submission} s
            JOIN {course_modules} cm ON cm.instance = s.assignment AND $made JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
            WHERE s.status = 'submitted' AND (s.timemodified < cm.added OR s.timemodified > ?) AND s.id NOT IN ($theirs)", [time()]);
        $this->none('Each deadline in the calendar is the deadline of the homework', "SELECT a.id, a.duedate, e.timestart FROM {assign} a
            LEFT JOIN {event} e ON e.modulename = 'assign' AND e.instance = a.id AND e.eventtype = 'due'
            WHERE e.id IS NULL OR e.timestart <> a.duedate");
        $this->none('Each extension is in the calendar of its student', "SELECT f.id FROM {assign_user_flags} f
            LEFT JOIN {event} e ON e.modulename = 'assign' AND e.instance = f.assignment AND e.userid = f.userid AND e.eventtype = 'extension'
            WHERE f.extensionduedate > 0 AND (e.id IS NULL OR e.timestart <> f.extensionduedate)");
        $this->none('Quizzes open and close as the calendar says', "SELECT q.id FROM {quiz} q WHERE
            NOT EXISTS (SELECT 1 FROM {event} e WHERE e.modulename = 'quiz' AND e.instance = q.id AND e.timestart = q.timeopen)
            OR NOT EXISTS (SELECT 1 FROM {event} e WHERE e.modulename = 'quiz' AND e.instance = q.id AND e.timestart + e.timeduration = q.timeclose)");
        $this->none('Every student is graded by the teacher of their section', "SELECT g.id FROM {assign_grades} g
            JOIN {assign} a ON a.id = g.assignment
            WHERE g.grade >= 0 AND NOT EXISTS (SELECT 1 FROM {groups} gr JOIN {groups_members} t ON t.groupid = gr.id AND t.userid = g.grader
                JOIN {groups_members} s ON s.groupid = gr.id AND s.userid = g.userid WHERE gr.courseid = a.course)");
        $this->none('No teacher has two lessons at once', "SELECT e.userid, e.timestart FROM {event} e WHERE e.uuid = 'selam-school-calendar'
            AND e.eventtype = 'group' GROUP BY e.userid, e.timestart HAVING COUNT(*) > 1");
        $this->none('No section has two lessons at once', "SELECT g.name, e.timestart FROM {event} e JOIN {groups} g ON g.id = e.groupid
            WHERE e.eventtype = 'group' GROUP BY g.name, e.timestart HAVING COUNT(*) > 1");
        $this->none('No event belongs to an activity that is gone', "SELECT e.id FROM {event} e WHERE
            (e.modulename = 'assign' AND e.instance NOT IN (SELECT id FROM {assign}))
            OR (e.modulename = 'quiz' AND e.instance NOT IN (SELECT id FROM {quiz}))");
        $this->none('Every section has 25 students in every course', "SELECT g.id, COUNT(*) FROM {groups} g JOIN {groups_members} gm ON gm.groupid = g.id
            JOIN {user} u ON u.id = gm.userid AND u.username LIKE 'student%' GROUP BY g.id HAVING COUNT(*) <> 25");
        $words = 'test assignment|demo|placeholder|sample|lorem|homework check|dummy|TODO';
        $this->none('No words of testing in names', "SELECT name FROM {assign} WHERE name ~* '$words' UNION SELECT name FROM {quiz} WHERE name ~* '$words'
            UNION SELECT name FROM {page} WHERE name ~* '$words' UNION SELECT name FROM {forum_discussions} WHERE name ~* '$words'
            UNION SELECT name FROM {course_sections} WHERE name ~* '$words' UNION SELECT fullname FROM {course} WHERE fullname ~* '$words'
            UNION SELECT name FROM {event} WHERE name ~* '$words'");

        $missing = 0;
        $files = $DB->get_recordset_sql("SELECT f.* FROM {files} f WHERE f.filename <> '.' AND f.component IN ('assignsubmission_file', 'mod_resource')");
        $storage = get_file_storage();
        foreach ($files as $file) {
            $missing += $storage->get_file_system()->is_file_readable_locally_by_storedfile($storage->get_file_instance($file)) ? 0 : 1;
        }
        $files->close();
        $this->expect('Every file can be opened', !$missing, "$missing files");
        return $this->failed === 0;
    }
}
