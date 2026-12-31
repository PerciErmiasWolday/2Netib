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

namespace local_netib\demo;

/**
 * A fictional Ethiopian school, built through the same APIs the interface uses.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class school {
    /** Email domain reserved for examples, so nothing can ever be delivered. */
    private const DOMAIN = 'selamschool.example';

    /** Class sections; each becomes a cohort and, through cohort sync, a group in every course. */
    private const SECTIONS = ['9A', '9B', '9C', '9D'];

    /** Students per section. */
    private const SECTION_SIZE = 25;

    /** Course code => [name, summary, topics, [first teacher], [second teacher]]. */
    private const COURSES = [
        'MATH9' => ['Grade 9 Mathematics', 'Number, algebra, geometry and statistics.',
            ['The number system', 'Solving equations', 'Further on sets', 'Geometry and measurement'],
            ['Abebe', 'Tadesse'], ['Meseret', 'Alemu']],
        'PHYS9' => ['Grade 9 Physics', 'Measurement, motion, force and energy.',
            ['Physics and human society', 'Physical quantities', 'Motion in a straight line', 'Force, work and energy'],
            ['Dawit', 'Haile'], ['Tigist', 'Bekele']],
        'ENGL9' => ['Grade 9 English', 'Reading, writing, listening and speaking.',
            ['Living in urban areas', 'Study skills', 'Traffic accidents', 'National parks'],
            ['Hiwot', 'Girma'], ['Yonas', 'Tesfaye']],
        'CHEM9' => ['Grade 9 Chemistry', 'Matter, atoms and chemical bonding.',
            ['Chemistry and its importance', 'Measurements', 'Structure of the atom', 'Periodic classification'],
            ['Selamawit', 'Desta'], ['Getachew', 'Worku']],
        'BIOL9' => ['Grade 9 Biology', 'Living things, cells and reproduction.',
            ['Introduction to biology', 'Characteristics of organisms', 'Cells', 'Reproduction'],
            ['Fikirte', 'Assefa'], ['Solomon', 'Kebede']],
    ];

    /** Course code => [[title, instructions, days until due, points, typed answer], ...]. */
    private const HOMEWORK = [
        'MATH9' => [
            ['Rational and irrational numbers', 'Answer questions 1 to 10. Show each step.', -12, 20,
                'A rational number can be written as a fraction of two integers. The square root of 2 cannot.'],
            ['Linear equations', 'Solve the eight equations on the worksheet and check each answer.', -3, 20,
                'For 3x + 5 = 20, subtract 5 to get 3x = 15, so x = 5. Check: 3(5) + 5 = 20.'],
            ['Sets & Venn diagrams', 'Draw a Venn diagram for each question. A clear photograph is fine.', 5, 20, ''],
        ],
        'PHYS9' => [
            ['Units and measurement', 'Convert the ten quantities to SI units.', -9, 10,
                '72 km/h = 72 x 1000 / 3600 = 20 m/s.'],
            ['Motion graphs', 'Describe the journey shown by each distance-time graph.', 2, 10, ''],
        ],
        'ENGL9' => [
            ['My town: descriptive paragraph', 'Write 120 to 150 words describing the place where you live.', -6, 15,
                'I live in Bahir Dar, near the lake. In the morning the streets are quiet and the air is cool.'],
            ['Reading response', 'Summarise the passage in your own words.', 7, 15, ''],
        ],
        'CHEM9' => [
            ['Structure of the atom', 'Draw and label an atom of carbon, oxygen and sodium.', -4, 10,
                'Carbon has 6 protons and 6 electrons, arranged 2 and 4.'],
            ['Periodic table exercise', 'Complete the table for the first 20 elements.', 9, 10, ''],
        ],
        'BIOL9' => [
            ['Plant and animal cells', 'Compare the two cells. Give three similarities and three differences.', -8, 10,
                'Both cells have a nucleus. Only the plant cell has a cell wall and chloroplasts.'],
            ['Using a microscope', 'Write the steps for preparing an onion skin slide.', 4, 10, ''],
        ],
    ];

    /** Identifies the demonstration quiz. */
    private const QUIZ = 'SELAM-QUIZ-1';

    /** Quiz questions in Moodle's GIFT format. */
    private const QUIZ_QUESTIONS = <<<'GIFT'
        ::Solve 1:: Solve x + 7 \= 12. {=x \= 5 ~x \= 19 ~x \= 7 ~x \= -5}

        ::Solve 2:: What is the value of x in 4x \= 36? {#9:0}

        ::True or false:: The equation 2x + 1 \= 2x + 3 has no solution. {TRUE}

        ::Name:: What do we call the number in front of a variable, such as the 3 in 3x? {=coefficient =a coefficient}
        GIFT;

    /** Questions of the Biology quiz. */
    private const CELL_QUESTIONS = <<<'GIFT'
        ::Control:: Which part of the cell controls what the cell does? {=The nucleus ~The cell wall ~The cytoplasm ~The vacuole}

        ::Only plants:: Animal cells have a cell wall. {FALSE}

        ::Energy:: Where does a plant cell make food from sunlight? {=In the chloroplasts ~In the nucleus ~In the cell membrane}
        GIFT;

    /** Identifies the first lesson, and with it all of them. */
    private const LESSONS = 'SELAM-LESSON-1';

    /** Course code => the unit taught now, and lessons as [unit, type, name, text or address, published]. */
    private const MATERIAL = [
        'MATH9' => [2, [
            [1, 'text', 'Kinds of numbers', "Natural numbers are the numbers we count with: 1, 2, 3 and so on.\n\n"
                . "Integers add zero and the negative numbers. Rational numbers can be written as a fraction of two integers.\n\n"
                . "Numbers such as the square root of 2 cannot be written as a fraction. They are irrational.", true],
            [2, 'text', 'Equations with one unknown', "An equation says that two things are equal. In x + 7 = 12 we look for the "
                . "number that makes it true.\n\nWhatever you do to one side, do to the other side too. Take 7 from both sides and "
                . "you find x = 5.\n\nCheck your answer: put 5 in the place of x. 5 + 7 is 12, so it is right.", true],
            [2, 'file', 'Worksheet: linear equations', '', true],
            [2, 'text', 'Equations with brackets', "Open the brackets first. 3(x + 2) = 18 becomes 3x + 6 = 18.\n\n"
                . "Then go on as before: 3x = 12, so x = 4.", true],
            [2, 'link', 'Practice: solving equations', 'https://example.org/linear-equations', true],
            [3, 'text', 'Sets and their members', "A set is a collection of things that belong together. We write its members "
                . "between "
                . "braces: A = {2, 4, 6, 8}.", true],
            [4, 'text', 'Angles in a triangle', 'The three angles of a triangle always add up to 180 degrees.', false],
        ]],
        'BIOL9' => [1, [
            [1, 'text', 'What living things have in common', "All living things grow, use energy, react to what is around them and "
                . "have young.\n\nAll of them are made of cells. Some have only one.", true],
            [1, 'text', 'Looking at cells', "A cell is too small to see without a microscope. An onion skin is one cell thick, "
                . "which "
                . "makes it easy to look at.\n\nPut a drop of iodine on it. The nucleus takes up the colour.", true],
        ]],
    ];

    /** Given names for students. */
    private const GIVEN = [
        'Hanna', 'Bereket', 'Saron', 'Natnael', 'Eden', 'Kaleb', 'Mahlet', 'Yared', 'Bethlehem', 'Abel',
        'Feven', 'Henok', 'Lidiya', 'Samuel', 'Rahel', 'Biruk', 'Meron', 'Robel', 'Hana', 'Dagim',
        'Chaltu', 'Lensa', 'Gadisa', 'Ayantu', 'Tolosa', 'Hodan', 'Abdi', 'Fadumo', 'Kidist', 'Mikias',
    ];

    /** Fathers' names, used as the second name in Ethiopia. */
    private const FATHER = [
        'Tesfaye', 'Bekele', 'Girma', 'Alemayehu', 'Mulugeta', 'Kebede', 'Gebremedhin', 'Hailu', 'Negash', 'Wolde',
        'Tolera', 'Ahmed', 'Mohammed', 'Berhanu', 'Getahun', 'Lemma', 'Abera',
    ];

    /** Written comments, matched to the share of points earned. */
    private const COMMENTS = [
        90 => 'Excellent work. Your steps are clear and complete.',
        75 => 'Good work. Check the questions I marked and correct them in your exercise book.',
        60 => 'You understand the main idea. Show more of your working next time.',
        0 => 'Please see me after class so that we can go through this together.',
    ];

    /**
     * Builds the school unless it already exists.
     *
     * @param callable $log Receives progress lines.
     * @return bool False when there was nothing to do.
     */
    public function create(callable $log): bool {
        global $CFG, $DB, $SITE;

        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/cohort/lib.php');
        require_once($CFG->dirroot . '/group/lib.php');
        require_once($CFG->dirroot . '/calendar/lib.php');
        require_once($CFG->dirroot . '/enrol/cohort/locallib.php');
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        require_once($CFG->libdir . '/resourcelib.php');

        if ($DB->record_exists('course_categories', ['idnumber' => 'SELAM-2019-G9'])) {
            return false;
        }

        // One school or nothing: a failure part-way leaves no half-built data behind.
        $transaction = $DB->start_delegated_transaction();

        // The site record is not an ordinary course; core's own site name setting writes it the same way.
        $DB->update_record('course', (object) ['id' => $SITE->id, 'fullname' => 'Selam Secondary School']);
        \core_courseformat\base::reset_course_cache($SITE->id);
        $school = \core_course_category::create(['name' => 'Selam Secondary School', 'idnumber' => 'SELAM']);
        $category = \core_course_category::create([
            'name' => 'Grade 9, 2019 E.C.',
            'idnumber' => 'SELAM-2019-G9',
            'parent' => $school->id,
        ]);

        $admin = $this->create_user('schooladmin', 'Almaz', 'Demissie');
        role_assign($this->role('schooladmin'), $admin->id, \core\context\system::instance()->id);
        $log('School administrator');

        $cohorts = $this->create_sections($category);
        $log('100 students in 4 class sections');

        $number = 1;
        foreach (self::COURSES as $code => [$name, $summary, $topics, $first, $second]) {
            $teachers = [
                $this->create_user(sprintf('teacher%02d', $number++), ...$first),
                $this->create_user(sprintf('teacher%02d', $number++), ...$second),
            ];
            $course = $this->create_course($category, $code, $name, $summary, $topics, $cohorts, $teachers);
            $this->create_homework($course, $code, $teachers);
            $this->create_extras($course, $name, $teachers[0]);
            $log("$name: 2 teachers, homework, submissions, grades");
        }

        $this->add_missing($log);
        $transaction->allow_commit();
        \core\session\manager::set_user(get_admin());
        return true;
    }

    /**
     * Adds the parts that older versions of the demonstration school did not have.
     *
     * @param callable $log Receives progress lines.
     * @return bool False when there was nothing to do.
     */
    public function add_missing(callable $log): bool {
        global $DB;

        $course = $DB->get_record('course', ['idnumber' => 'SELAM-2019-MATH9'], '*', MUST_EXIST);
        $changed = false;

        if (!$DB->record_exists('user', ['username' => 'departmenthead'])) {
            $category = $DB->get_field('course_categories', 'id', ['idnumber' => 'SELAM-2019-G9'], MUST_EXIST);
            $head = $this->create_user('departmenthead', 'Mulu', 'Worku');
            role_assign($this->role('departmenthead'), $head->id, \core\context\coursecat::instance($category)->id);

            $assistant = $this->create_user('assistant', 'Betelhem', 'Tadesse');
            $manual = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
            enrol_get_plugin('manual')->enrol_user($manual, $assistant->id, $this->role('teacher'));

            $parent = $this->create_user('parent', 'Tesfaye', 'Lemma');
            $child = $DB->get_field('user', 'id', ['username' => 'student001'], MUST_EXIST);
            role_assign($this->role('parent'), $parent->id, \core\context\user::instance($child)->id);
            $log('Department head, teaching assistant and parent');
            $changed = true;
        }
        if (!$DB->record_exists('user', ['username' => 'appointments'])) {
            $person = $this->create_user('appointments', 'Genet', 'Abera');
            role_assign($this->role('appointments'), $person->id, \core\context\system::instance()->id);
            $log('Person responsible for teaching appointments');
            $changed = true;
        }
        if (!$DB->record_exists('course_modules', ['course' => $course->id, 'idnumber' => self::QUIZ])) {
            $this->create_quiz($course);
            $log('Mathematics quiz');
            $changed = true;
        }
        if (!$DB->record_exists('course_modules', ['course' => $course->id, 'idnumber' => self::LESSONS])) {
            foreach (self::MATERIAL as $code => [$unit, $lessons]) {
                $this->create_lessons($DB->get_record('course', ['idnumber' => "SELAM-2019-$code"]), $unit, $lessons);
            }
            $biology = $DB->get_record('course', ['idnumber' => 'SELAM-2019-BIOL9'], '*', MUST_EXIST);
            $this->create_quiz($biology, 1, 'Quiz: parts of a cell', self::CELL_QUESTIONS);
            $log('Lessons in Mathematics and Biology, and a Biology quiz');
            $changed = true;
        }
        if ($this->separate_sections($course)) {
            $log('Class sections are separate; the teaching assistant works with section 9A');
            $changed = true;
        }
        return $changed;
    }

    /**
     * Keeps class sections apart and gives the teaching assistant one of them.
     *
     * @param \stdClass $mathematics The course the assistant helps in.
     * @return bool False when there was nothing to do.
     */
    private function separate_sections(\stdClass $mathematics): bool {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/group/lib.php');

        $changed = false;
        $category = $DB->get_field('course_categories', 'id', ['idnumber' => 'SELAM-2019-G9'], MUST_EXIST);
        foreach ($DB->get_records('course', ['category' => $category]) as $course) {
            $visible = ['course' => $course->id, 'groupmode' => VISIBLEGROUPS];
            if ($course->groupmode == SEPARATEGROUPS && !$DB->record_exists('course_modules', $visible)) {
                continue;
            }
            $DB->set_field('course', 'groupmode', SEPARATEGROUPS, ['id' => $course->id]);
            $DB->set_field('course_modules', 'groupmode', SEPARATEGROUPS, $visible);
            rebuild_course_cache($course->id);
            $changed = true;
        }
        $DB->set_field('course_modules', 'groupmode', SEPARATEGROUPS, ['course' => $mathematics->id, 'idnumber' => self::QUIZ]);

        $assistant = $DB->get_field('user', 'id', ['username' => 'assistant'], MUST_EXIST);
        if (!groups_get_user_groups($mathematics->id, $assistant)[0]) {
            groups_add_member(groups_get_group_by_name($mathematics->id, 'Section 9A'), $assistant);
            $changed = true;
        }
        return $changed;
    }

    /**
     * Lessons in the units of a course, one of them waiting for another, and the unit that is taught now.
     *
     * @param \stdClass $course
     * @param int $current
     * @param array $lessons See MATERIAL.
     */
    private function create_lessons(\stdClass $course, int $current, array $lessons): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->libdir . '/pdflib.php');

        $context = \core\context\course::instance($course->id);
        $contacts = get_enrolled_users($context, 'moodle/course:manageactivities', 0, 'u.*', 'u.id');
        \core\session\manager::set_user(reset($contacts));
        $previous = 0;
        $isfirst = $course->shortname === 'MATH9';
        foreach ($lessons as [$unit, $type, $name, $content, $ispublished]) {
            $data = \local_netib\local\material::get_defaults($course, $type, $unit);
            $data->name = $name;
            $data->published = $ispublished;
            $data->text = $data->address = $content;
            $draftid = 0;
            if ($type === 'file') {
                $draftid = file_get_unused_draft_itemid();
                get_file_storage()->create_file_from_string([
                    'contextid' => \core\context\user::instance($USER->id)->id,
                    'component' => 'user', 'filearea' => 'draft', 'itemid' => $draftid,
                    'filepath' => '/', 'filename' => 'worksheet-linear-equations.pdf',
                ], $this->create_worksheet());
                $data->description = 'Print it, or copy the questions into your exercise book.';
            }
            $cmid = \local_netib\local\material::create($course, $data, $draftid);
            if ($isfirst) {
                $DB->set_field('course_modules', 'idnumber', self::LESSONS, ['id' => $cmid]);
                $isfirst = false;
            }
            if ($unit > $current && $previous) {
                // Opens when the lesson before it is done.
                $DB->set_field('course_modules', 'availability', json_encode(\core_availability\tree::get_root_json([
                    \availability_completion\condition::get_json($previous, COMPLETION_COMPLETE),
                ])), ['id' => $cmid]);
            }
            $previous = $unit <= $current ? $cmid : $previous;
        }
        // Lessons come before the homework and the quiz of their unit.
        $actions = \core_courseformat\formatactions::cm($course);
        foreach (get_fast_modinfo($course)->get_section_info_all() as $section) {
            foreach ($section->get_sequence_cm_infos() as $cm) {
                if ($section->sectionnum && in_array($cm->modname, ['assign', 'quiz'])) {
                    $actions->move_end_section((int) $cm->id, (int) $section->id);
                }
            }
        }
        \core_courseformat\formatactions::section($course)->set_marker(
            get_fast_modinfo($course)->get_section_info($current),
            true,
        );
        rebuild_course_cache($course->id);
    }

    /**
     * A printable worksheet.
     *
     * @return string The file.
     */
    private function create_worksheet(): string {
        $pdf = new \pdf();
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();
        $pdf->writeHTML('<h1>Linear equations</h1><p>Name: ______________________ &nbsp; Section: ________</p>'
            . '<p>Find x. Show your steps.</p><ol><li>x + 9 = 21<br></li><li>4x = 36<br></li><li>2x - 5 = 11<br></li>'
            . '<li>3(x + 2) = 18<br></li><li>5x + 1 = 3x + 9<br></li></ol>');
        return $pdf->Output('worksheet.pdf', 'S');
    }

    /**
     * A short quiz, open now, that marks itself.
     *
     * @param \stdClass $course
     * @param int $unit
     * @param string $name
     * @param string $questions In GIFT format.
     */
    private function create_quiz(
        \stdClass $course,
        int $unit = 2,
        string $name = 'Quiz: linear equations',
        string $questions = self::QUIZ_QUESTIONS,
    ): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        require_once($CFG->libdir . '/questionlib.php');
        require_once($CFG->dirroot . '/question/format.php');
        require_once($CFG->dirroot . '/question/format/gift/format.php');

        $today = usergetmidnight(time());
        $settings = [
            'modulename' => 'quiz',
            'course' => $course->id,
            'section' => $unit,
            'visible' => 1,
            'cmidnumber' => self::QUIZ,
            'groupmode' => SEPARATEGROUPS,
            'name' => $name,
            'introeditor' => [
                'text' => '<p>A few questions, 20 minutes, two attempts.</p>',
                'format' => FORMAT_HTML,
                'itemid' => 0,
            ],
            'timeopen' => $today - DAYSECS,
            'timeclose' => $today + 15 * DAYSECS - MINSECS,
            'timelimit' => 20 * MINSECS,
            'overduehandling' => 'autosubmit',
            'graceperiod' => 0,
            'grade' => 10,
            'attempts' => 2,
            'attemptonlast' => 0,
            'grademethod' => QUIZ_GRADEHIGHEST,
            'preferredbehaviour' => 'deferredfeedback',
            'questionsperpage' => 1,
            'navmethod' => QUIZ_NAVMETHOD_FREE,
            'shuffleanswers' => 1,
            'decimalpoints' => 2,
            'questiondecimalpoints' => -1,
            'quizpassword' => '',
            'subnet' => '',
            'browsersecurity' => '-',
            'delay1' => 0,
            'delay2' => 0,
            'sumgrades' => 0,
        ];
        // Students see their marks at once, and the right answers only after the quiz closes.
        foreach (['attempt', 'maxmarks', 'marks', 'correctness', 'specificfeedback'] as $field) {
            $settings["{$field}immediately"] = $settings["{$field}open"] = $settings["{$field}closed"] = 1;
        }
        $settings['rightanswerclosed'] = $settings['generalfeedbackclosed'] = 1;
        $module = create_module((object) $settings);

        // Questions belong to the quiz itself, as they do when a teacher writes them on the quiz page.
        $context = \core\context\module::instance($module->coursemodule);
        $file = make_request_directory() . '/quiz.gift';
        file_put_contents($file, $questions);
        $format = new \qformat_gift();
        $format->setCategory(question_get_default_category($context->id, true));
        $format->setContexts([$context]);
        $format->setCourse($course);
        $format->setFilename($file);
        $format->setMatchgrades('error');
        $format->setCatfromfile(false);
        $format->setContextfromfile(false);
        $format->setStoponerror(true);
        $format->set_display_progress(false);
        if (!$format->importpreprocess() || !$format->importprocess() || !$format->questionids) {
            throw new \moodle_exception('cannotimport', 'question');
        }
        $quiz = $DB->get_record('quiz', ['id' => $module->instance], '*', MUST_EXIST);
        foreach ($format->questionids as $questionid) {
            quiz_add_quiz_question($questionid, $quiz, 0, 1);
        }
        \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
    }

    /**
     * Creates one account.
     *
     * @param string $username
     * @param string $firstname
     * @param string $lastname
     * @return \stdClass
     */
    private function create_user(string $username, string $firstname, string $lastname): \stdClass {
        global $CFG;
        static $hash = null;
        // One slow password hash instead of 111: every demonstration account has the same password anyway.
        $hash ??= hash_internal_user_password(self::get_password());

        $id = \core\user::create_user((object) [
            'username' => $username,
            'password' => $hash,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => "$username@" . self::DOMAIN,
            'auth' => 'manual',
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
            'city' => 'Addis Ababa',
            'country' => 'ET',
            'maildisplay' => \core_user::MAILDISPLAY_HIDE,
        ], false, false);
        return \core_user::get_user($id);
    }

    /**
     * Creates the class sections and their students.
     *
     * @param \core_course_category $category
     * @return int[] Section name => cohort id.
     */
    private function create_sections(\core_course_category $category): array {
        $cohorts = [];
        $number = 0;
        foreach (self::SECTIONS as $section) {
            $cohorts[$section] = cohort_add_cohort((object) [
                'contextid' => $category->get_context()->id,
                'name' => "Section $section",
                'idnumber' => "SELAM-2019-$section",
                'descriptionformat' => FORMAT_HTML,
            ]);
            for ($i = 0; $i < self::SECTION_SIZE; $i++, $number++) {
                $student = $this->create_user(
                    sprintf('student%03d', $number + 1),
                    self::GIVEN[$number % count(self::GIVEN)],
                    self::FATHER[$number % count(self::FATHER)],
                );
                cohort_add_member($cohorts[$section], $student->id);
            }
        }
        return $cohorts;
    }

    /**
     * Creates a course, enrols the sections through cohort sync, and gives each teacher two sections.
     *
     * @param \core_course_category $category
     * @param string $code
     * @param string $name
     * @param string $summary
     * @param string[] $topics
     * @param int[] $cohorts
     * @param \stdClass[] $teachers
     * @return \stdClass
     */
    private function create_course(
        \core_course_category $category,
        string $code,
        string $name,
        string $summary,
        array $topics,
        array $cohorts,
        array $teachers,
    ): \stdClass {
        global $DB;

        $course = create_course((object) [
            'category' => $category->id,
            'fullname' => $name,
            'shortname' => $code,
            'idnumber' => "SELAM-2019-$code",
            'summary' => $summary,
            'summaryformat' => FORMAT_HTML,
            'format' => 'topics',
            'numsections' => count($topics),
            'startdate' => usergetmidnight(time()) - 30 * DAYSECS,
            'enddate' => 0,
            'enablecompletion' => 1,
            'groupmode' => SEPARATEGROUPS,
        ]);
        foreach (array_values($topics) as $index => $topic) {
            $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $index + 1]);
            course_update_section($course, $section, ['name' => $topic]);
        }

        $enrol = enrol_get_plugin('cohort');
        $groups = [];
        foreach ($cohorts as $section => $cohortid) {
            $groups[$section] = groups_create_group((object) ['courseid' => $course->id, 'name' => "Section $section"]);
            $enrol->add_instance($course, [
                'customint1' => $cohortid,
                'customint2' => $groups[$section],
                'roleid' => $this->role('student'),
            ]);
        }
        $trace = new \null_progress_trace();
        enrol_cohort_sync($trace, $course->id);

        $manual = enrol_get_plugin('manual');
        $instances = array_filter(
            enrol_get_instances($course->id, true),
            static fn($instance) => $instance->enrol === 'manual',
        );
        foreach ($teachers as $index => $teacher) {
            $manual->enrol_user(reset($instances), $teacher->id, $this->role('editingteacher'));
            foreach (array_slice(array_values($groups), $index * 2, 2) as $groupid) {
                groups_add_member($groupid, $teacher->id);
            }
        }
        return $course;
    }

    /**
     * Sets homework, hands most of it in and grades part of it.
     *
     * @param \stdClass $course
     * @param string $code
     * @param \stdClass[] $teachers
     */
    private function create_homework(\stdClass $course, string $code, array $teachers): void {
        global $DB;

        foreach (self::HOMEWORK[$code] as $position => [$title, $instructions, $days, $points, $answer]) {
            \core\session\manager::set_user($teachers[0]);
            $created = \local_netib\local\homework::create($course, (object) [
                'name' => $title,
                'instructions' => $instructions,
                'topic' => $position + 1,
                'duedate' => usergetmidnight(time()) + ($days + 1) * DAYSECS - MINSECS,
                'grade' => $points,
                'acceptfiles' => 1,
                'accepttext' => 1,
            ]);
            if ($answer === '') {
                continue;
            }

            [$course, $cm] = get_course_and_cm_from_cmid($created->id, 'assign');
            $assign = new \assign($cm->context, $cm, $course);
            $duedate = (int) $assign->get_instance()->duedate;
            // The oldest homework is fully graded; for the rest, half the submissions still wait.
            $gradeall = $position === 0 && $code !== 'CHEM9';

            $students = array_values(get_enrolled_users($cm->context, 'mod/assign:submit', 0, 'u.*', 'u.username'));
            foreach ($students as $index => $student) {
                // Deterministic, so that every installation and every test sees the same school.
                $seed = crc32("$code-$position-{$student->username}");
                if ($seed % 12 === 0) {
                    continue;
                }
                $submitted = $duedate - ($seed % 72) * HOURSECS;
                $this->submit($assign, $student, $answer, $submitted);

                if ($gradeall || $index % 2 === 0) {
                    $percent = 45 + $seed % 56;
                    $teacher = $teachers[$index < count($students) / 2 ? 0 : 1];
                    $this->grade($assign, $student, $teacher, round($points * $percent / 100), $percent);
                }
            }
            $DB->set_field('course_modules', 'added', $duedate - WEEKSECS, ['id' => $cm->id]);
        }
        \core\session\manager::set_user(get_admin());
    }

    /**
     * Hands in a typed answer as the student.
     *
     * @param \assign $assign
     * @param \stdClass $student
     * @param string $answer
     * @param int $time
     */
    private function submit(\assign $assign, \stdClass $student, string $answer, int $time): void {
        global $DB;

        \core\session\manager::set_user($student);
        $submission = $assign->get_user_submission($student->id, true);
        $assign->get_submission_plugin_by_type('onlinetext')->save($submission, (object) [
            'onlinetext_editor' => ['text' => "<p>$answer</p>", 'format' => FORMAT_HTML, 'itemid' => 0],
        ]);
        $submission->status = ASSIGN_SUBMISSION_STATUS_SUBMITTED;
        $submission->timecreated = $submission->timemodified = min($time, time() - HOURSECS);
        $DB->update_record('assign_submission', $submission);
    }

    /**
     * Grades as the teacher, through the call that the grading screen uses.
     *
     * @param \assign $assign
     * @param \stdClass $student
     * @param \stdClass $teacher
     * @param float $grade
     * @param int $percent
     */
    private function grade(\assign $assign, \stdClass $student, \stdClass $teacher, float $grade, int $percent): void {
        \core\session\manager::set_user($teacher);
        foreach (self::COMMENTS as $minimum => $comment) {
            if ($percent >= $minimum) {
                break;
            }
        }
        $assign->save_grade($student->id, (object) [
            'grade' => $grade,
            'attemptnumber' => -1,
            'addattempt' => 0,
            'workflowstate' => '',
            'applytoall' => 0,
            'sendstudentnotifications' => 0,
            'assignfeedbackcomments_editor' => ['text' => "<p>$comment</p>", 'format' => FORMAT_HTML],
        ]);
    }

    /**
     * An announcement, a page to read, and today's lesson.
     *
     * @param \stdClass $course
     * @param string $name
     * @param \stdClass $teacher
     */
    private function create_extras(\stdClass $course, string $name, \stdClass $teacher): void {
        \core\session\manager::set_user($teacher);

        $forum = forum_get_course_forum($course->id, 'news');
        forum_add_discussion((object) [
            'course' => $course->id,
            'forum' => $forum->id,
            'name' => "Welcome to $name",
            'message' => '<p>Bring your exercise book to every lesson. Homework is posted here each week.</p>',
            'messageformat' => FORMAT_HTML,
            'messagetrust' => 0,
            'mailnow' => 0,
            'groupid' => -1,
            'timestart' => 0,
            'timeend' => 0,
            'pinned' => 0,
        ]);

        create_module((object) [
            'modulename' => 'page',
            'course' => $course->id,
            'section' => 0,
            'visible' => 1,
            'cmidnumber' => '',
            'name' => 'Syllabus',
            'introeditor' => ['text' => '', 'format' => FORMAT_HTML, 'itemid' => 0],
            'content' => "<p>This course follows the topics listed on the course page. Homework counts towards your grade.</p>",
            'contentformat' => FORMAT_HTML,
            'display' => RESOURCELIB_DISPLAY_OPEN,
            'printintro' => 0,
            'printlastmodified' => 0,
        ]);

        static $hour = 8;
        \calendar_event::create((object) [
            'eventtype' => 'course',
            'type' => CALENDAR_EVENT_TYPE_STANDARD,
            'name' => 'Lesson',
            'description' => '',
            'format' => FORMAT_HTML,
            'courseid' => $course->id,
            'groupid' => 0,
            'userid' => $teacher->id,
            'modulename' => 0,
            'instance' => 0,
            'timestart' => usergetmidnight(time()) + $hour++ * HOURSECS,
            'timeduration' => 45 * MINSECS,
        ], false);
        \core\session\manager::set_user(get_admin());
    }

    /**
     * Role id by short name.
     *
     * @param string $shortname
     * @return int
     */
    private function role(string $shortname): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST);
    }

    /**
     * Shared password of every demonstration account. It belongs to one computer and is kept in docker/.env.
     *
     * @return string
     */
    public static function get_password(): string {
        return getenv('NETIB_DEMO_PASSWORD')
            ?: throw new \coding_exception('NETIB_DEMO_PASSWORD is not set. Run ./docker/netib up.');
    }
}
