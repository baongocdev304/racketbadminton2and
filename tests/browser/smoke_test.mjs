import { chromium } from 'playwright-core';
import fs from 'fs';
import path from 'path';

const BASE_URL = process.env.APP_URL || 'http://127.0.0.1:8000';
const CHROME_PATH = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const SCREENSHOT_DIR = path.resolve('tests/screenshots');

fs.mkdirSync(path.join(SCREENSHOT_DIR, 'desktop'), { recursive: true });
fs.mkdirSync(path.join(SCREENSHOT_DIR, 'mobile'), { recursive: true });

const PUBLIC_PAGES = [
  { name: 'Home', path: '/', selector: 'h1, .hero, header' },
  { name: 'Products Listing', path: '/vot-cau-long.html', selector: 'h1, .product-card, #products-grid, div.grid' },
  { name: 'Search', path: '/tim-kiem?q=yonex', selector: 'h1, input[name="q"]' },
  { name: 'Product Detail', path: '/vot/vot-cau-long-mizuno-fortius-11-power-4vxa9.html', selector: 'h1, button' },
  { name: 'Cart', path: '/gio-hang', selector: 'h1, .cart, main' },
  { name: 'Checkout', path: '/thanh-toan', selector: 'h1, form, button' },
  { name: 'Order Tracking', path: '/kiem-tra-don-hang', selector: 'h1, form, input[name="order_code"]' },
  { name: 'News Listing', path: '/tin-tuc', selector: 'h1, article, .post-item, div.grid' },
  { name: 'Post Detail', path: '/bai-viet/kinh-nghiem-chon-mua-vot-cau-long-cu-2hand.html', selector: 'h1, article' },
  { name: 'About Us', path: '/gioi-thieu', selector: 'h1, main' },
  { name: 'Return Policy', path: '/chinh-sach-doi-tra', selector: 'h1, main' },
  { name: 'Buying Guide', path: '/huong-dan-mua-hang', selector: 'h1, main' },
  { name: 'Racket Guide', path: '/huong-dan-chon-vot', selector: 'h1, main' },
  { name: 'Consignment Terms', path: '/dieu-khoan-ky-gui', selector: 'h1, main' },
  { name: 'Login', path: '/dang-nhap', selector: 'h1, form, input[name="email"]' },
  { name: 'Register', path: '/dang-ky', selector: 'h1, form, input[name="name"]' },
];

const ADMIN_PAGES = [
  { name: 'Admin Dashboard', path: '/admin', selector: '.fi-topbar, .fi-header-heading, h1' },
  { name: 'Admin Products List', path: '/admin/products', selector: 'table, .fi-ta-table, a[href*="products/create"]' },
  { name: 'Admin Products Create', path: '/admin/products/create', selector: 'form, button[type="submit"]' },
  { name: 'Admin Products Edit', path: '/admin/products/1/edit', selector: 'form, button[type="submit"]' },
  { name: 'Admin Products View', path: '/admin/products/1', selector: '.fi-in-entry, main' },
  { name: 'Admin Orders List', path: '/admin/orders', selector: 'table, .fi-ta-table, a[href*="orders/create"]' },
  { name: 'Admin Orders Create', path: '/admin/orders/create', selector: 'form, button[type="submit"]' },
  { name: 'Admin Orders Edit', path: '/admin/orders/1/edit', selector: 'form, button[type="submit"]' },
  { name: 'Admin Payouts List', path: '/admin/payouts', selector: 'table, .fi-ta-table' },
  { name: 'Admin Brands List', path: '/admin/brands', selector: 'table, .fi-ta-table, a[href*="brands/create"]' },
  { name: 'Admin Brands Create', path: '/admin/brands/create', selector: 'form, button[type="submit"]' },
  { name: 'Admin Brands Edit', path: '/admin/brands/1/edit', selector: 'form, button[type="submit"]' },
  { name: 'Admin Categories List', path: '/admin/categories', selector: 'table, .fi-ta-table, a[href*="categories/create"]' },
  { name: 'Admin Categories Create', path: '/admin/categories/create', selector: 'form, button[type="submit"]' },
  { name: 'Admin Categories Edit', path: '/admin/categories/1/edit', selector: 'form, button[type="submit"]' },
  { name: 'Admin Posts List', path: '/admin/posts', selector: 'table, .fi-ta-table, a[href*="posts/create"]' },
  { name: 'Admin Posts Create', path: '/admin/posts/create', selector: 'form, button[type="submit"]' },
  { name: 'Admin Posts Edit', path: '/admin/posts/1/edit', selector: 'form, button[type="submit"]' },
  { name: 'Admin Banners List', path: '/admin/banners', selector: 'table, .fi-ta-table, a[href*="banners/create"]' },
  { name: 'Admin Banners Create', path: '/admin/banners/create', selector: 'form, button[type="submit"]' },
  { name: 'Admin Banners Edit', path: '/admin/banners/1/edit', selector: 'form, button[type="submit"]' },
];

export async function runSmokeTests(viewport = { width: 1440, height: 900 }, mode = 'desktop') {
  console.log(`\n======================================================`);
  console.log(`🚀 RUNNING SMOKE TESTS - VIEWPORT: ${viewport.width}x${viewport.height} (${mode.toUpperCase()})`);
  console.log(`======================================================\n`);

  const browser = await chromium.launch({
    executablePath: CHROME_PATH,
    headless: true,
  });

  const context = await browser.newContext({
    viewport,
    userAgent: mode === 'mobile' 
      ? 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1'
      : 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
  });

  const page = await context.newPage();
  const results = [];
  const jsErrors = [];

  page.on('pageerror', err => {
    jsErrors.push({ url: page.url(), message: err.message, stack: err.stack });
  });

  page.on('console', msg => {
    if (msg.type() === 'error') {
      const text = msg.text();
      // Ignore favicon or benign 404 image resource logs, catch JS execution errors
      if (text.includes('favicon.ico') || text.includes('Failed to load resource')) {
        return;
      }
      jsErrors.push({ url: page.url(), message: text });
    }
  });

  // Slug sản phẩm thay đổi mỗi lần seed -> lấy động từ trang danh sách
  const detailItem = PUBLIC_PAGES.find(p => p.name === 'Product Detail');
  if (detailItem) {
    await page.goto(BASE_URL + '/vot-cau-long.html', { waitUntil: 'domcontentloaded' });
    const href = await page.$eval('a[href*="/vot/"][href$=".html"]', a => a.getAttribute('href')).catch(() => null);
    if (href) detailItem.path = new URL(href, BASE_URL).pathname;
  }

  // 1. PUBLIC PAGES
  console.log(`--- [1/2] TESTING ${PUBLIC_PAGES.length} PUBLIC PAGES ---`);
  for (const item of PUBLIC_PAGES) {
    const fullUrl = BASE_URL + item.path;
    const errorsBefore = jsErrors.length;
    let status = 0;
    let title = '';
    let hasElement = false;
    let overflow = false;

    try {
      const resp = await page.goto(fullUrl, { waitUntil: 'domcontentloaded', timeout: 15000 });
      status = resp ? resp.status() : 0;
      await page.waitForTimeout(500); // let Alpine/scripts hydrate
      title = await page.title();
      hasElement = await page.$(item.selector) !== null;

      // Check horizontal overflow on mobile
      if (mode === 'mobile') {
        const metrics = await page.evaluate(() => ({
          scrollWidth: document.documentElement.scrollWidth,
          clientWidth: document.documentElement.clientWidth
        }));
        overflow = metrics.scrollWidth > metrics.clientWidth + 1;
      }

      // Capture screenshot for key pages
      const safeName = item.name.toLowerCase().replace(/[^a-z0-9]+/g, '_');
      const shotPath = path.join(SCREENSHOT_DIR, mode, `smoke_${safeName}.png`);
      await page.screenshot({ path: shotPath, fullPage: false });

      const newErrors = jsErrors.slice(errorsBefore);
      const passed = (status === 200 || status === 304) && !overflow && newErrors.length === 0;

      results.push({
        type: 'Public',
        name: item.name,
        path: item.path,
        status,
        title: title.slice(0, 40),
        elementFound: hasElement,
        overflow,
        jsErrorCount: newErrors.length,
        screenshot: shotPath,
        passed,
      });

      console.log(`  ${passed ? '✅ PASS' : '❌ FAIL'} [${status}] ${item.name} (${item.path}) - Title: "${title.slice(0, 30)}..." | JS Errors: ${newErrors.length}`);
    } catch (err) {
      console.log(`  ❌ ERROR [EXC] ${item.name}: ${err.message}`);
      results.push({
        type: 'Public',
        name: item.name,
        path: item.path,
        status: 0,
        title: 'EXCEPTION: ' + err.message,
        elementFound: false,
        overflow: false,
        jsErrorCount: jsErrors.length - errorsBefore,
        passed: false,
      });
    }
  }

  // 2. ADMIN PAGES (LOGIN FIRST)
  console.log(`\n--- [2/2] TESTING ${ADMIN_PAGES.length} FILAMENT ADMIN PAGES ---`);
  console.log(`  Logging into Filament Admin (/admin/login)...`);
  await page.goto(BASE_URL + '/admin/login', { waitUntil: 'domcontentloaded' });
  await page.fill('input[type="email"]', 'admin@racket2hand.vn');
  await page.fill('input[type="password"]', process.env.ADMIN_PASSWORD || 'Admin@123456');
  await page.click('button[type="submit"]');
  await page.waitForURL('**/admin', { timeout: 15000 });
  await page.waitForTimeout(500);

  for (const item of ADMIN_PAGES) {
    const fullUrl = BASE_URL + item.path;
    const errorsBefore = jsErrors.length;
    let status = 0;
    let title = '';
    let hasElement = false;
    let overflow = false;

    try {
      const resp = await page.goto(fullUrl, { waitUntil: 'domcontentloaded', timeout: 15000 });
      status = resp ? resp.status() : 0;
      await page.waitForTimeout(600); // let Livewire hydrate
      title = await page.title();
      hasElement = await page.$(item.selector) !== null;

      if (mode === 'mobile') {
        const metrics = await page.evaluate(() => ({
          scrollWidth: document.documentElement.scrollWidth,
          clientWidth: document.documentElement.clientWidth
        }));
        overflow = metrics.scrollWidth > metrics.clientWidth + 1;
      }

      const safeName = item.name.toLowerCase().replace(/[^a-z0-9]+/g, '_');
      const shotPath = path.join(SCREENSHOT_DIR, mode, `smoke_${safeName}.png`);
      await page.screenshot({ path: shotPath, fullPage: false });

      const newErrors = jsErrors.slice(errorsBefore);
      const passed = (status === 200 || status === 304) && !overflow && newErrors.length === 0;

      results.push({
        type: 'Admin',
        name: item.name,
        path: item.path,
        status,
        title: title.slice(0, 40),
        elementFound: hasElement,
        overflow,
        jsErrorCount: newErrors.length,
        screenshot: shotPath,
        passed,
      });

      console.log(`  ${passed ? '✅ PASS' : '❌ FAIL'} [${status}] ${item.name} (${item.path}) - Title: "${title.slice(0, 30)}..." | JS Errors: ${newErrors.length}`);
    } catch (err) {
      console.log(`  ❌ ERROR [EXC] ${item.name}: ${err.message}`);
      results.push({
        type: 'Admin',
        name: item.name,
        path: item.path,
        status: 0,
        title: 'EXCEPTION: ' + err.message,
        elementFound: false,
        overflow: false,
        jsErrorCount: jsErrors.length - errorsBefore,
        passed: false,
      });
    }
  }

  // 3. Test Mobile Drawer Menu specifically on mobile
  if (mode === 'mobile') {
    console.log(`\n--- TESTING MOBILE DRAWER OVERFLOW ON HOME PAGE ---`);
    await page.goto(BASE_URL + '/', { waitUntil: 'domcontentloaded' });
    const menuBtn = await page.$('button[aria-label="Mở menu"]');
    if (menuBtn) {
      await menuBtn.click();
      await page.waitForTimeout(400);
      const drawerMetrics = await page.evaluate(() => ({
        scrollWidth: document.documentElement.scrollWidth,
        clientWidth: document.documentElement.clientWidth,
      }));
      const shotPath = path.join(SCREENSHOT_DIR, mode, `smoke_mobile_drawer_open.png`);
      await page.screenshot({ path: shotPath });
      const menuOverflow = drawerMetrics.scrollWidth > drawerMetrics.clientWidth + 1;
      console.log(`  Mobile Drawer Open: scrollWidth=${drawerMetrics.scrollWidth}, clientWidth=${drawerMetrics.clientWidth} -> Overflow: ${menuOverflow ? '❌ YES' : '✅ NO'}`);
    }
  }

  await browser.close();

  const total = results.length;
  const passedCount = results.filter(r => r.passed).length;
  console.log(`\nSmoke Test Summary (${mode}): ${passedCount}/${total} PASSED. Total JS Errors: ${jsErrors.length}`);
  return { results, jsErrors, total, passedCount };
}

// Allow direct run
if (process.argv[1].endsWith('smoke_test.mjs')) {
  (async () => {
    const desktop = await runSmokeTests({ width: 1440, height: 900 }, 'desktop');
    const mobile = await runSmokeTests({ width: 375, height: 812 }, 'mobile');
    console.log('\nAll Smoke Tests Finished!');
  })();
}
