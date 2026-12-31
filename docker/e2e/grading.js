// Ways of grading beyond plain points, and what a student can learn about a grade that is still kept back. Works in two
// temporary courses made by grading.php; the expected totals were worked out by hand.
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const { base, login, handIn, nextSecond, row, steps, main } = require('./lib');

const step = steps();
const run = String(Date.now()).slice(-6);
const php = (...args) => execFileSync('docker', ['compose', '-f', path.join(__dirname, '..', 'compose.yml'), 'exec', '-T', '-e', 'NETIB_SITE=check',
  '-u', 'www-data', 'web', 'php', '--', ...args.map(String)],
{ encoding: 'utf8', input: fs.readFileSync(path.join(__dirname, 'grading.php')) });

main(async (browser) => {
  try {
    const made = JSON.parse(php('create', run));
    // Both parts are finished before the courses are removed, also when one of them fails.
    const results = await Promise.allSettled([weights(browser, made), methods(browser, made)]);
    const failed = results.filter((result) => result.status === 'rejected');
    if (failed.length) throw new Error(failed.map((result) => result.reason.stack).join('\n'));
    step.summary();
  } finally {
    php('delete', run);
  }
});

// What both parts do with a teacher's page.
const text = async (page, address) => {
  await page.goto(base + address);
  return page.locator('main').innerText();
};
const grading = (teacher) => ({
  open: async (cmid, user) => {
    await teacher.goto(`${base}/local/netib/grading.php?id=${cmid}&userid=${user}`);
    await teacher.locator('#nb-grading').waitFor();
  },
  save: () => teacher.click('button[value=save]'),
  saved: () => teacher.waitForFunction(() => /Saved/.test(document.getElementById('nb-gradestate').textContent)),
});

async function weights(browser, { weighted, items, student: studentid, cmids }) {
  const [teacher, hanna] = await Promise.all(['teacher01', 'student014'].map((name) => login(browser, name)));
  const { open, save, saved } = grading(teacher);
  const total = async (page = hanna) => {
    await page.goto(`${base}/local/netib/grades.php?id=${weighted}`);
    return (await page.locator('.nb-figures').innerText()).match(/([\d.]+)%/)?.[1];
  };

  // Rubric.
  await handIn(hanna, cmids.rubric, 'x = 3');
  await step('a rubric with a criterion left open is refused and nothing is saved', async () => {
    await open(cmids.rubric, studentid);
    await teacher.getByLabel(/^Partly right/).check();
    await save();
    await teacher.locator('#nb-gradeerror:not([hidden])').waitFor();
    assert.doesNotMatch(await text(hanna, `/local/netib/work.php?id=${cmids.rubric}`), /Partly right.*7|15 \/ 20/);
  });
  await step('a complete rubric gives 7 + 8 = 15 of 20 points', async () => {
    await open(cmids.rubric, studentid);
    await teacher.getByLabel(/^Partly right/).check();
    await teacher.getByLabel(/^Neat/).check();
    await teacher.locator('.nb-remark').first().fill('Check the last step');
    await save();
    await saved();
    await open(cmids.rubric, studentid);
    assert.ok(await teacher.getByLabel(/^Neat/).isChecked());
  });
  await step('the student sees the grade, the levels and the remark', async () => {
    const seen = await text(hanna, `/local/netib/work.php?id=${cmids.rubric}`);
    for (const part of ['15 / 20', 'Method', 'Partly right', 'Presentation', 'Neat', 'Check the last step']) assert.ok(seen.includes(part), part);
  });

  // Weights: homework 75 % x 0.4 + oral test 60 % x 0.6.
  await step('homework 75 % at weight 40 and tests 60 % at weight 60 make 66 %', async () => assert.equal(await total(), '66'));
  const guess = async (name, value) => {
    await hanna.goto(`${base}/local/netib/grades.php?id=${weighted}&whatif=1`);
    await row(hanna, name).locator('input').fill(value);
    await hanna.getByRole('button', { name: 'Calculate' }).click();
    return (await hanna.locator('.nb-estimate dd').innerText()).match(/([\d.]+)%/)[1];
  };
  await step('what-if: 90 in the final test would make 0.4 x 75 + 0.6 x (60 + 90) / 2 = 75 %, and nothing is changed', async () => {
    assert.equal(await guess('Final test', '90'), '75');
    assert.equal(await total(), '66');
  });

  // What a student can find out about a grade that is kept back.
  await handIn(hanna, cmids.held, 'y = 4');
  const pages = {
    dashboard: '/local/netib/index.php',
    assignments: '/local/netib/assignments.php?show=all',
    'graded assignments': '/local/netib/assignments.php?show=graded',
    'work page': `/local/netib/work.php?id=${cmids.held}`,
    performance: '/local/netib/grades.php',
    'performance in the course': `/local/netib/grades.php?id=${weighted}`,
    calculator: `/local/netib/grades.php?id=${weighted}&whatif=1`,
    'calculator with a guess': `/local/netib/grades.php?id=${weighted}&whatif=1&guess[${items['Final test']}]=90`,
    'calculator asked about the hidden test': `/local/netib/grades.php?id=${weighted}&whatif=1&guess[${items['Secret test']}]=90`,
    'Moodle: user report': `/grade/report/user/index.php?id=${weighted}`,
    'Moodle: overview report': '/grade/report/overview/index.php',
    'Moodle: grades in the profile': `/course/user.php?id=${weighted}&user=${studentid}&mode=grade`,
    'Moodle: activity report': `/report/outline/user.php?id=${studentid}&course=${weighted}&mode=complete`,
    'Moodle: course page': `/course/view.php?id=${weighted}`,
    'Moodle: assignment page': `/mod/assign/view.php?id=${cmids.held}&classic=1`,
    'Moodle: notifications': '/message/output/popup/notifications.php',
  };
  // The whole answer counts, scripts and hidden fields included. Only what differs on every visit is taken out.
  const everything = async () => {
    const seen = {};
    const services = Object.entries(JSON.parse(php('services', weighted, cmids.held, studentid).trim().split('\n').pop()));
    for (const [name, address] of Object.entries(pages)) {
      const html = await (await hanna.request.get(base + address)).text();
      seen[name] = html.replace(/"sesskey":"\w+"|sesskey=\w+|name="sesskey" value="\w+"/g, '').replace(/[a-z_-]*[0-9a-f]{13}[\w-]*/g, 'ID')
        .replace(/(yui_|single_button|action-menu-|random)\w+/g, 'ID').replace(/\d+ (secs?|mins?|seconds?|minutes?)( \d+ (secs?|seconds?))?/g, 'TIME')
        .replace(/"(svrtime|servertime|time|timenow)":\d+/g, '');
    }
    for (const [name, answer] of services) seen[name] = JSON.stringify(answer);
    return seen;
  };
  const same = (before, after, what) => {
    const different = Object.keys(before).filter((name) => before[name] !== after[name]).map((name) => {
      const at = [...before[name]].findIndex((letter, i) => letter !== after[name][i]);
      return `${name}: …${before[name].slice(Math.max(0, at - 120), at + 100)}… became …${after[name].slice(Math.max(0, at - 120), at + 100)}…`;
    });
    assert.equal(different.length, 0, `${what}\n${different.join('\n\n')}`);
  };
  await everything();
  const nothing = await everything();
  if (process.argv.includes('--list')) console.table(Object.entries(nothing).map(([name, answer]) => [name, answer.length, answer.slice(0, 60)]));
  await step('the comparison is steady: two visits without a change are the same', async () => same(nothing, await everything(), 'no change'));
  await step(`a test hidden in the gradebook: no grade, 2 and 98 look the same in all ${Object.keys(nothing).length} places`, async () => {
    for (const grade of [2, 98]) {
      php('secret', items['Secret test'], studentid, grade);
      const seen = await everything();
      same(nothing, seen, `hidden grade ${grade}`);
      assert.ok(!Object.values(seen).some((answer) => answer.includes('SECRETFEEDBACK')));
    }
    assert.equal(await total(), '66');
    assert.equal(await guess('Final test', '90'), '75');
  });
  await step('the same in a course whose totals count work without a grade as zero', async () => {
    php('count', weighted, 0);
    php('secret', items['Secret test'], studentid, 'none');
    const none = await everything();
    for (const grade of [2, 98]) {
      php('secret', items['Secret test'], studentid, grade);
      same(none, await everything(), `hidden grade ${grade}`);
    }
    php('count', weighted, 1);
    assert.equal(await total(), '66');
  });
  const holding = async (grade, state) => {
    await open(cmids.held, studentid);
    await teacher.fill('#nb-gradefield', grade);
    await teacher.fill('#nb-comment', `HELDFEEDBACK${grade}`);
    if (state) await teacher.selectOption('#nb-state', state);
    await save();
    await saved();
  };
  await step('a grade not released yet: 3 and 97 look the same in every place, and neither the grade nor the comment is shown', async () => {
    await holding('3', 'inmarking');
    const low = await everything();
    await nextSecond();
    await holding('97');
    const high = await everything();
    same(low, high, 'held grade');
    assert.ok(!Object.values(high).some((answer) => answer.includes('HELDFEEDBACK')));
    const changed = Object.keys(nothing).filter((name) => nothing[name] !== low[name]);
    console.log(`     places that show that grading has begun: ${changed.join(', ') || 'none'}`);
    assert.equal(await total(), '66');
  });
  await step('once released: grade, comment and 0.4 x 75 + 0.6 x (60 + 100) / 2 = 78 %', async () => {
    await holding('100', 'released');
    const seen = await text(hanna, `/local/netib/work.php?id=${cmids.held}`);
    assert.ok(seen.includes('100 / 100') && seen.includes('HELDFEEDBACK100'), seen);
    assert.equal(await total(), '78');
    assert.equal(await guess('Final test', '90'), '80');
  });
  await step('the teacher\'s gradebook counts the hidden test: 0.4 x 75 + 0.6 x 86 = 81.6 %', async () => {
    await teacher.goto(`${base}/grade/report/grader/index.php?id=${weighted}`);
    assert.match(await teacher.locator(`tr[data-uid="${studentid}"]`).innerText(), /81\.60/);
  });
}

async function methods(browser, { other, second: studentid, cmids, due }) {
  const [teacher, hanna, abdi] = await Promise.all(['teacher01', 'student015', 'student030'].map((name) => login(browser, name)));
  const { open, save, saved } = grading(teacher);

  // Scale.
  await handIn(hanna, cmids.scale, 'My plan');
  await step('a scale made by the teacher: chosen by name, shown by name', async () => {
    await open(cmids.scale, studentid);
    assert.deepEqual((await teacher.locator('#nb-gradefield option').allInnerTexts()).slice(1), ['Excellent', 'Good', 'Needs work']);
    await teacher.selectOption('#nb-gradefield', { label: 'Good' });
    await save();
    await saved();
    assert.match(await text(hanna, `/local/netib/work.php?id=${cmids.scale}`), /\bGood\b/);
    const list = await text(hanna, `/local/netib/grades.php?id=${other}`);
    assert.match(list, /\bGood\b/);
    assert.equal(await hanna.getByRole('link', { name: 'What-if calculator' }).count(), 0, 'not offered where a scale counts');
  });

  // Extension.
  await step('closed homework takes nothing from either student', async () => {
    for (const page of [hanna, abdi]) {
      await page.goto(`${base}/local/netib/work.php?id=${cmids.late}`);
      assert.equal(await page.locator('#nb-handin').count(), 0);
    }
  });
  await step('the teacher gives one student three more days', async () => {
    await teacher.goto(`${base}/local/netib/grading.php?id=${cmids.late}&show=missing`);
    const line = teacher.locator('.nb-row', { has: teacher.locator(`a[href*="userid=${studentid}"]`) }).first();
    await line.getByRole('link', { name: /more time/i }).click();
    await teacher.fill('[name=untildate]', new Date(Date.now() + 3 * 86400e3).toISOString().slice(0, 10));
    await teacher.click('button[value=save]');
    await teacher.waitForURL('**/grading.php?id=*');
  });
  await step('that student hands in, the other still cannot', async () => {
    await handIn(hanna, cmids.late, 'Late but allowed');
    await abdi.goto(`${base}/local/netib/work.php?id=${cmids.late}`);
    assert.equal(await abdi.locator('#nb-handin').count(), 0);
  });

  // Three attempts.
  await step('three attempts: each stays readable with its own grade, and the last one counts', async () => {
    for (const [answer, grade] of [['First try', '8'], ['Second try', '11'], ['Third try', '17']]) {
      await handIn(hanna, cmids.attempts, answer);
      await open(cmids.attempts, studentid);
      assert.equal(await teacher.inputValue('#nb-gradefield'), '', 'the old grade is not offered');
      await teacher.fill('#nb-gradefield', grade);
      await teacher.fill('#nb-comment', `About the ${answer}`);
      if (grade === '17') {
        await save();
        await saved();
      } else {
        await teacher.check('[name=addattempt]');
        await Promise.all([teacher.waitForEvent('framenavigated'), save()]);
      }
      await nextSecond();
    }
    assert.equal(await teacher.locator('.nb-assess .nb-tabs a').count(), 3);
    await hanna.goto(`${base}/local/netib/work.php?id=${cmids.attempts}`);
    const seen = await hanna.locator('main').textContent();
    for (const part of ['8 / 20', '11 / 20', '17 / 20', 'First try', 'Second try', 'Third try', 'About the First try', 'About the Second try']) {
      assert.ok(seen.includes(part), part);
    }
    assert.match(await text(hanna, `/local/netib/grades.php?id=${other}`), /17 \/ 20/);
  });

  // Sections.
  await step('homework for section 9A does not exist for a student of 9B', async () => {
    assert.match(await text(hanna, '/local/netib/assignments.php?show=all'), new RegExp(`only 9A ${run}`));
    for (const address of ['index.php', 'assignments.php?show=all', `grades.php?id=${other}`]) {
      await abdi.goto(`${base}/local/netib/${address}`);
      assert.ok(!(await abdi.content()).includes(`only 9A ${run}`), address);
    }
    for (const address of [`/local/netib/work.php?id=${cmids.onlya}`, `/mod/assign/view.php?id=${cmids.onlya}`]) {
      assert.ok(!(await (await abdi.request.get(base + address)).text()).includes('Only for the browser checks'), address);
    }
  });
  await step('each section sees its own due date', async () => {
    for (const [page, date] of [[hanna, due[0]], [abdi, due[1]]]) {
      assert.ok((await text(page, `/local/netib/work.php?id=${cmids.dates}`)).includes(`${date.trim()}, 12:00`), date);
    }
  });
}
