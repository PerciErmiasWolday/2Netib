# The records of Selam Secondary School

This folder fills the development site with a semester of school life: five courses in their eighth week, a hundred students, ten teachers, and everything that has happened between them. It exists so that 2Netib can be looked at as a school would use it.

It is a tool of the development environment. It is not part of the plugin or the theme, and the application has no code that knows about it: what it writes are ordinary Moodle records, and every page treats them as such.

## Commands

| Command | What it does |
| --- | --- |
| `./docker/netib seed` | Creates the accounts, class sections and empty courses, if they are not there. |
| `./docker/netib school populate` | Makes a backup, then writes the semester (about five minutes). Does nothing if it is there already. |
| `./docker/netib school status` | Says for which day the dates were written, and counts what is there. |
| `./docker/netib school check` | Compares the records with each other. Only reads. |
| `./docker/netib school today` | Makes a backup of the database and moves the dates to today. |
| `./docker/netib school remove` | Makes a backup and removes the generated records. The accounts, sections and courses stay. |
| `./docker/netib restore docker/backups/<folder>` | Puts any of these backups back. With `--check` only into the site for the checks, to see whether it is good. |

Homework is due today, tomorrow and next week as seen from the day for which the records were written. Some days later run `school today`, otherwise everything becomes overdue, as it would in a real school. A day begins at 7:00 in Addis Ababa; before that `today` still means the day before.

## How it works

**The clock.** Moodle writes the time into each record itself. Writing a semester with today's clock and correcting thousands of dates afterwards would leave traces everywhere. Instead, each step runs in a process whose clock says what it said then (`parts/clock.php`, with the library libfaketime). A piece of homework from the third week is handed in, graded and logged in the third week.

**The functions of the application.** Teachers set homework, grade, return work, give extensions and write announcements through the classes behind the pages of 2Netib (`homework`, `material`, `grader`, `announcements`, `contact`); students hand in through `handin` and sit quizzes through Moodle's question engine. The same checks of permissions apply. If a teacher may not grade a section, the run stops. Grades are never written into the gradebook: Moodle calculates every total.

A few fields are set directly in the database because no function exists for them: the dates of accounts, enrolments and courses that were there before, the last visit of each account, and the condition that opens a unit on a certain day.

**Students who differ.** `parts/people.php` gives each student an ability, a trend, stronger and weaker subjects, and habits. Some have a story: improving, struggling in one subject, often missing work, often late, good at homework but not in examinations, revising after feedback, or not seen for two weeks. Whether an answer is right follows from this. A wrong answer is one of the mistakes that the content file lists for that question, with the marks and the remark that belong to it. So the grade, the comment and the work always agree.

Nothing uses chance. Each decision is calculated from the account name and the task, and a second run gives the same school.

**Work on paper.** `parts/paper.php` draws pages of an exercise book with four free handwriting fonts and makes typed and scanned PDF files. The drawing of a cell or an atom shows only what the answer names.

**The content.** `content/*.php` has one file for each subject: lessons, worksheets, homework with answers and typical mistakes, quizzes, announcements and conversations. All of it was written for 2Netib.

| File | Task |
| --- | --- |
| `run.php` | The command, and the conditions under which it runs |
| `parts/school.php` | Everything around the courses: departments, messages, dates, removal |
| `parts/course.php` | One course, played in the order of its events |
| `parts/semester.php` | Which day is which, seen from today |
| `parts/calendar.php` | Timetable, holidays, meetings, final examinations |
| `parts/records.php` | Which records are generated, and how their dates move |
| `parts/check.php` | Comparisons between the records |

## What keeps it apart from real work

- **It refuses to run** unless `NETIB_ENV` is `development`, the address of the site is on this computer, and sending email is switched off. A production site meets none of these.
- **Nothing is sent.** Messages and notices stay in the site's own inbox.
- **Generated records are known.** Before the first record the highest id of each table is noted, and again after the last (settings of `docker_school` in `config_plugins`). What lies between is generated. Generated activities also carry an ID number that begins with `SELAM-`.
- **`today` leaves people's work alone.** Records that were added later, or changed since, keep their dates. The command says how many it left. If somebody has graded a piece of generated work, the work keeps its date as well, so that it does not look newer than its grade.
- **`remove` stops** when somebody has handed in or graded generated homework, or taken a generated quiz. `remove --also-work` removes that work too.
- **One setting of the site changes:** Moodle's own guided tours are switched off, because they would open over the gradebook. `remove` switches them on again.
- **An interrupted run** is removed and repeated by the next `populate`.

## Limits

- The dates move by whole days, so a deadline of the past can fall on another weekday than before. The timetable, meetings and examinations are written anew and stay on weekdays.
- The semester begins eight weeks before today, whatever the season. It does not follow the Ethiopian school calendar, which belongs to a later milestone.
- In English, several students share the plan of an essay. Each composition exists in five versions with small variations, for a hundred students.
