// Makes photographs of invented handwritten homework, as a phone would store them: 12 megapixels, lying on their side with a
// note on how to turn them, and with the place where they were taken.
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

const WORK = [
  ['1.  3x + 5 = 20', '3x = 20 − 5 = 15', 'x = 15 ÷ 3 = 5', 'Check: 3(5) + 5 = 20 ✓'],
  ['2.  7y − 4 = 31', '7y = 31 + 4 = 35', 'y = 35 ÷ 7 = 5', 'Check: 7(5) − 4 = 31 ✓'],
  ['3.  2(a + 3) = 18', 'a + 3 = 9', 'a = 6', 'Check: 2(6 + 3) = 18 ✓'],
  ['4.  5m = 2m + 21', '3m = 21', 'm = 7', 'Check: 35 = 14 + 21 ✓'],
  ['5.  (n − 1) ÷ 4 = 3', 'n − 1 = 12', 'n = 13', 'Check: 12 ÷ 4 = 3 ✓'],
];

// An EXIF block with orientation 6 (turn a quarter to the right) and a GPS position in the middle of the ocean.
function exif() {
  const tiff = Buffer.alloc(128);
  tiff.write('II*\0', 0, 'latin1');
  tiff.writeUInt32LE(8, 4);
  const entry = (at, tag, type, count, value) => {
    tiff.writeUInt16LE(tag, at);
    tiff.writeUInt16LE(type, at + 2);
    tiff.writeUInt32LE(count, at + 4);
    if (typeof value === 'string') tiff.write(value, at + 8, 'latin1');
    else if (type === 3) tiff.writeUInt16LE(value, at + 8);
    else tiff.writeUInt32LE(value, at + 8);
  };
  tiff.writeUInt16LE(2, 8);
  entry(10, 0x0112, 3, 1, 6);
  entry(22, 0x8825, 4, 1, 38);
  tiff.writeUInt16LE(2, 38);
  entry(40, 1, 2, 2, 'N\0');
  entry(52, 2, 5, 3, 72);
  for (let i = 0; i < 3; i++) {
    tiff.writeUInt32LE(i + 1, 72 + i * 8);
    tiff.writeUInt32LE(1, 76 + i * 8);
  }
  const body = Buffer.concat([Buffer.from('Exif\0\0', 'latin1'), tiff]);
  const head = Buffer.from([0xff, 0xe1, 0, 0]);
  head.writeUInt16BE(body.length + 2, 2);
  return Buffer.concat([head, body]);
}

exports.hasLocation = (buffer) => buffer.includes(Buffer.from('Exif\0\0', 'latin1'));

// Returns the file paths, page 1 first.
exports.photographs = async (browser) => {
  const folder = path.join(os.tmpdir(), 'netib-pages');
  const files = WORK.map((_, index) => path.join(folder, `IMG_${2041 + index}.jpg`));
  if (files.every((file) => fs.existsSync(file))) return files;
  fs.mkdirSync(folder, { recursive: true });
  const context = await browser.newContext({ viewport: { width: 2016, height: 1512 }, deviceScaleFactor: 2 });
  const page = await context.newPage();
  for (const [index, lines] of WORK.entries()) {
    // Drawn on its side: the orientation note makes viewers turn it upright.
    await page.setContent(`<body style="margin:0;overflow:hidden;background:#cfc6b4">
      <div style="position:absolute;width:1512px;height:2016px;transform-origin:0 0;transform:translateY(1512px) rotate(-90deg)">
      <div style="position:absolute;inset:50px 60px;box-shadow:0 0 40px #0006;transform:rotate(-.7deg);
        background:repeating-linear-gradient(#fbf9f1 0 88px,#a9c0dc 88px 91px)">
      <div style="padding:110px 90px;font:76px/91px 'Bradley Hand','Segoe Script',cursive;color:#1d2f6f">
      <p style="margin:0 0 91px;text-align:right;font-size:56px">page ${index + 1}</p>
      ${lines.map((line, n) => `<p style="margin:0 0 91px ${n ? 90 : 0}px">${line}</p>`).join('')}</div></div></div>`);
    const jpeg = await page.screenshot({ type: 'jpeg', quality: 93 });
    fs.writeFileSync(files[index], Buffer.concat([jpeg.subarray(0, 2), exif(), jpeg.subarray(2)]));
  }
  await context.close();
  return files;
};
