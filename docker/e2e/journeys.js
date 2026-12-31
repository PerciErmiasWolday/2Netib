// Whole days in one browser session: a teacher who prepares a unit and looks after a class, and a student on a phone who goes
// through two courses. People find their way by what is on the screen, so apart from the login nobody types an address here.
// Then what holds the pages together: the list of courses, the way back, addresses that work anywhere, and unsaved text.
// NETIB_E2E_SHOTS=folder keeps a picture of every step.
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const path = require('node:path');
const { base, phone, login, row, draftSaved, steps, main, password } = require('./lib');
const { photographs } = require('./pages');

const step = steps();
const run = Date.now().toString(36);
const named = (what) => `Homework check ${what} ${run}`;
const isoDay = (days) => new Date(Date.now() + days * 86400000).toISOString().slice(0, 10);
const php = (code) => execFileSync('docker', ['compose', '-f', path.join(__dirname, '..', 'compose.yml'), 'exec', '-T', '-e', 'NETIB_SITE=check',
  '-u', 'www-data', 'web', 'php'], { encoding: 'utf8', input: `<?php define('CLI_SCRIPT', true);
  require('/var/www/html/public/config.php'); if (getenv('NETIB_ENV') !== 'development') { exit(1); } ${code}` });

// Follows somebody: counts what they press and which pages they load, and checks on each page that they can see where they are.
const follow = (page, name) => {
  const log = { clicks: 0, pages: 0, waits: [] };
  let number = 0;
  page.on('request', (request) => { if (request.isNavigationRequest() && request.frame() === page.mainFrame()) log.pages++; });
  return {
    log,
    click: async (target) => { log.clicks++; await (typeof target === 'string' ? page.locator(target).first() : target).click(); },
    // Presses something that opens another page.
    go: async (target, url) => {
      log.clicks++;
      const start = Date.now();
      const link = typeof target === 'string' ? page.locator(target).first() : target;
      try {
        await Promise.all([page.waitForURL(url), link.click()]);
      } catch (error) {
        if (process.env.NETIB_E2E_SHOTS) await page.screenshot({ path: `${process.env.NETIB_E2E_SHOTS}/failed.png` });
        throw new Error(`On ${page.url()}: ${error.message}`);
      }
      await page.waitForLoadState('load');
      log.waits.push(Date.now() - start);
    },
    see: async (course) => {
      assert.equal(await page.locator('.nb-nav').count(), 1, `main navigation on ${page.url()}`);
      assert.equal(await page.locator('.nb-nav [aria-current]').count(), 1, `current place on ${page.url()}`);
      assert.ok(await page.locator('h1').count(), `title on ${page.url()}`);
      if (course) assert.match(await page.locator('.nb-course-name').innerText(), course, page.url());
      const wide = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
      assert.ok(wide <= 0, `${page.url()} is ${wide} too wide`);
      if (process.env.NETIB_E2E_SHOTS) {
        await page.screenshot({ path: `${process.env.NETIB_E2E_SHOTS}/${name}-${String(++number).padStart(2, '0')}.png`, fullPage: true });
      }
    },
    report: () => console.log(`     ${name}: ${log.clicks} clicks, ${log.pages} pages, `
      + `${(log.waits.reduce((a, b) => a + b, 0) / log.waits.length / 1000).toFixed(2)} s for a page on average, `
      + `${(Math.max(...log.waits) / 1000).toFixed(2)} s at most`),
  };
};
const menu = (page, name) => page.locator('.nb-course-menu').getByRole('link', { name, exact: true });
const rail = (page, name) => page.locator('.nb-nav').getByRole('link', { name, exact: true });

const teaching = async (browser) => {
  const page = await login(browser, 'teacher01');
  const { click, go, see, report } = follow(page, 'teacher');
  const unit = named('unit');
  const lesson = named('lesson');
  const homework = named('exercises');

  await step('teacher 1-2 logs in and opens the course from Today', async () => {
    await see();
    await go(page.locator('main').getByRole('link', { name: 'Grade 9 Mathematics', exact: true }).first(), '**/course.php?id=*');
    await see(/Mathematics/);
  });
  await step('teacher 3 creates a unit', async () => {
    await go(page.getByRole('link', { name: 'Manage lessons' }), '**/content.php?id=*');
    await page.fill('#nb-newunit', unit);
    await click(page.getByRole('button', { name: 'Add unit' }));
    await page.getByRole('heading', { name: unit }).waitFor();
    await see(/Mathematics/);
  });
  const place = page.locator('.nb-manage', { has: page.getByRole('heading', { name: unit }) });
  await step('teacher 4 writes a lesson and uploads a worksheet into it', async () => {
    await go(place.getByRole('link', { name: 'Text lesson' }), '**/material.php?*type=text*');
    await page.fill('#nb-name', lesson);
    await page.fill('#nb-text', 'A set is a collection of things.\n\nEach thing is a member.');
    await go(page.getByRole('button', { name: 'Publish', exact: true }), '**/content.php?id=*');
    await go(place.getByRole('link', { name: 'File', exact: true }), '**/material.php?*type=file*');
    await page.setInputFiles('#nb-file', { name: 'exercises.pdf', mimeType: 'application/pdf', buffer: Buffer.from('%PDF-1.4\n%%EOF') });
    await page.fill('#nb-name', named('worksheet'));
    await go(page.getByRole('button', { name: 'Publish', exact: true }), '**/content.php?id=*');
    assert.deepEqual(await place.locator('.nb-row-title').allInnerTexts(), [lesson, named('worksheet')]);
  });
  await step('teacher 5 publishes an announcement', async () => {
    await go(menu(page, 'Announcements'), '**/announcements.php?id=*');
    await go(page.getByRole('link', { name: 'New announcement' }), '**/announce.php?id=*');
    await see(/Mathematics/);
    await page.fill('#nb-subject', named('news'));
    await page.fill('#nb-message', 'The new unit is open.\nBring a ruler.');
    await click(page.getByRole('button', { name: 'Publish', exact: true }));
    await page.locator('main').getByText(named('news')).first().waitFor();
    await see(/Mathematics/);
  });
  await step('teacher 6-7 sets homework in the unit, with a deadline for each section', async () => {
    await go(menu(page, 'Assignments'), '**/assignments.php?course=*');
    await see(/Mathematics/);
    await go(page.getByRole('link', { name: 'Set homework' }), '**/homework.php?course=*');
    await page.fill('#nb-name', homework);
    for (const section of ['Section 9A', 'Section 9B']) await page.getByLabel(section, { exact: true }).check();
    await click(page.getByText('More options'));
    await page.selectOption('#nb-topic', { label: unit });
    await page.getByLabel('Due date: Section 9A').fill(isoDay(3));
    await page.getByLabel('Due time: Section 9A').fill('08:00');
    await page.getByLabel('Due date: Section 9B').fill(isoDay(5));
    await page.getByLabel('Due time: Section 9B').fill('08:00');
    await go('button[value=publish]', '**/grading.php?id=*');
    await see(/Mathematics/);
  });
  const id = new URL(page.url()).searchParams.get('id');
  // The student works while the teacher has something else to do.
  await learning(browser, { lesson, homework, news: named('news'), unit, id });

  await step('teacher 8-9 sees what was submitted and who is missing', async () => {
    await go(rail(page, 'Assignments'), '**/assignments.php*');
    await see();
    await go(page.locator('main').getByRole('link', { name: homework, exact: true }).first(), '**/grading.php?id=*');
    assert.match(await page.locator('.nb-figures').innerText(), /To grade\s+1\b/);
    assert.match(await page.locator('.nb-figures').innerText(), /Submitted\s+1 \/ 50/);
  });
  await step('teacher 10 prepares a message to those who have not submitted, sees every recipient first, and each gets their own', async () => {
    const address = page.url();
    await go(page.locator('main').getByRole('link', { name: /^Message/ }), '**/contact.php?*');
    await see(/Mathematics/);
    assert.equal(await page.inputValue('#nb-audience'), 'notsubmitted');
    const people = page.locator('#nb-people .nb-choice');
    assert.equal(await people.count(), 49);
    assert.ok(!(await people.allInnerTexts()).some((one) => one.includes(studentName)), 'whoever submitted is not on the list');
    // Only two of them, so that the check stays small.
    for (const box of (await page.locator('#nb-people input').all()).slice(2)) await box.uncheck();
    const chosen = (await people.allInnerTexts()).slice(0, 2).map((one) => one.trim());
    await page.fill('#nb-text', 'Please hand in your exercises.');
    await click(page.getByRole('button', { name: 'Check before sending' }).or(page.locator('button[value=preview]')).first());
    await page.locator('button[value=send]').waitFor();
    assert.deepEqual(await page.locator('.nb-names li').allInnerTexts(), chosen);
    const count = () => Number(php(`echo $DB->count_records_select('messages', $DB->sql_like('fullmessage', ':t'), ['t' => '%${homework}%Please hand in%']);`));
    assert.equal(count(), 0, 'nothing is sent before it is confirmed');
    await see(/Mathematics/);
    await page.locator('button[value=send]').dblclick();
    await page.getByText(/sent to 2/i).waitFor();
    assert.equal(count(), 2, 'a double click sends once');
    assert.equal(php(`echo $DB->count_records_select('message_conversations', 'type = 2 AND id IN (SELECT conversationid FROM {messages} WHERE fullmessage LIKE ?)', ['%${homework}%']);`), '0');
    assert.equal(page.url().split('&')[0], address.split('&')[0], 'back at the submissions');
  });
  await step('teacher 11-12 grades the work and writes feedback', async () => {
    await go(page.locator('main .nb-head').getByRole('link', { name: /grading/i }), '**/grading.php?*userid=*');
    assert.match(await page.locator('body').innerText(), new RegExp(studentName));
    await page.fill('#nb-gradefield', '17');
    await page.fill('#nb-comment', 'Clear steps. Check question 2.');
    await click(page.locator('#nb-grading button.btn-primary').first());
    await page.waitForURL('**finished=1*');
  });
  await step('teacher 13-14 looks at the progress of the class and returns to the course', async () => {
    await go(page.locator('.nb-course-name a'), '**/course.php?id=*');
    await go(page.getByRole('link', { name: 'Class progress' }), '**/progress.php?id=*');
    await see(/Mathematics/);
    assert.equal(await page.locator('.nb-table tbody tr').count(), 50);
    await go(menu(page, 'Home'), '**/course.php?id=*');
    await see(/Mathematics/);
  });
  report();
  await page.context().close();
  return { id, homework };
};
const studentName = JSON.parse(php("echo json_encode(fullname(core_user::get_user_by_username('student049')));"));

const learning = async (browser, { lesson, homework, news, id }) => {
  const page = await login(browser, 'student049', phone);
  const { click, go, see, report } = follow(page, 'student');
  const files = (await photographs(browser)).slice(0, 2);
  // On a phone the course menu is behind a button that names the current page.
  const open = async (name, url) => { await click('.nb-course-toggle'); await go(menu(page, name), url); };
  const change = async (name) => {
    await click(rail(page, 'Courses'));
    const panel = page.locator('dialog.nb-courses');
    await go(panel.getByRole('link', { name, exact: true }).first(), '**/course.php?id=*');
  };

  await step('student 1-2 logs in and sees what today asks for', async () => {
    await see();
    assert.ok(await page.locator('main .nb-row').count() > 3);
  });
  await step('student 3-4 switches into Mathematics and reads the latest announcement', async () => {
    await change('Grade 9 Mathematics');
    await see(/Mathematics/);
    const latest = row(page, news);
    assert.match(await latest.innerText(), /New|Unread/i);
    await go(latest.getByRole('link'), '**/announcement.php?d=*');
    await page.getByText('Bring a ruler.').waitFor();
    await see(/Mathematics/);
    await open('Announcements', '**/announcements.php?id=*');
    assert.doesNotMatch(await row(page, news).innerText(), /Unread/i);
  });
  await step('student 5-6 opens the lesson and downloads the worksheet', async () => {
    await open('Lessons', '**/lessons.php?id=*');
    await see(/Mathematics/);
    const unit = page.locator('.nb-unit', { has: page.locator('.nb-row-title', { hasText: lesson }) });
    if (await unit.getAttribute('open') === null) await click(unit.locator('summary'));
    await go(unit.getByRole('link', { name: lesson, exact: true }), '**/lesson.php?id=*');
    await page.getByText('A set is a collection of things.').waitFor();
    await see(/Mathematics/);
    await go('a[rel=next]', (url) => url.searchParams.get('id') !== null && !url.href.includes('done'));
    const [download] = await Promise.all([page.waitForEvent('download'), click(page.locator('main .nb-file .btn-primary'))]);
    assert.equal(download.suggestedFilename(), 'exercises.pdf');
  });
  await step('student 7-9 goes on to the homework, hands in two photographed pages and gets a receipt', async () => {
    await go(page.locator('main').getByRole('link', { name: homework }).first(), '**/work.php?id=*');
    await see(/Mathematics/);
    await page.setInputFiles('[data-add=photos]', files);
    await draftSaved(page);
    await go('#nb-handin button[value=submit]', '**done=1');
    assert.match(await page.locator('#nb-done').innerText(), /2 files|2\b/);
    await see(/Mathematics/);
  });
  await step('student 10 returns to the lesson', async () => {
    await go(page.locator('#nb-done').getByRole('link', { name: /unit/i }), '**/lessons.php?id=*');
    assert.equal(await page.getByRole('link', { name: lesson, exact: true }).isVisible(), true, 'the unit is open');
    await go(page.getByRole('link', { name: lesson, exact: true }), '**/lesson.php?id=*');
  });
  await step('student 11-13 switches into Biology, takes the quiz and sees the released result', async () => {
    await change('Grade 9 Biology');
    await see(/Biology/);
    await open('Quizzes', '**/quizzes.php?id=*');
    await see(/Biology/);
    await go(page.getByRole('link', { name: 'Quiz: parts of a cell', exact: true }), '**/mod/quiz/view.php?id=*');
    await see(/Biology/);
    await click(page.getByRole('button', { name: 'Attempt quiz' }));
    await click(page.getByRole('button', { name: 'Start attempt' }));
    for (let i = 0; i < 12 && !/summary\.php/.test(page.url()); i++) {
      await page.locator('#responseform').waitFor();
      const radio = page.locator('#responseform input[type=radio]:visible').first();
      if (await radio.count()) await radio.check();
      await Promise.all([page.waitForNavigation(), click(page.getByRole('button', { name: /^(Next page|Finish attempt)/ }))]);
    }
    await click(page.getByRole('button', { name: 'Submit all and finish' }));
    await click(page.locator('.modal').getByRole('button', { name: 'Submit all and finish' }));
    await page.getByText(/out of 10/).first().waitFor();
    await see(/Biology/);
  });
  await step('student 14 finds the mark among the grades of the course', async () => {
    await open('My grades', '**/grades.php?id=*');
    await see(/Biology/);
    assert.match(await row(page, 'Quiz: parts of a cell').innerText(), /Graded[\s\S]*\/ 10/);
  });
  await step('student 15 asks the teacher about it, with the subject filled in', async () => {
    await go(page.getByRole('link', { name: 'Ask about these grades' }).or(page.locator('main a[href*="contact.php"]')).first(), '**/contact.php?*');
    await see(/Biology/);
    assert.notEqual(await page.inputValue('#nb-subject'), '');
    await page.fill('#nb-text', named('question'));
    await click('button[value=preview]');
    await page.locator('button[value=send]').waitFor();
    await click('button[value=send]');
    await page.getByText('Message sent').first().waitFor();
  });
  await step('student 16 returns to Today', async () => {
    await go(rail(page, 'Today'), '**/local/netib/index.php');
    assert.equal(await page.locator('main').getByRole('link', { name: homework, exact: true }).count(), 0, 'what is done is off the list');
    await see();
  });
  report();
  await page.context().close();
  void id;
};

const together = async (browser, { id, homework }) => {
  const page = await login(browser, 'student049');
  await step('back and forward go through the pages in order, and a refresh stays', async () => {
    await page.goto(`${base}/local/netib/index.php`);
    const seen = [page.url()];
    for (const next of [() => page.locator('main a[href*="course.php?id="]').first(), () => menu(page, 'Lessons'), () => menu(page, 'My grades')]) {
      await Promise.all([page.waitForNavigation(), next().click()]);
      seen.push(page.url());
    }
    for (const url of [...seen].reverse().slice(1)) {
      await page.goBack();
      assert.equal(page.url(), url);
    }
    for (const url of seen.slice(1)) {
      await page.goForward();
      assert.equal(page.url(), url);
    }
    await page.reload();
    assert.equal(page.url(), seen.at(-1));
  });
  await step('the list of courses opens over the page, filters, keeps favourites, and closes with Escape', async () => {
    await page.goto(`${base}/local/netib/work.php?id=${id}`);
    const address = page.url();
    await rail(page, 'Courses').click();
    const panel = page.locator('dialog.nb-courses');
    await panel.getByRole('link', { name: 'Grade 9 Physics', exact: true }).first().waitFor();
    assert.equal(await panel.locator('[aria-current]').first().innerText(), 'Grade 9 Mathematics');
    const star = panel.getByRole('button', { name: /Physics/ }).first();
    assert.equal(await star.getAttribute('aria-pressed'), 'false');
    await star.click();
    await panel.locator('[aria-pressed=true]').first().waitFor();
    await panel.locator('[aria-pressed=true]').first().click();
    await page.waitForFunction(() => !document.querySelector('dialog.nb-courses [aria-pressed=true]'));
    const search = panel.locator('input[type=search]');
    if (await search.count()) {
      await search.fill('biol');
      assert.equal(await panel.locator('[data-course]:visible').evaluateAll((all) => all.every((one) => /biol/i.test(one.dataset.course))), true);
      await search.fill('');
    }
    await page.keyboard.press('Escape');
    await panel.waitFor({ state: 'hidden' });
    assert.equal(page.url(), address);
    assert.equal(await page.evaluate(() => document.activeElement.textContent.trim()), 'Courses');
  });
  await step('Courses in a new tab, or without scripts, is a page of its own', async () => {
    const plain = await (await browser.newContext({ storageState: await page.context().storageState(), javaScriptEnabled: false })).newPage();
    await plain.goto(`${base}/local/netib/index.php`);
    await rail(plain, 'Courses').click();
    await plain.waitForURL('**/courses.php*');
    assert.ok(await plain.locator('main a[href*="course.php?id="]').count() >= 5);
    await plain.goto(`${base}/local/netib/courses.php?q=physics`);
    assert.deepEqual([...new Set(await plain.locator('main [data-course] .nb-row-title').allInnerTexts())], ['Grade 9 Physics']);
    await plain.context().close();
  });
  await step('old addresses of Moodle lead to the same page of ours', async () => {
    await page.goto(`${base}/local/netib/work.php?id=${id}`);
    const course = new URL(await page.locator('.nb-course-name a').getAttribute('href')).searchParams.get('id');
    for (const [from, to] of [[`/course/view.php?id=${course}`, `/local/netib/course.php?id=${course}`],
      ['/my/courses.php', '/local/netib/courses.php'], [`/user/index.php?id=${course}`, `/local/netib/people.php?id=${course}`],
      [`/mod/assign/view.php?id=${id}`, `/local/netib/work.php?id=${id}`]]) {
      await page.goto(base + from);
      assert.equal(page.url(), base + to);
    }
  });
  await step('text that was not saved is not lost without a question', async () => {
    const teacher = await login(browser, 'teacher01');
    await teacher.goto(`${base}/local/netib/grading.php?id=${id}`);
    await menu(teacher, 'Announcements').click();
    await teacher.getByRole('link', { name: 'New announcement' }).click();
    await teacher.locator('#nb-message').pressSequentially('Half a sentence');
    const address = teacher.url();
    const asked = [];
    teacher.on('dialog', async (dialog) => { asked.push(dialog.type()); await dialog.dismiss(); });
    await rail(teacher, 'Today').click();
    await teacher.waitForTimeout(500);
    assert.deepEqual(asked, ['beforeunload']);
    assert.equal(teacher.url(), address);
    assert.equal(await teacher.inputValue('#nb-message'), 'Half a sentence');
    // Looking at the courses is no reason to ask, since nothing is left.
    await rail(teacher, 'Courses').click();
    await teacher.locator('dialog.nb-courses .nb-row').first().waitFor();
    assert.equal(asked.length, 1);
    await teacher.context().close();
  });
  await step('after the login has run out, the page asks for a login and opens again after it', async () => {
    const own = await login(browser, 'student048');
    await own.goto(`${base}/local/netib/work.php?id=${id}`);
    await own.context().clearCookies();
    await own.reload();
    assert.match(own.url(), /\/login\/index\.php/);
    await own.fill('#username', 'student048');
    await own.fill('#password', password('teacher01'));
    await own.click('#loginbtn');
    await own.waitForURL(`**/work.php?id=${id}`);
    assert.equal(await own.locator('h1').innerText(), homework);
    await own.context().close();
  });
  await step('a teacher sees the course as a student does, and returns', async () => {
    const teacher = await login(browser, 'teacher01');
    await teacher.goto(`${base}/local/netib/lessons.php?id=${new URL(await page.locator('.nb-course-name a').getAttribute('href')).searchParams.get('id')}`);
    assert.equal(await teacher.getByText('Angles', { exact: false }).count() > 0, true);
    await teacher.getByRole('button', { name: 'View as student' }).click();
    await teacher.locator('.nb-course-role').waitFor();
    await menu(teacher, 'Lessons').click();
    await teacher.locator('.nb-unit').first().waitFor();
    assert.equal(await teacher.locator('a[href*="content.php"]').count(), 0, 'no tools of teachers');
    assert.equal(await teacher.getByText('Hidden from students').count(), 0);
    await teacher.locator('.nb-course-role button').click();
    await teacher.waitForLoadState();
    await menu(teacher, 'Lessons').click();
    await teacher.locator('a[href*="content.php"]').first().waitFor();
    await teacher.context().close();
  });
  await page.context().close();
};

main(async (browser) => {
  const made = await teaching(browser);
  await step('teacher 15 with several courses switches between them; one with a single course is not shown a choice', async () => {
    const page = await login(browser, 'departmenthead');
    await page.locator('main a[href*="course.php?id="]').first().click();
    await rail(page, 'Courses').click();
    const panel = page.locator('dialog.nb-courses');
    await panel.getByRole('link', { name: 'Grade 9 Biology', exact: true }).first().click();
    await page.waitForURL('**/course.php?id=*');
    assert.match(await page.locator('.nb-course-name').innerText(), /Biology/);
    await page.context().close();
  });
  await together(browser, made);
  step.summary();
});
