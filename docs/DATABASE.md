# Database

PostgreSQL 17, database `netib`, table prefix `mdl_`. All tables belong to Moodle. **2Netib adds none.**

Never write to these tables directly. Moodle's functions also update the gradebook, calendar, caches and logs.

## Where school concepts live

| School concept | Moodle concept | Tables |
|---|---|---|
| School | The whole installation | |
| Department, grade level, academic year | Course category | `course_categories` |
| Subject for a grade | Course | `course`, `course_sections`, `course_modules` |
| Class section (9A) | Cohort, synced into a group in each course | `cohort`, `cohort_members`, `groups`, `groups_members` |
| Person | User | `user` |
| Who may do what | Role assignment in a context | `role`, `role_assignments`, `role_capabilities`, `context` |
| Enrolment | Enrolment method + user | `enrol`, `user_enrolments` |
| Homework | Assignment | `assign`, `assign_submission`, `assignsubmission_onlinetext`, `assignsubmission_file` |
| Mark and comment | Assignment grade | `assign_grades`, `assignfeedback_comments` |
| Gradebook | Grade items and grades | `grade_categories`, `grade_items`, `grade_grades` |
| Announcement | Post in a course's news forum | `forum`, `forum_discussions`, `forum_posts` |
| Audit log | Standard log | `logstore_standard_log` |

Moving a student from 9A to 9B is one change, to the cohort. Enrolment and groups in every course follow.

## Assignment to gradebook

```
assign ── assign_submission (status: new, draft, submitted; latest = 1 is the current attempt)
   │
   ├───── assign_grades (grade = -1 means "not graded yet")
   │            │  written by assign::save_grade(), which then updates:
   └───── grade_items ── grade_grades (finalgrade: what the student sees, unless hidden)
```

Two details that are easy to get wrong:

- A row in `assign_grades` does not mean graded. Opening the grading screen creates one with `grade = -1`.
- Read student-facing grades from `grade_grades`, respecting `hidden`. `assign_grades` also holds unreleased grades.

## Files

Uploads are stored in the `moodledata` volume under `filedir/`, named by content hash. The `files` table holds names and owners. The web server cannot serve them directly: `pluginfile.php` checks permission on every request. A backup needs both the database and `filedir/`.

## Useful queries

```sh
docker compose -f docker/compose.yml exec db psql -U netib
```

```sql
-- Grades that differ between assignments and the gradebook (expect 0)
SELECT count(*) FROM mdl_assign_grades ag
  JOIN mdl_grade_items gi ON gi.iteminstance = ag.assignment AND gi.itemmodule = 'assign'
  LEFT JOIN mdl_grade_grades gg ON gg.itemid = gi.id AND gg.userid = ag.userid
 WHERE ag.grade >= 0 AND gg.finalgrade IS DISTINCT FROM ag.grade;
```
