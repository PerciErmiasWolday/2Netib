// Pictures of the five main workflows, on a phone and on a computer, taken while a class goes through them, and of the other
// main pages by role. Writes docker/screenshots, which Git ignores. Removes the homework it sets. For the quiz pictures it takes the quiz first.
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { base, phone, login, launch, setHomework, draftSaved, courseId } = require('./lib');
const { photographs } = require('./pages');

const folder = path.join(__dirname, '..', 'screenshots');
fs.mkdirSync(folder, { recursive: true });
const title = 'Solving linear equations';
const sizes = { computer: { viewport: { width: 1280, height: 850 } }, phone: { ...phone, deviceScaleFactor: 2 } };
const index = {};

const settle = async (page) => {
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(400);
};

// A taller window rather than a stitched picture: bars that stay at the edge of the window then appear where a person sees them.
const picture = async (page, file, fullPage = true) => {
  const { width, height } = page.viewportSize();
  if (fullPage) {
    const full = await page.evaluate(() => document.documentElement.scrollHeight);
    await page.setViewportSize({ width, height: Math.max(height, Math.min(full, 6000)) });
    await page.evaluate(() => window.scrollTo(0, 0));
    await page.waitForTimeout(150);
  }
  await page.screenshot({ path: path.join(folder, file) });
  await page.setViewportSize({ width, height });
};

const save = async (page, role, name, caption, size, { fullPage = false } = { fullPage: true }) => {
  await settle(page);
  const file = `${role}-${name}-${size}.png`;
  await picture(page, file, fullPage);
  (index[role] ??= []).push([file, caption, size]);
};

const removeHomework = () => execFileSync('docker', [
  'compose', '-f', path.join(__dirname, '..', 'compose.yml'), 'exec', '-T', '-e', 'NETIB_SITE=check', '-u', 'www-data', 'web', 'php',
], { input: `<?php
define('CLI_SCRIPT', true);
require('/var/www/html/public/config.php');
if (getenv('NETIB_ENV') !== 'development') { exit(1); }
require_once($CFG->dirroot . '/course/lib.php');
\\core\\session\\manager::set_user(get_admin());
foreach ($DB->get_fieldset_sql("SELECT cm.id FROM {course_modules} cm JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
    JOIN {assign} a ON a.id = cm.instance WHERE a.name = ?", ['${title}']) as $cmid) { course_delete_module($cmid); }` });

// One class, from setting homework to the grade of a second attempt.
const story = async (browser, size, files) => {
  const [teacher, student, ...others] = await Promise.all(['teacher01', 'student001', 'student002', 'student004', 'student005']
    .map((name) => login(browser, name, sizes[size])));
  const shot = (page, name, caption, options) => save(page, page === teacher ? 'teacher' : 'student', name, caption, size, options);
  const handInPhotographs = async (page, id, some) => {
    await page.goto(`${base}/local/netib/work.php?id=${id}`);
    await page.setInputFiles('[data-add=photos]', some);
    await draftSaved(page);
    await page.click('#nb-handin button[value=submit]');
    await page.waitForURL('**done=1');
  };

  await teacher.goto(`${base}/local/netib/homework.php`);
  await shot(teacher, 'homework-new', 'New homework: only the title is required');
  const id = await setHomework(teacher, title, async () => {
    await teacher.fill('#nb-instructions', 'Solve the five equations in your exercise book.\nShow every step, and check each answer.');
    await teacher.getByLabel('Points').fill('20');
    await shot(teacher, 'homework-filled', 'New homework, filled in');
    await teacher.locator('details').evaluateAll((all) => all.forEach((one) => { if (one.closest('form')) one.open = true; }));
    await shot(teacher, 'homework-options', 'New homework with every option open');
  });
  await shot(teacher, 'homework-published', 'Homework published, nobody has submitted yet');
  await teacher.goto(`${base}/local/netib/work.php?id=${id}&preview=1`);
  await shot(teacher, 'homework-preview', 'What students will see');

  const work = `${base}/local/netib/work.php?id=${id}`;
  await student.goto(`${base}/local/netib/index.php`);
  await shot(student, 'dashboard', 'Dashboard');
  await student.goto(`${base}/local/netib/assignments.php`);
  await shot(student, 'assignments', 'Assignments: what is to be done');
  await student.goto(`${base}/local/netib/assignments.php?show=all`);
  await shot(student, 'assignments-all', 'Assignments: everything');
  await student.goto(work);
  await shot(student, 'homework', 'Homework to hand in');

  // The third page takes long enough to be seen on its way.
  let count = 0;
  await student.route('**/local/netib/upload.php*', async (route) => {
    count += 1;
    if (count >= 3) await new Promise((resolve) => setTimeout(resolve, 2500));
    await route.continue().catch(() => {});
  });
  await student.setInputFiles('[data-add=photos]', files);
  await student.waitForTimeout(1800);
  await picture(student, `student-uploading-${size}.png`);
  index.student.push([`student-uploading-${size}.png`, 'Photographed pages on their way', size]);
  await draftSaved(student);
  await student.unroute('**/local/netib/upload.php*');
  await shot(student, 'pages', 'Five photographed pages, ready to hand in');
  await student.locator('.nb-sheet').nth(1).locator('[data-act=view]').click();
  await shot(student, 'page-large', 'One page, large', {});
  await student.locator('[data-viewer=close]').click();
  await student.goto(work);
  await shot(student, 'draft', 'The draft on the next visit');
  await student.click('#nb-handin button[value=submit]');
  await student.waitForURL('**done=1');
  await shot(student, 'confirmation', 'Submitted');

  for (const [i, other] of others.entries()) await handInPhotographs(other, id, files.slice(i, i + 2));
  await teacher.waitForTimeout(1100);
  await teacher.goto(`${base}/local/netib/index.php`);
  await shot(teacher, 'dashboard', 'Dashboard');
  await teacher.goto(`${base}/local/netib/assignments.php?show=all`);
  await shot(teacher, 'assignments', 'All homework with counts');
  await teacher.goto(`${base}/local/netib/grading.php?id=${id}`);
  await shot(teacher, 'submissions', 'Who submitted');
  await teacher.goto(`${base}/local/netib/grading.php?id=${id}&show=all`);
  await shot(teacher, 'submissions-all', 'The whole class');

  const find = async (name) => {
    await teacher.goto(`${base}/local/netib/grading.php?id=${id}`);
    await teacher.locator('a.nb-row-title', { hasText: name }).click();
    await teacher.waitForFunction(() => [...document.querySelectorAll('#nb-stage img')].every((one) => one.naturalWidth));
  };
  await find('Hanna Tesfaye');
  await shot(teacher, 'grading', 'Grading photographed work', { fullPage: size === 'phone' });
  await teacher.fill('#nb-gradefield', '14');
  await teacher.fill('#nb-comment', 'Good method. In question 3 the check is missing. Please do it again and add it.');
  await teacher.locator('input[name=addattempt]').check();
  await shot(teacher, 'grading-feedback', 'Grade and feedback, returned for another attempt', { fullPage: size === 'phone' });
  const { pathname } = new URL(teacher.url());
  const current = teacher.url();
  await teacher.click('button[value=next]');
  await teacher.waitForURL((url) => url.pathname === pathname && url.href !== current);
  await student.goto(work);
  await shot(student, 'returned', 'Returned for revision, with feedback');
  await student.setInputFiles('[data-add=photos]', files.slice(0, 3));
  await draftSaved(student);
  await shot(student, 'second-attempt', 'The second attempt, with the feedback on the first');
  await student.click('#nb-handin button[value=submit]');
  await student.waitForURL('**done=1');
  await student.goto(work);
  await student.locator('details').evaluateAll((all) => all.forEach((one) => { if (one.closest('main')) one.open = true; }));
  await shot(student, 'history', 'Both attempts, everything open');
  await teacher.waitForTimeout(1100);

  await find('Hanna Tesfaye');
  await teacher.fill('#nb-gradefield', '18');
  await teacher.fill('#nb-comment', 'Every answer is checked now. Well done.');
  for (let left = await others.length; left >= 0; left--) {
    const before = teacher.url();
    if (!(await teacher.inputValue('#nb-gradefield'))) await teacher.fill('#nb-gradefield', String(13 + left));
    await teacher.click('button[value=next]');
    await teacher.waitForURL((url) => url.href !== before);
    if (/finished=1/.test(teacher.url())) break;
  }
  await teacher.locator('#nb-finished').waitFor();
  await shot(teacher, 'grading-finished', 'The class is graded');

  await student.goto(work);
  await shot(student, 'feedback', 'Graded homework with the teacher\'s comment');
  await student.goto(`${base}/local/netib/grades.php`);
  await shot(student, 'grades', 'Grades in every course');
  const course = await student.locator('main a[href*="grades.php?id="]').evaluateAll((all) => all.map((one) => one.href));
  const maths = await courseOf(student, course);
  await student.goto(maths);
  await shot(student, 'performance', 'Performance in one course');
  await student.goto(`${maths}&whatif=1`);
  await student.locator('input[name^=guess]').nth(2).fill('19');
  await student.locator('.nb-calcbar button, button[value=whatif], main form button').first().click();
  await shot(student, 'whatif', 'What-if calculator');
  await student.goto(`${base}/course/view.php?id=${new URL(maths).searchParams.get('id')}`);
  await shot(student, 'course', 'Course page with what is to be done');
  await teacher.goto(`${base}/grade/report/grader/index.php?id=${new URL(maths).searchParams.get('id')}`);
  await shot(teacher, 'gradebook', 'Gradebook', {});
  await Promise.all([teacher, student, ...others].map((page) => page.context().close()));
};

const courseOf = async (page, links) => {
  for (const link of links) {
    await page.goto(link);
    if (/Mathematics/.test(await page.locator('.nb-course').innerText())) return link;
  }
  throw new Error('No performance page for Mathematics');
};

(async () => {
  fs.mkdirSync(folder, { recursive: true });
  const browser = await launch();
  const wanted = process.argv.slice(2);
  const clean = () => execFileSync('docker', ['compose', '-f', path.join(__dirname, '..', 'compose.yml'), 'exec', '-T', '-e', 'NETIB_SITE=check', '-u',
    'www-data', 'web', 'php', 'public/local/netib/cli/clean_checks.php']);
  removeHomework();
  clean();
  if (!wanted.length || wanted.includes('workflows')) {
    const files = await photographs(browser);
    for (const size of Object.keys(sizes)) {
      try {
        await story(browser, size, files);
      } finally {
        removeHomework();
        clean();
      }
    }
  }

  // Other pages. Each entry: file name, caption, how to get there, sizes (d = computer, p = phone).
  const shoot = async (role, user, list) => {
    for (const [letter, size] of [['d', 'computer'], ['p', 'phone']]) {
      const some = list.filter(([, , , letters]) => letters.includes(letter));
      if (!some.length) continue;
      const page = user ? await login(browser, user, sizes[size]) : await (await browser.newContext(sizes[size])).newPage();
      for (const [name, caption, go] of some) {
        try {
          await (typeof go === 'string' ? page.goto(base + go) : go(page));
          await settle(page);
          const skip = page.getByRole('button', { name: 'Skip tour' });
          if (await skip.isVisible()) await skip.click();
          // Moodle's fixed side panels are drawn wrongly in stitched pictures, so the window is made taller instead.
          const { width, height } = page.viewportSize();
          const full = await page.evaluate(() => document.documentElement.scrollHeight);
          await page.setViewportSize({ width, height: Math.max(height, Math.min(full, 1400)) });
          await save(page, role, name, caption, size, {});
          await page.setViewportSize({ width, height });
        } catch (error) {
          console.error(`MISSED ${role} ${name} ${size}: ${error.message.split('\n')[0]}`);
          process.exitCode = 1;
        }
      }
      await page.context().close();
    }
  };
  if (!wanted.length || wanted.includes('others')) {
    execFileSync('node', [path.join(__dirname, 'features.js'), 'quiz']);
    const admin = await login(browser, 'schooladmin');
    const maths = await courseId(admin, 'Grade 9 Mathematics');
    await admin.context().close();
    const quiz = async (page) => {
      await page.goto(`${base}/local/netib/quizzes.php?id=${maths}`);
      await page.locator('main a[href*="/mod/quiz/view.php"]').first().click();
      await page.waitForLoadState();
    };
    await Promise.all([
      shoot('visitor', null, [['login', 'Login', '/login/index.php', 'dp']]),
      shoot('student-quiz', 'student100', [
      ['result', 'Quiz page with the finished attempt', quiz, 'dp'],
      ['review', 'Marked quiz, question by question', async (page) => {
        await quiz(page);
        await page.getByRole('link', { name: 'Review' }).first().click();
        await page.waitForLoadState();
      }, 'dp'],
      ['question', 'Answering a question', async (page) => {
        await quiz(page);
        await page.getByRole('button', { name: /Re-attempt quiz|Continue your attempt/ }).click();
        const start = page.getByRole('button', { name: 'Start attempt' });
        await start.or(page.locator('.que')).first().waitFor();
        if (await start.count()) {
          await start.click();
        }
        await page.locator('.que').first().waitFor();
      }, 'pd'],
    ]),
    shoot('school-admin', 'schooladmin', [
      ['dashboard', 'Dashboard', '/local/netib/index.php', 'dp'],
      ['users', 'All accounts', '/admin/user.php', 'dp'],
      ['add-user', 'Add one person', '/user/editadvanced.php?id=-1', 'd'],
      ['csv-import', 'CSV import', '/admin/tool/uploaduser/index.php', 'dp'],
      ['sections', 'Class sections', '/cohort/index.php?showall=1', 'dp'],
      ['courses', 'Course management', '/course/management.php', 'dp'],
      ['new-course', 'Add a course', '/course/edit.php?category=1', 'd'],
      ['export', 'Grade export', `/grade/export/ods/index.php?id=${maths}`, 'd'],
    ]).then(() => shoot('department-head', 'departmenthead', [['dashboard', 'Dashboard', '/local/netib/index.php', 'dp']]))
      .then(() => shoot('parent', 'parent', [
        ['dashboard', 'Dashboard (there is no parent portal yet)', '/local/netib/index.php', 'p'],
      ])),
  ]);
  }
  await browser.close();

  if (!wanted.length) {
    const titles = {
      visitor: 'Login', student: 'Student', 'student-quiz': 'Student: quiz', teacher: 'Teacher', 'school-admin': 'School administrator',
      'department-head': 'Department head', parent: 'Parent',
    };
    const lines = ['# Screenshots', '', 'Taken from the running demonstration school by [screenshots.js](../e2e/screenshots.js).', ''];
    const kept = new Set(['README.md']);
    for (const role of Object.keys(titles)) {
      lines.push(`## ${titles[role]}`, '');
      for (const [file, caption, size] of index[role] || []) {
        kept.add(file);
        lines.push(`**${caption}**, ${size}`, '', `<img src="${file}" width="${size === 'computer' ? 800 : 280}" alt="${caption}">`, '');
      }
    }
    fs.writeFileSync(path.join(folder, 'README.md'), lines.join('\n'));
    // Pictures of pages that no longer exist would mislead.
    if (!process.exitCode) fs.readdirSync(folder).filter((file) => !kept.has(file)).forEach((file) => fs.rmSync(path.join(folder, file)));
  }
  fs.writeFileSync(path.join(require('node:os').tmpdir(), 'netib-screenshots.json'), JSON.stringify(index));
  console.log(`${Object.values(index).flat().length} screenshots in docker/screenshots`);
})().catch((error) => {
  console.error(error);
  process.exit(1);
});
