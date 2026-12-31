// Running the school and grading are kept apart, and students write to each other only where the institution allows it.
// Requests are written by hand, so no hidden button protects anything. Everything changed here is put back.
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const path = require('node:path');
const { base, login, courseId, steps, main } = require('./lib');

const step = steps();
const php = (code) => execFileSync('docker', ['compose', '-f', path.join(__dirname, '..', 'compose.yml'), 'exec', '-T', '-e', 'NETIB_SITE=check', '-u',
  'www-data', 'web', 'php'], { encoding: 'utf8', input: `<?php
  define('CLI_SCRIPT', true); require('/var/www/html/public/config.php'); require_once($CFG->libdir . '/enrollib.php');
  if (getenv('NETIB_ENV') !== 'development') exit(1);
  \\core\\session\\manager::set_user(get_admin()); ${code}` });
const setMessages = (value) => php(`set_config('studentmessages', ${value}, 'local_netib');`);

main(async (browser) => {
  const names = ['schooladmin', 'appointments', 'teacher01', 'student001', 'student002'];
  const pages = Object.fromEntries(await Promise.all(names.map(async (name) => [name, await login(browser, name)])));
  const known = JSON.parse(php(`echo json_encode(['users' => $DB->get_records_select_menu('user', "username IN ('${names.join("','")}', 'teacher02')",
    null, '', 'username, id'), 'roles' => $DB->get_records_menu('role', null, '', 'shortname, id'),
    'before' => (int) get_config('local_netib', 'studentmessages')]);`));
  const { users, roles } = known;
  const maths = await courseId(pages.schooladmin, 'Grade 9 Mathematics');
  const enrolid = php(`echo $DB->get_field('enrol', 'id', ['courseid' => ${maths}, 'enrol' => 'manual']);`);
  const keys = {};
  for (const name of names) {
    await pages[name].goto(`${base}/local/netib/index.php`);
    keys[name] = new URL(await pages[name].locator('a[href*="logout.php?sesskey="]').first().getAttribute('href'), base)
      .searchParams.get('sesskey');
  }
  const post = async (name, url, form) => {
    const response = await pages[name].request.post(base + url, { form: { sesskey: keys[name], ...form } });
    return { url: response.url(), text: await response.text() };
  };
  const call = async (name, methodname, args) => (await (await pages[name].request.post(
    `${base}/lib/ajax/service.php?sesskey=${keys[name]}`, { data: [{ index: 0, methodname, args }] })).json())[0];
  const enrol = (by, user, role) => post(by, '/enrol/manual/ajax.php', { action: 'enrol', id: maths, enrolid,
    'userlist[]': users[user], roletoassign: roles[role], startdate: 4, duration: 0 });
  const rolesOf = (user) => php(`echo implode(',', $DB->get_fieldset_sql('SELECT r.shortname FROM {role_assignments} ra JOIN {role} r
    ON r.id = ra.roleid WHERE ra.userid = ${users[user]} AND ra.contextid = ' . \\core\\context\\course::instance(${maths})->id));`);
  const leave = (user) => php(`enrol_get_plugin('manual')->unenrol_user($DB->get_record('enrol', ['id' => ${enrolid}]), ${users[user]});`);
  const grading = async (name) => (await (await pages[name].request.get(`${base}/grade/edit/tree/index.php?id=${maths}`)).text())
    .includes('gradetreeform');

  try {
    for (const role of ['editingteacher', 'teacher']) {
      await step(`a school administrator cannot make themselves ${role} on the enrolment page`, async () => {
        assert.match((await enrol('schooladmin', 'schooladmin', role)).text, /error/i);
        assert.equal(rolesOf('schooladmin'), '');
      });
    }
    await step('nor by changing a role in the list of participants', async () => {
      await enrol('schooladmin', 'schooladmin', 'student');
      const answer = await call('schooladmin', 'core_update_inplace_editable', { component: 'core_user', itemtype: 'user_roles',
        itemid: `${maths}:${users.schooladmin}`, value: JSON.stringify([roles.editingteacher]) });
      assert.ok(!rolesOf('schooladmin').includes('teacher'), JSON.stringify(answer));
      leave('schooladmin');
    });
    await step('nor with the help of a teacher', async () => {
      const { text } = await enrol('teacher01', 'schooladmin', 'teacher');
      assert.match(text, /success/);
      assert.equal(rolesOf('schooladmin'), '');
      leave('schooladmin');
    });
    await step('nor by creating a course', async () => {
      const admin = pages.schooladmin;
      await admin.goto(`${base}/course/edit.php?category=${php(`echo $DB->get_field('course', 'category', ['id' => ${maths}]);`)}`);
      await admin.fill('#id_fullname', 'Homework check course');
      await admin.fill('#id_shortname', 'HWCHECK');
      await admin.click('#id_saveanddisplay');
      await admin.waitForURL('**/course.php?id=*');
      const id = new URL(admin.url()).searchParams.get('id');
      try {
        assert.equal(php(`echo $DB->count_records('role_assignments', ['contextid' => \\core\\context\\course::instance(${id})->id]);`), '0');
        assert.ok(!(await (await admin.request.get(`${base}/grade/edit/tree/index.php?id=${id}`)).text()).includes('gradetreeform'));
      } finally {
        php(`$c = $DB->get_record('course', ['id' => ${id}, 'shortname' => 'HWCHECK']); if ($c) delete_course($c, false);`);
      }
    });
    await step('a school administrator cannot set the password of a teacher', async () => {
      await pages.schooladmin.goto(`${base}/user/editadvanced.php?id=${users.teacher02}`);
      assert.equal(new URL(pages.schooladmin.url()).pathname, '/user/edit.php');
      await pages.schooladmin.getByText('This person grades.').waitFor();
      const { url } = await post('schooladmin', `/user/editadvanced.php?id=${users.teacher02}`, { id: users.teacher02, newpassword: 'Taken-2026!',
        _qf__user_editadvanced_form: 1, username: 'teacher02' });
      assert.equal(new URL(url).pathname, '/user/edit.php');
      await (await login(browser, 'teacher02')).context().close();
    });
    await step('nor redirect the e-mail of a teacher to themselves', async () => {
      const email = () => php(`echo $DB->get_field('user', 'email', ['id' => ${users.teacher02}]);`);
      const before = email();
      const admin = pages.schooladmin;
      await admin.goto(`${base}/user/edit.php?id=${users.teacher02}`);
      await admin.fill('#id_email', 'homework.check@selamschool.example');
      await admin.click('#id_submitbutton');
      await admin.waitForLoadState();
      assert.equal(email(), before);
    });
    await step('the person responsible for appointments finds the courses, and no grades', async () => {
      const page = pages.appointments;
      await page.goto(`${base}/local/netib/index.php`);
      assert.equal(await page.getByRole('link', { name: 'Gradebook' }).count(), 0);
      await page.getByRole('link', { name: /^Teachers and assistants\s*: Grade 9 Mathematics/ }).click();
      await page.getByRole('button', { name: 'Enrol users' }).first().waitFor();
      for (const url of [`/grade/report/grader/index.php?id=${maths}`, `/grade/export/ods/index.php?id=${maths}`]) {
        assert.match(await (await page.request.get(base + url)).text(), /data-rel="fatalerror"|errorbox/);
      }
    });
    await step('with that approval a school administrator teaches this course, and stops when it is withdrawn', async () => {
      assert.equal(await grading('schooladmin'), false);
      assert.match((await enrol('appointments', 'schooladmin', 'editingteacher')).text, /success/);
      assert.equal(rolesOf('schooladmin'), 'editingteacher');
      assert.equal(await grading('schooladmin'), true);
      leave('schooladmin');
      assert.equal(await grading('schooladmin'), false);
    });

    setMessages(0);
    const write = (from, to) => call(from, 'core_message_send_instant_messages', { messages: [{ touserid: Number(users[to]), text: 'Homework check' }] });
    await step('students cannot write to each other in a school, and the message window says so', async () => {
      assert.equal((await write('student001', 'student002')).exception?.errorcode, 'studentmessagesoff');
      const info = await call('student001', 'core_message_get_member_info', { referenceuserid: Number(users.student001),
        userids: [Number(users.student002)], includecontactrequests: false, includeprivacyinfo: true });
      assert.equal(info.data[0]?.canmessage, false, JSON.stringify(info));
      const page = pages.student001;
      await page.goto(`${base}/message/index.php?id=${users.student002}`);
      await page.getByText('You do not have permission to send messages in this conversation').first().waitFor();
    });
    await step('a student and a teacher can', async () => {
      assert.equal((await write('student001', 'teacher01')).error, false);
      assert.equal((await write('teacher01', 'student001')).error, false);
    });
    await step('students can where the institution allows it', async () => {
      setMessages(1);
      assert.equal((await write('student001', 'student002')).error, false);
    });
  } finally {
    setMessages(known.before);
    leave('schooladmin');
    php(`$ids = $DB->get_fieldset_select('messages', 'id', "fullmessage = 'Homework check'");
      foreach ($ids as $id) { $DB->delete_records('message_user_actions', ['messageid' => $id]); $DB->delete_records('messages', ['id' => $id]); }`);
  }
  step.summary();
});
