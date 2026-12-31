// Loading times of the pages of all five workflows under slow connections. Prints a table per connection.
// Name pages to measure only those, for example: node performance.js Login
// With "large" as the first name it measures the course of large.php instead, which it makes on the first run (about a minute).
// First visit = empty browser cache. Repeat visit = the same page again with the cache filled.
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const { base, phone, launch, login } = require('./lib');

const large = () => JSON.parse(execFileSync('docker', ['compose', '-f', path.join(__dirname, '..', 'compose.yml'), 'exec', '-T', '-e', 'NETIB_SITE=check',
  '-u', 'www-data', 'web', 'php', '-d', 'memory_limit=1G'], { input: fs.readFileSync(path.join(__dirname, 'large.php')) })).id;

const connections = {
  'Slow 3G, 400 kbit/s, 400 ms': { latency: 400, download: 400 },
  'Fair 3G, 1.6 Mbit/s, 150 ms': { latency: 150, download: 1600 },
};
const isLarge = process.argv[2] === 'large';
const wanted = process.argv.slice(isLarge ? 3 : 2);
const targets = [
  ['Login', null, '/login/index.php'],
  ['Student dashboard', 'student001', '/local/netib/index.php'],
  ['Student assignments', 'student001', '/local/netib/assignments.php'],
  ['Student hand-in page', 'student002', 'work'],
  ['Student grades', 'student001', '/local/netib/grades.php'],
  ['Student course performance', 'student001', 'performance'],
  ['Teacher dashboard', 'teacher01', '/local/netib/index.php'],
  ['Teacher homework form', 'teacher01', '/local/netib/homework.php'],
  ['Teacher submissions', 'teacher01', 'submissions'],
  ['Teacher grading workspace', 'teacher01', 'workspace'],
  ['Course home', 'student001', 'course'],
  ['Lessons', 'student001', 'lessons'],
  ['Lesson', 'student001', 'lesson'],
  ['Teacher course home', 'teacher01', 'course'],
  ['Teacher manage lessons', 'teacher01', 'content'],
  ['Class progress', 'teacher01', 'progress'],
  ['Course page of Moodle', 'student001', 'classic'],
].filter(([name, , target]) => (!wanted.length || wanted.some((one) => name.includes(one)))
  && (!isLarge || ['course', 'lessons', 'lesson', 'content', 'progress', 'performance', 'submissions', 'classic'].includes(target)));

(async () => {
  const browser = await launch();
  const sessions = {};
  for (const user of ['student001', 'student002', 'teacher01']) {
    sessions[user] = await login(browser, user, phone);
  }
  await sessions.student001.goto(`${base}/local/netib/assignments.php?show=all&q=Linear+equations`);
  const link = await sessions.student001.getByRole('link', { name: 'Linear equations' }).first().getAttribute('href');
  const id = new URL(link).searchParams.get('id');
  await sessions.student001.goto(`${base}/local/netib/grades.php`);
  const performancePage = await sessions.student001.locator('main a[href*="grades.php?id="]', { hasText: 'Mathematics' }).first().getAttribute('href');
  const course = isLarge ? String(large()) : new URL(performancePage).searchParams.get('id');
  await sessions.student001.goto(`${base}/local/netib/lessons.php?id=${course}`);
  const lesson = await sessions.student001.locator('main a[href*="lesson.php?id="]').first().getAttribute('href');
  let submissions = `${base}/local/netib/grading.php?id=${id}`;
  if (isLarge) {
    await sessions.teacher01.goto(`${base}/local/netib/assignments.php?course=${course}&show=all`);
    submissions = await sessions.teacher01.locator('main a[href*="grading.php?id="]').first().getAttribute('href');
  }
  const address = {
    work: `${base}/local/netib/work.php?id=${id}`,
    submissions,
    workspace: `${base}/local/netib/grade.php?id=${id}`,
    performance: `${base}/local/netib/grades.php?id=${course}`,
    course: `${base}/local/netib/course.php?id=${course}`,
    lessons: `${base}/local/netib/lessons.php?id=${course}`,
    lesson,
    content: `${base}/local/netib/content.php?id=${course}`,
    progress: `${base}/local/netib/progress.php?id=${course}`,
    classic: `${base}/course/view.php?id=${course}&classic=1`,
  };

  const visit = async (page, client, url) => {
    let bytes = 0;
    let requests = 0;
    const cached = new Set();
    const onCache = (event) => cached.add(event.requestId);
    const onDone = (event) => {
      if (!cached.has(event.requestId) && event.encodedDataLength) {
        bytes += event.encodedDataLength;
        requests++;
      }
    };
    client.on('Network.requestServedFromCache', onCache);
    client.on('Network.loadingFinished', onDone);
    await page.goto(url, { waitUntil: 'load', timeout: 180000 });
    await page.waitForLoadState('networkidle', { timeout: 120000 });
    // Another page, such as the one for enrolling, would give numbers that mean nothing.
    if (new URL(page.url()).pathname !== new URL(url).pathname) throw new Error(`${url} led to ${page.url()}`);
    const times = await page.evaluate(() => {
      const lcp = new Promise((resolve) => {
        new PerformanceObserver((list) => resolve(list.getEntries().at(-1).startTime)).observe({ type: 'largest-contentful-paint', buffered: true });
        setTimeout(() => resolve(0), 500);
      });
      return lcp.then((largest) => ({
        first: performance.getEntriesByName('first-contentful-paint')[0]?.startTime,
        largest,
        menu: window.netibMenu,
        load: performance.getEntriesByType('navigation')[0].loadEventEnd,
        response: performance.getEntriesByType('navigation')[0].responseStart,
      }));
    });
    client.off('Network.requestServedFromCache', onCache);
    client.off('Network.loadingFinished', onDone);
    const seconds = (value) => (value === undefined ? '-' : (value / 1000).toFixed(1));
    return {
      'first answer s': seconds(times.response), 'text visible s': seconds(times.first), 'main content s': seconds(times.largest), 'menu usable s': seconds(times.menu),
      'fully loaded s': seconds(times.load), requests, KB: Math.round(bytes / 1024),
    };
  };

  const measure = async (connection, name, user, target) => {
    const context = await browser.newContext({ ...phone, storageState: user ? await sessions[user].context().storageState() : undefined });
    const page = await context.newPage();
    const client = await context.newCDPSession(page);
    await client.send('Network.enable');
    await client.send('Network.emulateNetworkConditions', {
      offline: false, latency: connection.latency, downloadThroughput: connection.download * 125, uploadThroughput: connection.download * 60,
    });
    // The first frame in which a menu link is painted and would receive a tap.
    await page.addInitScript(() => {
      const look = () => {
        const link = document.querySelector('.nb-nav a');
        const box = link?.getBoundingClientRect();
        if (box?.width && performance.getEntriesByName('first-contentful-paint').length
          && link.contains(document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2))) {
          window.netibMenu = performance.now();
          return;
        }
        requestAnimationFrame(look);
      };
      requestAnimationFrame(look);
    });
    const url = address[target] || base + target;
    const rows = [[`${name}, first`, await visit(page, client, url)], [`${name}, repeat`, await visit(page, client, url)]];
    await context.close();
    return rows;
  };

  for (const [label, connection] of Object.entries(connections).slice(0, process.env.NETIB_SLOW_ONLY ? 1 : 2)) {
    // Two at a time: each page has its own simulated connection, and more would compete for this computer's processor.
    const rows = [];
    for (let i = 0; i < targets.length; i += 2) {
      rows.push(...(await Promise.all(targets.slice(i, i + 2).map((target) => measure(connection, ...target)))).flat());
    }
    console.log(`\n${label}, phone`);
    console.table(Object.fromEntries(rows));
  }
  await browser.close();
})().catch((error) => {
  console.error(error);
  process.exit(1);
});
