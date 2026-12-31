// Looks at the populated school (docker/school) through the pages and compares them with the records: what each account sees,
// what it must not see, and whether every link leads somewhere. Run it on the check site after ./docker/netib check-copy, because
// opening a page leaves a trace and some steps hand in and grade.
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const { base, login, phone, steps, main } = require('./lib');

const step = steps();
const facts = JSON.parse(execFileSync('docker', ['compose', '-f', path.join(__dirname, '..', 'compose.yml'), 'exec', '-T', '-e', 'NETIB_SITE=check',
  '-u', 'www-data', 'web', 'php'], { encoding: 'utf8', input: fs.readFileSync(path.join(__dirname, 'school.php')) }));
const { cm, courses, students } = facts;
const text = async (page, address) => {
  await page.goto(base + address);
  return (await page.locator('main, #region-main, body').first().innerText()).replace(/\u00a0/g, ' ');
};
const number = (value) => String(Math.round(Number(value) * 100) / 100);

const parts = {
  async student(browser) {
    const page = await login(browser, 'student001');
    const mine = students.student001;
    await step('student001 has work for today, overdue, drafted, returned and with an extension', async () => {
      const seen = await text(page, '/local/netib/index.php');
      const now = Date.now() / 1000;
      const open = mine.homework.filter((work) => ['none', 'new', 'draft', 'reopened'].includes(work.status) && !mine.grades.some((g) => g.itemname === work.name));
      const overdue = open.filter((work) => work.due < now && work.status !== 'reopened');
      const figures = await page.locator('.nb-summary, dl').first().innerText();
      assert.ok(new RegExp(`Overdue\\s*${overdue.length}\\b`).test(figures), figures);
      for (const part of ['Returned for revision', 'Overdue', 'Draft, not submitted', 'Homework 8: Levers and pulleys', 'Quiz 3: opinions and talks',
        'Homework 7: Balancing equations', 'Announcements', 'Section 9A: revision lesson moved']) assert.ok(seen.includes(part), part);
    });
    await step('the list of assignments has all homework with the deadlines of the records', async () => {
      const seen = await text(page, '/local/netib/assignments.php?show=all');
      for (const work of mine.homework) assert.ok(seen.includes(work.name), work.name);
      const extended = mine.homework.find((work) => work.id == cm['BIOL9-w7-homework']);
      const row = await page.locator('.nb-row', { hasText: extended.name }).innerText();
      assert.match(row, new RegExp(`\\b${extended.day.replace(/^0/, '')}`), row);
    });
    await step('comments on returned and graded work are there, and earlier attempts', async () => {
      assert.match(await text(page, `/local/netib/work.php?id=${cm['ENGL9-w7-homework']}`), /The other side: the other side is missing/);
      assert.match(await text(page, `/local/netib/work.php?id=${cm['CHEM9-w7-homework']}`), /matter is never destroyed/);
    });
    await step('the draft holds what was written', async () => {
      await page.goto(`${base}/local/netib/work.php?id=${cm['ENGL9-w8-homework']}`);
      assert.match(await page.locator('#nb-answer').inputValue(), /Opening/);
    });
    await step('the examination can be reviewed, with the right answers', async () => {
      assert.match(await text(page, `/mod/quiz/review.php?attempt=${facts.examattempt}&cmid=${cm['MATH9-quiz-exam']}`), /The correct answer is/);
    });
    await step('worksheet and lesson open, a lesson of next week says when it will', async () => {
      const file = await page.request.get(`${base}/mod/resource/view.php?id=${cm['MATH9-w1-worksheet']}&redirect=1`);
      assert.equal(file.status(), 200);
      assert.match(await text(page, `/local/netib/lesson.php?id=${cm['MATH9-w7-lesson1']}`), /x²/);
      assert.match(await text(page, `/local/netib/lessons.php?id=${courses.MATH9}`), /Week 9: /);
    });
    await step('the calendar shows the deadlines on their days', async () => {
      for (const work of mine.homework.filter((item) => Math.abs(item.due - Date.now() / 1000) < 4 * 86400)) {
        const [y, m, d] = work.date.split('-').map(Number);
        const seen = await text(page, `/calendar/view.php?view=day&time=${Date.UTC(y, m - 1, d, 9) / 1000}`);
        assert.ok(seen.includes(work.name), `${work.name} on ${work.date}`);
      }
    });
    await step('the inbox has conversations with four teachers', async () => {
      await page.goto(`${base}/message/index.php`);
      await page.getByText('Abebe Tadesse').first().waitFor();
      for (const name of ['Dawit Haile', 'Hiwot Girma', 'Selamawit Desta', 'Fikirte Assefa']) await page.getByText(name).first().waitFor();
    });
    await step('nothing of a classmate can be reached', async () => {
      const other = facts.file;
      const file = await page.request.get(`${base}/pluginfile.php/${other.contextid}/assignsubmission_file/submission_files/${other.itemid}/${other.filename}`);
      assert.ok(file.status() >= 400 || !(file.headers()['content-type'] || '').includes('image'), String(file.status()));
      for (const address of [`/local/netib/grading.php?id=${cm['MATH9-w7-homework']}`, `/local/netib/progress.php?id=${courses.MATH9}`,
        `/user/view.php?id=${facts.users.schooladmin}`]) {
        const seen = await text(page, address);
        assert.ok(!seen.includes('Bereket Bekele'), address);
      }
      const gradebook = await page.request.get(`${base}/grade/report/grader/index.php?id=${courses.MATH9}`);
      assert.equal(gradebook.status(), 404);
    });
  },

  async grades(browser) {
    await Promise.all(Object.entries(students).map(async ([name, student]) => {
      const page = await login(browser, name);
      let compared = 0;
      await step(`${name}: every grade on the pages is the one in the gradebook`, async () => {
        for (const [code, id] of Object.entries(courses)) {
          const seen = await text(page, `/local/netib/grades.php?id=${id}`);
          for (const grade of student.grades.filter((item) => item.course === code)) {
            if (grade.itemtype === 'course') {
              const percent = Number(seen.match(/([\d.]+)%/)[1]);
              assert.ok(Math.abs(percent - grade.finalgrade / grade.grademax * 100) < 0.06, `${code} total ${percent}`);
            } else {
              const row = await page.locator('tr, .nb-row', { hasText: grade.itemname }).first().innerText();
              assert.ok(row.replace(/\s+/g, ' ').includes(`${number(grade.finalgrade)} / ${number(grade.grademax)}`), `${grade.itemname}: ${row}`);
            }
            compared++;
          }
        }
        assert.ok(compared > 25, String(compared));
      });
    }));
  },

  async hidden(browser) {
    const { held } = facts;
    const [page, teacher, second] = await Promise.all([held.username, 'teacher03', 'student030'].map((name) => login(browser, name)));
    await step('a grade that is not released is nowhere on the pages of the student', async () => {
      const comment = held.commenttext.replace(/<[^>]+>/g, ' ').trim().slice(0, 30);
      for (const address of [`/local/netib/work.php?id=${held.cmid}`, `/local/netib/grades.php?id=${courses.PHYS9}`, '/local/netib/index.php',
        `/grade/report/user/index.php?id=${courses.PHYS9}`]) {
        const seen = await text(page, address);
        assert.ok(!seen.includes(comment), address);
        const row = await page.locator('tr, .nb-row', { hasText: held.name }).allInnerTexts();
        assert.ok(!row.some((line) => new RegExp(`\\b${number(held.grade)} / 10`).test(line)), row.join('|'));
      }
      const seen = await text(teacher, `/local/netib/grading.php?id=${held.cmid}&show=all`);
      assert.match(seen, /release/i);
    });
    await step('an announcement for section 9A does not reach section 9B', async () => {
      assert.ok(!(await text(second, '/local/netib/announcements.php')).includes(facts.only9a));
    });
  },

  async teacher(browser) {
    const page = await login(browser, 'teacher01');
    await step('the numbers of submitted, waiting and missing work are those of the records', async () => {
      await page.goto(`${base}/local/netib/assignments.php?show=all`);
      let compared = 0;
      for (const work of facts.teaching) {
        const row = (await page.locator('.nb-row', { hasText: work.name }).first().innerText()).replace(/\s+/g, ' ');
        for (const [count, word] of [[work.submitted, 'submitted'], [work.waiting, 'to grade'], [work.missing, 'missing']]) {
          assert.ok(new RegExp(`(?<!\\d)${count}( of 50)? ${word}`).test(row) || count == 0, `${work.name}: ${count} ${word} in ${row}`);
          compared++;
        }
      }
      assert.equal(compared, 27);
    });
    await step('photographed homework opens, page by page, next to the grade', async () => {
      await page.goto(`${base}/local/netib/grading.php?id=${cm['MATH9-w7-homework']}&userid=${facts.photo}`);
      const picture = page.locator('#nb-grading img[src*="submission_files"], img[src*="submission_files"]').first();
      await picture.waitFor();
      assert.ok(await picture.evaluate((image) => image.decode().then(() => image.naturalWidth)) > 300);
    });
    await step('a class is graded one after another, and the student sees the result', async () => {
      const student = students.student001;
      await page.goto(`${base}/local/netib/grading.php?id=${cm['MATH9-w7-homework']}&userid=${student.id}`);
      await page.fill('[name=grade]', '18');
      await page.fill('[name=comment]', 'In question 4 you worked out the discriminant first. Check the signs in question 1 once more.');
      await page.locator('button[value=next]').first().click();
      await page.waitForURL((url) => url.searchParams.get('userid') !== String(student.id));
      const own = await login(browser, 'student001');
      assert.match(await text(own, `/local/netib/work.php?id=${cm['MATH9-w7-homework']}`), /18 \/ 20[\s\S]*discriminant first/);
    });
    await step('the extension of student011 is shown', async () => {
      assert.match(await text(page, `/local/netib/grading.php?id=${cm['MATH9-w7-homework']}&userid=${students.student011.id}`), /exten/i);
    });
    await step('students, progress and gradebook have the 50 students of 9A and 9B and nobody else', async () => {
      for (const address of [`/local/netib/people.php?id=${courses.MATH9}`, `/local/netib/progress.php?id=${courses.MATH9}`]) {
        const seen = await text(page, address);
        assert.ok(seen.includes('Hanna Tesfaye'), address);
        assert.ok(!seen.includes(students.student061.fullname), address);
      }
    });
    await step('the teacher of Mathematics cannot open Physics', async () => {
      assert.doesNotMatch(await text(page, `/local/netib/grading.php?id=${cm['PHYS9-w7-homework']}`), /to grade/);
    });
  },

  async school(browser) {
    const [admin, head, science] = await Promise.all(['schooladmin', 'departmenthead', 'departmenthead02'].map((name) => login(browser, name)));
    await step('the figures of the school administrator are those of the school', async () => {
      const seen = (await text(admin, '/local/netib/index.php')).replace(/\s+/g, ' ');
      assert.match(seen, /Students 100 Teachers 10 Courses 5 Class sections 4 Active this week \d+/);
      assert.match(seen, /100 students\s*4 class sections\s*(Abebe Tadesse, Meseret Alemu|Meseret Alemu, Abebe Tadesse)\s*Average course grade \d+ %/);
    });
    await step('class sections have 25 students each', async () => {
      const seen = await text(admin, '/cohort/index.php?showall=1');
      for (const name of ['9A', '9B', '9C', '9D']) assert.match(seen, new RegExp(`Section ${name}[\\s\\S]{0,60}\\b25\\b`));
    });
    await step('the administrator reads the gradebook and cannot grade', async () => {
      await admin.goto(`${base}/grade/report/grader/index.php?id=${courses.MATH9}`);
      const table = admin.locator('#user-grades');
      await table.waitFor();
      assert.match(await table.innerText(), /Homework 7: Quadratic equations[\s\S]*Overall average/);
      await admin.goto(`${base}/local/netib/grading.php?id=${cm['MATH9-w7-homework']}&userid=${students.student001.id}`);
      assert.equal(await admin.locator('button[value=save]').count(), 0);
    });
    await step('each department head sees the courses of one department', async () => {
      const one = await text(head, '/local/netib/index.php');
      const two = await text(science, '/local/netib/index.php');
      assert.ok(one.includes('Grade 9 Mathematics') && one.includes('Grade 9 English') && !one.includes('Grade 9 Physics'));
      assert.ok(two.includes('Grade 9 Physics') && two.includes('Grade 9 Biology') && !two.includes('Grade 9 English'));
    });
  },

  async links(browser) {
    // Every link from every page that a menu or a first page leads to. Links that change something need a form or a key and are left out, and so is the lookup of an address, which asks a service outside.
    const skip = /logout|iplookup|sesskey|javascript:|mailto:|action=|\/export\/|switchrole|preview=|classic=|download|attempt\.php|startattempt|\/admin\/|edit|delete/;
    await Promise.all(['student001', 'teacher01', 'teacher05', 'assistant', 'schooladmin', 'departmenthead02'].map(async (name) => {
      const page = await login(browser, name);
      await step(`${name}: every link leads to a page`, async () => {
        const seen = new Set();
        let level = ['/local/netib/index.php', '/local/netib/courses.php', '/local/netib/assignments.php?show=all', '/local/netib/grades.php',
          '/local/netib/announcements.php', '/calendar/view.php?view=month', '/calendar/view.php?view=upcoming'].map((address) => base + address);
        const problems = [];
        const deadline = Date.now() + 75000;
        for (let depth = 0; depth < 3 && Date.now() < deadline; depth++) {
          const found = new Set();
          const queue = level.filter((address) => !seen.has(address)).slice(0, 260);
          queue.forEach((address) => seen.add(address));
          await Promise.all([1, 2].map(async () => {
            while (queue.length && Date.now() < deadline) {
              const address = queue.shift();
              const answer = await page.request.get(address, { timeout: 40000 });
              const type = answer.headers()['content-type'] || '';
              const body = type.includes('html') ? await answer.text() : '';
              if (answer.status() >= 400 || /class="errorbox|Exception - |A required parameter|not available to you|Invalid course module/i.test(body)) {
                problems.push(`${answer.status()} ${address}`);
              }
              for (const [, link] of body.matchAll(/href="([^"#]+)/g)) {
                const target = link.replace(/&amp;/g, '&');
                if (target.startsWith(`${base}/`) && !skip.test(target) && !/\.(css|js|php\/|ico|svg|png)(\?|$)|styles\.php|image\.php/.test(target)) found.add(target);
              }
            }
          }));
          level = [...found];
        }
        console.log(`     ${name}: ${seen.size} addresses`);
        assert.deepEqual(problems, []);
      });
    }));
  },

  async phone(browser) {
    await Promise.all([
      ['student001', ['/local/netib/index.php', `/local/netib/lesson.php?id=${cm['MATH9-w7-lesson1']}`, `/local/netib/lesson.php?id=${cm['MATH9-syllabus']}`,
        `/local/netib/work.php?id=${cm['ENGL9-w7-homework']}`, `/local/netib/work.php?id=${cm['BIOL9-w2-homework']}`, `/local/netib/grades.php?id=${courses.MATH9}`,
        `/local/netib/lessons.php?id=${courses.CHEM9}`, '/calendar/view.php?view=month', `/course/view.php?id=${courses.PHYS9}`]],
      ['teacher01', ['/local/netib/index.php', '/local/netib/assignments.php', `/local/netib/grading.php?id=${cm['MATH9-w7-homework']}`,
        `/local/netib/grading.php?id=${cm['MATH9-w7-homework']}&userid=${facts.photo}`, `/local/netib/progress.php?id=${courses.MATH9}`,
        `/local/netib/people.php?id=${courses.MATH9}`]],
      ['schooladmin', ['/local/netib/index.php', '/local/netib/courses.php', '/calendar/view.php?view=month']],
    ].map(async ([name, addresses]) => {
      const page = await login(browser, name, phone);
      await step(`${name}: ${addresses.length} pages fit a phone`, async () => {
        for (const address of addresses) {
          await page.goto(base + address);
          const wide = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
          assert.ok(wide <= 1, `${address} is ${wide} pixels too wide`);
        }
      });
    }));
  },
};

main(async (browser) => {
  const chosen = process.argv.slice(2);
  for (const name of chosen.length ? chosen : Object.keys(parts)) await parts[name](browser);
  step.summary();
});
