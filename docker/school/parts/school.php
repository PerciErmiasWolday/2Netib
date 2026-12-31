<?php
namespace netibschool;

use local_netib\local\contact;

/**
 * The semester as a whole: before the courses, after them, and what can be done with it later.
 */
final class school {
    public const CONTENT = ['math' => 'MATH9', 'physics' => 'PHYS9', 'english' => 'ENGL9', 'chemistry' => 'CHEM9', 'biology' => 'BIOL9'];
    /** Courses built at the same time. */
    private const WORKERS = 5;
    /** Activities of the small school that public/local/netib/cli/seed_demo.php makes. The full semester takes their place. */
    private const REPLACED = [
        'Rational and irrational numbers', 'Linear equations', 'Sets & Venn diagrams', 'Quiz: linear equations', 'Kinds of numbers',
        'Equations with one unknown', 'Worksheet: linear equations', 'Equations with brackets', 'Practice: solving equations',
        'Sets and their members', 'Angles in a triangle', 'Syllabus', 'Units and measurement', 'Motion graphs',
        'My town: descriptive paragraph', 'Reading response', 'Structure of the atom', 'Periodic table exercise',
        'Plant and animal cells', 'Using a microscope', 'What living things have in common', 'Looking at cells',
        'Quiz: parts of a cell',
    ];
    /** People whom the small school does not have: account => [name, name, what they do]. */
    private const ADDED = [
        'departmenthead02' => ['Rahel', 'Mengistu', 'science'],
        'assistant02' => ['Yohannes', 'Asfaw', 'biology'],
    ];

    public function __construct(private readonly \Closure $log) {
    }

    private function say(string $line): void {
        ($this->log)($line);
    }

    /** The semester as it was written, or as it would be written now. */
    public function semester(): semester {
        $today = records::get('today');
        if ($today === null) {
            // Before seven in the morning the school day of yesterday still counts.
            $today = usergetmidnight(time() - 7 * HOURSECS);
        }
        return new semester($today);
    }

    /** Builds everything, unless it is there. */
    public function populate(): void {
        $state = records::get('state');
        if ($state === 'done') {
            $this->say('The semester is there already. "today" brings its dates up to date; "remove" takes it away.');
            return;
        }
        if ($state !== null) {
            $this->say('An earlier run did not finish. Its records are removed first.');
            $this->remove(false);
        }
        $begun = microtime(true);
        $semester = $this->semester();
        records::set('today', $semester->today);
        records::set('from', records::mark());
        records::set('state', 'started');

        $this->run_steps([['step-prepare']], $semester->week(1, 1) - 14 * DAYSECS + 9 * HOURSECS);
        // The largest first, so that no worker is left alone with it at the end.
        $steps = array_map(static fn($name) => ['step-course', $name], array_keys(self::CONTENT));
        $this->run_steps($steps, $semester->week(1, 1) - 11 * DAYSECS);
        $this->run_steps([['step-finish']], $semester->week(1, 1));

        records::set('to', records::mark());
        records::set('written', $semester->now());
        records::set('state', 'done');
        purge_all_caches();
        $this->say(sprintf('Done in %d minutes.', ceil((microtime(true) - $begun) / 60)));
        $this->status();
    }

    /** Runs steps in processes that live in the past. */
    private function run_steps(array $steps, int $start): void {
        $running = [];
        $files = [];
        while ($steps || $running) {
            while ($steps && count($running) < self::WORKERS) {
                $step = array_shift($steps);
                $files[] = $file = tempnam(sys_get_temp_dir(), 'clock');
                clock::write($file, $start);
                $process = proc_open([PHP_BINARY, __DIR__ . '/../run.php', ...$step], [1 => STDOUT, 2 => STDERR], $pipes, null,
                    getenv() + clock::environment($file));
                $running[implode(' ', $step)] = $process;
            }
            usleep(200000);
            foreach ($running as $name => $process) {
                $status = proc_get_status($process);
                if (!$status['running']) {
                    unset($running[$name]);
                    if ($status['exitcode'] !== 0) {
                        array_map('proc_terminate', $running);
                        cli_error("$name failed. The site is incomplete now: run populate again, or remove.");
                    }
                }
            }
        }
        array_map('unlink', $files);
    }

    /** The five courses, by code. */
    private function get_courses(): array {
        global $DB;
        $courses = [];
        foreach (self::CONTENT as $code) {
            $courses[$code] = $DB->get_record('course', ['idnumber' => "SELAM-2019-$code"], '*', MUST_EXIST);
        }
        return $courses;
    }

    /** Clears what the semester replaces, and gives the school its departments, its people and its dates. */
    public function prepare(): void {
        global $DB;

        $semester = $this->semester();
        \core\session\manager::set_user(get_admin());
        $courses = $this->get_courses();
        $ids = array_column($courses, 'id');
        $this->clear_small_school($courses);

        // Two departments, each with its head.
        $grade = \core_course_category::get($DB->get_field('course_categories', 'id', ['idnumber' => 'SELAM-2019-G9'], MUST_EXIST));
        $departments = [];
        foreach ([
            'languages' => ['Grade 9 Languages and Mathematics, 2019 E.C.', ['MATH9', 'ENGL9']],
            'science' => ['Grade 9 Natural Sciences, 2019 E.C.', ['PHYS9', 'CHEM9', 'BIOL9']],
        ] as $key => [$name, $codes]) {
            $idnumber = "SELAM-2019-G9-$key";
            $id = $DB->get_field('course_categories', 'id', ['idnumber' => $idnumber]);
            $departments[$key] = $id ?: \core_course_category::create(['name' => $name, 'idnumber' => $idnumber, 'parent' => $grade->id])->id;
            move_courses(array_map(static fn($code) => $courses[$code]->id, $codes), $departments[$key]);
        }
        $role = static fn($name) => (int) $DB->get_field('role', 'id', ['shortname' => $name], MUST_EXIST);
        $head = $DB->get_record('user', ['username' => 'departmenthead'], '*', MUST_EXIST);
        role_unassign($role('departmenthead'), $head->id, $grade->get_context()->id);
        role_assign($role('departmenthead'), $head->id, \core\context\coursecat::instance($departments['languages'])->id);
        foreach (self::ADDED as $username => [$first, $last, $task]) {
            $user = $this->ensure_user($username, $first, $last);
            if ($task === 'science') {
                role_assign($role('departmenthead'), $user->id, \core\context\coursecat::instance($departments['science'])->id);
            } else {
                $manual = $DB->get_record('enrol', ['courseid' => $courses['BIOL9']->id, 'enrol' => 'manual'], '*', MUST_EXIST);
                enrol_get_plugin('manual')->enrol_user($manual, $user->id, $role('teacher'));
                groups_add_member(groups_get_group_by_name($courses['BIOL9']->id, 'Section 9B'), $user->id);
            }
        }
        // Moodle's own guided tours would open over the gradebook the first time that somebody looks at it.
        $tours = array_filter(\tool_usertours\helper::get_tours(), static fn($tour) => $tour->is_enabled());
        records::set('tours', array_values(array_unique([...(records::get('tours') ?? []), ...array_keys($tours)])));
        $this->set_tours(array_keys($tours), false);
        // The category that every new Moodle has and that this school does not use.
        $default = $DB->get_record('course_categories', ['name' => 'Category 1', 'parent' => 0]);
        if ($default && !$DB->record_exists('course', ['category' => $default->id])) {
            \core_course_category::get($default->id)->delete_full(false);
            set_config('defaultrequestcategory', $grade->id);
        }

        // The school was set up two weeks before the first lesson.
        [$insql, $params] = $DB->get_in_or_equal($ids);
        $set = $semester->week(1, 1) - 14 * DAYSECS + 8 * HOURSECS;
        $DB->execute("UPDATE {course} SET startdate = ?, enddate = ?, timecreated = ? WHERE id $insql",
            [$semester->start, $semester->week(13, 1), $set, ...$params]);
        $DB->execute("UPDATE {user_enrolments} SET timecreated = ? WHERE enrolid IN (SELECT id FROM {enrol} WHERE courseid $insql)",
            [$set, ...$params]);
        $users = $DB->get_fieldset_sql("SELECT DISTINCT u.id FROM {user} u WHERE u.deleted = 0 AND u.email LIKE '%@selamschool.example' AND u.id <= ?",
            [records::get('from')['user']]);
        records::set('users', $users);
        records::set('courses', $ids);
        [$insql, $params] = $DB->get_in_or_equal($users);
        $DB->execute("UPDATE {user} SET timecreated = ?, firstaccess = 0, lastaccess = 0, lastlogin = 0, currentlogin = 0 WHERE id $insql",
            [$set, ...$params]);
        $DB->delete_records_select('user_lastaccess', "userid $insql", $params);
        rebuild_course_cache(0, true);
        $this->say('School: departments, people and dates');
    }

    private function ensure_user(string $username, string $first, string $last): \stdClass {
        global $CFG, $DB;

        $id = $DB->get_field('user', 'id', ['username' => $username, 'deleted' => 0]);
        $id = $id ?: \core\user::create_user((object) [
            'username' => $username, 'password' => hash_internal_user_password(\local_netib\demo\school::get_password()),
            'firstname' => $first, 'lastname' => $last, 'email' => "$username@selamschool.example", 'auth' => 'manual',
            'confirmed' => 1, 'mnethostid' => $CFG->mnet_localhost_id, 'city' => 'Addis Ababa', 'country' => 'ET',
            'maildisplay' => \core_user::MAILDISPLAY_HIDE,
        ], false, false);
        return \core_user::get_user($id);
    }

    /** Removes the activities of the small school and what tests have left in its courses. Anything else stays and is named. */
    private function clear_small_school(array $courses): void {
        global $DB;

        $removed = 0;
        foreach ($courses as $course) {
            // Read before the first is removed: some of them wait for others.
            $names = [];
            foreach (get_fast_modinfo($course)->get_cms() as $cm) {
                if ($cm->modname !== 'forum') {
                    $names[$cm->id] = $cm->name;
                }
            }
            foreach ($names as $cmid => $name) {
                if (in_array($name, self::REPLACED, true)) {
                    course_delete_module($cmid);
                    $removed++;
                } else {
                    $this->say("Kept, because it was not generated: $name in $course->fullname");
                }
            }
            $forum = forum_get_course_forum($course->id, 'news');
            $cm = get_coursemodule_from_instance('forum', $forum->id, $course->id);
            foreach ($DB->get_records('forum_discussions', ['forum' => $forum->id, 'name' => "Welcome to $course->fullname"]) as $discussion) {
                forum_delete_discussion($discussion, true, $course, $cm, $forum);
            }
            foreach ($DB->get_records_select('event', "courseid = ? AND eventtype = 'course' AND name IN ('Lesson', ?)",
                    [$course->id, "$course->fullname lesson"]) as $event) {
                \calendar_event::load($event)->delete();
            }
            (new \tool_recyclebin\course_bin($course->id))->delete_all_items();
        }
        // Extensions that tests gave for homework that they deleted afterwards.
        $DB->delete_records_select('event', "modulename = 'assign' AND eventtype = 'extension' AND instance NOT IN (SELECT id FROM {assign})");
        // Traces of tests: visits, notices, and accounts' last visits. The accounts themselves stay.
        [$insql, $params] = $DB->get_in_or_equal(array_column($courses, 'id'));
        $DB->delete_records_select('logstore_standard_log', "courseid $insql", $params);
        $school = "SELECT id FROM {user} WHERE email LIKE '%@selamschool.example'";
        $DB->delete_records_select('logstore_standard_log', "courseid <= 1 AND userid IN ($school)");
        $DB->delete_records_select('message_popup_notifications', "notificationid IN (SELECT id FROM {notifications} WHERE useridto IN ($school))");
        $DB->delete_records_select('notifications', "useridto IN ($school)");
        $this->say("Small school: $removed activities replaced");
    }

    /** Messages, the calendar, and what depends on all courses. */
    public function finish(): void {
        global $DB;

        $semester = $this->semester();
        $this->write_messages($semester);
        clock::set($semester->now());
        \core\session\manager::set_user(get_admin());
        $count = calendar::write($semester);
        $this->say("Calendar: $count lessons and dates");

        // The courses were written side by side; the last visit to the school is the last to any of them.
        $DB->execute('UPDATE {user} SET lastaccess = (SELECT MAX(a.timeaccess) FROM {user_lastaccess} a WHERE a.userid = {user}.id)
            WHERE id IN (SELECT userid FROM {user_lastaccess})');
        $DB->execute('UPDATE {user} SET lastlogin = lastaccess, currentlogin = lastaccess,
                firstaccess = COALESCE((SELECT MIN(l.timecreated) FROM {logstore_standard_log} l WHERE l.userid = {user}.id), lastaccess)
            WHERE id IN (SELECT userid FROM {user_lastaccess})');
        // Notices older than two days have been read.
        $DB->execute('UPDATE {notifications} SET timeread = timecreated + 3600 WHERE timeread IS NULL AND timecreated < ?', [$semester->day(-1)]);
        foreach ($this->get_courses() as $course) {
            grade_regrade_final_grades($course->id);
        }
        $this->say('Finished');
    }

    /** Conversations between teachers and students, in the order in which they were written. */
    private function write_messages(semester $semester): void {
        global $DB;

        $messages = [];
        $courses = $this->get_courses();
        foreach (self::CONTENT as $file => $code) {
            $content = require(__DIR__ . "/../content/$file.php");
            foreach ($content['threads'] as $thread) {
                $student = \core_user::get_user_by_username(array_shift($thread), '*', null, MUST_EXIST);
                $group = groups_get_user_groups($courses[$code]->id, $student->id)[0][0];
                $teachers = groups_get_members($group, 'u.*', 'u.username');
                $teacher = current(array_filter($teachers, static fn($user) => str_starts_with($user->username, 'teacher')));
                foreach ($thread as $number => [$who, $day, $hour, $text]) {
                    [$from, $to] = $who === 't' ? [$teacher, $student] : [$student, $teacher];
                    $time = $semester->day($day, $hour + people::draw($text) * 0.7);
                    $isanswered = isset($thread[$number + 1]) || $day < -2;
                    $messages[] = [$time, $from, $to, strtr($text, ['{name}' => $student->firstname]), $isanswered];
                }
            }
        }
        usort($messages, static fn($a, $b) => $a[0] <=> $b[0]);
        foreach ($messages as [$time, $from, $to, $text, $isanswered]) {
            clock::set($time);
            \core\session\manager::set_user($from);
            $last = (int) $DB->get_field_sql('SELECT MAX(id) FROM {messages}');
            if (contact::send([$to->id], $text)->sent !== 1) {
                throw new \RuntimeException("The message from $from->username to $to->username was refused.");
            }
            if ($isanswered) {
                clock::set($time + 40 * MINSECS);
                foreach ($DB->get_records_select('messages', 'id > ?', [$last]) as $message) {
                    \core_message\api::mark_message_as_read($to->id, $message, $time + 40 * MINSECS);
                }
            }
        }
        $this->say(count($messages) . ' messages between teachers and students');
    }

    /** Brings the dates of the generated records to today. */
    public function move_to_today(): void {
        global $DB;

        $this->require_done();
        $old = $this->semester();
        $new = new semester(time() - 7 * HOURSECS);
        // Rounded, because a day on which clocks change is not 24 hours long.
        $days = (int) round(($new->today - $old->today) / DAYSECS);
        if ($days === 0) {
            $this->say('The dates are those of today already.');
            return;
        }
        if ($days < 0) {
            cli_error('The dates are later than today. Is the clock of this computer right?');
        }
        $moved = records::shift($days, $old->now());
        records::set('today', $new->today);
        records::set('written', $new->now());

        // Units that are still to open follow the weeks of the new date, unless a teacher has changed the condition.
        foreach (self::CONTENT as $code) {
            for ($week = semester::NOW + 1; $week <= 10; $week++) {
                $DB->execute("UPDATE {course_modules} SET availability = ? WHERE idnumber LIKE ? AND availability = ?", [
                    calendar::condition($new->week($week, 1, 6)), course::MARK . "$code-w$week-%", calendar::condition($old->week($week, 1, 6)),
                ]);
            }
        }
        \core\session\manager::set_user(get_admin());
        calendar::write($new);
        purge_all_caches();
        $this->say(sprintf('%d records moved by %d days. Today is %s, in week 8.', array_sum($moved), $days,
            userdate($new->today, '%A, %d %B %Y')));
        if ($kept = array_map('count', records::get('kept') ?? [])) {
            $this->say('Left alone because somebody changed them: ' . implode(', ', array_map(
                static fn($table, $count) => "$count in $table", array_keys($kept), $kept)));
        }
    }

    /** Takes the generated records away. The accounts, class sections and courses stay. */
    public function remove(bool $isforced): void {
        global $DB;

        if (records::get('state') === null) {
            $this->say('There is nothing to remove.');
            return;
        }
        if (records::get('state') === 'done' && !$isforced && ($found = records::find_genuine())) {
            cli_error('Nothing was removed. People have worked with the generated homework and quizzes since: ' . implode(', ', $found)
                . '. Make a backup (./docker/netib backup), then use remove --also-work.');
        }
        \core\session\manager::set_user(get_admin());
        // After an interrupted run there is no last id. Then everything after the first belongs to it.
        records::set('to', records::get('to') ?? records::mark());
        $ranges = records::ranges();
        foreach ($this->get_courses() as $course) {
            foreach ($DB->get_records_select('course_modules', "course = ? AND idnumber LIKE '" . course::MARK . "%'", [$course->id]) as $cm) {
                course_delete_module($cm->id);
            }
            $forum = forum_get_course_forum($course->id, 'news');
            $cm = get_coursemodule_from_instance('forum', $forum->id, $course->id);
            if (isset($ranges['forum_discussions'])) {
                foreach ($DB->get_records_select('forum_discussions', 'forum = ? AND id BETWEEN ? AND ?',
                        [$forum->id, ...$ranges['forum_discussions']]) as $discussion) {
                    forum_delete_discussion($discussion, true, $course, $cm, $forum);
                }
            }
            foreach (\grade_category::fetch_all(['courseid' => $course->id]) ?: [] as $category) {
                $ismade = isset($ranges['grade_categories']) && $category->id >= $ranges['grade_categories'][0]
                    && $category->id <= $ranges['grade_categories'][1];
                if ($ismade && !$category->is_course_category()) {
                    $category->delete();
                }
            }
            rebuild_course_cache($course->id);
        }
        calendar::remove();
        foreach ([
            'message_user_actions', 'messages', 'message_popup_notifications', 'notifications', 'logstore_standard_log', 'event',
            'grade_grades_history', 'grade_items_history', 'grade_categories_history',
        ] as $table) {
            if (isset($ranges[$table])) {
                $DB->delete_records_select($table, 'id BETWEEN ? AND ?', $ranges[$table]);
            }
        }
        if (isset($ranges['message_conversations'])) {
            // Not the ones in which people have gone on writing.
            $empty = 'BETWEEN ? AND ? AND %s NOT IN (SELECT conversationid FROM {messages})';
            $DB->delete_records_select('message_conversation_members', 'conversationid ' . sprintf($empty, 'conversationid'),
                $ranges['message_conversations']);
            $DB->delete_records_select('message_conversations', 'id ' . sprintf($empty, 'id'), $ranges['message_conversations']);
        }
        $this->set_tours(records::get('tours') ?? [], true);
        records::forget();
        purge_all_caches();
        $this->say('The generated records are removed. The accounts, class sections and courses are still there.');
    }

    /** @param int[] $ids */
    private function set_tours(array $ids, bool $isenabled): void {
        foreach (array_intersect_key(\tool_usertours\helper::get_tours(), array_flip($ids)) as $tour) {
            $tour->set_enabled($isenabled ? \tool_usertours\tour::ENABLED : \tool_usertours\tour::DISABLED);
            $tour->persist();
        }
    }

    private function require_done(): void {
        if (records::get('state') !== 'done') {
            cli_error('The semester is not there, or not complete. Use populate.');
        }
    }

    /** What is there. */
    public function status(): void {
        $state = records::get('state');
        if ($state !== 'done') {
            $this->say($state === null ? 'No semester has been generated.' : 'A run has begun and not finished.');
            return;
        }
        $this->say('Dates are those of ' . userdate($this->semester()->today, '%A, %d %B %Y') . ', week 8 of the semester.');
        foreach (check::count() as $name => $number) {
            $this->say(sprintf('%8d %s', $number, $name));
        }
    }
}
