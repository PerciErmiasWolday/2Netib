// Moodle publishes its course cache before the transaction that adds an activity is complete. Meanwhile other people's pages can
// find an activity that is not in the database yet. This holds that moment open and looks at the pages of the course.
// 2Netib's pages must work throughout. Moodle's own are listed for information: they are the upstream defect.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { spawn } = require('node:child_process');
const { base, login, steps, main } = require('./lib');

const step = steps();

main(async (browser) => {
  const [student, teacher] = await Promise.all([login(browser, 'student001'), login(browser, 'teacher01')]);
  await teacher.goto(`${base}/local/netib/assignments.php?q=Linear+equations`);
  const assignment = new URL(await teacher.getByRole('link', { name: 'Linear equations' }).first().getAttribute('href')).searchParams.get('id');
  const pages = (course) => [
    ['2Netib', 'student dashboard', student, '/local/netib/index.php'],
    ['2Netib', 'student assignments', student, '/local/netib/assignments.php'],
    ['2Netib', 'student grades', student, '/local/netib/grades.php'],
    ['2Netib', 'student grades of the course', student, `/local/netib/grades.php?id=${course}`],
    ['2Netib', 'student hand-in page', student, `/local/netib/work.php?id=${assignment}`],
    ['2Netib', 'who submitted', teacher, `/local/netib/grading.php?id=${assignment}`],
    ['2Netib', 'grading workspace', teacher, `/local/netib/grade.php?id=${assignment}`],
    ['2Netib', 'new homework form', teacher, `/local/netib/homework.php?course=${course}`],
    ['2Netib', 'teacher dashboard', teacher, '/local/netib/index.php'],
    ['2Netib', 'teacher assignments', teacher, '/local/netib/assignments.php'],
    ...['course', 'lessons', 'announcements', 'quizzes', 'resources', 'discussions', 'people', 'contact'].map((name) =>
      ['2Netib', `student ${name}`, student, `/local/netib/${name}.php?id=${course}`]),
    ...['course', 'lessons', 'content', 'progress', 'announce', 'contact'].map((name) =>
      ['2Netib', `teacher ${name}`, teacher, `/local/netib/${name}.php?id=${course}`]),
    ['2Netib', 'list of courses', student, '/local/netib/courses.php'],
    ['Moodle', 'course page', student, `/course/view.php?id=${course}&classic=1`],
    ['Moodle', 'student grade report', student, `/grade/report/user/index.php?id=${course}`],
    ['Moodle', 'student grades overview', student, '/grade/report/overview/index.php'],
    ['Moodle', 'gradebook', teacher, `/grade/report/grader/index.php?id=${course}`],
  ];
  const look = async (course) => {
    // A few at a time: the activity is held back for some seconds only.
    const list = pages(course);
    const results = [];
    const next = async () => {
      while (results.length < list.length) {
        const index = results.push(null) - 1;
        const [owner, name, page, url] = list[index];
        const response = await page.request.get(base + url);
        const html = await response.text();
        results[index] = [owner, name, response.status() === 200 && !/data-rel="fatalerror"|find data record in database/.test(html)];
      }
    };
    await Promise.all([next(), next(), next(), next()]);
    return results;
  };
  let during;
  const after = await new Promise((resolve, reject) => {
    const php = spawn('docker', ['compose', '-f', path.join(__dirname, '..', 'compose.yml'), 'exec', '-T', '-e', 'NETIB_SITE=check', '-u', 'www-data', 'web', 'php']);
    let output = '';
    let job;
    php.stderr.on('data', (text) => process.stderr.write(text));
    php.stdout.on('data', (text) => {
      output += text;
      const course = output.match(/HELD (\d+)/)?.[1];
      if (course && !job) {
        job = look(course).then((results) => {
          // Too slow a computer would look after the moment has passed, and prove nothing.
          assert.ok(!output.includes('COMMITTED'), 'the pages were not opened in time');
          during = results;
        });
        job.catch(reject);
      }
    });
    php.on('close', () => (job ? job.then(() => look(output.match(/HELD (\d+)/)[1])).then(resolve, reject) : reject(new Error(output))));
    php.stdin.end(fs.readFileSync(path.join(__dirname, 'race.php')));
  });
  during.forEach(([owner, name, isfine], index) => console.log(`     ${owner}  ${name.padEnd(32)}`
    + `${(isfine ? 'works' : 'ERROR').padEnd(8)}while an activity is being added, ${after[index][2] ? 'works' : 'ERROR'} afterwards`));
  await step("2Netib's pages work while an activity is being added", async () => {
    assert.deepEqual(during.filter(([owner, , isfine]) => owner === '2Netib' && !isfine), []);
  });
  await step('every page works afterwards', async () => {
    assert.deepEqual(after.filter(([, , isfine]) => !isfine), []);
  });
  step.summary();
});
