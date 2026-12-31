// The light pages do not use Moodle's page frame. This checks that what the frame does for everybody still happens on them:
// login rules, the warning before the login runs out, notices of the administrator, notifications and accessibility.
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const { base, phone, login, steps, main, password } = require('./lib');

const step = steps();
const axe = fs.readFileSync(path.join(__dirname, '../../public/lib/behat/axe/axe.min.js'), 'utf8');
const php = (code) => execFileSync('docker', ['compose', '-f', path.join(__dirname, '..', 'compose.yml'), 'exec', '-T', '-e', 'NETIB_SITE=check',
  '-u', 'www-data', 'web', 'php'], { encoding: 'utf8', input: `<?php define('CLI_SCRIPT', true);
  require('/var/www/html/public/config.php'); if (getenv('NETIB_ENV') !== 'development') { exit(1); } ${code}` });

const problems = async (page) => page.evaluate(async () => {
  const result = await window.axe.run(document, {
    runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'],
  });
  // An empty list only means something when the rules really ran.
  if (result.passes.length < 10) throw new Error(`axe passed only ${result.passes.length} rules`);
  return result.violations.map((one) => `${one.id}: ${one.nodes.slice(0, 3).map((node) => node.target.join(' ')).join(', ')}`);
});

main(async (browser) => {
  const [student, teacher] = await Promise.all([login(browser, 'student099'), login(browser, 'teacher01')]);
  const first = async (page, address, selector) => {
    await page.goto(base + address);
    return (await page.locator(selector).first().getAttribute('href')).replace(base, '');
  };
  const [work, grades, submissions] = await Promise.all([
    first(student, '/local/netib/assignments.php?show=all', 'main a[href*="work.php?id="]'),
    first(await student.context().newPage(), '/local/netib/grades.php', 'main a[href*="grades.php?id="]'),
    first(teacher, '/local/netib/assignments.php', 'main a[href*="grading.php?id="]'),
  ]);
  const grade = submissions.replace('grading.php', 'grade.php');
  const [announcement, lesson, course] = await Promise.all([
    first(await student.context().newPage(), '/local/netib/announcements.php', 'main a[href*="announcement.php?d="]'),
    first(await student.context().newPage(), '/local/netib/index.php', 'main a[href*="course.php?id="]').then(async (home) =>
      first(await student.context().newPage(), home.replace('course.php', 'lessons.php'), 'main a[href*="lesson.php?id="]')),
    first(teacher, '/local/netib/index.php', 'main a[href*="/netib/course.php?id="]'),
  ]);
  const at = (page) => course.replace('course.php', `${page}.php`);
  const courseid = course.match(/id=(\d+)/)[1];
  const cmid = submissions.match(/id=(\d+)/)[1];
  const material = (type) => `/local/netib/material.php?id=${courseid}&type=${type}&unit=1`;
  const pages = [
    ...['course', 'lessons', 'announcements', 'quizzes', 'resources', 'discussions', 'people', 'contact'].map((name) => [student, at(name)]),
    [student, '/local/netib/courses.php'], [student, lesson], [student, announcement],
    ...['course', 'lessons', 'content', 'announce', 'quizzes', 'people', 'progress', 'contact', 'reuse'].map((name) => [teacher, at(name)]),
    ...['text', 'file', 'link'].map((type) => [teacher, material(type)]), [teacher, '/local/netib/marking.php'],
    [teacher, `/local/netib/extension.php?id=${cmid}&userid=USER`],
    [student, '/local/netib/index.php'], [student, '/local/netib/assignments.php'], [student, work],
    [student, '/local/netib/grades.php'], [student, grades], [student, `${grades}&whatif=1`],
    [teacher, '/local/netib/index.php'], [teacher, '/local/netib/assignments.php'], [teacher, submissions], [teacher, grade],
    [teacher, '/local/netib/homework.php'],
  ];

  const one = await first(teacher, `${submissions}&show=all`, 'main a.nb-row-title');
  pages.forEach((entry) => { entry[1] = entry[1].replace('USER', new URL(one, base).searchParams.get('userid')); });

  await step('without a login every page leads to the login page, and back after it', async () => {
    const context = await browser.newContext();
    const page = await context.newPage();
    for (const [, address] of pages) {
      await page.goto(base + address);
      assert.match(page.url(), /\/login\/index\.php/, address);
    }
    await page.goto(base + grades);
    await page.fill('#username', 'student099');
    await page.fill('#password', password('teacher01'));
    await page.click('#loginbtn');
    await page.waitForURL(base + grades);
    await context.close();
  });

  await step('an account that must change its password cannot go on without doing so', async () => {
    const user = "core_user::get_user_by_username('student099')";
    php(`set_user_preference('auth_forcepasswordchange', 1, ${user});`);
    try {
      const context = await browser.newContext();
      const page = await context.newPage();
      await page.goto(`${base}/login/index.php`);
      await page.fill('#username', 'student099');
      await page.fill('#password', password('teacher01'));
      await page.click('#loginbtn');
      await page.waitForURL('**/login/change_password.php*');
      for (const address of ['/local/netib/index.php', work, grades]) {
        await page.goto(base + address);
        assert.match(page.url(), /change_password\.php/, address);
      }
      await context.close();
    } finally {
      php(`unset_user_preference('auth_forcepasswordchange', ${user});`);
    }
  });

  await step('the number of unread notifications is Moodle\'s own, and the link opens them', async () => {
    await student.goto(`${base}/local/netib/index.php`);
    const badge = student.locator('a[href*="popup/notifications.php"] .nb-badge');
    const shown = await badge.count() ? parseInt(await badge.innerText(), 10) : 0;
    const count = php("$user = core_user::get_user_by_username('student099'); echo message_popup\\api::count_unread_popup_notifications($user->id);");
    assert.equal(shown, Number(count));
    await student.locator('a[href*="popup/notifications.php"]').click();
    await student.waitForURL('**/message/output/popup/notifications.php');
  });

  await step('the warning before the login runs out: shown in time, extends the login, and says when it is too late', async () => {
    // A context of its own, so that only this login grows old.
    const page = await login(browser, 'student098');
    const { value: sid } = (await page.context().cookies()).find((cookie) => cookie.name.startsWith('MoodleSession'));
    assert.match(sid, /^\w+$/);
    const age = (seconds) => php(`$DB->set_field('sessions', 'timemodified', time() - ${seconds}, ['sid' => '${sid}']);`);
    const left = () => Number(php(`echo $DB->get_field('sessions', 'timemodified', ['sid' => '${sid}']) + $CFG->sessiontimeout - time();`));
    await page.clock.install();
    await page.goto(base + work);
    const dialog = page.getByRole('dialog');
    await page.clock.fastForward('02:00:00');
    await page.waitForTimeout(700);
    assert.equal(await dialog.count(), 0, 'no warning while there is time');
    age(28800 - 600);
    for (let i = 0; i < 12 && !await dialog.count(); i++) {
      await page.clock.fastForward('10:00');
      await page.waitForTimeout(500);
    }
    await dialog.getByRole('heading').waitFor();
    await page.addScriptTag({ content: axe });
    assert.deepEqual(await problems(page), [], 'the dialog is accessible');
    assert.ok(left() < 700, 'asking for the time does not extend the login');
    await Promise.all([page.waitForResponse(/core_session_touch/), dialog.getByRole('button').first().click()]);
    assert.ok(left() > 28000, 'extended');
    age(30000);
    for (let i = 0; i < 60 && !await dialog.isVisible(); i++) {
      await page.clock.fastForward('10:00');
      await page.waitForTimeout(300);
    }
    assert.match(await dialog.innerText(), /timed out|expired/i);
    await Promise.all([page.waitForURL('**/login/index.php*'), dialog.getByRole('button').first().click()]);
    await page.context().close();
  });

  await step('maintenance, the administrator\'s own text and the data retention link appear, on the login page too', async () => {
    const anyone = await (await browser.newContext()).newPage();
    const before = JSON.parse(php("echo json_encode([(string) get_config('core', 'additionalhtmltopofbody'), (int) get_config('tool_dataprivacy', 'showdataretentionsummary')]);"));
    assert.equal(before[0], '', 'the administrator has a text of their own; not touching it');
    php(`set_config('maintenance_later', time() + 7200); set_config('additionalhtmltopofbody', '<p>School closed on Monday</p>');
      set_config('showdataretentionsummary', 1, 'tool_dataprivacy');`);
    try {
      for (const [page, address] of [[student, work], [teacher, grade], [anyone, '/login/index.php']]) {
        await page.goto(base + address);
        await page.locator('.maintenancewarning').waitFor();
        await page.getByText('School closed on Monday').waitFor();
        assert.equal(await page.locator('a[href*="dataprivacy/summary.php"]').count(), 1, address);
      }
    } finally {
      php(`unset_config('maintenance_later'); set_config('additionalhtmltopofbody', ''); set_config('showdataretentionsummary', ${before[1]}, 'tool_dataprivacy');`);
    }
    await anyone.context().close();
  });

  await step(`axe finds no accessibility problem on ${pages.length + 1} pages, on a computer and a phone`, async () => {
    const found = [];
    const look = async (page, address, where) => {
      await page.goto(base + address);
      await page.addScriptTag({ content: axe });
      for (const problem of await problems(page)) found.push(`${where} ${address} ${problem}`);
    };
    const anyone = await (await browser.newContext()).newPage();
    await look(anyone, '/login/index.php', 'computer');
    for (const user of [student, teacher]) {
      const small = await (await browser.newContext({ ...phone, storageState: await user.context().storageState() })).newPage();
      for (const [owner, address] of pages) {
        if (owner === user) {
          await look(user, address, 'computer');
          await look(small, address, 'phone');
        }
      }
    }
    assert.deepEqual(found, []);
  });

  await step('the skip link is first and leads into the page', async () => {
    await student.goto(`${base}/local/netib/index.php`);
    await student.keyboard.press('Tab');
    assert.equal(await student.evaluate(() => document.activeElement.className), 'nb-skip');
    await student.keyboard.press('Enter');
    assert.equal(await student.evaluate(() => document.activeElement.id), 'main');
  });
  step.summary();
});
