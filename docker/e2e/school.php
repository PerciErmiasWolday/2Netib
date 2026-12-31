<?php
// What the records of the populated school say, for school.js to compare with the pages. Reads only.
define('CLI_SCRIPT', true);
require('/var/www/html/public/config.php');
if (getenv('NETIB_ENV') !== 'development') {
    exit(1);
}
$user = static fn($name) => $DB->get_record('user', ['username' => $name], '*', MUST_EXIST);
$cm = static fn($mark) => (int) $DB->get_field('course_modules', 'id', ['idnumber' => $mark], MUST_EXIST);
$facts = ['courses' => $DB->get_records_menu('course', null, '', 'shortname, id'), 'students' => [], 'users' => []];
unset($facts['courses'][$SITE->shortname]);

foreach (['student001', 'student004', 'student011', 'student024', 'student030', 'student061', 'student093'] as $name) {
    $id = $user($name)->id;
    $grades = $DB->get_records_sql("SELECT i.id, c.shortname AS course, i.itemtype, i.itemname, i.grademax, g.finalgrade
        FROM {grade_items} i JOIN {course} c ON c.id = i.courseid JOIN {grade_grades} g ON g.itemid = i.id AND g.userid = ?
        WHERE g.finalgrade IS NOT NULL AND i.itemtype IN ('mod', 'course')", [$id]);
    $deadlines = $DB->get_records_sql("SELECT cm.id, a.name, COALESCE(NULLIF(f.extensionduedate, 0), a.duedate) AS due,
            COALESCE(s.status, 'none') AS status
        FROM {assign} a JOIN {course_modules} cm ON cm.instance = a.id AND cm.idnumber LIKE 'SELAM-%'
        JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
        LEFT JOIN {assign_user_flags} f ON f.assignment = a.id AND f.userid = ?
        LEFT JOIN {assign_submission} s ON s.assignment = a.id AND s.userid = ? AND s.latest = 1", [$id, $id]);
    foreach ($deadlines as $row) {
        $row->day = userdate($row->due, '%d %b', 99, true);
        $row->date = userdate($row->due, '%Y-%m-%d', 99, false);
    }
    $facts['students'][$name] = ['id' => $id, 'fullname' => fullname($user($name)), 'grades' => array_values($grades),
        'homework' => array_values($deadlines)];
}
foreach (['teacher01', 'teacher03', 'teacher05', 'assistant', 'schooladmin', 'departmenthead', 'departmenthead02'] as $name) {
    $facts['users'][$name] = $user($name)->id;
}
// Homework of Mathematics as teacher01 should see it: sections 9A and 9B.
$facts['teaching'] = array_values($DB->get_records_sql("SELECT cm.id, a.name,
        COUNT(*) FILTER (WHERE s.status = 'submitted') AS submitted,
        COUNT(*) FILTER (WHERE s.status = 'submitted' AND COALESCE(g.grade, -1) < 0) AS waiting,
        COUNT(*) FILTER (WHERE COALESCE(s.status, 'new') <> 'submitted' AND COALESCE(g.grade, -1) < 0
            AND GREATEST(a.duedate, COALESCE(f.extensionduedate, 0)) < EXTRACT(EPOCH FROM now())) AS missing
    FROM {assign} a JOIN {course_modules} cm ON cm.instance = a.id AND cm.idnumber LIKE 'SELAM-MATH9-%'
    JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
    JOIN {groups} gr ON gr.courseid = a.course AND gr.name IN ('Section 9A', 'Section 9B')
    JOIN {groups_members} gm ON gm.groupid = gr.id JOIN {user} u ON u.id = gm.userid AND u.username LIKE 'student%'
    LEFT JOIN {assign_submission} s ON s.assignment = a.id AND s.userid = u.id AND s.latest = 1
    LEFT JOIN {assign_grades} g ON g.assignment = a.id AND g.userid = u.id AND g.attemptnumber = s.attemptnumber
    LEFT JOIN {assign_user_flags} f ON f.assignment = a.id AND f.userid = u.id
    GROUP BY cm.id, a.name"));
// Somebody whose homework is graded and not released yet.
$facts['held'] = $DB->get_record_sql("SELECT u.username, u.id, cm.id AS cmid, a.name, g.grade, c.commenttext
    FROM {assign} a JOIN {assign_grades} g ON g.assignment = a.id AND g.grade >= 0 JOIN {user} u ON u.id = g.userid
    JOIN {assign_user_flags} f ON f.assignment = a.id AND f.userid = u.id AND f.workflowstate = 'readyforrelease'
    JOIN {course_modules} cm ON cm.idnumber = 'SELAM-PHYS9-w7-homework' AND cm.instance = a.id
    JOIN {assignfeedback_comments} c ON c.grade = g.id ORDER BY g.grade, u.id", [], IGNORE_MULTIPLE);
// A photograph handed in by somebody else in the class of student001.
$facts['file'] = $DB->get_record_sql("SELECT f.contextid, f.itemid, f.filename, f.userid FROM {files} f
    JOIN {user} u ON u.id = f.userid AND u.username = 'student002'
    WHERE f.component = 'assignsubmission_file' AND f.mimetype = 'image/jpeg' ORDER BY f.id DESC", [], IGNORE_MULTIPLE);
$facts['cm'] = [];
foreach (['MATH9-w6-homework', 'MATH9-w7-homework', 'MATH9-w8-homework', 'MATH9-w1-worksheet', 'MATH9-w9-lesson1', 'ENGL9-w7-homework', 'ENGL9-w8-homework',
    'CHEM9-w7-homework', 'BIOL9-w7-homework', 'BIOL9-w2-homework', 'PHYS9-w7-homework', 'PHYS9-w8-homework', 'MATH9-quiz-exam', 'ENGL9-quiz-next', 'MATH9-quiz-next',
    'MATH9-syllabus', 'MATH9-w7-lesson1', 'CHEM9-w3-homework'] as $name) {
    $facts['cm'][$name] = $cm("SELAM-$name");
}
$facts['examattempt'] = (int) $DB->get_field_sql("SELECT qa.id FROM {quiz_attempts} qa JOIN {course_modules} cm ON cm.instance = qa.quiz
    AND cm.idnumber = 'SELAM-MATH9-quiz-exam' JOIN {user} u ON u.id = qa.userid WHERE u.username = 'student001'");
$facts['photo'] = (int) $DB->get_field_sql("SELECT u.id FROM {files} f JOIN {user} u ON u.id = f.userid
    JOIN {context} x ON x.id = f.contextid WHERE x.instanceid = ? AND f.mimetype = 'image/jpeg'
    AND u.username IN (SELECT 'student0' || LPAD(n::text, 2, '0') FROM generate_series(1, 50) n) ORDER BY u.id",
    [$facts['cm']['MATH9-w7-homework']], IGNORE_MULTIPLE);
$facts['only9a'] = $DB->get_field_sql("SELECT name FROM {forum_discussions} WHERE name LIKE 'Section 9A:%'");
$facts['messages'] = $DB->count_records('messages');
echo json_encode($facts);
