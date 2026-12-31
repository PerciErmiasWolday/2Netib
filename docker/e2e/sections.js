// A teaching assistant belongs to section 9A. This asks for the work of a student in 9B in every way that Moodle and 2Netib
// offer, with requests written by hand. The teacher of both sections asks the same, which shows that each request would work.
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const { base, login, steps, main } = require('./lib');

const step = steps();
const compose = path.join(__dirname, '..', 'compose.yml');
const prepare = () => JSON.parse(execFileSync('docker', ['compose', '-f', compose, 'exec', '-T', '-e', 'NETIB_SITE=check', '-u', 'www-data', 'web',
  'php', '--', String(Date.now()).slice(-6)], { encoding: 'utf8', input: fs.readFileSync(path.join(__dirname, 'sections.php')) }));

main(async (browser) => {
  const { students, filekeys, ...work } = prepare();
  const pages = { teacher01: await login(browser, 'teacher01'), assistant: await login(browser, 'assistant') };
  const keys = {};
  for (const role of Object.keys(pages)) {
    keys[role] = new URL(await pages[role].locator('a[href*="logout.php?sesskey="]').first().getAttribute('href'), base)
      .searchParams.get('sesskey');
  }
  const get = (url) => async (role) => (await pages[role].request.get(base + url)).text();
  const post = (url, form) => async (role) => (await pages[role].request.post(base + url, { form: { sesskey: keys[role], ...form } })).text();
  const call = (methodname, args) => async (role) => (await pages[role].request.post(
    `${base}/lib/ajax/service.php?sesskey=${keys[role]}`, { data: [{ index: 0, methodname, args }] })).text();
  const file = (component, area, item, name) => get(`/pluginfile.php/${work.contextid}/${component}/${area}/${item}/${name}`);

  const reads = (s) => ({
    'photo of the work': file('assignsubmission_file', 'submission_files', s.submission, s.photo),
    'photo, old address form': get(`/pluginfile.php?file=/${work.contextid}/assignsubmission_file/submission_files/${s.submission}/${s.photo}`),
    'photo, doubled slash': get(`/pluginfile.php//${work.contextid}//assignsubmission_file/submission_files/${s.submission}/${s.photo}`),
    'photo, by a key from an e-mail': (role) => get(`/tokenpluginfile.php/${filekeys[role]}/${work.contextid}/assignsubmission_file/submission_files/${s.submission}/${s.photo}`)(role),
    'corrected file': file('assignfeedback_file', 'feedback_files', s.grade, 'corrected.txt'),
    'annotated page': file('assignfeedback_editpdf', 'pages', s.grade, 'corrected.txt'),
    '2Netib grading page': get(`/local/netib/grading.php?id=${work.cmid}&userid=${s.id}`),
    'Moodle: one submission': get(`/mod/assign/view.php?id=${work.cmid}&action=viewpluginassignsubmission&sid=${s.submission}&plugin=onlinetext&classic=1`),
    'Moodle: one comment': get(`/mod/assign/view.php?id=${work.cmid}&action=viewpluginassignfeedback&gid=${s.grade}&plugin=comments&classic=1`),
    'Moodle: grading page': get(`/mod/assign/view.php?id=${work.cmid}&action=grade&userid=${s.id}&classic=1`),
    'Moodle: grading panel': call('core_get_fragment', { component: 'mod_assign', callback: 'gradingpanel', contextid: work.contextid,
      args: [{ name: 'userid', value: String(s.id) }, { name: 'attemptnumber', value: '-1' }, { name: 'jsonformdata', value: '""' }, { name: 'marker', value: '' }] }),
    'Moodle: list of submissions': get(`/mod/assign/view.php?id=${work.cmid}&action=grading&classic=1&group=${s.group}`),
    'Moodle: gradebook feedback': call('core_grades_get_feedback', { courseid: work.course, userid: s.id, itemid: work.item }),
    'Moodle: user report': get(`/grade/report/user/index.php?id=${work.course}&userid=${s.id}`),
    'Moodle: user report, by group': get(`/grade/report/user/index.php?id=${work.course}&userid=${s.id}&group=${s.group}`),
    'Moodle: profile grades': get(`/course/user.php?id=${work.course}&user=${s.id}&mode=grade`),
    'Moodle: complete report': get(`/report/outline/user.php?id=${s.id}&course=${work.course}&mode=complete`),
  });
  const table = {};
  for (const [role, letter] of [['teacher01', 'B'], ['assistant', 'A'], ['assistant', 'B']]) {
    const s = students[letter];
    await Promise.all(Object.entries(reads(s)).map(async ([name, run]) => {
      const answer = await run(role);
      (table[name] ??= {})[role + letter] = answer.includes(s.marker);
      if (process.env.SHOW && name.includes(process.env.SHOW)) console.log(role, letter, answer.replace(/<(script|style)[\s\S]*?<\/\1>/g, '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').slice(0, 900));
    }));
  }
  if (process.argv.includes('--list')) console.table(table);
  for (const [name, seen] of Object.entries(table)) {
    await step(`${name}: the teacher of 9B sees it, the assistant of 9A sees only 9A`, async () => {
      assert.deepEqual(seen, { teacher01B: true, assistantA: true, assistantB: false });
    });
  }

  // Changes. After each attempt the work must be as it was.
  const { B: other } = students;
  const view = `/mod/assign/view.php?id=${work.cmid}&classic=1`;
  const state = async () => {
    await pages.teacher01.goto(`${base}/local/netib/grading.php?id=${work.cmid}&userid=${other.id}`);
    const status = await (await pages.teacher01.request.get(`${base}${view}&action=grade&userid=${other.id}`)).text();
    return {
      grade: await pages.teacher01.inputValue('#nb-gradefield'),
      token: await pages.teacher01.locator('input[name=token]').getAttribute('value'),
      locked: /submissionlocked|not accepting|changes are not allowed/i.test(status),
      extension: /extension granted/i.test(status),
    };
  };
  const before = await state();
  const gradingForm = new URLSearchParams({ sesskey: keys.assistant, _qf__mod_assign_grade_form: '1', [`_qf__mod_assign_grade_form_${other.id}`]: '1',
    grade: '1', attemptnumber: '0', userid: String(other.id), id: String(work.cmid), rownum: '0', ajax: '0' }).toString();
  const changes = {
    'grade through the grading panel': call('mod_assign_submit_grading_form', { assignmentid: work.assignid, userid: other.id, jsonformdata: JSON.stringify(gradingForm) }),
    'grade through our page': post(`/local/netib/grading.php?id=${work.cmid}&userid=${other.id}`, { action: 'save', ajax: 1, grade: '1', comment: 'x', token: before.token }),
    'grade through the old form': post(view, { action: 'submitgrade', userid: other.id, rownum: 0, savegrade: 1, grade: 1 }),
    'lock the work': post(view, { action: 'lock', userid: other.id }),
    'send it back to draft': post(view, { action: 'reverttodraft', userid: other.id }),
    'lock several at once': post(view, { action: 'gradingbatchoperation', operation: 'lock', selectedusers: other.id }),
    'give an extension': post(view, { action: 'saveextension', userid: other.id, selectedusers: other.id, _qf__mod_assign_extension_form: 1 }),
    'write on a page': post('/mod/assign/feedback/editpdf/ajax.php', { action: 'loadallpages', assignmentid: work.assignid, userid: other.id, attemptnumber: 0 }),
    'comment on the work': post('/comment/comment_ajax.php', { action: 'add', contextid: work.contextid, component: 'assignsubmission_comments',
      area: 'submission_comments', itemid: other.submission, client_id: 'x', content: 'x' }),
  };
  for (const [name, run] of Object.entries(changes)) {
    await step(`the assistant of 9A cannot, for 9B: ${name}`, async () => {
      const answer = await run('assistant');
      assert.match(answer, /not in a class section that you work with|data-rel="fatalerror"|"ok":false/, answer.replace(/<[^>]+>/g, ' ').slice(0, 300));
      assert.deepEqual(await state(), before);
    });
  }
  await step('an assistant put in both sections works with both', async () => {
    // Checked through the group itself, because the rule must follow a change at once.
    execFileSync('docker', ['compose', '-f', compose, 'exec', '-T', '-e', 'NETIB_SITE=check', '-u', 'www-data', 'web', 'php'], { input: `<?php
      define('CLI_SCRIPT', true); require('/var/www/html/public/config.php'); require_once($CFG->dirroot . '/group/lib.php');
      groups_add_member(${other.group}, core_user::get_user_by_username('assistant')->id);` });
    try {
      assert.ok((await reads(other)['photo of the work']('assistant')).includes(other.marker));
    } finally {
      execFileSync('docker', ['compose', '-f', compose, 'exec', '-T', '-e', 'NETIB_SITE=check', '-u', 'www-data', 'web', 'php'], { input: `<?php
        define('CLI_SCRIPT', true); require('/var/www/html/public/config.php'); require_once($CFG->dirroot . '/group/lib.php');
        groups_remove_member(${other.group}, core_user::get_user_by_username('assistant')->id);` });
    }
    assert.ok(!(await reads(other)['photo of the work']('assistant')).includes(other.marker));
  });
  await step('the student sees the own work and not that of another section', async () => {
    pages.student = await login(browser, students.A.username);
    assert.ok((await reads(students.A)['photo of the work']('student')).includes(students.A.marker));
    assert.ok(!(await reads(other)['photo of the work']('student')).includes(other.marker));
  });
  step.summary();
});
