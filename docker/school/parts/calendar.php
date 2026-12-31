<?php
namespace netibschool;

/**
 * The timetable, the dates of the school and the units that are still to open. All of it follows from today's date, so it is
 * made anew whenever the dates are refreshed.
 */
final class calendar {
    /** Marks every event of this class in the field that Moodle keeps for the origin of an event. */
    private const ORIGIN = 'selam-school-calendar';
    private const SECTIONS = ['9A', '9B', '9C', '9D'];
    private const ROOMS = ['9A' => 'Room 8', '9B' => 'Room 9', '9C' => 'Room 10', '9D' => 'Room 11'];
    private const PERIODS = [8, 8.8333, 9.8333, 10.6667];
    /** Days without lessons: month and day => name. Both feasts keep their date in an ordinary year. */
    private const FEASTS = ['01-07' => 'Gena (Christmas): no lessons', '01-19' => 'Timket (Epiphany): no lessons'];

    /** Removes the events of an earlier date and writes those of today's. */
    public static function write(semester $semester): int {
        global $DB;

        self::remove();
        $count = 0;
        $admin = get_admin();
        $add = static function (array $event) use (&$count, $admin) {
            \calendar_event::create((object) ($event + [
                'type' => CALENDAR_EVENT_TYPE_STANDARD, 'description' => '', 'format' => FORMAT_HTML, 'courseid' => 0, 'groupid' => 0,
                'userid' => $admin->id, 'modulename' => 0, 'instance' => 0, 'timeduration' => 0, 'uuid' => self::ORIGIN,
            ]), false);
            $count++;
        };

        $feasts = [];
        for ($day = $semester->start; $day < $semester->week(13, 1); $day += DAYSECS) {
            if ($name = self::FEASTS[userdate($day, '%m-%d', 99, false)] ?? null) {
                $feasts[$day] = $name;
                $add(['eventtype' => 'site', 'name' => $name, 'courseid' => SITEID, 'timestart' => $day, 'timeduration' => DAYSECS - 1]);
            }
        }

        $courses = [];
        foreach (semester::SUBJECTS as $code => $position) {
            $course = $DB->get_record('course', ['idnumber' => "SELAM-2019-$code"], '*', MUST_EXIST);
            $courses[$position] = $course;
            $teachers = array_values(get_enrolled_users(\core\context\course::instance($course->id), 'moodle/course:manageactivities',
                0, 'u.*', 'u.username'));
            $course->teacherids = array_column($teachers, 'id');
            $course->groups = array_flip(array_map(static fn($group) => substr($group->name, -2), groups_get_all_groups($course->id)));
            $add([
                'eventtype' => 'course', 'name' => 'End-of-semester examination', 'courseid' => $course->id,
                'description' => '<p>90 minutes, on everything from weeks 1 to 10. Be in your room at 8:45.</p>',
                'timestart' => $semester->final($code), 'timeduration' => 90 * MINSECS,
            ]);
        }

        // Lessons from last week until the end of week 10. The sum gives each section another subject in every period, so that no
        // teacher is in two rooms at once.
        for ($day = $semester->week(semester::NOW - 1, 1); $day < $semester->week(11, 1); $day += DAYSECS) {
            $weekday = (int) userdate($day, '%u');
            if ($weekday > 5 || isset($feasts[$day])) {
                continue;
            }
            foreach (self::SECTIONS as $number => $section) {
                foreach (self::PERIODS as $period => $hour) {
                    $course = $courses[($number + 2 * $weekday + $period) % 5];
                    $isthisweek = $day >= $semester->week(semester::NOW, 1) && $day < $semester->week(semester::NOW + 1, 1);
                    $room = $section === '9A' && $course->shortname === 'MATH9' && $isthisweek ? 'Room 12' : self::ROOMS[$section];
                    $add([
                        'eventtype' => 'group', 'name' => "Lesson, Section $section, $room", 'courseid' => $course->id,
                        'groupid' => $course->groups[$section], 'userid' => $course->teacherids[intdiv($number, 2)],
                        'timestart' => $day + (int) round($hour * 60) * MINSECS, 'timeduration' => 45 * MINSECS,
                    ]);
                }
            }
        }

        // What only the teachers have in their calendars.
        $meeting = semester::weekday($semester->day(1)) + 15 * HOURSECS;
        foreach ($courses as $course) {
            foreach ($course->teacherids as $userid) {
                $add(['eventtype' => 'user', 'name' => 'Department meeting: results of the mid-semester examination', 'userid' => $userid,
                    'timestart' => $meeting, 'timeduration' => HOURSECS]);
            }
        }
        return $count;
    }

    /** Takes all of it away. */
    public static function remove(): void {
        global $DB;
        foreach ($DB->get_records_select('event', 'uuid = ?', [self::ORIGIN]) as $event) {
            \calendar_event::load($event)->delete();
        }
    }

    /** Lets students open an activity from a certain moment on, and see before that when it will be. */
    public static function open_on(int $cmid, int $time): void {
        global $DB;
        $DB->set_field('course_modules', 'availability', self::condition($time), ['id' => $cmid]);
    }

    public static function condition(int $time): string {
        return json_encode(\core_availability\tree::get_root_json([
            \availability_date\condition::get_json(\availability_date\condition::DIRECTION_FROM, $time),
        ]));
    }
}
