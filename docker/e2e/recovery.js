// Homework must survive what happens to phones: the page reloads, the browser is killed, the connection or the session ends in the
// middle of several pages. And it must not survive where it should not: for the next person on a shared computer, or after logout.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { chromium } = require('playwright-core');
const { base, login, setHomework, draftSaved, steps, main, password } = require('./lib');
const { photographs } = require('./pages');

const step = steps();
const run = Date.now().toString(36);

// Logs in inside a context that already exists, as a second person at the same computer would.
const enter = async (page, username) => {
  await page.goto(`${base}/login/index.php`);
  await page.fill('#username', username);
  await page.fill('#password', password('teacher01'));
  await page.click('#loginbtn');
  await page.waitForURL((url) => !url.pathname.startsWith('/login/'));
};
const state = (page, name) => page.waitForSelector(`#nb-handin[data-savestate=${name}]`, { timeout: 40000 });
const sheets = (page, extra = '') => page.locator(`#nb-sheets .nb-sheet${extra}`);
const add = (page, files) => page.setInputFiles('[data-add=photos]', files);
const prints = (page) => sheets(page).evaluateAll((all) => all.map((one) => one.dataset.hash));
// Everything the browser keeps, as one string of bytes, the way somebody with the computer in their hands would read it.
const stored = (page) => page.evaluate(() => new Promise((resolve) => {
  const request = indexedDB.open('netib-work', 1);
  request.onupgradeneeded = () => request.result.createObjectStore('items', { keyPath: 'id' }).createIndex('user', 'user');
  request.onsuccess = () => {
    const all = request.result.transaction('items').objectStore('items').getAll();
    all.onsuccess = () => {
      request.result.close();
      const read = (data) => new TextDecoder('latin1').decode(data);
      resolve(all.result.map((item) => ({ user: item.user, raw: read(item.facts.data) + read(item.content.data) + item.name })));
    };
  };
}));
const allow = (page) => page.on('dialog', (dialog) => dialog.accept());

main(async (browser) => {
  const files = await photographs(browser);
  const teacher = await login(browser, 'teacher01');
  const urls = {};
  for (const name of ['killed', 'reload', 'session', 'shared', 'others']) {
    urls[name] = `${base}/local/netib/work.php?id=${await setHomework(teacher, `Homework check recovery ${name} ${run}`)}`;
  }

  const killed = async () => {
    const folder = fs.mkdtempSync(path.join(os.tmpdir(), 'netib-browser-'));
    const start = async () => {
      const context = await chromium.launchPersistentContext(folder, { channel: 'chrome', headless: true });
      return [context, context.pages()[0] || await context.newPage()];
    };
    try {
      let [context, page] = await start();
      await enter(page, 'student006');
      await page.goto(urls.killed);
      await page.locator('html.nb-hasjs').waitFor();
      await context.setOffline(true);
      await add(page, files.slice(0, 3));
      await state(page, 'savestate_failedkept');
      await page.locator('[data-act=opentext]').click();
      await page.locator('#nb-answer').pressSequentially('Typed without a connection');
      await page.waitForTimeout(1000);
      await step('without a connection the page says that work is kept on this device, not that it is saved', async () => {
        assert.match(await page.locator('#nb-savestate').innerText(), /Not at the school yet: 3 pages\. They are kept on this device/);
        assert.match(await sheets(page).first().innerText(), /Kept on this device/);
      });
      // No chance to finish anything: the whole browser stops at once, as when a phone runs out of memory or battery.
      const { execFileSync } = require('node:child_process');
      const processes = execFileSync('pgrep', ['-f', `user-data-dir=${folder}`], { encoding: 'utf8' }).trim().split('\n');
      processes.forEach((id) => { try { process.kill(Number(id), 'SIGKILL'); } catch { /* Ended with its parent. */ } });
      await context.close().catch(() => null);
      ['SingletonLock', 'SingletonSocket', 'SingletonCookie'].forEach((name) => fs.rmSync(path.join(folder, name), { force: true }));
      [context, page] = await start();
      await step('after the browser is killed, every page and the typed answer come back and reach the school', async () => {
        await enter(page, 'student006');
        await page.goto(urls.killed);
        await page.locator('#nb-restored:visible').waitFor();
        await draftSaved(page);
        assert.equal(await sheets(page, '[data-state=saved]').count(), 3);
        assert.equal(await page.inputValue('#nb-answer'), 'Typed without a connection');
        await page.waitForFunction(() => localStorage.getItem('netib-kept') === '{}');
        assert.equal((await stored(page)).length, 0, 'nothing stays on the device');
        await page.reload();
        assert.equal(await sheets(page).count(), 3);
        await page.click('#nb-handin button[value=submit]');
        await page.locator('#nb-done').waitFor();
        assert.equal(await page.locator('#nb-mywork .nb-pages a').count(), 3);
      });
      await context.close();
    } finally {
      fs.rmSync(folder, { recursive: true, force: true });
    }
  };

  const reload = async () => {
    const page = await login(browser, 'student007');
    allow(page);
    await page.goto(urls.reload);
    let count = 0;
    let release;
    const stuck = new Promise((resolve) => { release = resolve; });
    await page.route('**/upload.php', async (route) => {
      if (++count > 2) await stuck;
      await route.continue().catch(() => null);
    });
    await add(page, files.slice(0, 4));
    await sheets(page, '[data-state=uploading]').nth(0).waitFor();
    await page.waitForFunction(() => document.querySelectorAll('.nb-sheet[data-state=saved]').length === 2
      && [...document.querySelectorAll('.nb-sheet[data-state=saved] .nb-sheet-state')].every((one) => one.textContent === 'Saved at the school'));
    await page.waitForFunction(() => document.querySelectorAll('.nb-sheet').length === 4 && document.querySelectorAll('.nb-sheet[data-kept]').length === 2);
    await step('pages that arrived are at the school before the last one is, also for another device', async () => {
      const other = await login(browser, 'student007');
      await other.goto(urls.reload);
      assert.equal(await sheets(other).count(), 2);
      await other.context().close();
    });
    await step('a reload in the middle of an upload loses no page, repeats none and keeps the order', async () => {
      await page.unroute('**/upload.php');
      await page.reload();
      release();
      await draftSaved(page);
      const found = await prints(page);
      assert.equal(found.length, 4);
      assert.equal(new Set(found).size, 4);
      await page.reload();
      assert.deepEqual(await prints(page), found);
      assert.equal(await page.locator('#nb-restored:visible').count(), 0);
    });
    await step('a page turned while it is being sent arrives turned', async () => {
      let first = true;
      await page.route('**/upload.php', async (route) => {
        if (first) {
          first = false;
          await new Promise((resolve) => setTimeout(resolve, 2500));
        }
        await route.continue();
      });
      await add(page, files.slice(4, 5));
      const last = sheets(page).nth(4);
      await page.waitForFunction(() => document.querySelectorAll('.nb-sheet')[4]?.dataset.state === 'uploading');
      const upright = await last.locator('img').evaluate((image) => image.naturalWidth < image.naturalHeight);
      await last.locator('[data-act=rotate]').click();
      await draftSaved(page);
      await page.reload();
      const turned = await sheets(page).nth(4).locator('img').evaluate(async (image) => { await image.decode(); return image.naturalWidth < image.naturalHeight; });
      assert.notEqual(turned, upright);
      await page.unroute('**/upload.php');
    });
    await step('a connection that breaks and recovers unnoticed needs nobody to press a button', async () => {
      await sheets(page).nth(4).locator('[data-act=remove]').click();
      await draftSaved(page);
      let broken = true;
      await page.route('**/upload.php', (route) => (broken ? route.abort('connectionreset') : route.continue()));
      await add(page, files.slice(4, 5));
      await state(page, 'savestate_failedkept');
      broken = false;
      await draftSaved(page);
      assert.equal(await sheets(page, '[data-state=saved]').count(), 5);
    });
    await step('with the homework open in two windows, only one puts pages back', async () => {
      await page.route('**/upload.php', (route) => route.abort('connectionreset'));
      await sheets(page).nth(4).locator('[data-act=remove]').click();
      await draftSaved(page);
      await add(page, files.slice(4, 5));
      await state(page, 'savestate_failedkept');
      const second = await page.context().newPage();
      await second.goto(urls.reload);
      await second.waitForTimeout(1500);
      assert.equal(await sheets(second).count(), 4);
      await second.close();
      await page.unroute('**/upload.php');
      await draftSaved(page);
      assert.equal(await sheets(page).count(), 5);
    });
    await page.context().close();
  };

  const session = async () => {
    const page = await login(browser, 'student008');
    await page.goto(urls.session);
    await page.locator('html.nb-hasjs').waitFor();
    await page.context().clearCookies();
    await add(page, files.slice(0, 2));
    await step('when the session has ended, the page says so and that the work is kept', async () => {
      await page.getByText('You were logged out. Your work is kept on this device').waitFor();
    });
    await step('after logging in again, the student is back on the page and the work is sent', async () => {
      await page.locator('#nb-formerror a').click();
      await page.fill('#username', 'student008');
      await page.fill('#password', password('teacher01'));
      await page.click('#loginbtn');
      await page.waitForURL(urls.session);
      await draftSaved(page);
      assert.equal(await sheets(page, '[data-state=saved]').count(), 2);
    });
    await page.context().close();
  };

  const shared = async () => {
    const context = await browser.newContext();
    const page = await context.newPage();
    page.setDefaultTimeout(20000);
    const answers = [];
    page.on('dialog', (dialog) => { answers.push(dialog.message()); (page.refuse ? dialog.dismiss() : dialog.accept()); });
    await enter(page, 'student009');
    await page.goto(urls.shared);
    await page.route('**/upload.php', (route) => route.abort('connectionreset'));
    await page.route('**/work.php?id=*', (route) => (route.request().method() === 'POST' ? route.abort('connectionreset') : route.continue()));
    await page.locator('[data-act=opentext]').click();
    await page.locator('#nb-answer').pressSequentially('Private words of student009');
    await add(page, files.slice(0, 2));
    await state(page, 'savestate_failedkept');
    await page.waitForFunction(() => /:3\}/.test(localStorage.getItem('netib-kept')));
    await step('what is kept on the device cannot be read there: neither text nor picture nor file name', async () => {
      const items = await stored(page);
      assert.equal(items.length, 3);
      for (const { raw } of items) {
        assert.doesNotMatch(raw, /Private words|JFIF|page\.jpg|Page 1/);
      }
    });
    await step('the next person at a shared computer sees nothing of it, and it does not end up in their work', async () => {
      await page.unrouteAll();
      await context.clearCookies();
      await enter(page, 'student010');
      await page.goto(urls.shared);
      await page.waitForTimeout(1500);
      assert.equal(await sheets(page).count(), 0);
      assert.equal(await page.locator('#nb-kept:visible, #nb-restored:visible').count(), 0);
      assert.ok(!(await page.content()).includes('Private words'));
    });
    await step('the first person gets it back', async () => {
      await context.clearCookies();
      await enter(page, 'student009');
      await page.route('**/upload.php', (route) => route.abort('connectionreset'));
      await page.route('**/work.php?id=*', (route) => (route.request().method() === 'POST' ? route.abort('connectionreset') : route.continue()));
      await page.goto(urls.shared);
      await page.locator('#nb-restored:visible').waitFor();
      assert.equal(await sheets(page).count(), 2);
      await page.waitForFunction(() => document.getElementById('nb-answer').value === 'Private words of student009');
    });
    for (const [place, url] of [['our pages', '/local/netib/index.php'], ["Moodle's pages", '/user/preferences.php']]) {
      await step(`logging out on ${place} warns first, and staying keeps the work`, async () => {
        await page.goto(base + url);
        answers.length = 0;
        page.refuse = true;
        const link = page.locator('a[href*="/login/logout.php"]').first();
        await link.evaluate((one) => one.click());
        assert.match(answers.join(), /has not reached the school yet/);
        assert.equal(new URL(page.url()).pathname, url);
        assert.equal((await stored(page)).length, 3);
        page.refuse = false;
      });
    }
    await step('logging out removes it from the device, even if the answer to the logout never arrives', async () => {
      // Moodle's pages do this themselves when one of their own requests notices the end of the session first.
      await page.route('**/login/logout.php*', async (route) => {
        await route.fetch({ maxRedirects: 0 });
        await context.clearCookies({ name: 'netib_loggedout' });
        await route.abort();
      });
      await page.locator('a[href*="/login/logout.php"]').first().evaluate((one) => one.click());
      await page.waitForTimeout(1500);
      await page.goto(`${base}/login/index.php`);
      await page.locator('#username').waitFor();
      await page.waitForFunction(() => localStorage.getItem('netib-kept') === '{}');
      assert.equal((await stored(page)).length, 0);
      await page.waitForFunction(() => !/netib_(loggedout|leaving)/.test(document.cookie));
      await page.unroute('**/login/logout.php*');
    });
    await step('so does an unsaved grade and comment of a teacher', async () => {
      await enter(page, 'teacher01');
      await page.goto(`${urls.shared.replace('work.php', 'grading.php')}&show=all`);
      await page.goto(await page.locator('a.nb-row-title').first().getAttribute('href'));
      await page.locator('html.nb-hasjs').waitFor();
      await page.fill('#nb-comment', 'Not for the next person');
      const kept = () => page.evaluate(() => JSON.stringify(localStorage));
      await context.setOffline(true);
      await page.click('button[value=save]');
      await page.waitForFunction(() => JSON.stringify(localStorage).includes('Not for the next person'));
      await context.setOffline(false);
      await page.locator('a[href*="/login/logout.php"]').first().evaluate((one) => one.click());
      await page.waitForURL('**/login/index.php*');
      await page.waitForFunction(() => !JSON.stringify(localStorage).includes('Not for the next person'));
      assert.doesNotMatch(await kept(), /netib-grade/);
    });
    await context.close();
  };

  const others = async () => {
    await step('a browser that cannot keep anything never says that it does', async () => {
      const context = await browser.newContext();
      await context.addInitScript(() => { Object.defineProperty(window, 'indexedDB', { value: undefined }); });
      const page = await context.newPage();
      allow(page);
      await enter(page, 'student011');
      await page.goto(urls.others);
      await page.route('**/upload.php', (route) => route.abort('connectionreset'));
      await add(page, files.slice(0, 1));
      await state(page, 'savestate_failed');
      assert.match(await sheets(page).first().innerText(), /Only on this page/);
      assert.doesNotMatch(await page.locator('#nb-handin').innerText(), /kept on this device/i);
      await page.unroute('**/upload.php');
      await draftSaved(page);
      await context.close();
    });
    await step('pages added before the page has looked for kept work are there once', async () => {
      const context = await browser.newContext();
      await context.addInitScript(() => {
        const request = navigator.locks.request.bind(navigator.locks);
        navigator.locks.request = (...rest) => new Promise((resolve) => { setTimeout(resolve, 3000); }).then(() => { window.looked = true; return request(...rest); });
      });
      const page = await context.newPage();
      allow(page);
      await enter(page, 'student012');
      await page.route('**/upload.php', (route) => route.abort('connectionreset'));
      await page.goto(urls.others);
      await page.locator('html.nb-hasjs').waitFor();
      await add(page, files.slice(0, 2));
      await page.waitForFunction(() => /:2\}/.test(localStorage.getItem('netib-kept')));
      assert.ok(!(await page.evaluate(() => window.looked)), 'the pages were there first');
      await page.waitForFunction(() => window.looked);
      await page.waitForTimeout(1000);
      assert.equal(await sheets(page).count(), 2);
      assert.equal(await page.locator('#nb-restored:visible, #nb-kept:visible').count(), 0);
      await context.close();
    });
    await step('the same when the storage of the device is full', async () => {
      const page = await login(browser, 'student012');
      allow(page);
      await page.goto(urls.others);
      await page.locator('html.nb-hasjs').waitFor();
      const tools = await page.context().newCDPSession(page);
      await tools.send('Storage.overrideQuotaForOrigin', { origin: base, quotaSize: 20000 });
      await page.route('**/upload.php', (route) => route.abort('connectionreset'));
      await add(page, files.slice(0, 1));
      await state(page, 'savestate_failed');
      assert.match(await sheets(page).first().innerText(), /Only on this page/);
      await page.context().close();
    });
    await step('work left over after handing in from another device is shown, and can be deleted', async () => {
      const page = await login(browser, 'student013');
      allow(page);
      await page.goto(urls.others);
      await page.route('**/upload.php', (route) => route.abort('connectionreset'));
      await add(page, files.slice(0, 2));
      await state(page, 'savestate_failedkept');
      const phone = await login(browser, 'student013');
      await phone.goto(urls.others);
      await add(phone, files.slice(0, 1));
      await draftSaved(phone);
      await phone.click('#nb-handin button[value=submit]');
      await phone.locator('#nb-done').waitFor();
      await phone.context().close();
      await page.goto(urls.others);
      await page.getByText('never reached the school').waitFor();
      // The page that both devices had is recognised, so only the other one is left.
      assert.equal(await page.locator('#nb-kept li').count(), 1);
      await page.getByRole('button', { name: 'Delete from this device' }).click();
      await page.locator('#nb-kept').waitFor({ state: 'hidden' });
      assert.equal((await stored(page)).length, 0);
      await page.context().close();
    });
  };

  // Different students and assignments, so these do not meet.
  const parts = { killed, reload, session, shared, others };
  const wanted = process.argv.length > 2 ? process.argv.slice(2) : Object.keys(parts);
  const results = await Promise.allSettled(wanted.map((name) => parts[name]()));
  const broken = results.filter((result) => result.status === 'rejected');
  broken.forEach((result) => console.error(result.reason));
  assert.equal(broken.length, 0, `${broken.length} parts failed`);
  step.summary();
});
