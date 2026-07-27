import { chromium } from 'playwright';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const OUT = path.resolve(__dirname, 'screens');
const URL = process.env.MOCKUP_URL || 'http://localhost:8090/mockup/index.html';

const sections = [
  { id: 'welcome', file: '01-welcome.png', label: 'Приветственная страница' },
  { id: 'auth', file: '02-auth.png', label: 'Регистрация и вход' },
  { id: 'dashboard', file: '03-dashboard.png', label: 'Личный кабинет' },
  { id: 'quizzes', file: '04-quizzes.png', label: 'Список квизов' },
  { id: 'editor', file: '05-editor.png', label: 'Редактор квиза' },
  { id: 'host', file: '06-host.png', label: 'Экран организатора' },
  { id: 'join', file: '07-join.png', label: 'Подключение к игре' },
  { id: 'play', file: '08-play.png', label: 'Экран участника' },
  { id: 'settings', file: '09-settings.png', label: 'Настройки профиля' },
];

(async () => {
  fs.mkdirSync(OUT, { recursive: true });

  const browser = await chromium.launch({
    args: ['--no-sandbox', '--disable-dev-shm-usage'],
  });

  const page = await browser.newPage({
    viewport: { width: 1440, height: 900 },
    deviceScaleFactor: 2,
  });

  await page.goto(URL, { waitUntil: 'networkidle' });
  await page.waitForTimeout(500);

  // Full board overview
  await page.screenshot({
    path: path.join(OUT, '00-full-board.png'),
    fullPage: true,
    type: 'png',
  });
  console.log('saved 00-full-board.png');

  for (const s of sections) {
    const el = page.locator(`#${s.id}`);
    await el.scrollIntoViewIfNeeded();
    await page.waitForTimeout(200);
    await el.screenshot({
      path: path.join(OUT, s.file),
      type: 'png',
    });
    console.log(`saved ${s.file} (${s.label})`);
  }

  // Individual browser frames (tight crops)
  const frames = await page.locator('.frame').all();
  let i = 1;
  for (const frame of frames) {
    const urlText = (await frame.locator('.frame-url').textContent().catch(() => '')) || `frame-${i}`;
    const safe = urlText
      .trim()
      .replace(/\//g, '-')
      .replace(/[^\wа-яА-ЯёЁ.-]+/gi, '_')
      .replace(/^_+|_+$/g, '')
      .replace(/_+/g, '_')
      .slice(0, 50) || `frame-${i}`;
    const name = `frame-${String(i).padStart(2, '0')}-${safe}.png`;
    await frame.scrollIntoViewIfNeeded();
    await page.waitForTimeout(100);
    await frame.screenshot({
      path: path.join(OUT, name),
      type: 'png',
    });
    console.log(`saved ${name}`);
    i++;
  }

  await browser.close();
  console.log(`\nDone. Screenshots in ${OUT}`);
})().catch((e) => {
  console.error(e);
  process.exit(1);
});
