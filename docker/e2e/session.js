// A teacher grades a class of 50 with two photographed pages each, first in our workspace and then partly in Moodle's own grader.
// Counts what the teacher presses and measures the time spent waiting for pages. Reading the work is not included.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { base, login, steps, main } = require('./lib');

const compose = ['compose', '-f', path.join(__dirname, '..', 'compose.yml'), 'exec', '-T', '-e', 'NETIB_SITE=check', '-u', 'www-data', 'web', 'php'];
const step = steps();
const median = (list) => [...list].sort((a, b) => a - b)[Math.floor(list.length / 2)];
const seconds = (ms) => (ms / 1000).toFixed(2);
const report = (name, waits, presses, students) => console.log(`     ${name}: ${students} students, `
  + `${(presses / students).toFixed(1)} presses each, waiting for the next student ${seconds(median(waits))} s in the middle case, `
  + `${seconds(Math.max(...waits))} s at worst, ${seconds(waits.reduce((a, b) => a + b, 0) / students * 50)} s for 50`);
const MOODLE_SAMPLE = 8;

main(async (browser) => {
  const { cmid, students } = JSON.parse(execFileSync('docker', compose, { input: fs.readFileSync(path.join(__dirname, 'class.php')) }));
  const teacher = await login(browser, 'teacher01');
  const expected = {};

  await step(`teacher grades ${students} students without leaving the keyboard`, async () => {
    assert.ok(students >= 50, `only ${students} students`);
    await teacher.goto(`${base}/local/netib/grading.php?id=${cmid}`);
    await teacher.goto(`${base}/local/netib/grade.php?id=${cmid}`);
    const waits = [];
    let presses = 1;
    for (let i = 0; i < students; i++) {
      const student = new URL(teacher.url()).searchParams.get('userid');
      assert.ok(student && !(student in expected), `student ${student} came twice`);
      expected[student] = String(8 + (i % 13));
      await teacher.focus('#nb-gradefield');
      await teacher.keyboard.press('ControlOrMeta+A');
      await teacher.keyboard.type(expected[student]);
      presses += 1 + expected[student].length;
      if (i % 5 === 0) {
        await teacher.fill('#nb-comment', 'Check question 2 again.');
      }
      const start = Date.now();
      await teacher.keyboard.press('ControlOrMeta+Enter');
      presses += 1;
      await teacher.waitForURL((url) => url.searchParams.get('userid') !== student);
      if (i < students - 1) {
        await teacher.waitForFunction(() => [...document.querySelectorAll('#nb-stage img')].slice(0, 1).every((one) => one.naturalWidth));
      }
      waits.push(Date.now() - start);
    }
    report('2Netib', waits, presses, students);
    assert.match(teacher.url(), /finished=1/);
  });

  await step('every grade is stored for the right student', async () => {
    await teacher.goto(`${base}/local/netib/grading.php?id=${cmid}&show=all`);
    const found = await teacher.locator('li.nb-row').evaluateAll((all) => all.map((one) => [
      new URL(one.querySelector('a.nb-row-title').href).searchParams.get('userid'), one.querySelector('.nb-score')?.textContent]));
    const stored = Object.fromEntries(found.filter(([, score]) => score).map(([id, score]) => [id, score.match(/^\s*([\d.]+)/)[1]]));
    assert.deepEqual(stored, expected);
  });

  await step(`the same in Moodle's own grader, ${MOODLE_SAMPLE} students`, async () => {
    const first = Object.keys(expected)[0];
    await teacher.goto(`${base}/local/netib/grading.php?id=${cmid}&userid=${first}&classic=1`);
    const waits = [];
    let presses = 0;
    let previous = '';
    const marker = () => teacher.locator('input[name^=_qf__mod_assign_grade_form_]').getAttribute('name');
    await teacher.waitForLoadState('networkidle');
    for (let i = 0; i < MOODLE_SAMPLE; i++) {
      previous = await marker();
      await teacher.click('#id_grade', { clickCount: 3 });
      await teacher.keyboard.type('12');
      presses += 4;
      const start = Date.now();
      await teacher.locator('[name=saveandshownext]').click();
      await teacher.waitForFunction((name) => {
        const field = document.querySelector('input[name^=_qf__mod_assign_grade_form_]');
        return field && field.name !== name;
      }, previous);
      waits.push(Date.now() - start);
      await teacher.waitForLoadState('networkidle');
    }
    report('Moodle', waits, presses, MOODLE_SAMPLE);
  });
  step.summary();
});
