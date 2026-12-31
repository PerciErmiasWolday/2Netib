// Shared by the browser checks. They drive the Chrome installed on this computer against the running site.
const { chromium } = require('playwright-core');
const fs = require('node:fs');
const path = require('node:path');

const env = path.join(__dirname, '..', '.env');
const setting = (name) => fs.readFileSync(env, 'utf8').match(new RegExp(`^${name}=(.*)$`, 'm'))?.[1];

// The site for the checks, with records of its own (./docker/netib check-init). school.js, which only reads, looks at the other one.
exports.base = process.env.NETIB_BASE || 'http://localhost:8081';
exports.phone = { viewport: { width: 375, height: 760 }, isMobile: true, hasTouch: true };
exports.launch = () => chromium.launch({ channel: 'chrome', headless: true });

// Demonstration accounts share one password. All passwords are local to this computer (docker/.env).
const password = (username) => (username === 'admin' ? setting('NETIB_ADMIN_PASSWORD') : setting('NETIB_DEMO_PASSWORD'));
exports.password = password;

exports.login = async (browser, username, { password: own, ...options } = {}) => {
  const context = await browser.newContext({ viewport: { width: 1280, height: 850 }, ...options });
  const page = await context.newPage();
  page.setDefaultTimeout(20000);
  page.on('pageerror', (error) => { throw error; });
  await page.goto(`${exports.base}/login/index.php`);
  await page.fill('#username', username);
  await page.fill('#password', own || password(username));
  await page.click('#loginbtn');
  await page.waitForURL('**/local/netib/index.php');
  return page;
};

exports.row = (page, text) => page.locator('.nb-row', { hasText: text }).first();

exports.typeInEditor = async (page, id, text) => {
  await page.waitForFunction((name) => window.tinyMCE?.get(name)?.initialized, id);
  await page.evaluate(([name, value]) => {
    const editor = window.tinyMCE.get(name);
    editor.setContent(value);
    editor.save();
    editor.fire('change');
  }, [id, text]);
};

// Sets homework through the short form, as a teacher would, and returns its course module id.
exports.setHomework = async (teacher, name, fill = async () => {}) => {
  await teacher.goto(`${exports.base}/local/netib/index.php`);
  await teacher.locator('a[href*="homework.php"]').first().click();
  await teacher.fill('#nb-name', name);
  await fill(teacher);
  await teacher.click('button[value=publish]');
  await teacher.waitForURL('**/local/netib/grading.php?id=*');
  return new URL(teacher.url()).searchParams.get('id');
};

// Waits until the server has confirmed a draft with everything on the page.
exports.draftSaved = (page) => page.waitForSelector('#nb-handin[data-savestate=savestate_saved]', { timeout: 60000 });

// Moodle takes work that arrived in the same second as its grade for newer work. No teacher is that fast, but the checks are.
exports.nextSecond = () => new Promise((resolve) => setTimeout(resolve, 1100));

// Types an answer and hands it in.
exports.handIn = async (page, id, text) => {
  await page.goto(`${exports.base}/local/netib/work.php?id=${id}`);
  const open = page.locator('[data-act=opentext]');
  if (await open.isVisible()) await open.click();
  await page.fill('#nb-answer', text);
  await page.click('#nb-handin button[value=submit]');
  await page.waitForURL('**done=1');
  await page.locator('#nb-done').waitFor();
  await exports.nextSecond();
};

// Address of a course, by name, from the school administrator's dashboard.
exports.courseId = async (admin, name) => {
  await admin.goto(`${exports.base}/local/netib/index.php`);
  const url = await exports.row(admin, name).getByRole('link', { name, exact: true }).getAttribute('href');
  return new URL(url).searchParams.get('id');
};

exports.steps = () => {
  let passed = 0;
  const step = async (name, run) => {
    await run();
    passed++;
    console.log(`ok   ${name}`);
  };
  step.summary = () => console.log(`\n${passed} steps passed`);
  return step;
};

exports.main = (run) => {
  let browser;
  (async () => {
    browser = await exports.launch();
    await run(browser);
  })().then(() => browser.close(), async (error) => {
    console.error(`FAIL ${error.stack}`);
    await browser?.close();
    process.exit(1);
  });
};
