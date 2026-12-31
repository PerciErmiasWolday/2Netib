// Navigation without scripts, quizzes, CSV import, the homework form, broken connections, pages without scripts, the keyboard
// and window widths. Name the parts to run, or none for all.
// ./docker/netib e2e removes the assignment, accounts and quiz attempts afterwards.
const assert = require('node:assert/strict');
const { base, phone, login, row, setHomework, draftSaved, handIn, nextSecond, steps, main } = require('./lib');
const { photographs } = require('./pages');

const step = steps();
const run = Date.now().toString(36);
const named = (what) => `Homework check ${what} ${run}`;

const navigation = async (browser) => {
  await step('login page shows the password on request, and explains a wrong one', async () => {
    const page = await (await browser.newContext(phone)).newPage();
    await page.goto(`${base}/login/index.php`);
    await page.fill('#username', 'student099');
    await page.fill('#password', 'wrong');
    await page.getByLabel('Show password').check();
    assert.equal(await page.getAttribute('#password', 'type'), 'text');
    await page.getByLabel('Show password').uncheck();
    assert.equal(await page.getAttribute('#password', 'type'), 'password');
    await page.click('#loginbtn');
    await page.locator('#loginerrormessage').waitFor();
    await page.getByRole('link', { name: 'Forgot password?' }).click();
    await page.getByText('Search by username').first().waitFor();
    await page.context().close();
  });
  // A connection so slow that no script ever arrives.
  for (const [name, options] of [['phone', phone], ['computer', {}]]) {
    await step(`main navigation works before any script has loaded, on a ${name}`, async () => {
      const page = await login(browser, 'student099', options);
      page.removeAllListeners('pageerror');
      await page.route('**/*', (route) => (route.request().resourceType() === 'script' ? route.abort() : route.continue()));
      await page.goto(`${base}/local/netib/index.php`);
      const link = page.locator('.nb-nav a', { hasText: 'Assignments' });
      const opacity = await link.evaluate((element) => {
        let value = 1;
        for (let node = element; node instanceof Element; node = node.parentElement) {
          value *= Number(getComputedStyle(node).opacity);
        }
        return value;
      });
      assert.equal(opacity, 1);
      await link.click();
      await page.waitForURL('**/local/netib/assignments.php');
      await page.context().close();
    });
  }
  await step('a slow connection downloads the script bundle once, not twice', async () => {
    const page = await login(browser, 'student099');
    const client = await page.context().newCDPSession(page);
    await client.send('Network.enable');
    await client.send('Network.setCacheDisabled', { cacheDisabled: true });
    await client.send('Network.emulateNetworkConditions', { offline: false, latency: 150, downloadThroughput: 200000, uploadThroughput: 100000 });
    const bundles = [];
    page.on('request', (request) => request.url().includes('/lib/requirejs.php/') && bundles.push(request.url()));
    // A page of Moodle itself: the 2Netib pages do not load the bundle at all.
    await page.goto(`${base}/calendar/view.php`, { waitUntil: 'networkidle', timeout: 60000 });
    assert.equal(bundles.length, 1, bundles.join('\n'));
    await page.context().close();
  });
};

const quiz = async (browser) => {
  const name = 'Quiz: linear equations';
  const student = await login(browser, 'student100', phone);
  await step('student takes a timed quiz on a phone and sees the mark', async () => {
    await student.goto(`${base}/local/netib/index.php`);
    await student.getByRole('link', { name }).first().click();
    await student.getByRole('button', { name: 'Attempt quiz' }).click();
    await student.getByRole('button', { name: 'Start attempt' }).click();
    await student.locator('#quiz-timer-wrapper').waitFor();
    const next = () => student.getByRole('button', { name: /^(Next page|Finish attempt)/ }).click();
    await student.getByRole('radio', { name: /\. x = 5$/ }).check();
    await next();
    await student.locator('input[name$="_answer"]').fill('9');
    await next();
    await student.getByRole('radio', { name: 'False' }).check();
    await next();
    await student.locator('input[name$="_answer"]').fill('Coefficient');
    await next();
    await student.getByRole('button', { name: 'Submit all and finish' }).click();
    await student.locator('.modal').getByRole('button', { name: 'Submit all and finish' }).click();
    await student.getByText(/7\.50? out of 10/).first().waitFor();
  });
  await step('the right answers stay hidden until the quiz closes', async () => {
    assert.equal(await student.getByText('The correct answer is').count(), 0);
  });
  await step('the finished quiz leaves the dashboard and its mark reaches the performance page', async () => {
    await student.goto(`${base}/local/netib/index.php`);
    assert.equal(await student.locator('.nb-page aside').getByText(name).count(), 0);
    await student.goto(`${base}/local/netib/grades.php`);
    await student.getByRole('link', { name: 'Grade 9 Mathematics' }).first().click();
    assert.match(await row(student, name).innerText(), /Graded[\s\S]*7\.5 \/ 10/);
  });
  await student.context().close();
  await step('teacher sees the quiz result', async () => {
    const teacher = await login(browser, 'teacher02');
    await teacher.goto(`${base}/local/netib/index.php`);
    await teacher.locator('.nb-row').getByRole('link', { name: 'Grade 9 Mathematics', exact: true }).first().click();
    await teacher.locator('main').getByRole('link', { name, exact: true }).first().click();
    await teacher.waitForURL('**/mod/quiz/**');
    await teacher.goto(teacher.url().replace('view.php', 'report.php') + '&mode=overview');
    const result = teacher.locator('#attempts tr', { hasText: 'student100@' });
    assert.match(await result.innerText(), /7\.50/);
    await teacher.context().close();
  });
};

// The form that sets homework, with everything a teacher can do to it afterwards.
const homework = async (browser) => {
  const teacher = await login(browser, 'teacher01');
  const student = await login(browser, 'student003');
  const listed = async (name) => {
    await student.goto(`${base}/local/netib/assignments.php?show=all&q=${encodeURIComponent(name)}`);
    return student.locator('.nb-row', { hasText: name }).count();
  };
  const isoDay = (days) => new Date(Date.now() + days * 86400000).toISOString().slice(0, 10);
  const form = async () => {
    await teacher.goto(`${base}/local/netib/index.php`);
    await teacher.locator('a[href*="homework.php"]').first().click();
  };

  await step('mistakes are explained and nothing typed is lost', async () => {
    await form();
    await teacher.fill('#nb-name', named('mistakes'));
    await teacher.fill('#nb-instructions', 'Keep this text');
    await teacher.fill('[name=duedate]', '2020-01-01');
    await teacher.uncheck('[name=acceptfiles]');
    if (await teacher.isChecked('[name=accepttext]')) await teacher.uncheck('[name=accepttext]');
    await teacher.click('button[value=publish]');
    const alert = await teacher.locator('.nb-notice-error').innerText();
    assert.match(alert, /due date must be in the future[\s\S]*at least one way/);
    assert.equal(await teacher.inputValue('#nb-instructions'), 'Keep this text');
    assert.equal(await listed(named('mistakes')), 0);
  });

  await step('a double click sets homework once', async () => {
    await form();
    await teacher.fill('#nb-name', named('double'));
    await teacher.locator('button[value=publish]').dblclick();
    await teacher.waitForURL('**/grading.php?id=*');
    assert.equal(await listed(named('double')), 1);
  });

  let id;
  await step('unpublished homework is invisible until it is published', async () => {
    await form();
    await teacher.fill('#nb-name', named('hidden'));
    await teacher.click('button[value=save]');
    await teacher.waitForURL('**/grading.php?id=*');
    id = new URL(teacher.url()).searchParams.get('id');
    assert.equal(await listed(named('hidden')), 0);
    assert.ok((await student.request.get(`${base}/local/netib/work.php?id=${id}`)).status() >= 400
      || !(await (await student.request.get(`${base}/local/netib/work.php?id=${id}`)).text()).includes('nb-handin'));
    await teacher.getByRole('button', { name: 'Publish' }).click();
    await teacher.getByText('Homework published.').waitFor();
    assert.equal(await listed(named('hidden')), 1);
  });

  await step('an edit changes what was edited, for one section only', async () => {
    await teacher.goto(`${base}/local/netib/homework.php?edit=${id}`);
    await teacher.getByText('More options').click();
    await teacher.fill('#nb-name', named('edited'));
    await teacher.fill('[name=duedate]', isoDay(3));
    await teacher.getByLabel('Due date: Section 9A').fill(isoDay(9));
    await teacher.getByLabel('Due time: Section 9A').fill('08:00');
    await teacher.click('button[value=publish]');
    await teacher.getByText('Changes saved.').waitFor();
    await teacher.goto(`${base}/local/netib/homework.php?edit=${id}`);
    assert.equal(await teacher.inputValue('#nb-name'), named('edited'));
    assert.equal(await teacher.inputValue('[name=duedate]'), isoDay(3));
    assert.equal(await teacher.getByLabel('Due date: Section 9A').inputValue(), isoDay(9));
    await student.goto(`${base}/local/netib/work.php?id=${id}`);
    assert.match(await student.locator('.nb-facts').first().innerText(), new RegExp(` ${Number(isoDay(9).slice(8))} `));
  });

  await step('student view shows the homework and takes nothing', async () => {
    await teacher.goto(`${base}/local/netib/grading.php?id=${id}`);
    await teacher.getByRole('link', { name: 'Student view' }).click();
    await teacher.getByText('This is what a student sees').waitFor();
    assert.equal(await teacher.locator('#nb-handin').count(), 0);
  });

  await step('a copy starts unpublished, ready to change', async () => {
    await teacher.goto(`${base}/local/netib/grading.php?id=${id}`);
    await teacher.locator('.nb-menu summary').click();
    await teacher.locator('button[value=duplicate]').click();
    await teacher.waitForURL('**/homework.php?edit=*');
    assert.notEqual(new URL(teacher.url()).searchParams.get('edit'), id);
    assert.match(await teacher.inputValue('#nb-name'), /Homework check edited/);
    await teacher.fill('#nb-name', named('copy'));
    await teacher.click('button[value=save]');
    await teacher.waitForURL('**/grading.php?id=*');
    assert.equal(await listed(named('copy')), 0);
  });

  await step('homework for one section is not shown to the other', async () => {
    await setHomework(teacher, named('9B'), async () => {
      await teacher.getByLabel('Section 9A', { exact: true }).uncheck();
      await teacher.getByLabel('Section 9B', { exact: true }).check();
    });
    assert.equal(await listed(named('9B')), 0);
    // Leave the usual sections as they were for the next homework.
    await setHomework(teacher, named('both'), async () => teacher.getByLabel('Section 9A', { exact: true }).check());
    assert.equal(await listed(named('both')), 1);
  });
  await teacher.context().close();
  await student.context().close();
};

// What happens to work when the connection fails at the worst moment.
const connection = async (browser) => {
  const files = await photographs(browser);
  const teacher = await login(browser, 'teacher01');
  const student = await login(browser, 'student004', phone);
  const id = await setHomework(teacher, named('connection'));
  const url = `${base}/local/netib/work.php?id=${id}`;
  const state = (name) => student.waitForSelector(`#nb-handin[data-savestate=${name}]`, { timeout: 30000 });

  await step('an interrupted upload is shown as such, and hand-in is refused', async () => {
    await student.goto(url);
    let count = 0;
    await student.route('**/upload.php', (route) => (++count === 2 ? route.abort('connectionreset') : route.continue()));
    await student.setInputFiles('[data-add=photos]', files.slice(0, 3));
    await state('savestate_failedkept');
    await student.waitForFunction(() => !document.querySelector('.nb-sheet[data-state=waiting], .nb-sheet[data-state=uploading]'));
    assert.equal(await student.locator('.nb-sheet[data-state=failed]').count(), 1);
    assert.equal(await student.locator('.nb-sheet[data-state=saved]').count(), 2);
    await student.click('#nb-handin button[value=submit]');
    await student.waitForTimeout(500);
    assert.equal(student.url(), url);
    assert.match(await student.locator('#nb-formerror').innerText(), /not arrived/);
  });
  await step('"Try again" sends only the missing page, in its place', async () => {
    await student.locator('.nb-sheet[data-state=failed] [data-act=retry]').click();
    await draftSaved(student);
    assert.equal(await student.locator('.nb-sheet[data-state=saved]').count(), 3);
    await student.unroute('**/upload.php');
  });
  await step('without a connection pages wait on the phone, and go by themselves when it returns', async () => {
    await student.context().setOffline(true);
    await student.setInputFiles('[data-add=photos]', files.slice(3, 5));
    await state('savestate_failedkept');
    assert.equal(await student.locator('.nb-sheet').count(), 5);
    await student.context().setOffline(false);
    await draftSaved(student);
    assert.equal(await student.locator('.nb-sheet[data-state=saved]').count(), 5);
  });
  await step('leaving with unsaved work asks first', async () => {
    await student.locator('[data-act=opentext]').click();
    await student.locator('#nb-answer').pressSequentially('Not saved yet');
    let asked = false;
    student.once('dialog', (dialog) => { asked = dialog.type() === 'beforeunload'; dialog.dismiss(); });
    await student.evaluate(() => { window.location.href = 'index.php'; });
    await student.waitForTimeout(500);
    assert.ok(asked);
    assert.equal(student.url(), url);
  });
  await step('hand-in without a connection never claims success', async () => {
    await student.context().setOffline(true);
    await student.click('#nb-handin button[value=submit]');
    await student.locator('#nb-formerror').waitFor();
    assert.match(await student.locator('#nb-formerror').innerText(), /No connection/);
    assert.equal(await student.inputValue('#nb-answer'), 'Not saved yet');
    await student.context().setOffline(false);
  });
  await step('when only the answer of the server is lost, a second try is safe', async () => {
    let lost = false;
    await student.route('**/work.php?id=*', async (route) => {
      if (route.request().method() === 'POST' && !lost) {
        lost = true;
        await route.fetch();
        return route.abort('connectionreset');
      }
      return route.continue();
    });
    await student.click('#nb-handin button[value=submit]');
    await student.locator('#nb-formerror').waitFor();
    await student.click('#nb-handin button[value=submit]');
    await student.locator('#nb-done').waitFor();
    assert.ok(lost);
    assert.equal(await student.locator('#nb-mywork .nb-pages a').count(), 5);
    assert.match(await student.locator('#nb-mywork').innerText(), /Not saved yet/);
    await student.unroute('**/work.php?id=*');
  });

  await step('a grade typed without a connection stays with the student it belongs to', async () => {
    const second = await login(browser, 'student005');
    await handIn(second, id, 'Mine');
    await second.context().close();
    await teacher.goto(`${base}/local/netib/grade.php?id=${id}`);
    const name = await teacher.locator('.nb-assess h2').first().innerText();
    await teacher.fill('#nb-gradefield', '6');
    await teacher.fill('#nb-comment', 'Kept while offline');
    await teacher.context().setOffline(true);
    await teacher.click('button[value=next]');
    await teacher.locator('#nb-gradeerror').waitFor();
    assert.equal(await teacher.locator('.nb-assess h2').first().innerText(), name, 'nothing moves before the grade is saved');
    await teacher.context().setOffline(false);
    // Even closing the page loses nothing.
    teacher.once('dialog', (dialog) => dialog.accept());
    await teacher.reload();
    assert.equal(await teacher.inputValue('#nb-comment'), 'Kept while offline');
    await teacher.click('button[value=next]');
    await teacher.waitForFunction((old) => document.querySelector('.nb-assess h2')?.textContent !== old, name);
    assert.equal(await teacher.inputValue('#nb-comment'), '', 'the next student does not inherit the feedback');
  });
  await step('what is typed before the scripts arrive counts as not saved', async () => {
    const page = await login(browser, 'teacher01');
    await page.route('**/js/grading.js', async (route) => {
      await new Promise((resolve) => setTimeout(resolve, 1500));
      await route.continue();
    });
    await page.goto(`${base}/local/netib/grading.php?id=${id}&show=all`);
    const url = await page.locator('a.nb-row-title').last().getAttribute('href');
    await page.goto(url, { waitUntil: 'commit' });
    await page.fill('#nb-gradefield', '3');
    await page.waitForFunction(() => document.getElementById('nb-gradestate').textContent.includes('not saved'));
    assert.equal(await page.inputValue('#nb-gradefield'), '3');
    let warned = false;
    page.once('dialog', (dialog) => { warned = true; dialog.accept(); });
    await page.goto(`${base}/local/netib/index.php`);
    assert.ok(warned);
    await page.context().close();
  });
  await step('two teachers on the same student: the second is told, not obeyed', async () => {
    const link = `${base}/local/netib/grading.php?id=${id}&show=all`;
    const colleague = await login(browser, 'teacher01');
    const open = async (page) => {
      await page.goto(`${link}&q=`);
      await page.locator('.nb-row', { hasText: /\/ \d+/ }).first().getByRole('link').first().click();
      await page.locator('html.nb-hasjs #nb-grading').waitFor();
    };
    await Promise.all([open(teacher), open(colleague)]);
    await colleague.fill('#nb-gradefield', '9');
    await colleague.click('button[value=save]');
    await colleague.waitForFunction(() => /Saved/.test(document.getElementById('nb-gradestate').textContent));
    await teacher.fill('#nb-gradefield', '2');
    await teacher.click('button[value=save]');
    await teacher.locator('#nb-gradeerror').waitFor();
    assert.match(await teacher.locator('#nb-gradeerror').innerText(), /Somebody else changed this grade/);
    await colleague.reload();
    assert.equal(await colleague.inputValue('#nb-gradefield'), '9');
    await colleague.context().close();
  });
  teacher.on('dialog', (dialog) => dialog.accept());
  await teacher.context().close();
  await student.context().close();
};

// Every step of the main work with scripts switched off in the browser.
const noscript = async (browser) => {
  const files = await photographs(browser);
  const options = { ...phone, javaScriptEnabled: false };
  const teacher = await login(browser, 'teacher01', options);
  const student = await login(browser, 'student006', options);
  let id;
  await step('without scripts a teacher sets homework', async () => {
    id = await setHomework(teacher, named('noscript'));
  });
  await step('without scripts a student sends photographs, removes one and hands in', async () => {
    await student.goto(`${base}/local/netib/work.php?id=${id}`);
    await student.setInputFiles('#nb-files', files.slice(0, 2));
    await student.fill('#nb-answer', 'Plain form');
    await student.click('button[value=savedraft]');
    assert.equal(await student.locator('.nb-sheet').count(), 2);
    await student.locator('[name="remove[]"]').first().check();
    await student.click('button[value=submit]');
    await student.locator('#nb-done').waitFor();
    await nextSecond();
    const link = student.locator('#nb-mywork .nb-pages a');
    assert.equal(await link.count(), 1);
    const body = await (await student.request.get(await link.getAttribute('href'))).body();
    assert.ok(!require('./pages').hasLocation(body), 'the server removes the location when the phone did not');
  });
  await step('without scripts a teacher grades', async () => {
    await teacher.goto(`${base}/local/netib/grade.php?id=${id}`);
    await teacher.fill('#nb-gradefield', '55555');
    await teacher.click('button[value=next]');
    assert.match(await teacher.locator('#nb-gradeerror').innerText(), /Enter a grade from 0/);
    await teacher.fill('#nb-gradefield', '4');
    await teacher.click('button[value=next]');
    await teacher.locator('#nb-finished').waitFor();
  });
  await teacher.context().close();
  await student.context().close();
};

// The main work with nothing but a keyboard.
const keyboard = async (browser) => {
  const teacher = await login(browser, 'teacher01');
  const id = await setHomework(teacher, named('keyboard'));
  // Presses Tab until the element that matches has the focus, and checks that the focus can be seen.
  const tabTo = async (page, selector) => {
    for (let i = 0; i < 90; i++) {
      await page.keyboard.press('Tab');
      const found = await page.evaluate((wanted) => {
        const active = document.activeElement;
        return active.matches(wanted) && { outline: getComputedStyle(active).outlineStyle };
      }, selector);
      if (found) {
        assert.notEqual(found.outline, 'none', `${selector} shows its focus`);
        return;
      }
    }
    throw new Error(`Tab never reached ${selector} on ${page.url()}`);
  };
  await step('a student hands in with the keyboard alone', async () => {
    const student = await login(browser, 'student007');
    await student.goto(`${base}/local/netib/work.php?id=${id}`);
    await student.keyboard.press('Tab');
    assert.match(await student.evaluate(() => document.activeElement.className), /nb-skip/);
    await student.keyboard.press('Enter');
    await tabTo(student, '[data-act=opentext]');
    await student.keyboard.press('Enter');
    await student.keyboard.type('x = 5');
    await tabTo(student, 'button[value=submit]');
    await student.keyboard.press('Enter');
    await student.locator('#nb-done').waitFor();
    await nextSecond();
    await student.context().close();
  });
  await step('a teacher grades with the keyboard alone', async () => {
    await teacher.goto(`${base}/local/netib/grade.php?id=${id}`);
    await teacher.locator('#nb-grading').waitFor();
    assert.equal(await teacher.evaluate(() => document.activeElement.id), 'nb-gradefield');
    await teacher.keyboard.type('8');
    await tabTo(teacher, '#nb-comment');
    await teacher.keyboard.type('Good');
    await teacher.keyboard.press('Control+Enter');
    await teacher.locator('#nb-finished').waitFor();
  });
  await teacher.context().close();
};

// No page scrolls sideways, from the smallest phone to a computer.
const widths = async (browser) => {
  const [teacher, student, admin] = await Promise.all(['teacher01', 'student001', 'schooladmin'].map((name) => login(browser, name, { isMobile: false })));
  await teacher.goto(`${base}/local/netib/assignments.php`);
  const list = await teacher.getByRole('link', { name: 'Linear equations' }).first().getAttribute('href');
  const id = new URL(list).searchParams.get('id');
  await teacher.goto(`${list}&show=graded`);
  const workspace = await teacher.locator('.nb-row-title').first().getAttribute('href');
  await student.goto(`${base}/local/netib/grades.php`);
  const course = await student.getByRole('link', { name: 'Grade 9 Mathematics' }).first().getAttribute('href');
  const courseid = new URL(course).searchParams.get('id');
  await student.goto(`${base}/local/netib/assignments.php?show=todo`);
  const open = await student.locator('.nb-row-title').first().getAttribute('href');
  const at = (path) => `${base}/local/netib/${path}`;
  const visits = [
    [student, [at('index.php'), at('assignments.php'), at('assignments.php?show=all'), at(`work.php?id=${id}`), open, at('grades.php'),
      course, `${course}&whatif=1`, at(`course.php?id=${courseid}`), at(`lessons.php?id=${courseid}`),
      at('courses.php'), at(`announcements.php?id=${courseid}`), at(`people.php?id=${courseid}`), at(`contact.php?id=${courseid}`)]],
    [teacher, [at('index.php'), at('assignments.php'), list, workspace, at('homework.php'), at(`homework.php?edit=${id}`),
      at(`work.php?id=${id}&preview=1`), at('grades.php'), at(`course.php?id=${courseid}`), at(`content.php?id=${courseid}`), at(`progress.php?id=${courseid}`),
      at(`announce.php?id=${courseid}`), at(`material.php?id=${courseid}&type=text&unit=1`), at(`contact.php?id=${courseid}`)]],
    [admin, [at('index.php')]],
  ];
  const sizes = [320, 375, 390, 414, 768, 1024, 1280, 1920];
  await step(`${visits.flatMap(([, urls]) => urls).length * sizes.length} combinations of page and width fit without sideways scrolling`, async () => {
    const wrong = [];
    await Promise.all(visits.map(async ([page, urls]) => {
      for (const url of urls) {
        const response = await page.goto(url);
        assert.equal(response.status(), 200, url);
        for (const width of sizes) {
          await page.setViewportSize({ width, height: 800 });
          await page.waitForTimeout(60);
          const wide = await page.evaluate(() => document.documentElement.scrollWidth);
          if (wide > width) wrong.push(`${page.url()}: ${wide} at ${width}`);
        }
      }
    }));
    assert.deepEqual(wrong, []);
  });
  await Promise.all([teacher, student, admin].map((page) => page.context().close()));
};

const csvImport = async (browser) => {
  const admin = await login(browser, 'schooladmin');
  const id = (letter) => `csvcheck${run}${letter}`;
  const line = (letter, first, last, more = '') => `${id(letter)},Netib-Csv-2026!,${first},${last},${id(letter)}@selamschool.example,${more}`;
  const upload = async (rows, options = {}) => {
    await admin.goto(`${base}/admin/tool/uploaduser/index.php`);
    // Moodle's file picker ignores what is done to it before its scripts have settled.
    await admin.waitForLoadState('networkidle');
    await admin.locator('input[name="userfilechoose"]').click();
    // It opens with the place used last and draws the form again for each choice. A file attached before that would be lost.
    await admin.locator('.fp-repo-area .fp-repo.active').waitFor();
    await admin.waitForLoadState('networkidle');
    await admin.getByRole('link', { name: 'Upload a file' }).click();
    for (let same = 0; same < 4; await admin.waitForTimeout(250)) {
      same = await admin.locator('input[name="repo_upload_file"]').evaluate((field) => (field.looks = (field.looks || 0) + 1));
    }
    await admin.setInputFiles('input[name="repo_upload_file"]', { name: 'students.csv', mimeType: 'text/csv', buffer: Buffer.from(rows.join('\n')) });
    await admin.getByRole('button', { name: 'Upload this file' }).click();
    await admin.locator('.filepicker-filename', { hasText: 'students.csv' }).waitFor();
    await admin.click('#id_submitbutton');
    await admin.locator('#id_uutype').waitFor();
    const preview = await admin.locator('#uupreview').innerText();
    for (const [field, value] of Object.entries(options)) {
      await admin.selectOption(`#id_${field}`, value);
    }
    await admin.click('#id_submitbutton');
    await admin.locator('#uuresults').waitFor();
    return { preview, results: await admin.locator('#uuresults').innerText(), text: await admin.locator('#region-main').innerText() };
  };
  const head = 'username,password,firstname,lastname,email,cohort1';
  const file = [
    head,
    line('a', 'Aster', 'Mamo', 'SELAM-2019-9A'),
    line('b', 'Biniam', 'Assefa', 'SELAM-2019-9A'),
    line('a', 'Aster', 'Again', 'SELAM-2019-9A'),
    `${id('c')},Netib-Csv-2026!,Same,Email,${id('b')}@selamschool.example,`,
    `student001,Netib-Csv-2026!,Changed,Name,student001@selamschool.example,`,
    line('d', '', 'Noname'),
  ];
  const resultOf = (results, number) => results.split('\n').find((text) => text.includes(`\t${number}\t`)) || '';
  await step('CSV import adds each new student once and explains every refused row', async () => {
    const { results, text } = await upload(file);
    assert.match(text, /Users created: 2\s+Users skipped: 2/);
    assert.match(text, /Errors: 2/);
    assert.match(resultOf(results, 2), /^New user.*User added to cohort "Section 9A"/);
    assert.match(resultOf(results, 4), /already registered/);
    assert.match(results, /Duplicate address/);
    assert.match(resultOf(results, 6), /already registered.*student001/);
    assert.match(resultOf(results, 7), /"firstname" is missing/);
  });
  await step('importing the same file again adds nobody', async () => {
    const { text } = await upload(file);
    assert.doesNotMatch(text, /Users created: [1-9]/);
    assert.match(text, /Users skipped: 4/);
  });
  await step('"update existing" changes names without creating a second account', async () => {
    const { text } = await upload([head, line('a', 'Aster', 'Corrected')], { uutype: '2', uuupdatetype: '1' });
    assert.match(text, /Users updated: 1/);
    assert.doesNotMatch(text, /Users created: [1-9]/);
  });
  await step('imported students are in their courses through the class section', async () => {
    const student = await login(browser, id('a'), { password: 'Netib-Csv-2026!' });
    assert.equal(await student.locator('.nb-row a[href*="/netib/course.php"]').count() >= 5, true);
    await student.context().close();
  });
  await step('a school administrator cannot make anyone a manager through a CSV file', async () => {
    const { results } = await upload([
      'username,password,firstname,lastname,email,sysrole1',
      `${id('m')},Netib-Csv-2026!,Role,Test,${id('m')}@selamschool.example,manager`,
      `${id('n')},Netib-Csv-2026!,Role,Test,${id('n')}@selamschool.example,schooladmin`,
    ]);
    assert.match(resultOf(results, 2), /Unknown role "manager"/);
    assert.match(resultOf(results, 3), /Unknown role "schooladmin"/);
  });
  await step('no password from the file appears in the preview or the results', async () => {
    const { preview, results } = await upload([head, line('p', 'Private', 'Password')]);
    for (const text of [preview, results]) {
      assert.match(text, /Set, not shown/);
      assert.match(text, new RegExp(id('p')));
    }
    assert.ok(!(await admin.content()).includes('Netib-Csv-2026!'));
  });
  await step('a CSV file gives nobody a teaching role and leaves the password of a teacher alone', async () => {
    const { results, text } = await upload([
      'username,password,firstname,lastname,email,course1,role1',
      `${id('t')},Netib-Csv-2026!,Role,Test,${id('t')}@selamschool.example,MATH9,editingteacher`,
      `schooladmin,,Almaz,Demissie,schooladmin@selamschool.example,MATH9,editingteacher`,
      `teacher10,Netib-Csv-2026!,Solomon,Kebede,${id('x')}@selamschool.example,,`,
    ], { uutype: '2', uuupdatetype: '1', uupasswordold: '1' });
    assert.match(resultOf(results, 2), /Unknown role "editingteacher"/);
    assert.match(resultOf(results, 3), /Unknown role "editingteacher"/);
    assert.match(text, /These people grade/);
    await (await login(browser, 'teacher10')).context().close();
  });
  await admin.context().close();
};

const parts = { navigation, quiz, homework, connection, noscript, keyboard, widths, csvImport };
main(async (browser) => {
  for (const name of process.argv.length > 2 ? process.argv.slice(2) : Object.keys(parts)) {
    await parts[name](browser);
  }
  step.summary();
});
