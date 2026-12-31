# 2Netib

A learning management system for schools and universities in Ethiopia, built on [Moodle](https://moodle.org) 5.3.2.

2Netib is in development. It runs on a developer's computer with fictional data. It has not been used by a real school and is not ready for production.

![A student's first page: overdue and returned homework, lessons of the day, tests and announcements](../docs/screenshots/student-today.png)

## The problem

Many students do homework on paper, share a phone or computer, and have slow connections that break. Moodle has the functions a school needs, but its pages are heavy, and everyday tasks take many steps. 2Netib keeps Moodle's records, grades and permissions and puts simpler, lighter pages in front of them:

- The first page says what to do next.
- Homework can be photographed page by page. Pages that have not arrived are kept on the device, encrypted, and sent when the connection returns.
- Work is never shown as submitted before the server has it.
- On a simulated slow 3G connection, the text of a course page is visible after 1.2 seconds. Moodle's course page takes 10 ([measurements](../docs/TEST_RESULTS.md#loading-times)).

## What works

| For | Today |
|---|---|
| Students | Daily overview, lessons and materials, homework by photograph, file or text, drafts, further attempts, feedback, grades with a what-if calculator, quizzes, messages to teachers |
| Teachers | Setting homework for class sections, grading with the photographs beside the grade, extensions, returning work, announcements, class progress, messages to students whose work is missing |
| Teaching assistants | Grading, limited to their own class sections |
| School administrators and department heads | People, class sections, courses, CSV import, grades to read and not to change |

| | |
|---|---|
| ![Submissions of a class with their status](../docs/screenshots/teacher-submissions.png) | ![Grading a photographed page](../docs/screenshots/teacher-grading.png) |
| ![Homework returned with advice](../docs/screenshots/student-returned-homework.png) | ![How a course grade is made up](../docs/screenshots/student-grades.png) |
| ![A teacher's first page](../docs/screenshots/teacher-today.png) | ![The school administrator's overview](../docs/screenshots/school-administrator.png) |

<img src="../docs/screenshots/student-today-phone.png" width="260" alt="The student's first page on a phone">

All people and records in the pictures are fictional.

## How it is built

| Part | What |
|---|---|
| [`public/local/netib`](../public/local/netib) | Plugin with the pages, workflows and access rules. It has no database tables: all records are Moodle's |
| [`public/theme/netib`](../public/theme/netib) | Theme with the navigation, the light page layout and the appearance |
| [`docker`](../docker) | Development environment, browser tests, and the generator of the fictional school |
| Everything else | Moodle 5.3.2, unchanged |

PHP 8.3, PostgreSQL 17, plain JavaScript and CSS on our own pages. Details: [architecture](../docs/ARCHITECTURE.md), [database](../docs/DATABASE.md).

## Install for development

Needs Docker Desktop, about 3 GB of free disk and, for the browser tests, Node.js and Google Chrome.

```sh
git clone https://github.com/PerciErmiasWolday/2Netib.git && cd 2Netib
./docker/netib build
./docker/netib up                # creates docker/.env with random passwords
./docker/netib install
./docker/netib seed              # fictional school: accounts, sections, courses
./docker/netib school populate   # eight weeks of a semester, about five minutes
```

Then open http://localhost:8080. Accounts and all commands: [development guide](../docs/DEVELOPMENT.md). The Docker setup is for development only.

## Tests

```sh
./docker/netib test-init && ./docker/netib test    # PHPUnit
./docker/netib check-init && ./docker/netib e2e    # browser tests on a separate site
```

237 PHPUnit tests and 199 browser steps passed in the last complete run on 30 December 2026. See [testing](../docs/TEST_RESULTS.md) for what they cover and what is untested.

## Known limitations

- English only. The Ethiopian calendar and Ethiopian languages are not supported yet.
- Quiz, gradebook, calendar, messages and administration are still Moodle's own pages, and heavier.
- Teachers cannot write on submitted work yet. There is no portal for parents.
- No page opens without a connection. Only work already on an open page is kept.
- Tested in Chrome on one computer: no real phones, no load tests, no screen readers.

## Licence

GNU General Public License, version 3 or later, like Moodle: see [COPYING.txt](../COPYING.txt). Moodle is copyright its contributors, and its full history, notices and [original README](../README.md) are kept in this repository. Fonts and other parts by third parties are listed in [licensing](../docs/LICENSING.md).

Moodle™ is a trademark of Moodle Pty Ltd ([TRADEMARK.txt](../TRADEMARK.txt)). 2Netib is an independent project, not affiliated with or endorsed by Moodle.
