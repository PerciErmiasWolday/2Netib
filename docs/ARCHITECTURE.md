# Architecture

2Netib is Moodle 5.3 LTS plus two plugins of our own. Core is unmodified.

| Layer | What | Origin |
|---|---|---|
| `public/theme/netib` | Brand, the one frame of every page, light page layout, login page, page styling. Child of Boost | Ours |
| `public/local/netib` | Course pages, lessons, materials, announcements, messages to a class, dashboards, assignments, homework form, hand-in page, grading workspace, grades, roles, settings, demo school | Ours |
| `docker/` | Development environment, helper script, browser test | Ours |
| Everything else | Moodle 5.3.2 (tag `v5.3.2`, commit `07e0b772`) | Moodle, GPL v3+ |

Check at any time that core is untouched: `git diff --stat v5.3.2 -- . ':!public/theme/netib' ':!public/local/netib' ':!docker' ':!docs' ':!.github/README.md'` prints nothing.

## Why Moodle 5.3

It is the current long-term support release: security fixes until October 2029, against roughly 18 months for an ordinary release. It needs PHP 8.3+ and PostgreSQL 17+ (from its own `admin/environment.xml`). We run PHP 8.3 and PostgreSQL 17.

## How our code attaches to Moodle

| Need | Extension point |
|---|---|
| Dashboard as home page | `core_user\hook\extend_default_homepage` and the `defaulthomepage` setting |
| Main navigation | `core\hook\navigation\primary_extend` |
| One download of the script bundle, not two | `core\hook\output\before_standard_footer_html_generation`, RequireJS `bundles` setting |
| Appearance | Child theme, SCSS variables, three template overrides (`core/login_layout`, `theme_boost/navbar`, `theme_boost/footer`), one override of the core renderer (frame, title, breadcrumbs, error page) |
| Creating and editing homework | `create_module()` and `update_module()`, the same calls core's own form uses |
| Opening our assignment page from Moodle's links | `core\hook\after_config`; only the plain address is redirected, and `classic=1` or the setting `local_netib/classicassign` keeps Moodle's page |
| Opening our course pages from Moodle's links | The same hook. `local\own_pages` holds the list; `classic=1` or the setting `local_netib/classiccourse` keeps Moodle's pages |
| Course menu, units, lessons | `get_fast_modinfo()`: order, visibility and conditions are decided by Moodle for each reader (`local\outline`) |
| Lessons read and completed | `page_view()`, `resource_view()`, `url_view()`: the same event and the same completion rule as Moodle's page. A lesson is marked done by the page only if its rule is "view" |
| Adding and arranging materials | `create_module()`, `update_moduleinfo()`, Moodle's course format actions, and its backup and restore for material from another course (`local\material`, `local\arrange`) |
| Announcements | The course's announcement forum: `forum_add_discussion()`, timed posts and groups (`local\announcements`) |
| Messages to a class | `message_post_message()` to one student at a time (`local\contact`). No group conversation, so nobody sees another recipient |
| Section-only homework | `availability_group` conditions |
| Handing in | `assign::save_submission()` and `submit_for_grading()`; files stay in Moodle's private file areas |
| Grading | `assign::save_grade()`, the rubric controller and the marking workflow. Marking guides, group work and blind marking open Moodle's own grader |
| A student's grades | Moodle's user report, read as data. We add up nothing ourselves |
| What-if calculator | Moodle's public aggregation methods, in memory. Offered only where it first reproduces the official total |
| Roles | Core roles and capabilities |
| Work of other class sections stays closed | `core\hook\after_config` for pages and files, `override_webservice_execution` in `lib.php` for Moodle's scripts and web services. Rules in `local\section_guard` |
| Teaching roles for school administrators need approval | Core's "allow assigning roles" table, the role "Teaching appointments", and the event `role_assigned` as a second lock. Rules in `local\separation` |
| Messages between students | The setting `local_netib/studentmessages` and the same web service callback. Rules in `local\message_policy` |
| CSV import without passwords on the screen | Core's own import classes with a progress tracker and preview of ours (`import.php`) |
| Homework kept on the device | Browser storage only (`js/keep.js`); Moodle's draft area is the first choice |

`local_netib` stores nothing: it has no database tables. If it were removed, all academic data would still be there in standard Moodle.

### One rule for every status

`local\work_state::decide()` turns submission, grade, deadline and extension into one status. The dashboard, the course page, the assignments page, the hand-in page and the grading pages all use it, so their counts cannot disagree. `local\scope` and `local\roster` do the same for teachers: every count names the class sections it covers.

### One frame for every page

`theme_netib\output\frame` prepares the header, the main navigation, the counters, the account menu and the course menu once. Light pages print it from `layout/light.php`, Moodle's pages from `templates/theme_boost/navbar.mustache`. The rules are in `style/frame.css`, which both load, so the two kinds of page cannot drift apart. A page for parents or administrators gets the frame by choosing the layout `netib`; its destinations come from `primary_extend`.

| Part | Where |
|---|---|
| Destinations by role | `hook_callbacks::extend_primary_navigation()`. Students: Today, Courses, Assignments, Calendar, Grades. Teachers: Today, Courses, Assignments, Grading, Calendar. Inbox, notifications and account beside them |
| Course panel | `courses.php`; `js/frame.js` shows it as a window over the page. Without scripts the link opens the page |
| Course menu | `output\course_menu`. It also stands above Moodle's quiz, gradebook and other pages of a course |
| Colours, type, spacing | `style/base.css` and `style/components.css` for our pages; `scss/variables.scss` gives Boost the same values |

**What Moodle's own frame had and ours does not keep:**

| Moodle | Now |
|---|---|
| Drop-down lists behind the bell and the message button | Links to Moodle's full pages, with the same counts |
| Sliding message drawer | The full messages page |
| Course index beside the content, blocks drawer on our course pages | Units and lessons in our pages. Blocks remain on Moodle's course page (**All settings of Moodle**, or `classic=1`) |
| Search field and edit switch in the header | Beside the title of the page, on Moodle's pages only |
| "Switch role" on a course page | "View as student" does the same through Moodle's role switch. Other roles: Moodle's course page |
| Several rows of "More" menus | The course menu; Moodle's own tabs stay on Moodle's pages |
| User tours, AI placements, feedback prompts | Not on light pages. Moodle's pages keep them if a school switches them on |
| Round "?" button | Its links (documentation, support) stand in the footer |

### Addresses that open our page instead of Moodle's

Only the plain address of a GET request is redirected, so a link with anything extra still does what Moodle meant.

| Moodle's page | Ours |
|---|---|
| `/course/view.php`, `/course/section.php` | Course home, lessons; the content page for a teacher who comes from a form |
| `/mod/page`, `/mod/resource`, `/mod/url` `view.php` | Lesson |
| `/mod/assign/view.php` | Assignment |
| `/mod/forum/view.php`, `discuss.php` | Announcements. Other forums stay Moodle's |
| `/user/index.php` | People. Teachers who manage enrolment reach Moodle's list from there |
| `/my/courses.php` | Courses |

If our pages ever fail in a school, the two settings `classiccourse` and `classicassign` bring back Moodle's at once. No data has to be moved.

### Light pages

Moodle's page frame costs 1.5 MB on a first visit. Our pages and the login page use a layout of their own (`theme_netib`: `layout/light.php`, `css.php`, `style/`) of about 53 KB, with small plain scripts that are not needed to read, hand in or grade. Moodle's scripts are added only when a text contains mathematics or media. Every other page of Moodle keeps Boost's scripts and styles under our frame, and their weight.

The student dashboard went from 1,557 to 49 KB. It is not better compression; it is what is no longer sent:

| | Moodle's frame (course page, 1,675 KB) | Light frame (dashboard, 49 KB) |
|---|---|---|
| Page | 24 KB | 4 KB |
| Styles | 232 KB: Boost and the styles of every plugin on the site. About 5 KB are ours | 6 KB, plain CSS for our pages only |
| Scripts | 1,134 KB in 84 files: one bundle with every module of Moodle (728), YUI (82), React (60), polyfills (60), jQuery (30) and others | 5 KB (session warning, course panel). Hand-in and grading pages add their own, up to about 12 KB |
| Data fetched afterwards | 81 KB in 15 requests | none |
| Fonts | 216 KB: 180 of them icon fonts | 36 KB, the text font. Icons are drawn in the page |
| Pictures and tab icon | 9 KB | 2 KB |

What the light frame leaves out, and what replaces it:

| Moodle's frame | On light pages |
|---|---|
| Login, forced password change, policy consent, permissions | Unchanged: every page calls `require_login()` and checks capabilities |
| Unread counts for notifications and messages | Same numbers from Moodle's functions. The links open Moodle's pages; there is no drop-down list or message drawer |
| Warning before the login runs out | `theme_netib/js/session.js`, with Moodle's settings, texts and services |
| Maintenance notice, "Additional HTML", footer links to policies and data retention | Included |
| "You are viewing the site as …" | Included |
| Blocks, block drawer, course index, edit switch, "Switch role" | Left out. They remain on Moodle's course page |
| User tours, AI placements, the round help button, user feedback prompts in windows | Left out |
| Plugins that add to a page through `before_standard_head_html`, `before_standard_top_of_body_html`, `before_footer_html` or `after_standard_main_region_html` | **Not shown on light pages.** Check this before installing a plugin that relies on them |
| Text filters | Run as usual; mathematics and media load Moodle's scripts |

Why Moodle's own pages are still slow the first time: the text appears only when the 232 KB of styles have arrived, and they share the line with 160 KB of scripts asked for at the same moment (9.8 s on slow 3G). The bundle of 728 KB follows. Later visits take 0.5 s, because the browser keeps all of it until the next upgrade. Moodle compresses these files itself and builds them from core, so a theme can hardly make them smaller. HTTP/2 on the production server would let the styles go first (expected, not measured). The course pages no longer have this weight, because they are now ours.

Two defaults in `setup.php` matter here: the activity-name linking filter is off (it reads the whole course to show one text), and course totals leave hidden work out (otherwise one hidden homework removes every student's total).

### How much a page asks of the database

Counted with `MDL_PERF` on the demonstration course and on a course with 60 lessons, 40 homework tasks, 10 quizzes, 40 announcements and 200 students.

| Page | Demonstration | Large |
|---|---|---|
| Course home, student | 60 | 57 |
| Lessons | 36 | 49 |
| One lesson | 51 | 45 |
| Announcements, quizzes, materials | 23 to 34 | 23 to 34 |
| Submissions of one task | 35 | 35 |
| Course home, teacher | 91 | about 330 |
| Class progress | 82 | 506 |
| Student's grades in the course | 193 | 858 |
| Teacher's dashboard | not counted | 614 |

The first five stay flat as a course grows. The last four do not: grades cost about 20 queries for each item inside Moodle's user report, and the teacher's counts about 12 for each task. The server still answered within 0.4 s, for one user at a time. This is the first thing to improve before a load test.

### Request path of the student dashboard

1. `index.php` requires login and builds `output\dashboard`.
2. `local\student_work` lists the user's assignments from `get_fast_modinfo()`, which applies visibility, section restrictions and deadline overrides for that user.
3. It adds submission state, extensions and grades with one query each, not one per assignment.
4. Grades come from the gradebook, not from the assignment tables, so hidden and unreleased grades stay hidden.
5. Mustache templates render the result. No JavaScript is needed to read the page.

## Several schools: one installation each

**Decision: every school gets its own database, file store and web address. All schools run the same code.**

| Option | Isolation | Cost | Verdict |
|---|---|---|---|
| Course categories in one site | None. Users, messaging, cohorts, reports and site roles cross categories | Lowest | Rejected: not a security boundary |
| Moodle Workplace tenants | Logical | Available only through Moodle's certified partners | Not available to us directly |
| IOMAD (open source Moodle variant) | Logical, by modifying core | We would depend on its release schedule for security fixes | Rejected |
| Experimental tenancy plugins | Logical, needs a core patch | Unproven | Rejected |
| **One installation per school** | **Separate database and files** | About one small database and some memory per school | **Chosen** |

A missed permission check in a shared site exposes another school's children. With separate databases it cannot. It also makes backup, restore, export and deletion of one school simple.

Path from one school to many:

1. Now: one school. Configuration already comes from environment variables (`docker/config.php`), so the image contains nothing specific to a school.
2. First schools: one Compose project or container set per school behind a reverse proxy, each with its own `NETIB_*` values and database user.
3. Later: a small control plane, separate from Moodle, that creates, upgrades and backs up installations.

What this costs: upgrades run once per school and need automation, and there is no built-in reporting across schools.

## Development services

| Service | Notes |
|---|---|
| `web` | Apache + PHP 8.3. Serves `public/` only; `config.php` and `vendor/` are above the web root. Bound to 127.0.0.1 |
| `db` | PostgreSQL 17, not published to the host |
| `cron` | Runs scheduled and background tasks every minute |

The same containers serve two sites, told apart by the port: 8080 is the school, 8081 the site for the browser checks, with its own database, files, cache and session cookie (`docker/config.php`).

`docker/school` fills the school with the records of a semester. It is not part of the product: it stands outside `public/`, calls Moodle's functions as a teacher's or student's browser would, and stops unless the site is a development site on this computer that cannot send email.

Redis is left out. It earns its place when several web containers must share sessions and cache; one container does not need it.

## What we learned from Canvas

Canvas is a workflow reference only. No Canvas code, text or assets are used (it is AGPL v3).

| Canvas idea | In 2Netib |
|---|---|
| To Do list | Student dashboard: overdue first, then next deadlines |
| SpeedGrader | Grading workspace: the work on one side, grade and feedback on the other |
| Dashboard grading queue | Teacher dashboard "To grade" |
| Few choices when creating an assignment | New homework: a title is the only field that must be typed |

## Check these at every Moodle upgrade

Core is unmodified, so an upgrade merges cleanly. These parts rely on how Moodle works inside, and a change there may not show as an error. The tests named here would notice.

| Ours | Relies on | If Moodle changes it | Covered by |
|---|---|---|---|
| `section_guard` | The addresses, parameter names and web service functions that open one student's work | The guard does not cover a new route. Search the release for new functions in `mod/assign`, `grade/report` and `core_grades` | `sections.js`, `access_test` |
| `separation`, roles in `setup.php` | Names of capabilities; which pages can assign roles | A new capability for grading would not be taken away from school administrators | `authority.js`, `setup_test` |
| `message_policy` | The names of the functions that send messages, and the fields `canmessage` and `cansendmessagetoconversation` | Sending by a new route would be allowed | `authority.js`, `access_test` |
| `import.php` | Core's `admin/tool/uploaduser/index.php`, which it follows step by step | New options are missing | `features.js csvImport` |
| `whatif` | The preparation around `aggregate_values_and_adjust_bounds()` | It notices by itself: the calculator disappears where it cannot reproduce Moodle's total | `grades_test` |
| `course_grades` | The data of Moodle's user report | Grades missing on our pages | `grades_test`, `grading.js` |
| `handin`, `uploads` | Draft areas and `assign::save_submission()` | Handing in fails | `workflow.js`, `recovery.js` |
| `own_pages` | The addresses and parameters of Moodle's pages | A link opens Moodle's page instead of ours. Nothing is lost | `course_test`, `journeys.js` |
| `outline`, `lesson` | `get_fast_modinfo()`, `page_view()`, `resource_view()`, `url_view()` | Lessons not counted as read | `course_test`, `journeys.js` |
| `material`, `arrange` | The form fields that `create_module()` and `update_moduleinfo()` expect for pages, files and links; course format actions | Adding or moving materials fails | `course_test`, `journeys.js` |
| `announcements` | Fields of forum discussions, timed posts | An announcement for one section might reach others: check this one by hand | `course_test`, `permissions.js` |
| `theme_boost/navbar`, `theme_boost/footer` | Boost's templates and the region names around them | Header missing or doubled on Moodle's pages | `frame.js`, by eye |
| `light_layout`, login page | Methods of the core renderer; the fields of Moodle's login form | Notices or login options missing | `frame.js` |
| `core_renderer`, `mod_assign_renderer`, `templates/core` in the theme | The methods and templates they replace | Old markup on new pages. Compare with Moodle's version | by eye |
| `avoid_second_script_bundle` | The module name `core/menu_navigation` | The bundle is downloaded twice again | `performance.js` |

## Risks

| Risk | Response |
|---|---|
| Core changes under our plugins | Plugins declare support for 5.3 only; tests run before each upgrade |
| `block_myoverview`, `mod_assign` markup changes break our SCSS | Styling only; the pages still work |
| PHP memory per school | Not measured yet |
| Data must stay in Ethiopia | See LICENSING.md, "Data protection" |
