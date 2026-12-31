# Testing

Last complete run: 30 December 2026, on the local development site with fictional data. Commands are in [DEVELOPMENT.md](DEVELOPMENT.md).

## Results

| Check | Result |
|---|---|
| PHPUnit | 237 tests, 1,132 assertions, all pass |
| Browser regression suite | 199 steps in 12 scripts, all pass |
| Browser checks on the populated school | 37 steps, all pass; about 2,000 linked addresses open for six accounts |
| Roles and pages | 357 combinations open or refuse as intended, and so do forged requests |
| Window widths, 320 to 1280 px | 232 combinations of page and width, none scrolls sideways |
| Consistency of the generated records | 18 comparisons of grades, deadlines, calendar and sections agree |
| Backup and restore | Restored into an empty site: 499 tables with equal numbers of records, 1,959 files intact |
| Moodle coding standard | No errors, no warnings |
| Moodle's own source compared with `v5.3.2` | Unchanged |
| Accessibility, 28 December (axe, WCAG 2.2 A and AA) | No findings on 37 pages. Automatic rules only |

## How it is tested

- **PHPUnit** covers the rules: status of each student's work, deadlines and extensions, section access, grades, messages, approval of teaching roles.
- **Browser scripts** (Playwright and Chrome) go through whole tasks on a site of their own, so the school that people look at stays as it is.

| Script in `docker/e2e` | What it covers |
|---|---|
| `journeys.js` | A teacher's and a student's day from login to logout |
| `permissions.js`, `sections.js`, `authority.js` | What each role can open and change, work of other class sections, approval of teaching roles |
| `workflow.js`, `features.js` | Homework from setting to a graded second attempt; quiz, keyboard only, no scripts, CSV import |
| `recovery.js` | Photographs after a reload, a killed browser, a lost connection, an ended session, on a shared computer |
| `grading.js`, `session.js` | Rubrics, scales, extensions, hidden grades, totals calculated by hand; grading a class of 50 |
| `frame.js`, `race.js` | Login, navigation and accessibility; pages that are opened while an activity is being added |
| `school.js` | The populated school: pages, grades, calendar and links against the records |

**Hidden grades.** `grading.js` compares 25 places that a student can open. They are identical whatever the hidden grade is.

## Loading times

Simulated phone on slow 3G (400 kbit/s, 400 ms delay), first visit, one measurement each, server on the same computer.

| Page | Text visible | Fully loaded | Size |
|---|---|---|---|
| 2Netib: course home, lessons, submissions, class progress | 1.2 s | 2.3 s | 52 to 54 KB |
| Moodle's course page | 10.0 s | 34.9 s | 1,678 KB |

Quiz, calendar, messages, notifications and profile are still Moodle's pages and load at Moodle's speed.

## Defects worth remembering

| Defect | Now |
|---|---|
| Logging out while a page was still loading could leave unsent homework, encrypted, on a shared computer | Fixed, with a check that forces the situation |
| A photograph added before the page was ready appeared twice | Fixed, with a check that forces it |
| Photographs that had not arrived were lost when the browser closed | Kept on the device, encrypted, until they arrive |
| "Missing" ignored extensions and section deadlines | One rule decides every status and every count |
| School administrators could give themselves a teaching role | Needs a second person's approval |

## Known limits

- Pages of Moodle that list activities can show an error for a moment while an activity is being added. Reloading cures it. The pages of 2Netib are not affected.
- Not tested: real phones and cameras, Safari and Firefox, a real slow network, many simultaneous users, screen readers, email delivery.
- Work kept on a device was tested in Chrome only. It needs https outside a development computer, and iPhones delete it after some days without a visit.
