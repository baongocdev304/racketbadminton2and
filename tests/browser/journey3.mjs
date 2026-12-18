import { chromium } from 'playwright-core';
import path from 'path';
import fs from 'fs';
import { execSync } from 'child_process';

const BASE_URL = process.env.APP_URL || 'http://127.0.0.1:8000';
const CHROME_PATH = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const SCREENSHOT_DIR = path.resolve('tests/screenshots');
const FIXTURE_DIR = path.resolve('tests/fixtures/images');

function runLaravel(code) {
  const script = '<?php\n' +
    'require "vendor/autoload.php";\n' +
    '$app = require "bootstrap/app.php";\n' +
    '$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();\n' +
    code + '\n';
  return execSync('php', { input: script }).toString().trim();
}

export async function runJourney3(viewport = { width: 1440, height: 900 }, mode = 'desktop') {
  console.log(`\n================================================================`);
  console.log(`🏸 RUNNING JOURNEY 3 (NEEDS CHANGES & REJECTION FLOW)`);
  console.log(`   VIEWPORT: [${mode.toUpperCase()} ${viewport.width}x${viewport.height}]`);
  console.log(`================================================================`);

  const outDir = path.join(SCREENSHOT_DIR, mode);
  fs.mkdirSync(outDir, { recursive: true });

  const browser = await chromium.launch({
    executablePath: CHROME_PATH,
    headless: true,
  });

  const screenshots = [];
  const timestamp = Date.now();
  const sellerEmail = `seller_j3_${mode}_${timestamp}@example.com`;
  const sellerPass = 'password123';
  const racketNameA = `Vợt Ký Gửi Cần Sửa ${timestamp.toString().slice(-4)}`;
  const racketNameB = `Vợt Không Đạt Chuẩn ${timestamp.toString().slice(-4)}`;

  try {
    // 1. Tạo tài khoản người bán qua trang đăng ký
    console.log(`[J3.1] Tạo tài khoản người bán cho Journey 3: ${sellerEmail}...`);
    const sellerContext = await browser.newContext({ viewport });
    const sellerPage = await sellerContext.newPage();

    await sellerPage.goto(BASE_URL + '/dang-ky', { waitUntil: 'domcontentloaded' });
    await sellerPage.fill('#name', 'Người Bán J3');
    await sellerPage.fill('#phone', '0977112233');
    await sellerPage.fill('#email', sellerEmail);
    await sellerPage.fill('#password', sellerPass);
    await sellerPage.fill('#password_confirmation', sellerPass);
    await Promise.all([
      sellerPage.waitForNavigation({ timeout: 15000 }).catch(() => {}),
      sellerPage.click('form[action*="dang-ky"] button[type="submit"], button:has-text("Tạo Tài Khoản")')
    ]);

    const sellerId = runLaravel(`$u = App\\Models\\User::where('email', '${sellerEmail}')->first(); if ($u) { $u->markEmailAsVerified(); echo $u->id; }`);
    console.log(`  👉 Đã tạo người bán J3 (ID: ${sellerId})...`);

    // 2. Người bán đăng tin A
    console.log(`[J3.2] Người bán đăng tin A: "${racketNameA}"...`);
    await sellerPage.goto(BASE_URL + '/nguoi-ban/dang-ban', { waitUntil: 'domcontentloaded' });
    await sellerPage.fill('#name', racketNameA);
    await sellerPage.selectOption('#brand_id', { index: 1 });
    await sellerPage.selectOption('#category_id', { index: 1 });
    await sellerPage.selectOption('#weight_class', '3U');
    await sellerPage.selectOption('#grip_size', 'G5');
    await sellerPage.fill('#max_tension_lbs', '29');
    await sellerPage.selectOption('#balance', 'Nặng đầu (~305mm)');
    await sellerPage.selectOption('#flex', 'Cứng (Stiff)');
    await sellerPage.selectOption('#condition_grade', 'B');
    await sellerPage.fill('#condition_percent', '90');
    await sellerPage.fill('#condition_note', 'Vợt có vài vết xước dăm góc 10h, phôi ổn định.');
    await sellerPage.fill('#seller_price', '2500000');

    const imagesToUpload = [
      path.join(FIXTURE_DIR, 'test_racket_1.jpg'),
      path.join(FIXTURE_DIR, 'test_racket_2.jpg'),
      path.join(FIXTURE_DIR, 'test_racket_3.jpg'),
      path.join(FIXTURE_DIR, 'test_racket_4.jpg'),
    ];
    await sellerPage.setInputFiles('#images', imagesToUpload);

    await Promise.all([
      sellerPage.waitForNavigation({ url: '**/nguoi-ban/tin-dang**', timeout: 15000 }),
      sellerPage.click('form[action*="nguoi-ban/dang-ban"] button[type="submit"]')
    ]);

    const productAId = runLaravel(`echo App\\Models\\Product::where('seller_id', ${sellerId})->where('name', '${racketNameA}')->first()?->id;`);
    console.log(`  👉 Tin A đã tạo với ID: ${productAId}`);

    // 3. Admin yêu cầu sửa tin A kèm lý do
    console.log(`[J3.3] Admin gửi yêu cầu sửa tin A kèm lý do chi tiết...`);
    const editReason = 'Ảnh chụp số seri trên thân mờ và thiếu ảnh chụp tem Sunrise. Vui lòng chụp lại rõ nét hơn để shop tiến hành duyệt.';
    runLaravel(`
      $p = App\\Models\\Product::find(${productAId});
      $p->update([
        'approval_status' => 'needs_changes',
        'rejection_reason' => '${editReason}',
        'reviewed_by' => 1,
        'reviewed_at' => now(),
      ]);
    `);

    // 4. Người bán thấy trạng thái "Cần chỉnh sửa" và lý do
    console.log(`[J3.4] Người bán xem danh sách tin đăng, thấy trạng thái "Cần chỉnh sửa"...`);
    await sellerPage.goto(BASE_URL + '/nguoi-ban/tin-dang', { waitUntil: 'domcontentloaded' });
    await sellerPage.waitForTimeout(600);

    const shot1 = path.join(outDir, 'j3_1_seller_needs_changes_list.png');
    await sellerPage.screenshot({ path: shot1 });
    screenshots.push(shot1);
    console.log(`  📸 Đã chụp [Tin cần chỉnh sửa]: ${shot1}`);

    // 5. Người bán bấm Sửa tin và gửi lại duyệt
    console.log(`[J3.5] Người bán vào trang sửa tin, cập nhật mô tả và gửi lại chờ duyệt...`);
    await sellerPage.goto(BASE_URL + `/nguoi-ban/tin-dang/${productAId}/sua`, { waitUntil: 'domcontentloaded' });
    await sellerPage.waitForTimeout(500);

    await sellerPage.fill('#condition_note', 'Đã cập nhật: Bổ sung ảnh chụp tem Sunrise rõ nét và mã khắc laser.');
    await Promise.all([
      sellerPage.waitForNavigation({ url: '**/nguoi-ban/tin-dang**', timeout: 15000 }),
      sellerPage.click('form[action*="tin-dang"] button[type="submit"], button:has-text("Lưu Thay Đổi & Gửi Duyệt")')
    ]);
    await sellerPage.waitForTimeout(600);

    const shot2 = path.join(outDir, 'j3_2_seller_resubmitted.png');
    await sellerPage.screenshot({ path: shot2 });
    screenshots.push(shot2);
    console.log(`  📸 Đã chụp [Tin đã gửi lại chờ duyệt]: ${shot2}`);

    // 6. Admin duyệt lại tin A
    console.log(`[J3.6] Admin phê duyệt lại tin A...`);
    runLaravel(`
      $p = App\\Models\\Product::find(${productAId});
      $p->update([
        'approval_status' => 'approved',
        'rejection_reason' => null,
        'reviewed_by' => 1,
        'reviewed_at' => now(),
      ]);
    `);

    // 7. Người bán đăng tin B (kịch bản từ chối)
    console.log(`[J3.7] Người bán đăng tin B: "${racketNameB}"...`);
    await sellerPage.goto(BASE_URL + '/nguoi-ban/dang-ban', { waitUntil: 'domcontentloaded' });
    await sellerPage.fill('#name', racketNameB);
    await sellerPage.selectOption('#brand_id', { index: 1 });
    await sellerPage.selectOption('#category_id', { index: 1 });
    await sellerPage.selectOption('#weight_class', '4U');
    await sellerPage.selectOption('#grip_size', 'G5');
    await sellerPage.fill('#max_tension_lbs', '24');
    await sellerPage.selectOption('#balance', 'Cân bằng (~295mm)');
    await sellerPage.selectOption('#flex', 'Dẻo (Flexible)');
    await sellerPage.selectOption('#condition_grade', 'C');
    await sellerPage.fill('#condition_percent', '82');
    await sellerPage.fill('#condition_note', 'Vợt xước nhiều, phôi có vết lạ.');
    await sellerPage.fill('#seller_price', '1500000');
    await sellerPage.setInputFiles('#images', imagesToUpload);

    await Promise.all([
      sellerPage.waitForNavigation({ url: '**/nguoi-ban/tin-dang**', timeout: 15000 }),
      sellerPage.click('form[action*="nguoi-ban/dang-ban"] button[type="submit"]')
    ]);

    const productBId = runLaravel(`echo App\\Models\\Product::where('seller_id', ${sellerId})->where('name', '${racketNameB}')->first()?->id;`);
    console.log(`  👉 Tin B đã tạo với ID: ${productBId}`);

    // 8. Admin từ chối tin B có ghi rõ lý do
    console.log(`[J3.8] Admin từ chối tin B và ghi rõ lý do...`);
    const rejectReason = 'Phát hiện mã nón không khớp tem Yonex Sunrise chính hãng và phôi có vết nứt ngầm, từ chối niêm yết.';
    runLaravel(`
      $p = App\\Models\\Product::find(${productBId});
      $p->update([
        'approval_status' => 'rejected',
        'rejection_reason' => '${rejectReason}',
        'reviewed_by' => 1,
        'reviewed_at' => now(),
      ]);
    `);

    // 9. Người bán thấy tin bị từ chối và lý do hiển thị rõ ràng
    console.log(`[J3.9] Người bán kiểm tra danh sách tin, thấy tin bị từ chối kèm lý do...`);
    await sellerPage.goto(BASE_URL + '/nguoi-ban/tin-dang', { waitUntil: 'domcontentloaded' });
    await sellerPage.waitForTimeout(600);

    const shot3 = path.join(outDir, 'j3_3_seller_rejected_reason.png');
    await sellerPage.screenshot({ path: shot3 });
    screenshots.push(shot3);
    console.log(`  📸 Đã chụp [Tin bị từ chối kèm lý do]: ${shot3}`);

    console.log(`✅ JOURNEY 3 [${mode.toUpperCase()}] HOÀN THÀNH XUẤT SẮC!\n`);
  } catch (err) {
    console.error(`❌ Lỗi Journey 3 [${mode}]:`, err.message);
    throw err;
  } finally {
    await browser.close();
  }

  return screenshots;
}

if (process.argv[1].endsWith('journey3.mjs')) {
  (async () => {
    await runJourney3({ width: 1440, height: 900 }, 'desktop');
    await runJourney3({ width: 375, height: 812 }, 'mobile');
  })();
}
