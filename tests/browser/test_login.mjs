import { chromium } from 'playwright-core';

async function main() {
  const browser = await chromium.launch({
    executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    headless: true,
  });
  const page = await browser.newPage();

  page.on('response', resp => {
    if (resp.status() >= 400) {
      console.log(`[HTTP ${resp.status()}] ${resp.url()}`);
    }
  });

  await page.goto('http://127.0.0.1:8000/admin/login');
  await page.fill('input[type="email"]', 'admin@racket2hand.vn');
  await page.fill('input[type="password"]', process.env.ADMIN_PASSWORD || 'Admin@123456');
  await page.click('button[type="submit"]');
  await page.waitForURL('**/admin');
  await page.waitForTimeout(1000);
  await browser.close();
}

main();
