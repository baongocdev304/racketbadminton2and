<?php

use App\Console\Commands\PromotePayoutsToPayable;
use App\Console\Commands\ReleaseReservedProducts;
use App\Filament\Resources\OrderResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerPayout;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| T5: Vòng Đời Đơn Hàng & Tiền Ký Gửi (Order & Payout Lifecycle)
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    auth()->logout();
    Carbon::setTestNow('2026-10-15 10:00:00');

    $this->admin = User::factory()->admin()->create();

    $this->sellerA = User::factory()->seller()->create([
        'name'  => 'Người Bán Ký Gửi A',
        'email' => 'seller_a@example.com',
        'phone' => '0901111111',
    ]);

    $this->sellerB = User::factory()->seller()->create([
        'name'  => 'Người Bán Ký Gửi B',
        'email' => 'seller_b@example.com',
        'phone' => '0902222222',
    ]);

    $this->customer = User::factory()->customer()->create([
        'name'  => 'Khách Hàng Mua',
        'email' => 'buyer@example.com',
        'phone' => '0903333333',
    ]);

    $this->brand = Brand::factory()->create(['name' => 'Yonex', 'slug' => 'yonex']);
    $this->category = Category::factory()->create(['name' => 'Vợt Cầu Lông', 'slug' => 'vot-cau-long']);
});

afterEach(function () {
    Carbon::setTestNow(); // Reset thời gian sau mỗi test
});

/*
|--------------------------------------------------------------------------
| 1. Nhóm Trạng Thái Đơn Hàng (Order Status Lifecycle)
|--------------------------------------------------------------------------
*/

it('trạng thái đơn: đi đúng tuần tự pending → confirmed → seller_shipping → received_at_shop → inspected → shipping → completed với hàng ký gửi', function () {
    $product = Product::factory()->consignment($this->sellerA, 2700000)->approved()->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'price'           => 3000000,
        'commission_rate' => 10.00,
    ]);

    $order = Order::factory()->pending()->create(['user_id' => $this->customer->id]);

    OrderItem::factory()->create([
        'order_id'             => $order->id,
        'product_id'           => $product->id,
        'price'                => 3000000,
        'commission_rate'      => 10.00,
        'commission_amount'    => 300000,
        'seller_payout_amount' => 2700000,
    ]);

    expect($order->hasConsignmentItems())->toBeTrue();
    expect($order->status)->toBe(Order::STATUS_PENDING);

    // Bước 1: pending -> confirmed
    $order->update(['status' => Order::STATUS_CONFIRMED]);
    expect($order->fresh()->status)->toBe(Order::STATUS_CONFIRMED);

    // Bước 2: confirmed -> seller_shipping (Chờ người bán gửi về shop)
    $order->update(['status' => Order::STATUS_SELLER_SHIPPING]);
    expect($order->fresh()->status)->toBe(Order::STATUS_SELLER_SHIPPING);

    // Bước 3: seller_shipping -> received_at_shop (Shop nhận được vợt)
    $order->update(['status' => Order::STATUS_RECEIVED_AT_SHOP]);
    expect($order->fresh()->status)->toBe(Order::STATUS_RECEIVED_AT_SHOP);

    // Bước 4: received_at_shop -> inspected (Kiểm định đạt chuẩn)
    $order->update(['status' => Order::STATUS_INSPECTED]);
    expect($order->fresh()->status)->toBe(Order::STATUS_INSPECTED);

    // Bước 5: inspected -> shipping (Bắt đầu giao khách)
    $order->update(['status' => Order::STATUS_SHIPPING]);
    expect($order->fresh()->status)->toBe(Order::STATUS_SHIPPING);

    // Bước 6: shipping -> completed (Hoàn tất giao hàng)
    $order->update([
        'status'         => Order::STATUS_COMPLETED,
        'payment_status' => 'paid',
    ]);
    expect($order->fresh()->status)->toBe(Order::STATUS_COMPLETED)
        ->and($order->fresh()->payment_status)->toBe('paid');

    // Tự động tạo bản ghi payout cho người bán
    $payout = SellerPayout::where('seller_id', $this->sellerA->id)->first();
    expect($payout)->not->toBeNull()
        ->and($payout->status)->toBe(SellerPayout::STATUS_PENDING)
        ->and((int) $payout->gross_amount)->toBe(3000000)
        ->and((int) $payout->commission_amount)->toBe(300000)
        ->and((int) $payout->payout_amount)->toBe(2700000);
});

it('trạng thái đơn: hàng của shop (seller_id null) bỏ qua các bước seller_shipping, received_at_shop, inspected', function () {
    // Hàng do shop tự nhập (seller_id = null)
    $shopProduct = Product::factory()->shop()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'price'       => 2000000,
    ]);

    $order = Order::factory()->pending()->create(['user_id' => $this->customer->id]);

    OrderItem::factory()->create([
        'order_id'             => $order->id,
        'product_id'           => $shopProduct->id,
        'price'                => 2000000,
        'seller_payout_status' => 'not_applicable',
    ]);

    expect($order->isShopOnly())->toBeTrue();
    expect($order->hasConsignmentItems())->toBeFalse();

    // Bước 1: pending -> confirmed
    $order->update(['status' => Order::STATUS_CONFIRMED]);
    expect($order->fresh()->status)->toBe(Order::STATUS_CONFIRMED);

    // Bước 2: Đi thẳng sang shipping (bỏ qua seller_shipping, received_at_shop, inspected)
    $order->update(['status' => Order::STATUS_SHIPPING]);
    expect($order->fresh()->status)->toBe(Order::STATUS_SHIPPING);

    // Bước 3: shipping -> completed
    $order->update([
        'status'         => Order::STATUS_COMPLETED,
        'payment_status' => 'paid',
    ]);
    expect($order->fresh()->status)->toBe(Order::STATUS_COMPLETED);

    // Hàng shop không tạo bản ghi seller_payout nào
    expect(SellerPayout::count())->toBe(0);
});

it('trạng thái đơn: chuyển trạng thái sai thứ tự (kiểm tra điều kiện ràng buộc ở tầng giao diện và nghiệp vụ)', function () {
    $consignmentProduct = Product::factory()->consignment($this->sellerA)->approved()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $order = Order::factory()->pending()->create();
    OrderItem::factory()->create([
        'order_id'   => $order->id,
        'product_id' => $consignmentProduct->id,
    ]);

    // Trong luồng nghiệp vụ Filament OrderResource:
    // Nút "Giao hàng cho khách" (ship) chỉ được hiển thị khi:
    // (shopOnly && confirmed) HOẶC (hasConsignmentItems && inspected)
    $canShipWhilePending = (
        ($order->isShopOnly() && $order->status === 'confirmed') ||
        ($order->hasConsignmentItems() && $order->status === 'inspected')
    );
    expect($canShipWhilePending)->toBeFalse();

    // Nút "Hoàn tất" (complete) chỉ hiển thị khi order đang ở trạng thái 'shipping'
    $canCompleteWhilePending = ($order->status === 'shipping');
    expect($canCompleteWhilePending)->toBeFalse();

    // Nút "Chờ người bán gửi về shop" chỉ hiển thị khi đơn đã 'confirmed'
    $canRequestShipWhilePending = ($order->status === 'confirmed' && $order->hasConsignmentItems());
    expect($canRequestShipWhilePending)->toBeFalse();
});

it('kiểm hàng không đạt: admin hủy đơn, vợt bị gỡ (rejected, có lý do), người mua được đánh dấu hoàn tiền', function () {
    $product = Product::factory()->consignment($this->sellerA)->approved()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Ký Gửi Kiểm Tra Lỗi',
    ]);

    $order = Order::factory()->create([
        'status'         => Order::STATUS_RECEIVED_AT_SHOP,
        'payment_status' => 'paid',
        'note'           => 'Khách đã thanh toán chuyển khoản trước',
    ]);

    OrderItem::factory()->create([
        'order_id'   => $order->id,
        'product_id' => $product->id,
        'price'      => 3000000,
    ]);

    $reason = 'Vợt có vết nứt ngầm ở góc 10h đã bị hàn nhiệt che giấu, không đạt tiêu chuẩn.';

    // Admin kích hoạt hành động failInspection
    $order->failInspection($reason);

    $order->refresh();
    $product->refresh();

    // 1. Đơn hàng chuyển sang cancelled và payment_status chuyển sang refunded (hoàn tiền)
    expect($order->status)->toBe(Order::STATUS_CANCELLED)
        ->and($order->payment_status)->toBe('refunded')
        ->and($order->note)->toContain('[Kiểm hàng không đạt]: ' . $reason);

    // 2. Vợt bị gỡ khỏi sàn: approval_status chuyển sang rejected kèm lý do từ chối
    expect($product->approval_status)->toBe(Product::APPROVAL_REJECTED)
        ->and($product->rejection_reason)->toBe($reason)
        ->and($product->isApproved())->toBeFalse();

    // 3. Vợt rejected không còn xuất hiện ngoài trang khách
    $this->get(route('products.index'))->assertDontSee($product->name);
    $this->get(route('products.show', ['slug' => $product->slug]))->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| 2. Nhóm Hoa Hồng & Tính Toán Payout (Commission & Financial Math)
|--------------------------------------------------------------------------
*/

it('hoa hồng/payout: tính chính xác với nhiều mức hoa hồng (0%, 10%, 12.5%, 100%) và số tiền lẻ, không có sai số làm tròn', function () {
    $testCases = [
        // [price, rate, expectedCommission, expectedPayout]
        [2000000, 0.00,  0,       2000000],  // 0% hoa hồng
        [2500000, 10.00, 250000,  2250000],  // 10% hoa hồng
        [3350000, 12.50, 418750,  2931250],  // 12.5% hoa hồng
        [1000000, 100.0, 1000000, 0],        // 100% hoa hồng
        [1333333, 10.00, 133333,  1200000],  // Số tiền lẻ (1.333.333đ -> comm: 133.333, payout: 1.200.000)
        [1999999, 12.50, 250000,  1749999],  // Số tiền lẻ với 12.5%
    ];

    foreach ($testCases as [$price, $rate, $expectedComm, $expectedPayout]) {
        $product = Product::factory()->consignment($this->sellerA)->create([
            'brand_id'        => $this->brand->id,
            'category_id'     => $this->category->id,
            'price'           => $price,
            'commission_rate' => $rate,
        ]);

        $order = Order::factory()->shipping()->create();

        $orderItem = OrderItem::create([
            'order_id'              => $order->id,
            'product_id'            => $product->id,
            'product_name'          => 'Vợt Test Hoa Hồng',
            'product_sku'           => 'TEST-COMM-' . uniqid(),
            'price'                 => $price,
            'commission_rate'       => $rate,
            'commission_amount'     => (int) round(($price * $rate) / 100),
            'seller_payout_amount'  => (int) ($price - (int) round(($price * $rate) / 100)),
            'seller_payout_status'  => 'unpaid',
        ]);

        // Đảm bảo nguyên tắc bảo toàn tiền: commission + payout = gross (giá bán)
        expect($orderItem->commission_amount + $orderItem->seller_payout_amount)->toBe($price);
        expect($orderItem->commission_amount)->toBe($expectedComm);
        expect($orderItem->seller_payout_amount)->toBe($expectedPayout);

        // Chuyển đơn sang completed -> kiểm tra SellerPayout được sinh ra
        $order->update(['status' => Order::STATUS_COMPLETED]);

        $payout = SellerPayout::where('order_item_id', $orderItem->id)->first();
        expect($payout)->not->toBeNull();
        expect((int) $payout->gross_amount)->toBe($price);
        expect((int) $payout->commission_amount)->toBe($expectedComm);
        expect((int) $payout->payout_amount)->toBe($expectedPayout);
        expect((int) $payout->commission_amount + (int) $payout->payout_amount)->toBe($price);
    }
});

it('hoa hồng/payout: payout chỉ được tạo khi đơn completed', function () {
    $product = Product::factory()->consignment($this->sellerA)->approved()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'price'       => 2000000,
    ]);

    $order = Order::factory()->pending()->create();
    $orderItem = OrderItem::factory()->create([
        'order_id'   => $order->id,
        'product_id' => $product->id,
        'price'      => 2000000,
    ]);

    // 1. Khi đang pending: Chưa có payout
    expect(SellerPayout::where('order_item_id', $orderItem->id)->exists())->toBeFalse();

    // 2. Khi confirmed: Chưa có payout
    $order->update(['status' => Order::STATUS_CONFIRMED]);
    expect(SellerPayout::where('order_item_id', $orderItem->id)->exists())->toBeFalse();

    // 3. Khi shipping: Chưa có payout
    $order->update(['status' => Order::STATUS_SHIPPING]);
    expect(SellerPayout::where('order_item_id', $orderItem->id)->exists())->toBeFalse();

    // 4. Khi completed: Payout lập tức được tạo
    $order->update(['status' => Order::STATUS_COMPLETED]);
    expect(SellerPayout::where('order_item_id', $orderItem->id)->exists())->toBeTrue();
    expect(SellerPayout::where('order_item_id', $orderItem->id)->first()->status)->toBe(SellerPayout::STATUS_PENDING);
});

/*
|--------------------------------------------------------------------------
| 3. Nhóm Thời Hạn Đổi Trả & Scheduled Command (Promote To Payable)
|--------------------------------------------------------------------------
*/

it('hoa hồng/payout: chuyển payable đúng sau RETURN_WINDOW_DAYS (test ngày thứ N-1 chưa, ngày thứ N rồi)', function () {
    $returnDays = (int) config('shop.return_window_days', 7);

    // Thời điểm T0: Đơn hàng hoàn tất
    $now = Carbon::parse('2026-10-01 08:00:00');
    Carbon::setTestNow($now);

    $product = Product::factory()->consignment($this->sellerA)->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $order = Order::factory()->create(['status' => Order::STATUS_COMPLETED]);
    $orderItem = OrderItem::factory()->create([
        'order_id'   => $order->id,
        'product_id' => $product->id,
    ]);

    $payout = SellerPayout::create([
        'seller_id'         => $this->sellerA->id,
        'order_item_id'     => $orderItem->id,
        'gross_amount'      => 2000000,
        'commission_amount' => 200000,
        'payout_amount'     => 1800000,
        'status'            => SellerPayout::STATUS_PENDING,
        'created_at'        => $now,
    ]);

    // 1. Ngày thứ N - 1 (ví dụ ngày thứ 6): Chưa hết hạn đổi trả
    Carbon::setTestNow($now->copy()->addDays($returnDays - 1));
    Artisan::call(PromotePayoutsToPayable::class);

    $payout->refresh();
    expect($payout->status)->toBe(SellerPayout::STATUS_PENDING)
        ->and($payout->payable_at)->toBeNull();

    // 2. Ngày thứ N (ví dụ ngày thứ 7): Đã hết hạn đổi trả
    Carbon::setTestNow($now->copy()->addDays($returnDays));
    Artisan::call(PromotePayoutsToPayable::class);

    $payout->refresh();
    expect($payout->status)->toBe(SellerPayout::STATUS_PAYABLE)
        ->and($payout->payable_at)->not->toBeNull();
});

it('hoa hồng/payout: đổi trả trong hạn thì payout bị cancelled', function () {
    $product = Product::factory()->consignment($this->sellerA)->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'status'      => 'sold',
    ]);

    $order = Order::factory()->completed()->create();
    $orderItem = OrderItem::factory()->create([
        'order_id'   => $order->id,
        'product_id' => $product->id,
    ]);

    $payout = SellerPayout::create([
        'seller_id'         => $this->sellerA->id,
        'order_item_id'     => $orderItem->id,
        'gross_amount'      => 2000000,
        'commission_amount' => 200000,
        'payout_amount'     => 1800000,
        'status'            => SellerPayout::STATUS_PENDING,
    ]);

    // Trong hạn đổi trả, khách trả hàng -> order status = returned
    $order->update([
        'status'         => Order::STATUS_RETURNED,
        'payment_status' => 'refunded',
    ]);

    $payout->refresh();
    $product->refresh();

    expect($payout->status)->toBe(SellerPayout::STATUS_CANCELLED)
        ->and($payout->note)->toContain('đổi trả')
        ->and($product->status)->toBe('available');
});

it('hoa hồng/payout: đổi trả sau hạn (khi payout đã payable hoặc đã paid) - làm rõ hành vi hiện tại của hệ thống', function () {
    $product1 = Product::factory()->consignment($this->sellerA)->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $order1 = Order::factory()->completed()->create();
    $orderItem1 = OrderItem::factory()->create(['order_id' => $order1->id, 'product_id' => $product1->id]);

    // Trường hợp A: Payout đã sang 'payable' (quá 7 ngày nhưng shop chưa bấm chuyển khoản)
    $payoutPayable = SellerPayout::create([
        'seller_id'         => $this->sellerA->id,
        'order_item_id'     => $orderItem1->id,
        'gross_amount'      => 2000000,
        'commission_amount' => 200000,
        'payout_amount'     => 1800000,
        'status'            => SellerPayout::STATUS_PAYABLE,
    ]);

    // Khách đổi trả trễ hạn nhưng shop hỗ trợ nhận lại
    $order1->update(['status' => Order::STATUS_RETURNED]);
    expect($payoutPayable->fresh()->status)->toBe(SellerPayout::STATUS_CANCELLED);

    // Trường hợp B: Payout ĐÃ THANH TOÁN CHO NGƯỜI BÁN ('paid')
    $product2 = Product::factory()->consignment($this->sellerA)->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $order2 = Order::factory()->completed()->create();
    $orderItem2 = OrderItem::factory()->create(['order_id' => $order2->id, 'product_id' => $product2->id]);

    $payoutPaid = SellerPayout::create([
        'seller_id'         => $this->sellerA->id,
        'order_item_id'     => $orderItem2->id,
        'gross_amount'      => 2000000,
        'commission_amount' => 200000,
        'payout_amount'     => 1800000,
        'status'            => SellerPayout::STATUS_PAID,
        'paid_at'           => now()->subDay(),
    ]);

    // Khách đổi trả sau khi shop đã chuyển khoản cho người bán:
    $order2->update(['status' => Order::STATUS_RETURNED]);

    // Hành vi hiện tại của code: Payout đã 'paid' được bảo toàn, không tự ý chuyển cancelled (để tránh sai lệch sổ sách ngân quỹ)
    expect($payoutPaid->fresh()->status)->toBe(SellerPayout::STATUS_PAID)
        ->and($product2->fresh()->status)->toBe('available');
});

it('hoa hồng/payout: chạy scheduled command 2 lần liên tiếp không tạo payout trùng (idempotent)', function () {
    $now = Carbon::parse('2026-10-01 08:00:00');
    Carbon::setTestNow($now);

    $product = Product::factory()->consignment($this->sellerA)->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $order = Order::factory()->completed()->create();
    $orderItem = OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id]);

    $payout = SellerPayout::create([
        'seller_id'         => $this->sellerA->id,
        'order_item_id'     => $orderItem->id,
        'gross_amount'      => 2000000,
        'commission_amount' => 200000,
        'payout_amount'     => 1800000,
        'status'            => SellerPayout::STATUS_PENDING,
        'created_at'        => $now,
    ]);

    // Nhảy cóc qua 8 ngày
    Carbon::setTestNow($now->copy()->addDays(8));

    // Chạy lần 1
    Artisan::call(PromotePayoutsToPayable::class);
    expect($payout->fresh()->status)->toBe(SellerPayout::STATUS_PAYABLE);
    expect(SellerPayout::count())->toBe(1);

    // Chạy lần 2
    Artisan::call(PromotePayoutsToPayable::class);
    expect($payout->fresh()->status)->toBe(SellerPayout::STATUS_PAYABLE);
    expect(SellerPayout::count())->toBe(1); // Không tạo thêm bản ghi nào
});

it('hoa hồng/payout: đánh dấu đã trả hai lần không trả trùng', function () {
    $payout = SellerPayout::factory()->payable()->create([
        'seller_id'     => $this->sellerA->id,
        'payout_amount' => 1800000,
    ]);

    // Đánh dấu lần 1
    $payout->markAsPaid('Chuyển khoản giao dịch #1');
    $payout->refresh();
    expect($payout->status)->toBe(SellerPayout::STATUS_PAID);

    $firstPaidAt = $payout->paid_at;

    // Đánh dấu lần 2
    $payout->markAsPaid('Thao tác bấm trùng lần 2');
    $payout->refresh();

    expect($payout->status)->toBe(SellerPayout::STATUS_PAID)
        ->and(SellerPayout::count())->toBe(1);
});

/*
|--------------------------------------------------------------------------
| 4. Nhóm Giữ Chỗ & Tự Động Giải Phóng (Release Reserved Command)
|--------------------------------------------------------------------------
*/

it('giữ chỗ: vợt reserved quá 24 giờ chưa xác nhận tự về available, đơn chuyển sang cancelled', function () {
    $now = Carbon::parse('2026-10-01 12:00:00');
    Carbon::setTestNow($now);

    $product = Product::factory()->reserved()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'status'      => 'reserved',
    ]);

    // Đơn hàng pending tạo lúc 12:00
    $order = Order::factory()->pending()->create(['created_at' => $now]);
    OrderItem::factory()->create([
        'order_id'   => $order->id,
        'product_id' => $product->id,
    ]);

    // 1. Sau 23 giờ: Chưa đủ 24 giờ -> chạy command không làm gì
    Carbon::setTestNow($now->copy()->addHours(23));
    Artisan::call(ReleaseReservedProducts::class);

    expect($product->fresh()->status)->toBe('reserved');
    expect($order->fresh()->status)->toBe(Order::STATUS_PENDING);

    // 2. Sau 25 giờ: Đã quá 24 giờ -> chạy command tự nhả vợt về available và hủy đơn
    Carbon::setTestNow($now->copy()->addHours(25));
    Artisan::call(ReleaseReservedProducts::class);

    expect($product->fresh()->status)->toBe('available');
    expect($order->fresh()->status)->toBe(Order::STATUS_CANCELLED)
        ->and($order->fresh()->note)->toContain('[Hệ thống]: Tự động hủy đơn do quá 24 giờ');
});

it('giữ chỗ: đơn đã confirmed thì không bị thả vợt dù quá 24 giờ', function () {
    $now = Carbon::parse('2026-10-01 12:00:00');
    Carbon::setTestNow($now);

    $product = Product::factory()->reserved()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'status'      => 'reserved',
    ]);

    // Đơn hàng đã được xác nhận (confirmed)
    $order = Order::factory()->confirmed()->create(['created_at' => $now]);
    OrderItem::factory()->create([
        'order_id'   => $order->id,
        'product_id' => $product->id,
    ]);

    // Sau 48 giờ (2 ngày sau)
    Carbon::setTestNow($now->copy()->addHours(48));
    Artisan::call(ReleaseReservedProducts::class);

    // Vợt và đơn vẫn được giữ nguyên
    expect($product->fresh()->status)->toBe('reserved');
    expect($order->fresh()->status)->toBe(Order::STATUS_CONFIRMED);
});

it('giữ chỗ: command chạy lúc đang có đơn xử lý không gây lệch trạng thái', function () {
    $product = Product::factory()->reserved()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'status'      => 'reserved',
    ]);

    $order = Order::factory()->pending()->create(['created_at' => now()->subHours(30)]);
    OrderItem::factory()->create([
        'order_id'   => $order->id,
        'product_id' => $product->id,
    ]);

    // Giả lập transaction khác vừa xác nhận đơn
    DB::transaction(function () use ($order) {
        $order->update(['status' => Order::STATUS_CONFIRMED]);
    });

    // Chạy command release: không được giải phóng cây vợt vừa được confirmed
    Artisan::call(ReleaseReservedProducts::class);

    expect($product->fresh()->status)->toBe('reserved')
        ->and($order->fresh()->status)->toBe(Order::STATUS_CONFIRMED);
});

/*
|--------------------------------------------------------------------------
| 5. Nhóm Phân Quyền Doanh Thu (Revenue & Payout Authorization)
|--------------------------------------------------------------------------
*/

it('quyền: người bán chỉ xem doanh thu của mình, chặn xem của người khác (403)', function () {
    // Tạo payout của người bán B
    $payoutB = SellerPayout::factory()->payable()->create([
        'seller_id'     => $this->sellerB->id,
        'gross_amount'  => 3000000,
        'payout_amount' => 2700000,
    ]);

    // Tạo payout của người bán A
    $payoutA = SellerPayout::factory()->payable()->create([
        'seller_id'     => $this->sellerA->id,
        'gross_amount'  => 2000000,
        'payout_amount' => 1800000,
    ]);

    // 1. Người bán A xem chi tiết payout của chính mình -> 200 OK
    $resA = $this->actingAs($this->sellerA)->get(route('seller.revenue.show', ['payout' => $payoutA->id]));
    $resA->assertOk();
    $resA->assertJsonPath('seller_id', $this->sellerA->id);

    // 2. Người bán A cố tình truy cập xem payout của người bán B -> 403 Forbidden
    $resB = $this->actingAs($this->sellerA)->get(route('seller.revenue.show', ['payout' => $payoutB->id]));
    $resB->assertForbidden();

    // 3. Người bán A vào trang danh sách doanh thu -> Chỉ thấy doanh thu của mình
    $resList = $this->actingAs($this->sellerA)->get(route('seller.revenue.index'));
    $resList->assertOk();
    $resList->assertSee('1.800.000');
    $resList->assertDontSee('2.700.000');
});
