# Development

Needs Docker Desktop, about 3 GB of free disk, and, for the browser test only, Node.js and Google Chrome.

## Start and stop

```sh
./docker/netib up        # start: http://localhost:8080
./docker/netib down      # stop; all data is kept
```

First time only:

```sh
./docker/netib build
./docker/netib up
./docker/netib install   # about a minute
./docker/netib seed      # the school: accounts, class sections and courses, about 15 seconds
./docker/netib school populate   # eight weeks of a semester, about 5 minutes
```

`up` creates `docker/.env` with random passwords, and `config.php`. Git ignores both. `./docker/netib help` lists every command.

## Accounts

Fictional people, on this computer only. One password for all of them: `NETIB_DEMO_PASSWORD` in `docker/.env`, which `./docker/netib up` creates.

| Username | Who |
|---|---|
| `schooladmin` | Almaz Demissie, school administrator |
| `teacher01` … `teacher10` | Two per course: 01–02 Mathematics, 03–04 Physics, 05–06 English, 07–08 Chemistry, 09–10 Biology. The first teaches 9A and 9B, the second 9C and 9D |
| `student001` … `student100` | 25 per section: 001–025 in 9A, 026–050 in 9B, and so on |
| `departmenthead` | Mulu Worku, reads Mathematics and English |
| `departmenthead02` | Rahel Mengistu, reads Physics, Chemistry and Biology. Made by `school populate` |
| `assistant` | Betelhem Tadesse, teaching assistant in Mathematics, section 9A |
| `assistant02` | Yohannes Asfaw, teaching assistant in Biology, section 9B. Made by `school populate` |
| `appointments` | Genet Abera, approves who teaches a course. The only one besides the platform administrator who can |
| `parent` | Tesfaye Lemma, parent of `student001` |

The platform administrator is `admin`; the password is `NETIB_ADMIN_PASSWORD` in `docker/.env`.

`seed` refuses to run unless `NETIB_ENV=development`. Never put real student data in this environment.

## Two sites

| Address | What it is for |
|---|---|
| http://localhost:8080 | The school that people look at. No automatic check writes here |
| http://localhost:8081 | The site for the browser checks, with a database and files of its own |

Both run the same code. `./docker/netib check-init` makes the second one from nothing, with the small school of fixed records that `./docker/netib e2e` expects. `./docker/netib check-copy` makes it a copy of the first, for `node docker/e2e/school.js`.

## The school in the middle of a semester

```sh
./docker/netib school populate   # backs up, then fills the school with eight weeks of work
./docker/netib school today      # backs up, then moves the generated dates so that today is in week 8 again
./docker/netib school status     # what is there
./docker/netib school check      # compares grades, deadlines, calendar and sections with each other
./docker/netib school remove     # backs up, then takes the generated records away
```

Run `today` before showing the school. Work that people have done themselves keeps its dates. How it all works: [docker/school/README.md](../docker/school/README.md).

## Try the main workflow

1. Log in as `teacher01`. Choose **Set homework**, type a title, choose **Publish**.
2. In a private window, or on a phone-sized window, log in as `student001`. Open the homework from the dashboard. Choose **Upload photos**, pick a few pictures, move or rotate one, then **Submit homework**.
3. As `teacher01`, choose **Start grading** on the dashboard. Type a grade and feedback, tick **Return for another attempt**, then **Save and next**.
4. As `student001`, read the feedback on the homework page and submit again.
5. As `teacher01`, grade the second attempt. The first one is under **Attempt 1**.
6. As `student001`, open **Grades**, then the course, then the **What-if calculator**.

## Try the course pages

1. As `student001`, press **Courses** in the navigation from any page and choose Mathematics. Open **Lessons**, then a lesson, then **Next**.
2. As `teacher01`, open the course and choose **Manage lessons**. Add a unit and a text lesson.
3. Open **Announcements**, then **New announcement**. Choose one section and a time for publication.
4. Open **Class progress**, or a homework task and **Message** those who have not submitted. The page shows every recipient before anything is sent. In development, messages stay in this installation.

To compare with Moodle's course page, add `&classic=1` to `/course/view.php?id=3`. To switch all course pages back: Site administration > Plugins > Local plugins > 2Netib.

## Tests

```sh
./docker/netib test-init   # once, and again after changing a version.php; prepares three copies, about 2 minutes
./docker/netib test        # PHPUnit: 237 tests in three parallel parts, about 2 minutes
./docker/netib test --filter grades_test    # anything after "test" goes to PHPUnit
./docker/netib check-init  # once, and again after check-copy: the site for the browser checks
./docker/netib e2e         # all browser checks in Chrome, about 7 minutes; removes what it creates
./docker/netib check-copy && node docker/e2e/school.js student grades hidden   # the populated school; at most three parts at once
node docker/e2e/sections.js --list          # who can open whose work
node docker/e2e/grading.js --list           # the 25 places compared for hidden grades
node docker/e2e/features.js connection      # one part; without a name, all of them
node docker/e2e/race.js                     # Moodle's cache race, held open
node docker/e2e/session.js                  # grade a class of 50
node docker/e2e/journeys.js                 # a teacher's and a student's day, from login to log out
node docker/e2e/performance.js large        # the same measurements in a large course, which it creates
node docker/e2e/performance.js              # loading times on slow connections; name pages to measure only those
node docker/e2e/screenshots.js              # take pictures of the main pages, into docker/screenshots
```

A new test class must be added to one of the three parts in `docker/netib`. The command fails if one is forgotten. After `race.js`, `session.js`, `journeys.js`, `large.php` or a stopped check, clean up with:

```sh
docker compose -f docker/compose.yml exec -T -u www-data -e NETIB_SITE=check web php public/local/netib/cli/clean_checks.php
```

`seed` can be run again at any time: it adds only what an older demonstration school lacks.

## Changing code

- PHP changes appear at once. After changing SCSS, CSS, scripts, templates, strings or adding a class, run `./docker/netib purge`. It also builds the stylesheet, so the first visitor does not wait for it.
- Styles of our own pages are plain CSS in `public/theme/netib/style`. `scss/netib.scss` is for Moodle's pages.
- After changing anything in a `db/` folder, raise `$plugin->version` and run `./docker/netib upgrade`.
- Put code in `public/local/netib` or `public/theme/netib`. If a core file ever has to change, record the file, the reason and the upstream issue in the list below.

**Core modifications: none.** What to look at when Moodle is upgraded: [ARCHITECTURE.md](ARCHITECTURE.md), "Check these at every Moodle upgrade".

## Git

| Remote | Purpose |
|---|---|
| `origin` | Our repository |
| `upstream` | `moodle/moodle`, fetch only; pushing is disabled |

`main` starts at Moodle's `v5.3.2` with full upstream history. The clone is partial (`blob:none`): old file versions are downloaded when needed, so pushing the history for the first time will download a lot.

### Taking a security release

```sh
git fetch upstream MOODLE_503_STABLE refs/tags/v5.3.3:refs/tags/v5.3.3
git switch -c upgrade/5.3.3
git merge v5.3.3
./docker/netib backup
docker compose -f docker/compose.yml exec web composer install
./docker/netib upgrade && ./docker/netib test-init && ./docker/netib test && ./docker/netib e2e
```

Point releases should merge without conflicts because we do not edit core. Moving to a new major version is a project of its own.

## Backup and restore

```sh
./docker/netib backup      # writes docker/backups/<time>/db.dump and filedir.tar.gz
```

Put one back. This replaces the current database and files of the school on port 8080; the present database is written to a backup first:

```sh
./docker/netib restore docker/backups/<time>
```

To see whether a backup is good without touching the school, add `--check`: it goes into the site on port 8081 only. `./docker/netib check-init` makes that site ready for the browser checks again.

Backups contain personal data once real schools are using the system. Encrypt them and limit who can read them.

## Problems

| Symptom | Cause |
|---|---|
| `docker` commands hang or return a 500 error | Docker Desktop's virtual machine has stopped, often from lack of memory. Restart Docker Desktop |
| "Class … not found" after adding a file | Run `./docker/netib purge` |
| Port 8080 is in use | Change the port in `docker/compose.yml` and `NETIB_WWWROOT` in `docker/.env` |
