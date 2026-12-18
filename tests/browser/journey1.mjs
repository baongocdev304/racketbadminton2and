import { chromium } from 'playwright-core';
import path from 'path';
import fs from 'fs';

const BASE_URL = process.env.APP_URL || 'http://127.0.0.1:8000';
const CHROME_PATH = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const SCREENSHOT_DIR = path.resolve('tests/screenshots');

export async function runJourney1(viewport = { width: 1440, height: 900 }, mode = 'desktop') {
  console.log(`\n================================================================`);
  console.log(`🏸 RUNNING JOURNEY 1 (CUSTOMER FLOW) - [${mode.toUpperCase()} ${viewport.width}x${viewport.height}]`);
  console.log(`================================================================`);

  const outDir = path.join(SCREENSHOT_DIR, mode);
  fs.mkdirSync(outDir, { recursive: true });

  const browser = await chromium.launch({
    executablePath: CHROME_PATH,
    headless: true,
  });

  const context = await browser.newContext({ viewport });
  const page = await context.newPage();
  const screenshots = [];

  try {
    // J1 - STEP 1: Vào trang chủ
    console.log(`[J1.1] Truy cập Trang chủ...`);
    await page.goto(BASE_URL + '/', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(500);
    const shot1 = path.join(outDir, 'j1_1_home.png');
    await page.screenshot({ path: shot1 });
    screenshots.push(shot1);
    console.log(`  📸 Đã chụp: ${shot1}`);

    // J1 - STEP 2: Lọc vợt tại trang danh sách
    console.log(`[J1.2] Điều hướng tới Danh sách vợt & áp bộ lọc trọng lượng 4U...`);
    await page.goto(BASE_URL + '/vot-cau-long.html?weight_class=4U', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(500);
    const shot2 = path.join(outDir, 'j1_2_filtered_rackets.png');
    await page.screenshot({ path: shot2 });
    screenshots.push(shot2);
    console.log(`  📸 Đã chụp: ${shot2}`);

    // J1 - STEP 3: Xem chi tiết cây vợt còn hàng (status available)
    console.log(`[J1.3] Vào trang Chi tiết một cây vợt có sẵn...`);
    const firstProductLink = await page.$('a[href*="/vot/"]');
    if (firstProductLink) {
      await firstProductLink.click();
    } else {
      await page.goto(BASE_URL + '/vot/vot-cau-long-mizuno-fortius-11-power-4vxa9.html');
    }
    await page.waitForLoadState('domcontentloaded');
    await page.waitForTimeout(600);
    const shot3 = path.join(outDir, 'j1_3_product_detail.png');
    await page.screenshot({ path: shot3 });
    screenshots.push(shot3);
    console.log(`  📸 Đã chụp: ${shot3}`);

    // J1 - STEP 4: Thêm vào giỏ hàng
    console.log(`[J1.4] Bấm nút Thêm vào giỏ hàng (chờ API phản hồi)...`);
    const addBtn = await page.$('button:has-text("Thêm Vào Giỏ Hàng")');
    if (addBtn) {
      const [response] = await Promise.all([
        page.waitForResponse(resp => resp.url().includes('/gio-hang/them') && resp.status() === 200, { timeout: 8000 }),
        addBtn.click()
      ]);
      console.log(`  Cart add response status: ${response.status()}`);
    } else {
      const buyNowForm = await page.$('form[action*="/gio-hang/them"]');
      if (buyNowForm) await buyNowForm.evaluate(f => f.submit());
    }

    await page.waitForTimeout(500);
    await page.goto(BASE_URL + '/gio-hang', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(500);
    const shot4 = path.join(outDir, 'j1_4_cart.png');
    await page.screenshot({ path: shot4 });
    screenshots.push(shot4);
    console.log(`  📸 Đã chụp: ${shot4}`);

    // J1 - STEP 5: Chuyển tới Checkout & Đặt hàng COD
    console.log(`[J1.5] Đi tới Thanh toán và điền form đặt hàng COD...`);
    await page.goto(BASE_URL + '/thanh-toan', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(500);

    await page.fill('#customer_name', 'Nguyễn Văn Khách Test');
    await page.fill('#customer_phone', '0912345678');
    await page.fill('#customer_email', 'khachtest@example.com');
    await page.fill('#shipping_address', '123 Đường Cầu Giấy, Quan Hoa, Cầu Giấy, Hà Nội');
    await page.fill('#note', 'Giao giờ hành chính, gọi trước khi giao.');
    
    // Choose COD radio
    await page.check('input[value="cod"]');
    await page.waitForTimeout(300);

    console.log(`  Bấm Xác Nhận Đặt Hàng trong form thanh toán...`);
    await Promise.all([
      page.waitForNavigation({ url: '**/cam-on/**', timeout: 15000 }),
      page.click('form[action*="thanh-toan/xu-ly"] button[type="submit"]')
    ]);

    await page.waitForTimeout(500);
    const shot5 = path.join(outDir, 'j1_5_checkout_success.png');
    await page.screenshot({ path: shot5 });
    screenshots.push(shot5);
    console.log(`  📸 Đã chụp: ${shot5}`);

    // Extract Order Code from URL
    const url = page.url();
    const orderCodeMatch = url.match(/\/cam-on\/([A-Za-z0-9_-]+)/);
    const orderCode = orderCodeMatch ? orderCodeMatch[1] : null;
    console.log(`  👉 Mã đơn hàng vừa tạo thành công: ${orderCode}`);

    // J1 - STEP 6: Tra cứu đơn hàng
    console.log(`[J1.6] Tra cứu đơn hàng tại /kiem-tra-don-hang...`);
    await page.goto(BASE_URL + '/kiem-tra-don-hang', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(300);
    if (orderCode) {
      await page.fill('input[name="order_code"]', orderCode);
      await page.fill('input[name="customer_phone"]', '0912345678');
      await Promise.all([
        page.waitForNavigation({ timeout: 10000 }).catch(() => {}),
        page.click('form[action*="kiem-tra-don-hang"] button[type="submit"]')
      ]);
      await page.waitForTimeout(1000);
    }
    const shot6 = path.join(outDir, 'j1_6_order_tracking.png');
    await page.screenshot({ path: shot6 });
    screenshots.push(shot6);
    console.log(`  📸 Đã chụp: ${shot6}`);

    console.log(`✅ JOURNEY 1 [${mode.toUpperCase()}] HOÀN THÀNH TOÀN DIỆN!\n`);
  } catch (err) {
    console.error(`❌ Lỗi Journey 1 [${mode}]:`, err.message);
    throw err;
  } finally {
    await browser.close();
  }

  return screenshots;
}

if (process.argv[1].endsWith('journey1.mjs')) {
  (async () => {
    await runJourney1({ width: 1440, height: 900 }, 'desktop');
    await runJourney1({ width: 375, height: 812 }, 'mobile');
  })();
}
