// The complete academic workflow in a real browser, in the order in which a class goes through it.
// Needs a running site with the demonstration school. Adds one assignment to Grade 9 Mathematics per run.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { base, phone, login, row, setHomework, draftSaved, handIn, courseId: findCourse, steps, main } = require('./lib');
const { photographs, hasLocation } = require('./pages');

const shots = process.env.NETIB_E2E_SHOTS;
const title = `Homework check ${new Date().toISOString().slice(0, 19)}`;
const worksheet = Buffer.from('%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n'
  + '3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF');

const step = steps();
const shot = async (page, name) => {
  if (shots) await page.screenshot({ path: `${shots}/${name}.png`, fullPage: true });
};
const noSidewaysScroll = async (page) => {
  const [wide, view] = await page.evaluate(() => [document.documentElement.scrollWidth, window.innerWidth]);
  assert.ok(wide <= view, `${page.url()} is ${wide} wide in a window of ${view}`);
};

main(async (browser) => {
  const files = await photographs(browser);
  const [teacher, student, other, admin] = await Promise.all([
    login(browser, 'teacher01'), login(browser, 'student001', phone), login(browser, 'student002'), login(browser, 'schooladmin'),
  ]);
  const work = () => student.goto(`${base}/local/netib/work.php?id=${id}`);
  const figure = async (page, label) => parseInt(await page.locator('.nb-figures div', { hasText: label }).first().locator('dd').innerText(), 10);
  const pageOrder = () => student.$$eval('#nb-sheets .nb-sheet-label', (all) => all.map((one) => one.textContent));
  let id;
  let fileUrl;
  let sizes;

  await step('1-4 teacher sets homework with a worksheet for two sections', async () => {
    const start = Date.now();
    id = await setHomework(teacher, title, async () => {
      await teacher.fill('#nb-instructions', 'Answer all five questions.\nShow your working.');
      await teacher.setInputFiles('#nb-attach', { name: 'worksheet.pdf', mimeType: 'application/pdf', buffer: worksheet });
      for (const section of ['Section 9A', 'Section 9B']) await teacher.getByLabel(section, { exact: true }).check();
    });
    await teacher.getByText('Homework published.').waitFor();
    assert.equal(await figure(teacher, 'To grade'), 0);
    console.log(`     ${((Date.now() - start) / 1000).toFixed(1)} s of page time`);
  });

  await step('5-7 student finds it on the dashboard and reads the instructions, on a phone', async () => {
    await student.goto(`${base}/local/netib/assignments.php?q=${encodeURIComponent(title)}`);
    assert.match(await row(student, title).innerText(), /To do/);
    await student.goto(`${base}/local/netib/index.php`);
    const link = student.getByRole('link', { name: title, exact: true }).first();
    if (await link.count()) await link.click(); else await work();
    await student.getByText('Show your working.').waitFor();
    const response = await student.request.get(await student.getByRole('link', { name: 'worksheet.pdf' }).getAttribute('href'));
    assert.deepEqual(await response.body(), worksheet);
    await noSidewaysScroll(student);
    await shot(student, 'work-open');
  });

  await step('8 student photographs five pages', async () => {
    await student.setInputFiles('[data-add=photos]', files);
    await draftSaved(student);
    assert.deepEqual(await pageOrder(), ['Page 1', 'Page 2', 'Page 3', 'Page 4', 'Page 5']);
    assert.equal((await student.locator('#nb-status').innerText()).trim(), 'Draft, not submitted');
    await noSidewaysScroll(student);
  });

  await step('9-10 student moves, rotates and views pages, and the draft survives a reload', async () => {
    sizes = await student.$$eval('.nb-sheet', (all) => Promise.all(all.map(async (one) => (await (await fetch(one.dataset.image)).blob()).size)));
    assert.equal(new Set(sizes).size, 5, 'pages can be told apart');
    await student.locator('.nb-sheet').first().locator('[data-act=later]').click();
    await draftSaved(student);
    await student.locator('.nb-sheet').nth(4).locator('[data-act=rotate]').click();
    await student.waitForTimeout(300);
    await draftSaved(student);
    await student.locator('.nb-sheet').nth(4).locator('[data-act=view]').click();
    await student.locator('#nb-viewer[open]').waitFor();
    assert.match(await student.locator('#nb-viewer-label').innerText(), /Page 5/);
    await student.locator('[data-viewer=close]').click();
    await work();
    // A turned page that was still on its way goes again after the reload.
    await student.locator('#nb-savestate', { hasText: 'Draft saved' }).waitFor({ timeout: 60000 });
    assert.equal((await pageOrder()).length, 5);
    assert.match(await student.locator('#nb-savestate').innerText(), /Draft saved/);
    await student.goto(`${base}/local/netib/assignments.php?show=draft`);
    assert.match(await row(student, title).innerText(), /Draft, not submitted/);
    await teacher.reload();
    assert.equal(await figure(teacher, 'To grade'), 0, 'a draft is not work to grade');
  });

  await step('11 student hands in and sees what arrived', async () => {
    await work();
    await student.click('#nb-handin button[value=submit]');
    await student.locator('#nb-done').waitFor();
    const text = await student.locator('#nb-done').innerText();
    assert.match(text, /Homework submitted/);
    assert.ok(text.includes(title) && /5/.test(text), text);
    await shot(student, 'handed-in');
  });

  await step('the pages are upright, smaller, and say nothing about where they were taken', async () => {
    const links = await student.$$eval('#nb-mywork .nb-pages a', (all) => all.map((one) => one.href));
    assert.equal(links.length, 5);
    [fileUrl] = links;
    const original = fs.readFileSync(files[0]);
    assert.ok(hasLocation(original));
    const arrived = [];
    for (const link of links) {
      const body = await (await student.request.get(link)).body();
      arrived.push(body.length);
      assert.ok(!hasLocation(body) && body.length < original.length, link);
    }
    // The first two pages changed places. The last was rotated, which makes it a new file.
    assert.deepEqual(arrived.slice(0, 4), [sizes[1], sizes[0], sizes[2], sizes[3]]);
    // The page that was rotated lies on its side; the others stand.
    const shapes = await student.evaluate((urls) => Promise.all(urls.map(async (url) => {
      const image = await createImageBitmap(await (await fetch(url)).blob());
      return image.height > image.width;
    })), links);
    assert.deepEqual(shapes, [true, true, true, true, false]);
  });

  await step('another student cannot open the pages, and neither can a visitor', async () => {
    const refused = async (request) => {
      const response = await request.get(fileUrl);
      assert.notEqual(response.headers()['content-type'], 'image/jpeg');
    };
    await refused(other.request);
    const visitor = await browser.newContext();
    await refused(visitor.request);
    await visitor.close();
  });

  await step('12-13 teacher sees one piece of work everywhere and opens the workspace', async () => {
    await handIn(other, id, 'x = 4');
    await teacher.goto(`${base}/local/netib/assignments.php`);
    assert.match(await row(teacher, title).innerText(), /2 of \d+ submitted[\s\S]*2 to grade/);
    await row(teacher, title).getByRole('link', { name: /Start grading/ }).click();
    await teacher.locator('#nb-grading').waitFor();
    assert.match(await teacher.locator('#nb-position').innerText(), /2 to grade/);
    assert.match(await teacher.locator('#nb-scope').innerText(), /Section 9A/);
  });

  const current = () => teacher.locator('.nb-assess h2').first().innerText();
  await step('14 teacher looks at all five pages', async () => {
    if (!/Hanna/.test(await current())) await teacher.click('#nb-next');
    await teacher.getByRole('heading', { name: 'Hanna Tesfaye' }).waitFor();
    await teacher.waitForFunction(() => /1 \/ 5/.test(document.getElementById('nb-pagecount').textContent));
    for (let i = 0; i < 4; i++) await teacher.click('[data-tool=down]');
    await teacher.waitForFunction(() => /5 \/ 5/.test(document.getElementById('nb-pagecount').textContent));
    await teacher.waitForFunction(() => {
      const pages = [...document.querySelectorAll('#nb-stage img')];
      return pages.length === 5 && pages.every((one) => one.naturalWidth > 500);
    });
    await shot(teacher, 'workspace');
  });

  await step('15-16 teacher grades and moves to the next student', async () => {
    await teacher.fill('#nb-gradefield', '7,5');
    await teacher.fill('#nb-comment', 'Clear working, Hanna.');
    await teacher.click('button[value=next]');
    await teacher.waitForFunction(() => !document.querySelector('.nb-assess h2')?.textContent.includes('Hanna'));
    assert.match(await current(), /Bereket/);
    assert.equal(await teacher.inputValue('#nb-gradefield'), '');
    assert.match(await teacher.locator('#nb-position').innerText(), /1 to grade/);
  });

  const maximum = async () => (await teacher.locator('.nb-gradeline span').innerText()).replace(/\D/g, '');
  const points = await maximum();
  await step('17-18 student reads the grade and the feedback', async () => {
    await student.goto(`${base}/local/netib/index.php`);
    assert.match(await row(student, title).innerText(), new RegExp(`7\\.5 / ${points}`));
    await work();
    await student.locator('#nb-feedback').getByText('Clear working, Hanna.').waitFor();
    await shot(student, 'feedback');
  });

  const maths = await findCourse(admin, 'Grade 9 Mathematics');
  const officialTotal = async () => (await student.locator('.nb-figures dd').first().innerText()).trim();
  await step('19 the performance page agrees with Moodle\'s own report', async () => {
    await student.goto(`${base}/local/netib/grades.php?id=${maths}`);
    assert.match(await row(student, title).innerText(), new RegExp(`7\\.5 / ${points}[\\s\\S]*Clear working`));
    const total = (await officialTotal()).split(' / ')[0];
    await noSidewaysScroll(student);
    const report = await (await student.request.get(`${base}/grade/report/user/index.php?id=${maths}`)).text();
    assert.ok(report.includes(Number(total).toFixed(2)), `${total} is not in Moodle's report`);
    assert.ok(!(await (await other.request.get(`${base}/local/netib/grades.php?id=${maths}`)).text()).includes('Clear working'));
  });

  await step('the what-if calculator guesses without changing the official grade', async () => {
    const official = await officialTotal();
    await student.getByRole('link', { name: 'What-if calculator' }).click();
    await row(student, title).locator('input').fill(points);
    await student.getByRole('button', { name: 'Calculate' }).click();
    const guess = await student.locator('.nb-estimate dd').innerText();
    assert.ok(parseFloat(guess) > parseFloat(official), `${guess} against ${official}`);
    await student.goto(`${base}/local/netib/grades.php?id=${maths}`);
    assert.equal(await officialTotal(), official);
  });

  const openHanna = async (show) => {
    await teacher.goto(`${base}/local/netib/grading.php?id=${id}&show=${show}&q=Hanna`);
    await row(teacher, 'Hanna Tesfaye').getByRole('link').first().click();
    await teacher.locator('#nb-grading').waitFor();
  };
  await step('20 teacher returns the work for another attempt', async () => {
    await openHanna('graded');
    await teacher.check('[name=addattempt]');
    await teacher.fill('#nb-comment', 'Please redo question 2.');
    // The page loads again once the server has returned the work.
    await Promise.all([teacher.waitForEvent('framenavigated'), teacher.click('button[value=save]')]);
    await student.goto(`${base}/local/netib/assignments.php?show=returned`);
    assert.match(await row(student, title).innerText(), /Returned for revision/);
    await work();
    await student.locator('#nb-returned').getByText('Please redo question 2.').waitFor();
    await shot(student, 'returned');
  });

  await step('21 student hands in again and the first attempt stays readable', async () => {
    await handIn(student, id, 'Question 2 again: y = 5');
    await student.getByText('Earlier attempts').click();
    await student.locator('.nb-more').getByText('Please redo question 2.').waitFor();
    assert.equal(await student.locator('.nb-more .nb-pages a').count(), 5);
  });

  await step('22 teacher grades the second attempt with the first one at hand', async () => {
    await openHanna('tograde');
    assert.equal(await teacher.inputValue('#nb-gradefield'), '', 'the old grade is not offered as the new one');
    assert.equal(await teacher.locator('.nb-assess .nb-tabs a').count(), 2);
    await teacher.fill('#nb-gradefield', points);
    await teacher.fill('#nb-comment', 'Now correct.');
    await teacher.click('button[value=save]');
    await teacher.waitForFunction(() => /Saved/.test(document.getElementById('nb-gradestate').textContent));
  });

  await step('23 dashboard, assignments, performance page and gradebook show the same grade', async () => {
    const grade = `${points} / ${points}`;
    for (const address of ['index.php', 'assignments.php?show=graded', `grades.php?id=${maths}`]) {
      await student.goto(`${base}/local/netib/${address}`);
      assert.ok((await row(student, title).innerText()).includes(grade), address);
    }
    await admin.goto(`${base}/grade/export/txt/index.php?id=${maths}`);
    const [download] = await Promise.all([admin.waitForEvent('download'), admin.click('#id_submitbutton')]);
    const lines = fs.readFileSync(await download.path(), 'utf8').split('\n')
      .map((line) => (line.match(/("([^"]|"")*"|[^,\t]*)(?=[,\t]|$)[,\t]?/g) || []).map((cell) => cell.replace(/[,\t]$/, '')));
    const column = lines[0].findIndex((cell) => cell.includes(title));
    assert.ok(column > 0, 'the homework has a column');
    const hanna = lines.find((line) => line.join().includes('student001'));
    assert.equal(Number(hanna[column].replace(/"/g, '')), Number(points));
    assert.ok(lines.length >= 101, 'every student has a row');
  });

  step.summary();
});
