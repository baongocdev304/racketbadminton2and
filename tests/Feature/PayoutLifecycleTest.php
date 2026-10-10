<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerPayout;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

beforeEach(function () {
    auth()->logout();

    $this->sellerA = User::factory()->create([
        'name'              => 'Nguyễn Người Bán A',
        'email'             => 'seller_a@example.com',
        'role'              => 'customer',
        'email_verified_at' => now(),
        'phone'             => '0901111111',
    ]);

    $this->sellerB = User::factory()->create([
        'name'              => 'Trần Người Bán B',
        'email'             => 'seller_b@example.com',
        'role'              => 'customer',
        'email_verified_at' => now(),
        'phone'             => '0902222222',
    ]);

    $this->customer = User::factory()->create([
        'name'              => 'Khách Mua Hàng',
        'email'             => 'customer@example.com',
        'role'              => 'customer',
        'email_verified_at' => now(),
        'phone'             => '0903333333',
    ]);

    $this->admin = User::factory()->admin()->create([
        'name'  => 'Admin Sàn',
        'email' => 'admin@example.com',
    ]);

    $this->brand = Brand::create([
        'name'      => 'Yonex',
        'slug'      => 'yonex',
        'is_active' => true,
    ]);

    $this->category = Category::create([
        'name'      => 'Vợt Cũ',
        'slug'      => 'vot-cu',
        'is_active' => true,
    ]);
});

test('payout tính đúng gross, commission và payout_amount khi đơn completed', function () {
    $product = Product::factory()->create([
        'name'            => 'Yonex Astrox 88D Pro Ký Gửi',
        'slug'            => 'yonex-astrox-88d-pro-ky-gui',
        'sku'             => 'VOT-ASTROX-88D',
        'price'           => 3000000,
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->sellerA->id,
        'seller_price'    => 2700000,
        'commission_rate' => 10.00,
        'approval_status' => Product::APPROVAL_APPROVED,
        'status'          => 'available',
    ]);

    $order = Order::create([
        'order_code'       => 'ORD-TEST-001',
        'customer_name'    => 'Khách Test',
        'customer_phone'   => '0901234567',
        'shipping_address' => '123 Đường Test, Q1, TP.HCM',
        'total_amount'     => 3000000,
        'shipping_fee'     => 0,
        'payment_method'   => 'cod',
        'payment_status'   => 'unpaid',
        'status'           => 'pending',
    ]);

    $orderItem = OrderItem::create([
        'order_id'             => $order->id,
        'product_id'           => $product->id,
        'product_name'         => $product->name,
        'product_sku'          => $product->sku,
        'price'                => 3000000,
        'seller_payout_status' => 'unpaid',
        'commission_rate'      => 10.00,
        'commission_amount'    => 300000,
        'seller_payout_amount' => 2700000,
    ]);

    // Khi đơn hàng chuyển sang completed
    $order->update([
        'status'         => 'completed',
        'payment_status' => 'paid',
    ]);

    $payout = SellerPayout::where('order_item_id', $orderItem->id)->first();

    expect($payout)->not->toBeNull();
    expect($payout->seller_id)->toBe($this->sellerA->id);
    expect((float) $payout->gross_amount)->toBe(3000000.0);
    expect((float) $payout->commission_amount)->toBe(300000.0);
    expect((float) $payout->payout_amount)->toBe(2700000.0);
    expect($payout->status)->toBe('pending');
    expect($payout->payable_at)->toBeNull();
});

test('payout không thành payable trước hạn đổi trả RETURN_WINDOW_DAYS và thành payable khi qua hạn', function () {
    config(['shop.return_window_days' => 7]);

    $product = Product::factory()->create([
        'name'            => 'Lining Axforce 80 Ký Gửi',
        'slug'            => 'lining-axforce-80-ky-gui',
        'sku'             => 'VOT-AX80',
        'price'           => 2000000,
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->sellerA->id,
        'approval_status' => Product::APPROVAL_APPROVED,
        'status'          => 'sold',
    ]);

    $order = Order::create([
        'order_code'       => 'ORD-TEST-PAYABLE',
        'customer_name'    => 'Khách Mua',
        'customer_phone'   => '0901234567',
        'shipping_address' => 'Địa chỉ test',
        'total_amount'     => 2000000,
        'status'           => 'completed',
    ]);

    $orderItem = OrderItem::create([
        'order_id'             => $order->id,
        'product_id'           => $product->id,
        'product_name'         => $product->name,
        'product_sku'          => $product->sku,
        'price'                => 2000000,
        'commission_rate'      => 10.00,
        'commission_amount'    => 200000,
        'seller_payout_amount' => 1800000,
    ]);

    // Tạo payout mới tạo cách đây 3 ngày (chưa qua 7 ngày)
    $payout = SellerPayout::create([
        'seller_id'         => $this->sellerA->id,
        'order_item_id'     => $orderItem->id,
        'gross_amount'      => 2000000,
        'commission_amount' => 200000,
        'payout_amount'     => 1800000,
        'status'            => 'pending',
    ]);
    $payout->timestamps = false;
    $payout->created_at = now()->subDays(3);
    $payout->save();
    $payout->timestamps = true;

    // 1. Chạy command khi mới 3 ngày
    Artisan::call('payouts:promote-payable');

    $payout->refresh();
    expect($payout->status)->toBe('pending');
    expect($payout->payable_at)->toBeNull();

    // 2. Chuyển thời gian tạo thành 8 ngày trước (quá 7 ngày)
    $payout->timestamps = false;
    $payout->created_at = now()->subDays(8);
    $payout->save();
    $payout->timestamps = true;

    Artisan::call('payouts:promote-payable');

    $payout->refresh();
    expect($payout->status)->toBe('payable');
    expect($payout->payable_at)->not->toBeNull();
});

test('đổi trả hàng (returned) thì payout bị hủy và vợt trở về available', function () {
    $product = Product::factory()->create([
        'name'            => 'Victor Thruster K Ký Gửi',
        'slug'            => 'victor-thruster-k-ky-gui',
        'sku'             => 'VOT-TK-001',
        'price'           => 2500000,
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->sellerA->id,
        'approval_status' => Product::APPROVAL_APPROVED,
        'status'          => 'sold',
    ]);

    $order = Order::create([
        'order_code'       => 'ORD-RETURN-TEST',
        'customer_name'    => 'Khách Trả Hàng',
        'customer_phone'   => '0901234567',
        'shipping_address' => 'Địa chỉ test',
        'total_amount'     => 2500000,
        'status'           => 'completed',
    ]);

    $orderItem = OrderItem::create([
        'order_id'             => $order->id,
        'product_id'           => $product->id,
        'product_name'         => $product->name,
        'product_sku'          => $product->sku,
        'price'                => 2500000,
        'commission_rate'      => 10.00,
        'commission_amount'    => 250000,
        'seller_payout_amount' => 2250000,
    ]);

    $payout = SellerPayout::create([
        'seller_id'         => $this->sellerA->id,
        'order_item_id'     => $orderItem->id,
        'gross_amount'      => 2500000,
        'commission_amount' => 250000,
        'payout_amount'     => 2250000,
        'status'            => 'pending',
    ]);

    // Khách yêu cầu đổi trả và admin cập nhật sang returned
    $order->update(['status' => 'returned']);

    $payout->refresh();
    $product->refresh();

    expect($payout->status)->toBe('cancelled');
    expect($payout->note)->toContain('đổi trả');
    expect($product->status)->toBe('available');
});

test('vợt reserved mà đơn chưa được xác nhận sau 24 giờ thì tự trả về available', function () {
    $product = Product::factory()->create([
        'name'            => 'Vợt Giữ Chỗ Quá 24h',
        'slug'            => 'vot-giu-cho-qua-24h',
        'sku'             => 'VOT-RESERVED-EXPIRED',
        'price'           => 1500000,
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->sellerA->id,
        'approval_status' => Product::APPROVAL_APPROVED,
        'status'          => 'reserved',
    ]);

    $expiredOrder = Order::create([
        'order_code'       => 'ORD-EXPIRED-HOLD',
        'customer_name'    => 'Khách Đặt Giữ Chỗ',
        'customer_phone'   => '0901234567',
        'shipping_address' => 'Địa chỉ test',
        'total_amount'     => 1500000,
        'payment_method'   => 'banking',
        'status'           => 'pending',
    ]);
    $expiredOrder->timestamps = false;
    $expiredOrder->created_at = now()->subHours(25);
    $expiredOrder->save();
    $expiredOrder->timestamps = true;

    OrderItem::create([
        'order_id'     => $expiredOrder->id,
        'product_id'   => $product->id,
        'product_name' => $product->name,
        'product_sku'  => $product->sku,
        'price'        => 1500000,
    ]);

    // Tạo thêm 1 cây vợt khác mới giữ chỗ được 2 giờ (chưa quá 24h)
    $recentProduct = Product::factory()->create([
        'name'            => 'Vợt Mới Giữ Chỗ 2 Giờ',
        'slug'            => 'vot-moi-giu-cho-2-gio',
        'sku'             => 'VOT-RESERVED-RECENT',
        'price'           => 1800000,
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->sellerA->id,
        'approval_status' => Product::APPROVAL_APPROVED,
        'status'          => 'reserved',
    ]);

    $recentOrder = Order::create([
        'order_code'       => 'ORD-RECENT-HOLD',
        'customer_name'    => 'Khách Mới Đặt',
        'customer_phone'   => '0909999999',
        'shipping_address' => 'Địa chỉ test',
        'total_amount'     => 1800000,
        'payment_method'   => 'banking',
        'status'           => 'pending',
        'created_at'       => now()->subHours(2), // Chỉ mới 2 giờ
    ]);

    OrderItem::create([
        'order_id'     => $recentOrder->id,
        'product_id'   => $recentProduct->id,
        'product_name' => $recentProduct->name,
        'product_sku'  => $recentProduct->sku,
        'price'        => 1800000,
    ]);

    // Chạy scheduled command
    Artisan::call('orders:release-reserved');

    $product->refresh();
    $recentProduct->refresh();
    $expiredOrder->refresh();
    $recentOrder->refresh();

    // Vợt quá 24h đã được giải phóng
    expect($product->status)->toBe('available');
    expect($expiredOrder->status)->toBe('cancelled');

    // Vợt mới 2h vẫn được giữ nguyên
    expect($recentProduct->status)->toBe('reserved');
    expect($recentOrder->status)->toBe('pending');
});

test('người bán không xem được payout của người khác (Policy)', function () {
    $productA = Product::factory()->create([
        'name'            => 'Vợt của A',
        'slug'            => 'vot-cua-a',
        'sku'             => 'VOT-A',
        'price'           => 2000000,
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->sellerA->id,
        'approval_status' => Product::APPROVAL_APPROVED,
        'status'          => 'sold',
    ]);

    $order = Order::create([
        'order_code'       => 'ORD-SELLER-A',
        'customer_name'    => 'Khách Mua',
        'customer_phone'   => '0901234567',
        'shipping_address' => 'Địa chỉ test',
        'total_amount'     => 2000000,
        'status'           => 'completed',
    ]);

    $orderItemA = OrderItem::create([
        'order_id'             => $order->id,
        'product_id'           => $productA->id,
        'product_name'         => $productA->name,
        'product_sku'          => $productA->sku,
        'price'                => 2000000,
        'commission_rate'      => 10.00,
        'commission_amount'    => 200000,
        'seller_payout_amount' => 1800000,
    ]);

    $payoutA = SellerPayout::create([
        'seller_id'         => $this->sellerA->id,
        'order_item_id'     => $orderItemA->id,
        'gross_amount'      => 2000000,
        'commission_amount' => 200000,
        'payout_amount'     => 1800000,
        'status'            => 'pending',
    ]);

    // 1. Người bán B đăng nhập và cố truy cập chi tiết payout của người bán A -> Phải nhận mã 403
    $this->actingAs($this->sellerB)
        ->get("/nguoi-ban/doanh-thu/{$payoutA->id}")
        ->assertForbidden();

    // 2. Người bán B vào trang danh sách doanh thu của mình -> Không thấy payout của A
    $response = $this->actingAs($this->sellerB)
        ->get('/nguoi-ban/doanh-thu');

    $response->assertOk();
    $response->assertDontSee($productA->name);
    $response->assertDontSee('ORD-SELLER-A');

    // 3. Người bán A đăng nhập xem chính mình -> Thành công 200 OK
    $this->actingAs($this->sellerA)
        ->get("/nguoi-ban/doanh-thu/{$payoutA->id}")
        ->assertOk()
        ->assertJson([
            'id'           => $payoutA->id,
            'seller_id'    => $this->sellerA->id,
            'product_name' => $productA->name,
        ]);

    $this->actingAs($this->sellerA)
        ->get('/nguoi-ban/doanh-thu')
        ->assertOk()
        ->assertSee($productA->name)
        ->assertSee('ORD-SELLER-A');
});

test('khi kiểm hàng không đạt admin hủy đơn vợt gỡ khỏi web và người mua được hoàn tiền', function () {
    $product = Product::factory()->create([
        'name'            => 'Vợt Nghi Vấn Hàng Giả',
        'slug'            => 'vot-nghi-van-hang-gia',
        'sku'             => 'VOT-SUSPECT',
        'price'           => 2500000,
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->sellerA->id,
        'approval_status' => Product::APPROVAL_APPROVED,
        'status'          => 'sold',
    ]);

    $order = Order::create([
        'order_code'       => 'ORD-INSPECT-FAIL',
        'customer_name'    => 'Khách Mua Hàng',
        'customer_phone'   => '0901234567',
        'shipping_address' => 'Địa chỉ nhận',
        'total_amount'     => 2500000,
        'payment_status'   => 'paid',
        'status'           => 'received_at_shop',
    ]);

    OrderItem::create([
        'order_id'     => $order->id,
        'product_id'   => $product->id,
        'product_name' => $product->name,
        'product_sku'  => $product->sku,
        'price'        => 2500000,
    ]);

    // Admin kiểm định thất bại: hàng giả / sai mô tả
    $reason = 'Phát hiện phôi vợt fake 1:1, mã nón và gen vợt không chuẩn hãng.';
    $order->failInspection($reason);

    $order->refresh();
    $product->refresh();

    expect($order->status)->toBe('cancelled');
    expect($order->payment_status)->toBe('refunded');
    expect($order->note)->toContain($reason);

    // Vợt bị gỡ khỏi web: approval_status = rejected với lý do
    expect($product->approval_status)->toBe('rejected');
    expect($product->rejection_reason)->toBe($reason);

    // Kiểm tra catalog ngoài trang web không hiển thị cây vợt này
    $this->get('/danh-sach')
        ->assertDontSee($product->name);
});

test('đơn hàng chỉ chứa hàng của shop bỏ qua các bước kiểm định ký gửi', function () {
    $shopProduct = Product::factory()->create([
        'name'            => 'Vợt Do Shop Tự Nhập Mới',
        'slug'            => 'vot-do-shop-tu-nhap-moi',
        'sku'             => 'VOT-SHOP-001',
        'price'           => 1200000,
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => null, // Hàng của shop
        'approval_status' => Product::APPROVAL_APPROVED,
        'status'          => 'available',
    ]);

    $order = Order::create([
        'order_code'       => 'ORD-SHOP-ONLY',
        'customer_name'    => 'Khách Mua Vợt Shop',
        'customer_phone'   => '0901234567',
        'shipping_address' => 'Địa chỉ test',
        'total_amount'     => 1200000,
        'status'           => 'confirmed',
    ]);

    $item = OrderItem::create([
        'order_id'             => $order->id,
        'product_id'           => $shopProduct->id,
        'product_name'         => $shopProduct->name,
        'product_sku'          => $shopProduct->sku,
        'price'                => 1200000,
        'seller_payout_status' => 'not_applicable',
    ]);

    expect($order->isShopOnly())->toBeTrue();
    expect($order->hasConsignmentItems())->toBeFalse();

    // Đi thẳng từ confirmed sang shipping rồi completed
    $order->update(['status' => 'shipping']);
    expect($order->status)->toBe('shipping');

    $order->update(['status' => 'completed']);
    expect($order->status)->toBe('completed');

    // Không tạo bất kỳ seller_payout nào
    $payoutCount = SellerPayout::where('order_item_id', $item->id)->count();
    expect($payoutCount)->toBe(0);
});
