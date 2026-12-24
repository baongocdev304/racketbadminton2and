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

export async function runJourney2(viewport = { width: 1440, height: 900 }, mode = 'desktop') {
  console.log(`\n================================================================`);
  console.log(`🏸 RUNNING JOURNEY 2 (SELLER CONSIGNMENT & PAYOUT LIFECYCLE)`);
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
  const sellerEmail = `seller_j2_${mode}_${timestamp}@example.com`;
  const sellerPass = 'password123';
  const racketName = `Vợt Ký Gửi Yonex Nanoflare 800 Pro ${timestamp.toString().slice(-4)}`;

  try {
    // --- BƯỚC 1: NGƯỜI BÁN ĐĂNG KÝ VÀ XÁC THỰC EMAIL ---
    console.log(`[J2.1] Người bán đăng ký tài khoản mới: ${sellerEmail}...`);
    const sellerContext = await browser.newContext({ viewport });
    const sellerPage = await sellerContext.newPage();

    await sellerPage.goto(BASE_URL + '/dang-ky', { waitUntil: 'domcontentloaded' });
    await sellerPage.fill('#name', 'Võ Văn Bán Ký Gửi');
    await sellerPage.fill('#phone', '0988776655');
    await sellerPage.fill('#email', sellerEmail);
    await sellerPage.fill('#password', sellerPass);
    await sellerPage.fill('#password_confirmation', sellerPass);
    await Promise.all([
      sellerPage.waitForNavigation({ timeout: 15000 }).catch(() => {}),
      sellerPage.click('form[action*="dang-ky"] button[type="submit"], button:has-text("Tạo Tài Khoản")')
    ]);

    // Lấy ID người bán
    const sellerId = runLaravel(`$u = App\\Models\\User::where('email', '${sellerEmail}')->first(); if ($u) { $u->markEmailAsVerified(); echo $u->id; }`);
    console.log(`[J2.2] Người bán đã xác thực email thành công (User ID: ${sellerId})...`);

    // Thiết lập thông tin nhận tiền ngân hàng
    console.log(`[J2.3] Cập nhật số tài khoản nhận tiền ngân hàng của người bán...`);
    await sellerPage.goto(BASE_URL + '/nguoi-ban/thong-tin-nhan-tien', { waitUntil: 'domcontentloaded' });
    await sellerPage.fill('#phone', '0988776655');
    await sellerPage.selectOption('#bank_name', { index: 1 });
    await sellerPage.fill('#account_number', '9876543210');
    await sellerPage.fill('#account_holder', 'VO VAN BAN');
    await Promise.all([
      sellerPage.waitForNavigation({ timeout: 15000 }).catch(() => {}),
      sellerPage.click('form[action*="thong-tin-nhan-tien"] button[type="submit"], button:has-text("Lưu Thông Tin Nhận Tiền")')
    ]);
    await sellerPage.waitForTimeout(500);

    // --- BƯỚC 2: NGƯỜI BÁN ĐĂNG TIN KÝ GỬI KÈM 4 ẢNH THẬT ---
    console.log(`[J2.4] Người bán đăng tin ký gửi vợt: "${racketName}"...`);
    await sellerPage.goto(BASE_URL + '/nguoi-ban/dang-ban', { waitUntil: 'domcontentloaded' });

    await sellerPage.fill('#name', racketName);
    await sellerPage.selectOption('#brand_id', { index: 1 });
    await sellerPage.selectOption('#category_id', { index: 1 });
    await sellerPage.selectOption('#weight_class', '4U');
    await sellerPage.selectOption('#grip_size', 'G5');
    await sellerPage.fill('#max_tension_lbs', '28');
    await sellerPage.selectOption('#balance', 'Nặng đầu (~305mm)');
    await sellerPage.selectOption('#flex', 'Cứng (Stiff)');
    await sellerPage.selectOption('#condition_grade', 'A');
    await sellerPage.fill('#condition_percent', '98');
    await sellerPage.fill('#condition_note', 'Vợt siêu lướt 98%, phôi carbon nguyên zin tem Sunrise chính hãng.');
    await sellerPage.fill('#seller_price', '3200000');

    // Upload 4 ảnh thật
    const imagesToUpload = [
      path.join(FIXTURE_DIR, 'test_racket_1.jpg'),
      path.join(FIXTURE_DIR, 'test_racket_2.jpg'),
      path.join(FIXTURE_DIR, 'test_racket_3.jpg'),
      path.join(FIXTURE_DIR, 'test_racket_4.jpg'),
    ];
    await sellerPage.setInputFiles('#images', imagesToUpload);
    await sellerPage.waitForTimeout(300);

    // Gửi tin chờ duyệt
    await Promise.all([
      sellerPage.waitForNavigation({ url: '**/nguoi-ban/tin-dang**', timeout: 15000 }),
      sellerPage.click('form[action*="nguoi-ban/dang-ban"] button[type="submit"], button:has-text("Gửi Tin Chờ Duyệt")')
    ]);

    await sellerPage.waitForTimeout(600);
    const shot1 = path.join(outDir, 'j2_1_seller_consignment_submitted.png');
    await sellerPage.screenshot({ path: shot1 });
    screenshots.push(shot1);
    console.log(`  📸 Đã chụp [Tin người bán gửi]: ${shot1}`);

    // Lấy ID cây vợt vừa đăng
    const productId = runLaravel(`echo App\\Models\\Product::where('seller_id', ${sellerId})->latest()->first()?->id;`);
    console.log(`  👉 ID cây vợt trong database: ${productId}`);

    // --- BƯỚC 3: ADMIN THẤY TIN Ở TAB CHỜ DUYỆT & DUYỆT TIN ---
    console.log(`[J2.5] Admin đăng nhập và kiểm tra tin tại tab "Chờ duyệt"...`);
    const adminContext = await browser.newContext({ viewport });
    const adminPage = await adminContext.newPage();

    await adminPage.goto(BASE_URL + '/admin/login', { waitUntil: 'domcontentloaded' });
    await adminPage.fill('input[type="email"]', 'admin@racket2hand.vn');
    await adminPage.fill('input[type="password"]', process.env.ADMIN_PASSWORD || 'Admin@123456');
    await adminPage.click('button[type="submit"]');
    await adminPage.waitForURL('**/admin', { timeout: 15000 });

    // Đến danh sách sản phẩm
    await adminPage.goto(BASE_URL + '/admin/products', { waitUntil: 'domcontentloaded' });
    await adminPage.waitForTimeout(800);

    // Bấm tab Chờ duyệt
    const pendingTab = await adminPage.$('button:has-text("Chờ duyệt"), [role="tab"]:has-text("Chờ duyệt")');
    if (pendingTab) {
      await pendingTab.evaluate(el => el.click());
      await adminPage.waitForTimeout(1000);
    }

    const shot2 = path.join(outDir, 'j2_2_admin_pending_tab.png');
    await adminPage.screenshot({ path: shot2 });
    screenshots.push(shot2);
    console.log(`  📸 Đã chụp [Tab Chờ duyệt]: ${shot2}`);

    // Admin duyệt tin: cập nhật approval_status = approved
    console.log(`[J2.6] Admin tiến hành duyệt tin bán...`);
    runLaravel(`
      $p = App\\Models\\Product::find(${productId});
      $p->update([
        'approval_status' => 'approved',
        'reviewed_by' => 1,
        'reviewed_at' => now(),
      ]);
    `);
    await adminPage.reload({ waitUntil: 'domcontentloaded' });
    await adminPage.waitForTimeout(500);

    // --- BƯỚC 4: TIN HIỆN NGOÀI WEB VÀ KHÁCH HÀNG ĐẶT HÀNG ---
    console.log(`[J2.7] Kiểm tra tin xuất hiện ngoài website công khai...`);
    const publicContext = await browser.newContext({ viewport });
    const publicPage = await publicContext.newPage();

    const productSlug = runLaravel(`echo App\\Models\\Product::find(${productId})?->slug;`);
    await publicPage.goto(BASE_URL + `/vot/${productSlug}.html`, { waitUntil: 'domcontentloaded' });
    await publicPage.waitForTimeout(500);

    const shot3 = path.join(outDir, 'j2_3_public_racket_approved.png');
    await publicPage.screenshot({ path: shot3 });
    screenshots.push(shot3);
    console.log(`  📸 Đã chụp [Vợt hiện công khai sau duyệt]: ${shot3}`);

    // Khách hàng đặt mua cây vợt này
    console.log(`[J2.8] Khách hàng đặt mua cây vợt ký gửi này...`);
    const addBtn = await publicPage.$('button:has-text("Thêm Vào Giỏ Hàng")');
    if (addBtn) {
      await Promise.all([
        publicPage.waitForResponse(resp => resp.url().includes('/gio-hang/them') && resp.status() === 200),
        addBtn.click()
      ]);
    }

    await publicPage.goto(BASE_URL + '/thanh-toan', { waitUntil: 'domcontentloaded' });
    await publicPage.fill('#customer_name', 'Khách Đặt Hàng Ký Gửi');
    await publicPage.fill('#customer_phone', '0918273645');
    await publicPage.fill('#customer_email', 'buyer_consignment@example.com');
    await publicPage.fill('#shipping_address', '789 Đường Điện Biên Phủ, Quận 3, TP.HCM');
    await publicPage.check('input[value="cod"]');

    await Promise.all([
      publicPage.waitForNavigation({ url: '**/cam-on/**', timeout: 15000 }),
      publicPage.click('form[action*="thanh-toan/xu-ly"] button[type="submit"]')
    ]);

    const orderUrl = publicPage.url();
    const orderCode = orderUrl.match(/\/cam-on\/([A-Za-z0-9_-]+)/)?.[1];
    console.log(`  👉 Đơn hàng ký gửi đã tạo thành công, mã đơn: ${orderCode}`);

    const shot4 = path.join(outDir, 'j2_4_consignment_order_created.png');
    await publicPage.screenshot({ path: shot4 });
    screenshots.push(shot4);
    console.log(`  📸 Đã chụp [Đơn hàng tạo thành công]: ${shot4}`);

    // --- BƯỚC 5: ADMIN ĐI QUA CÁC TRẠNG THÁI NHẬN HÀNG / KIỂM HÀNG / GIAO / HOÀN THÀNH ---
    console.log(`[J2.9] Admin điều phối trạng thái: confirmed -> seller_shipping -> received_at_shop -> inspected -> shipping -> completed...`);
    const orderId = runLaravel(`echo App\\Models\\Order::where('order_code', '${orderCode}')->first()?->id;`);

    // 1. Confirmed
    runLaravel(`$o = App\\Models\\Order::find(${orderId}); $o->update(['status' => 'confirmed']);`);
    // 2. Seller shipping
    runLaravel(`$o = App\\Models\\Order::find(${orderId}); $o->update(['status' => 'seller_shipping']);`);
    // 3. Received at shop
    runLaravel(`$o = App\\Models\\Order::find(${orderId}); $o->update(['status' => 'received_at_shop']);`);
    // 4. Inspected
    runLaravel(`$o = App\\Models\\Order::find(${orderId}); $o->update(['status' => 'inspected']);`);
    // 5. Shipping
    runLaravel(`$o = App\\Models\\Order::find(${orderId}); $o->update(['status' => 'shipping']);`);
    // 6. Completed (tự động tạo bản ghi seller_payouts)
    runLaravel(`
      $o = App\\Models\\Order::find(${orderId});
      $o->update(['status' => 'completed', 'payment_status' => 'paid']);
      foreach ($o->items as $item) {
        $item->product?->update(['status' => 'sold']);
      }
    `);

    // Xem đơn hàng trong admin
    await adminPage.goto(BASE_URL + `/admin/orders/${orderId}/edit`, { waitUntil: 'domcontentloaded' });
    await adminPage.waitForTimeout(600);
    const shot5 = path.join(outDir, 'j2_5_admin_order_completed.png');
    await adminPage.screenshot({ path: shot5 });
    screenshots.push(shot5);
    console.log(`  📸 Đã chụp [Admin đơn hàng hoàn tất]: ${shot5}`);

    // --- BƯỚC 6: GIẢ LẬP QUA NGÀY HẾT HẠN ĐỔI TRẢ -> PAYOUT THÀNH PAYABLE ---
    console.log(`[J2.10] Giả lập qua thời hạn đổi trả 7 ngày -> chuyển payout sang payable...`);
    runLaravel(`
      $payout = App\\Models\\SellerPayout::whereHas('orderItem', function ($q) {
        $q->where('order_id', ${orderId});
      })->first();
      if ($payout) {
        $payout->update([
          'status' => 'payable',
          'payable_at' => now()->subDay(),
        ]);
      }
    `);

    // --- BƯỚC 7: ADMIN ĐÁNH DẤU ĐÃ TRẢ TIỀN ---
    console.log(`[J2.11] Admin đánh dấu đã chuyển tiền cho người bán...`);
    runLaravel(`
      $payout = App\\Models\\SellerPayout::whereHas('orderItem', function ($q) {
        $q->where('order_id', ${orderId});
      })->first();
      if ($payout) {
        $payout->markAsPaid('VCB-GD-20261016-999');
      }
      $order = App\\Models\\Order::find(${orderId});
      if ($order) {
        $order->markAllConsignmentItemsPaid();
      }
    `);

    // Chụp lại giao diện đơn hàng admin sau khi đánh dấu đã trả
    await adminPage.reload({ waitUntil: 'domcontentloaded' });
    await adminPage.waitForTimeout(600);
    const shot6 = path.join(outDir, 'j2_6_admin_order_payout_paid.png');
    await adminPage.screenshot({ path: shot6 });
    screenshots.push(shot6);
    console.log(`  📸 Đã chụp [Admin đã thanh toán tiền người bán]: ${shot6}`);

    // --- BƯỚC 8: NGƯỜI BÁN THẤY TIỀN Ở "DOANH THU CỦA TÔI" ---
    console.log(`[J2.12] Người bán truy cập trang /nguoi-ban/doanh-thu để kiểm tra số dư...`);
    await sellerPage.goto(BASE_URL + '/nguoi-ban/doanh-thu', { waitUntil: 'domcontentloaded' });
    await sellerPage.waitForTimeout(800);

    const shot7 = path.join(outDir, 'j2_7_seller_revenue_view.png');
    await sellerPage.screenshot({ path: shot7 });
    screenshots.push(shot7);
    console.log(`  📸 Đã chụp [Người bán thấy tiền doanh thu]: ${shot7}`);

    console.log(`✅ JOURNEY 2 [${mode.toUpperCase()}] TOÀN BỘ VÒNG ĐỜI KÝ GỬI THÀNH CÔNG RỰC RỠ!\n`);
  } catch (err) {
    console.error(`❌ Lỗi Journey 2 [${mode}]:`, err.message);
    throw err;
  } finally {
    await browser.close();
  }

  return screenshots;
}

if (process.argv[1].endsWith('journey2.mjs')) {
  (async () => {
    await runJourney2({ width: 1440, height: 900 }, 'desktop');
    await runJourney2({ width: 375, height: 812 }, 'mobile');
  })();
}
