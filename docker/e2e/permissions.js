// Opens the same pages as each role and compares the result with what that role should be able to do.
// Then tries what must be impossible: writing grades, changing the platform administrator, gaining a role by CSV.
const assert = require('node:assert/strict');
const { base, login, courseId, steps, main } = require('./lib');

const roles = ['admin', 'schooladmin', 'departmenthead', 'teacher01', 'assistant', 'student001', 'parent'];
const step = steps();

main(async (browser) => {
  const pages = {};
  for (const role of roles) {
    pages[role] = await login(browser, role);
  }
  const maths = await courseId(pages.schooladmin, 'Grade 9 Mathematics');
  const physics = await courseId(pages.schooladmin, 'Grade 9 Physics');
  const teacher = pages.teacher01;
  await teacher.goto(`${base}/local/netib/lessons.php?id=${maths}`);
  const activity = async (name) => new URL(await teacher.locator('main a.nb-row-title').getByText(name, { exact: true }).first()
    .getAttribute('href')).searchParams.get('id');
  const assignment = await activity('Linear equations');
  const quiz = await activity('Quiz: linear equations');
  const openLesson = await activity('Kinds of numbers');
  const lockedLesson = await activity('Sets and their members');
  const lessonBefore = await activity('Practice: solving equations');
  const hiddenLesson = await activity('Angles in a triangle');
  const userId = async (role) => {
    await pages[role].goto(`${base}/user/profile.php`);
    return pages[role].locator('[data-userid]').first().getAttribute('data-userid');
  };
  const child = await userId('student001');
  // The students a teacher sees in one class section of Mathematics.
  await teacher.goto(`${base}/local/netib/grading.php?id=${assignment}&show=all`);
  const sections = await teacher.locator('#nb-group option').evaluateAll((all) =>
    Object.fromEntries(all.map((option) => [option.textContent.match(/Section (\w+)/)?.[1], option.value])));
  const students = async (section) => {
    await teacher.goto(`${base}/local/netib/grading.php?id=${assignment}&show=all&group=${sections[section]}`);
    const links = await teacher.locator('a.nb-row-title').evaluateAll((all) => all.map((a) => a.href));
    return links.map((url) => new URL(url).searchParams.get('userid'));
  };
  const classmate = (await students('9A')).find((id) => id !== child);
  const otherSection = (await students('9B'))[0];
  const platformAdmin = await userId('admin');

  // One letter per role, in the order above: y = the page opens and shows the text, n = it does not.
  const rules = [
    // Platform settings: the platform administrator only.
    ['Theme settings', '/admin/settings.php?section=themesettingboost', 'ynnnnnn'],
    ['Site security policies', '/admin/settings.php?section=sitepolicies', 'ynnnnnn'],
    ['Role definitions', '/admin/roles/manage.php', 'ynnnnnn'],
    // School administration.
    ['List of all users', '/admin/user.php', 'yynnnnn'],
    ['CSV import', '/local/netib/import.php', 'yynnnnn'],
    ['Class sections', '/cohort/index.php?showall=1', 'yynnnnn'],
    ['Course management', '/course/management.php', 'yynnnnn'],
    ['Edit a student account', `/user/editadvanced.php?id=${child}`, 'yynnnnn'],
    // A course: teacher01, assistant and student001 belong to Mathematics; only student001 also to Physics.
    ['Open Mathematics', `/course/view.php?id=${maths}`, 'yyyyyyn'],
    ['Open Physics', `/course/view.php?id=${physics}`, 'yyynnyn'],
    ['Edit course settings', `/course/edit.php?id=${maths}`, 'yynynnn'],
    ['New homework, Mathematics', `/local/netib/homework.php?course=${maths}`, 'ynnynnn', 'id="nb-name"'],
    ['New homework, Physics', `/local/netib/homework.php?course=${physics}`, 'ynnnnnn', 'id="nb-name"'],
    ['Change homework', `/local/netib/homework.php?edit=${assignment}`, 'ynnynnn', 'id="nb-name"'],
    ['Settings of an activity', `/course/modedit.php?update=${assignment}`, 'ynnynnn'],
    ['Back up the course', `/backup/backup.php?id=${maths}`, 'yynynnn'],
    ['Course log', `/report/log/index.php?id=${maths}`, 'yynyynn'],
    ['Participants', `/user/index.php?id=${maths}`, 'yyyyyyn'],
    // The pages of a course.
    ['Course home', `/local/netib/course.php?id=${maths}`, 'yyyyyyn'],
    ['Course home, Physics', `/local/netib/course.php?id=${physics}`, 'yyynnyn'],
    ['Lessons', `/local/netib/lessons.php?id=${maths}`, 'yyyyyyn'],
    ['Lesson', `/local/netib/lesson.php?id=${openLesson}`, 'yyyyyyn', 'nb-reading'],
    ['Lesson that is locked', `/local/netib/lesson.php?id=${lockedLesson}`, 'yynyy?n', 'nb-reading'], // For a student it depends on what was read; see below.
    ['Lesson that is hidden', `/local/netib/lesson.php?id=${hiddenLesson}`, 'yynyynn', 'nb-reading'],
    ['Announcements', `/local/netib/announcements.php?id=${maths}`, 'yyyyyyn'],
    ['People', `/local/netib/people.php?id=${maths}`, 'yyyyyyn'],
    ['Manage lessons', `/local/netib/content.php?id=${maths}`, 'ynnynnn', 'nb-newunit'],
    ['New text lesson', `/local/netib/material.php?id=${maths}&type=text&unit=1`, 'ynnynnn', 'id="nb-text"'],
    ['New announcement', `/local/netib/announce.php?id=${maths}`, 'yynynnn', 'id="nb-message"'],
    ['Class progress', `/local/netib/progress.php?id=${maths}`, 'yyyyynn', 'nb-table'],
    ['Extension', `/local/netib/extension.php?id=${assignment}&userid=${otherSection}`, 'ynnynnn', 'name="untildate"'],
    // Work and grades.
    ['Who submitted', `/local/netib/grading.php?id=${assignment}`, 'yyyyynn'],
    ['Work of a student in 9A', `/local/netib/grading.php?id=${assignment}&userid=${classmate}`, 'yyyyynn'],
    ['Work of a student in 9B', `/local/netib/grading.php?id=${assignment}&userid=${otherSection}`, 'yyyynnn'],
    ['Grading form', `/local/netib/grading.php?id=${assignment}&userid=${classmate}`, 'ynnyynn', 'id="nb-grading"'],
    ['Start grading', `/local/netib/grade.php?id=${assignment}`, 'ynnyynn'],
    ['Moodle\'s list of submissions', `/mod/assign/view.php?id=${assignment}&action=grading&classic=1`, 'yyyyynn'],
    ['Preview as a student', `/local/netib/work.php?id=${assignment}&preview=1`, 'yyyyynn', 'This is what a student sees'],
    ['Hand-in page', `/local/netib/work.php?id=${assignment}`, 'nnnnnyn', 'id="nb-status"'],
    ['Own grades', `/local/netib/grades.php?id=${maths}`, 'nnnnnyn', 'nb-total'],
    ['Gradebook, Mathematics', `/grade/report/grader/index.php?id=${maths}`, 'yyyyynn'],
    ['Gradebook, Physics', `/grade/report/grader/index.php?id=${physics}`, 'yyynnnn'],
    ['Gradebook setup', `/grade/edit/tree/index.php?id=${maths}`, 'ynnynnn'],
    ['Export grades', `/grade/export/ods/index.php?id=${maths}`, 'yyyyynn'],
    ['Grades of student001', `/course/user.php?id=${maths}&user=${child}&mode=grade`, 'yyyyyyy', 'Linear equations'],
    ['Grades of a classmate', `/course/user.php?id=${maths}&user=${classmate}&mode=grade`, 'yyyyynn', 'Linear equations'],
    ['Quiz questions', `/mod/quiz/edit.php?cmid=${quiz}`, 'ynnynnn'],
    ['Quiz results', `/mod/quiz/report.php?id=${quiz}&mode=overview`, 'yyyyynn'],
    // Profiles.
    ['Profile of student001', `/user/profile.php?id=${child}`, 'yyyyyyy', 'Course details'],
    ['Profile of a classmate', `/user/profile.php?id=${classmate}`, 'yyyyyyn', 'Course details'],
    ['When a classmate last logged in', `/user/profile.php?id=${classmate}`, 'yynnnnn', 'Last access to site'],
  ];
  const wrong = [];
  const seen = await Promise.all(roles.map(async (role) => {
    const letters = [];
    for (const [name, url, expected, text] of rules) {
      const response = await pages[role].request.get(base + url);
      const html = await response.text();
      const arrived = new URL(response.url()).pathname;
      // Core sends people who may not enter a course to its enrolment page, and from course management to the course list.
      const opened = response.status() === 200 && !/errorbox|data-rel="fatalerror"/.test(html)
        && !['/enrol/index.php', '/course/index.php', '/login/index.php'].includes(arrived);
      const letter = opened && (!text || html.includes(text)) ? 'y' : 'n';
      if (letter === 'n' && expected[roles.indexOf(role)] === 'y') {
        const message = html.match(/errormessage">([\s\S]*?)<\/p>/)?.[1] || html.replace(/<(script|style)[\s\S]*?<\/\1>/g, '').replace(/<[^>]+>/g, ' ').slice(0, 500);
        console.log(`${role}, ${name}: status ${response.status()} at ${arrived}: ${message.replace(/\s+/g, ' ')}`);
      }
      letters.push(letter);
    }
    return letters;
  }));
  console.log(`${'Page'.padEnd(34)}${roles.map((role) => role.slice(0, 9).padEnd(10)).join('')}`);
  rules.forEach(([name, , expected], index) => {
    const found = seen.map((letters) => letters[index]);
    console.log(name.padEnd(34) + found.map((letter, r) => (letter === 'y' ? 'yes' : '-')
      .concat([letter, '?'].includes(expected[r]) ? '' : ' WRONG').padEnd(10)).join(''));
    if (found.some((letter, r) => ![letter, '?'].includes(expected[r]))) {
      wrong.push(`${name}: expected ${expected}, found ${found.join('')}`);
    }
  });
  console.log();
  await step(`${rules.length * roles.length} combinations of role and page are as intended`, async () => {
    assert.deepEqual(wrong, []);
  });
  await step('a locked lesson is refused until the lesson before it is read, and opens then', async () => {
    const reader = await login(browser, 'student100');
    const isOpen = async (id) => (await (await reader.request.get(`${base}/local/netib/lesson.php?id=${id}`)).text()).includes('nb-reading');
    assert.equal(await isOpen(lockedLesson), false, 'refused before');
    assert.equal((await reader.goto(`${base}/local/netib/lesson.php?id=${lessonBefore}`)).status(), 200);
    assert.equal(await isOpen(lockedLesson), true, 'open afterwards');
  });

  await step('logged-out visitors reach no page', async () => {
    const context = await browser.newContext();
    for (const [name, url] of rules) {
      const response = await context.request.get(base + url);
      const refused = response.status() === 404 && /data-rel="fatalerror"/.test(await response.text());
      assert.ok(refused || new URL(response.url()).pathname === '/login/index.php', name);
    }
    await context.close();
  });

  // From here on requests are written by hand, so no hidden button protects anything.
  const sesskey = async (role) => {
    await pages[role].goto(`${base}/local/netib/index.php`);
    return new URL(await pages[role].locator('a[href*="logout.php?sesskey="]').first().getAttribute('href'), base).searchParams.get('sesskey');
  };
  const post = async (role, url, form) => {
    const response = await pages[role].request.post(base + url, { form: { sesskey: await sesskey(role), ...form } });
    const text = await response.text();
    return { status: response.status(), text, refused: response.status() !== 200
      || /^\/(enrol|login)\//.test(new URL(response.url()).pathname) || /data-rel="fatalerror"|errorbox|errormessage/.test(text) };
  };
  const workspace = (user) => `/local/netib/grading.php?id=${assignment}&userid=${user}`;
  const gradeOf = async (user) => {
    await teacher.goto(base + workspace(user));
    return [await teacher.inputValue('#nb-gradefield'), await teacher.locator('input[name=token]').getAttribute('value')];
  };

  for (const [user, name, forbidden] of [
    [classmate, '9A', ['student001', 'parent', 'departmenthead', 'schooladmin']],
    [otherSection, '9B', ['assistant', 'schooladmin']],
  ]) {
    const [grade, token] = await gradeOf(user);
    for (const role of forbidden) {
      await step(`${role} cannot write a grade for a student in ${name}`, async () => {
        const result = await post(role, workspace(user), { action: 'save', ajax: 1, grade: '1', comment: 'x', token });
        assert.ok(result.refused || JSON.parse(result.text).ok === false, result.text.slice(0, 300));
        assert.deepEqual(await gradeOf(user), [grade, token]);
      });
    }
  }

  // The complete form of Moodle's own grading page. An incomplete one is refused before permissions are checked.
  // Reached through our link after Moodle remembered a filter that this student does not match.
  await teacher.goto(`${base}/local/netib/grading.php?id=${assignment}&userid=${classmate}&classic=1`);
  const assignId = await teacher.locator('[data-assignmentid]').first().getAttribute('data-assignmentid');
  await teacher.waitForSelector('#id_grade');
  await step("Moodle's grading page opens the student that was asked for", async () => {
    assert.equal(await teacher.locator(`input[name=_qf__mod_assign_grade_form_${classmate}]`).count(), 1);
  });
  await teacher.fill('#id_grade', '1');
  const form = await teacher.locator('#id_grade').evaluate((field) => new URLSearchParams(new FormData(field.form)).toString());
  const callAs = async (role, methodname, args) => {
    const response = await pages[role].request.post(`${base}/lib/ajax/service.php?sesskey=${await sesskey(role)}`, {
      data: [{ index: 0, methodname, args }],
    });
    return [await response.json()].flat()[0];
  };
  for (const role of ['student001', 'parent', 'departmenthead', 'schooladmin']) {
    await step(`${role} cannot write a grade through Moodle's web service`, async () => {
      const own = new URLSearchParams(form);
      own.set('sesskey', await sesskey(role));
      const result = await callAs(role, 'mod_assign_submit_grading_form', {
        assignmentid: Number(assignId), userid: Number(classmate), jsonformdata: JSON.stringify(own.toString()),
      });
      assert.ok(result.error, JSON.stringify(result));
      assert.match(result.exception.errorcode, /nopermission|requireloginerror/, result.exception.message);
    });
  }

  for (const role of ['student001', 'parent', 'departmenthead', 'assistant', 'schooladmin']) {
    await step(`${role} cannot set, copy or hide homework`, async () => {
      const name = `Homework check forbidden ${role}`;
      const created = await post(role, `/local/netib/homework.php?course=${maths}`, { action: 'publish', name, instructions: 'x' });
      assert.ok(created.refused, created.text.slice(0, 300));
      for (const action of ['duplicate', 'hide']) {
        assert.ok((await post(role, `/local/netib/homework.php?edit=${assignment}`, { action })).refused, action);
      }
    });
  }
  await step('nothing of that reached the course', async () => {
    await teacher.goto(`${base}/local/netib/lessons.php?id=${maths}`);
    assert.equal(await teacher.getByText('Homework check forbidden').count(), 0);
    assert.equal(await activity('Linear equations'), assignment);
    await pages.student001.goto(`${base}/local/netib/work.php?id=${assignment}`);
    await pages.student001.locator('#nb-status').waitFor();
  });
  for (const role of ['student001', 'parent', 'departmenthead', 'assistant']) {
    await step(`${role} cannot arrange lessons, add material, announce, or give more time`, async () => {
      const name = `Homework check forbidden ${role}`;
      for (const [url, form] of [
        [`/local/netib/content.php?id=${maths}`, { action: 'hide', cm: openLesson }],
        [`/local/netib/content.php?id=${maths}`, { action: 'addunit', name }],
        [`/local/netib/material.php?id=${maths}&type=text&unit=1`, { action: 'publish', name, text: 'x', unit: 1 }],
        [`/local/netib/material.php?edit=${openLesson}`, { action: 'hide', name, text: 'x', unit: 1 }],
        [`/local/netib/announce.php?id=${maths}`, { subject: name, message: 'x', audience: -1, later: 0 }],
        [`/local/netib/extension.php?id=${assignment}&userid=${otherSection}`, { action: 'save', untildate: '2030-01-01', untiltime: '08:00' }],
      ]) {
        const result = await post(role, url, form);
        assert.ok(result.refused, `${url} ${JSON.stringify(form)}: ${result.text.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').slice(0, 300)}`);
      }
    });
  }
  await step('and nothing of it reached the course', async () => {
    for (const page of ['lessons', 'announcements']) {
      await teacher.goto(`${base}/local/netib/${page}.php?id=${maths}`);
      assert.equal(await teacher.getByText('Homework check forbidden').count(), 0, page);
    }
    assert.equal((await pages.student001.goto(`${base}/local/netib/lesson.php?id=${openLesson}`)).status(), 200);
  });
  await step('a student cannot write to a classmate through the page for messages', async () => {
    const form = { about: 0, chosensent: 1, 'to_ids[]': classmate, subject: 'Homework check', text: 'x' };
    const { text } = await post('student001', `/local/netib/contact.php?id=${maths}`, { action: 'preview', ...form });
    assert.doesNotMatch(text, new RegExp(`name="to_ids\\[\\]" value="${classmate}"`));
    assert.doesNotMatch(text, /value="send"/);
  });
  await step('a request without the session key changes nothing', async () => {
    const [grade, token] = await gradeOf(classmate);
    await teacher.request.post(base + workspace(classmate), { form: { action: 'save', grade: '1', comment: 'x', token } });
    assert.deepEqual(await gradeOf(classmate), [grade, token]);
  });

  const admin = pages.schooladmin;
  await step('school administrator cannot edit the platform administrator', async () => {
    await admin.goto(`${base}/user/editadvanced.php?id=${platformAdmin}`);
    assert.equal(await admin.locator('#id_username').count(), 0);
    await admin.getByText('Only administrators are allowed to modify other administrator accounts').waitFor();
  });
  await step('school administrator cannot assign site-wide roles', async () => {
    await admin.goto(`${base}/admin/roles/assign.php?contextid=1`);
    assert.equal(await admin.locator('a[href*="roleid="]').count(), 0);
  });
  step.summary();
});
