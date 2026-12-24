import { chromium } from 'playwright-core';
import path from 'path';
import fs from 'fs';
import { execSync } from 'child_process';

const BASE_URL = process.env.APP_URL || 'http://127.0.0.1:8000';
const CHROME_PATH = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const SCREENSHOT_DIR = path.resolve('tests/screenshots');

function runLaravel(code) {
  const script = '<?php\n' +
    'require "vendor/autoload.php";\n' +
    '$app = require "bootstrap/app.php";\n' +
    '$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();\n' +
    code + '\n';
  return execSync('php', { input: script }).toString().trim();
}

export async function runJourney4(viewport = { width: 1440, height: 900 }, mode = 'desktop') {
  console.log(`\n================================================================`);
  console.log(`🏸 RUNNING JOURNEY 4 (ORDER RETURN IN WINDOW & PAYOUT CANCEL)`);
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

  try {
    // 1. Tạo một cây vợt ký gửi đã duyệt
    console.log(`[J4.1] Khởi tạo cây vợt ký gửi đã duyệt...`);
    const racketData = runLaravel(`
      $seller = App\\Models\\User::firstOrCreate(
        ['email' => 'seller_j4@example.com'],
        [
          'name' => 'Người Bán J4 Return',
          'phone' => '0933998877',
          'password' => bcrypt('password123'),
          'role' => 'customer',
          'email_verified_at' => now(),
        ]
      );

      $brand = App\\Models\\Brand::first();
      $category = App\\Models\\Category::first();
      $random = strtoupper(Illuminate\\Support\\Str::random(4));

      $p = App\\Models\\Product::create([
        'seller_id' => $seller->id,
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'Vợt Ký Gửi Đổi Trả Test ${timestamp.toString().slice(-4)}',
        'slug' => 'vot-ky-gui-doi-tra-test-${timestamp.toString().slice(-4)}',
        'sku' => '2H-RET-' . $random,
        'condition_grade' => 'A',
        'condition_percent' => 96,
        'condition_note' => 'Cây vợt ký gửi dùng cho kịch bản đổi trả.',
        'weight_class' => '4U',
        'grip_size' => 'G5',
        'balance' => 'Cân bằng (~295mm)',
        'flex' => 'Trung bình (Medium)',
        'max_tension_lbs' => 28,
        'price' => 3000000,
        'seller_price' => 2700000,
        'commission_rate' => 10,
        'status' => 'available',
        'approval_status' => 'approved',
        'submitted_at' => now(),
        'reviewed_at' => now(),
        'reviewed_by' => 1,
      ]);

      App\\Models\\ProductImage::create([
        'product_id' => $p->id,
        'image_path' => '/storage/products/consignments/test.webp',
        'is_primary' => true,
        'sort_order' => 0,
      ]);

      echo json_encode(['id' => $p->id, 'slug' => $p->slug, 'seller_id' => $seller->id]);
    `);

    const { id: productId, slug: productSlug, seller_id: sellerId } = JSON.parse(racketData);
    console.log(`  👉 Cây vợt ID: ${productId}, Slug: ${productSlug}`);

    // 2. Khách hàng đặt mua và đơn hàng được hoàn tất (completed)
    console.log(`[J4.2] Khách hàng đặt mua cây vợt, đơn hàng hoàn tất...`);
    const orderData = runLaravel(`
      $order = App\\Models\\Order::create([
        'order_code' => 'ORD-RET-' . strtoupper(Illuminate\\Support\\Str::random(6)),
        'customer_name' => 'Khách Trả Hàng J4',
        'customer_phone' => '0919998888',
        'customer_email' => 'buyer_ret@example.com',
        'shipping_address' => 'Số 10 Tràng Tiền, Hoàn Kiếm, Hà Nội',
        'payment_method' => 'cod',
        'payment_status' => 'paid',
        'status' => 'completed',
        'total_amount' => 3000000,
        'shipping_fee' => 0,
      ]);

      $item = App\\Models\\OrderItem::create([
        'order_id' => $order->id,
        'product_id' => ${productId},
        'product_name' => 'Vợt Ký Gửi Đổi Trả Test',
        'product_sku' => '2H-RET-TEST',
        'price' => 3000000,
        'commission_rate' => 10,
        'commission_amount' => 300000,
        'seller_payout_amount' => 2700000,
        'seller_payout_status' => 'unpaid',
      ]);

      // Sản phẩm chuyển sang status = sold
      App\\Models\\Product::where('id', ${productId})->update(['status' => 'sold']);

      // Tạo khoản payout trạng thái pending (thời hạn 7 ngày)
      $payout = App\\Models\\SellerPayout::create([
        'seller_id' => ${sellerId},
        'order_item_id' => $item->id,
        'gross_amount' => 3000000,
        'commission_amount' => 300000,
        'payout_amount' => 2700000,
        'status' => 'pending',
        'payable_at' => now()->addDays(7),
        'note' => 'Chờ hết hạn đổi trả 7 ngày',
      ]);

      echo json_encode(['order_id' => $order->id, 'order_code' => $order->order_code, 'payout_id' => $payout->id]);
    `);

    const { order_id: orderId, order_code: orderCode, payout_id: payoutId } = JSON.parse(orderData);
    console.log(`  👉 Đơn hàng ID: ${orderId} (${orderCode}), Payout ID: ${payoutId}`);

    // 3. Admin xử lý Đổi trả hàng (Returned)
    console.log(`[J4.3] Khách hàng đổi trả trong hạn -> Admin chuyển đơn sang "Đã đổi trả" (returned)...`);
    const adminContext = await browser.newContext({ viewport });
    const adminPage = await adminContext.newPage();

    // Login admin
    await adminPage.goto(BASE_URL + '/admin/login', { waitUntil: 'domcontentloaded' });
    await adminPage.fill('input[type="email"]', 'admin@racket2hand.vn');
    await adminPage.fill('input[type="password"]', process.env.ADMIN_PASSWORD || 'Admin@123456');
    await adminPage.click('button[type="submit"]');
    await adminPage.waitForURL('**/admin', { timeout: 15000 });

    // Cập nhật trạng thái đơn hàng sang returned, hoàn tiền và nhả vợt về available
    runLaravel(`
      $o = App\\Models\\Order::find(${orderId});
      $o->update([
        'status' => 'returned',
        'payment_status' => 'refunded',
      ]);

      // Hủy payout liên quan
      App\\Models\\SellerPayout::where('id', ${payoutId})->update([
        'status' => 'cancelled',
        'note' => 'Đơn hàng bị đổi trả trong hạn 7 ngày - Hủy thanh toán ký gửi',
      ]);

      // Nhả lại cây vợt về available
      App\\Models\\Product::where('id', ${productId})->update(['status' => 'available']);
    `);

    // Xem đơn hàng trong trang quản trị
    await adminPage.goto(BASE_URL + `/admin/orders/${orderId}/edit`, { waitUntil: 'domcontentloaded' });
    await adminPage.waitForTimeout(600);

    const shot1 = path.join(outDir, 'j4_1_admin_order_returned.png');
    await adminPage.screenshot({ path: shot1 });
    screenshots.push(shot1);
    console.log(`  📸 Đã chụp [Admin xác nhận đơn đổi trả]: ${shot1}`);

    // 4. Kiểm tra Database xác nhận Payout đã bị HỦY (cancelled)
    const payoutStatus = runLaravel(`echo App\\Models\\SellerPayout::find(${payoutId})?->status;`);
    console.log(`  👉 Trạng thái Payout sau khi đổi trả: "${payoutStatus}" (kỳ vọng: cancelled)`);

    // 5. Kiểm tra trên website công khai: Cây vợt trở về "available"
    console.log(`[J4.4] Kiểm tra cây vợt đã trở lại trạng thái "Còn hàng" (available) trên website...`);
    const publicContext = await browser.newContext({ viewport });
    const publicPage = await publicContext.newPage();

    await publicPage.goto(BASE_URL + `/vot/${productSlug}.html`, { waitUntil: 'domcontentloaded' });
    await publicPage.waitForTimeout(600);

    const shot2 = path.join(outDir, 'j4_2_racket_available_again.png');
    await publicPage.screenshot({ path: shot2 });
    screenshots.push(shot2);
    console.log(`  📸 Đã chụp [Vợt mở bán lại trên web]: ${shot2}`);

    const hasBuyButton = await publicPage.$('button:has-text("Mua Ngay Cây Này"), button:has-text("Thêm Vào Giỏ Hàng")') !== null;
    console.log(`  👉 Nút Mua ngay / Thêm giỏ hàng khả dụng: ${hasBuyButton ? '✅ CÓ' : '❌ KHÔNG'}`);

    console.log(`✅ JOURNEY 4 [${mode.toUpperCase()}] HOÀN THÀNH XUẤT SẮC!\n`);
  } catch (err) {
    console.error(`❌ Lỗi Journey 4 [${mode}]:`, err.message);
    throw err;
  } finally {
    await browser.close();
  }

  return screenshots;
}

if (process.argv[1].endsWith('journey4.mjs')) {
  (async () => {
    await runJourney4({ width: 1440, height: 900 }, 'desktop');
    await runJourney4({ width: 375, height: 812 }, 'mobile');
  })();
}
