<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\SellerPayout;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| T1: Kiểm tra toàn diện Môi trường Test, Factory và Helper
|--------------------------------------------------------------------------
*/

it('sử dụng cơ sở dữ liệu PostgreSQL racket_shop_test thật (không phải SQLite)', function () {
    $driver = DB::connection()->getDriverName();
    $dbName = DB::connection()->getDatabaseName();

    expect($driver)->toBe('pgsql')
        ->and($dbName)->toBe('racket_shop_test');
});

it('khởi tạo đầy đủ các state của UserFactory', function () {
    $admin = User::factory()->admin()->create();
    expect($admin->isAdmin())->toBeTrue()
        ->and($admin->role)->toBe('admin');

    $customer = User::factory()->customer()->create();
    expect($customer->isAdmin())->toBeFalse()
        ->and($customer->role)->toBe('customer');

    $seller = User::factory()->seller()->create();
    expect($seller->role)->toBe('customer')
        ->and($seller->phone)->not->toBeNull()
        ->and($seller->hasVerifiedEmail())->toBeTrue();
});

it('khởi tạo đầy đủ các state của ProductFactory theo yêu cầu', function () {
    $approved = Product::factory()->approved()->create();
    expect($approved->approval_status)->toBe(Product::APPROVAL_APPROVED)
        ->and($approved->rejection_reason)->toBeNull();

    $pending = Product::factory()->pending()->create();
    expect($pending->approval_status)->toBe(Product::APPROVAL_PENDING)
        ->and($pending->submitted_at)->not->toBeNull();

    $needsChanges = Product::factory()->needsChanges('Chụp lại tem')->create();
    expect($needsChanges->approval_status)->toBe(Product::APPROVAL_NEEDS_CHANGES)
        ->and($needsChanges->rejection_reason)->toBe('Chụp lại tem');

    $rejected = Product::factory()->rejected('Hàng lỗi khung')->create();
    expect($rejected->approval_status)->toBe(Product::APPROVAL_REJECTED)
        ->and($rejected->rejection_reason)->toBe('Hàng lỗi khung');

    $sold = Product::factory()->sold()->create();
    expect($sold->status)->toBe('sold');

    $reserved = Product::factory()->reserved()->create();
    expect($reserved->status)->toBe('reserved');
});

it('khởi tạo OrderFactory ở từng trạng thái đơn hàng', function () {
    $statuses = [
        'pending'          => Order::factory()->pending()->create(),
        'confirmed'        => Order::factory()->confirmed()->create(),
        'seller_shipping'  => Order::factory()->sellerShipping()->create(),
        'received_at_shop' => Order::factory()->receivedAtShop()->create(),
        'inspected'        => Order::factory()->inspected()->create(),
        'shipping'         => Order::factory()->shipping()->create(),
        'completed'        => Order::factory()->completed()->create(),
        'cancelled'        => Order::factory()->cancelled()->create(),
        'returned'         => Order::factory()->returned()->create(),
    ];

    foreach ($statuses as $expectedStatus => $order) {
        expect($order->status)->toBe($expectedStatus);
    }
});

it('khởi tạo SellerPayoutFactory ở từng trạng thái payout', function () {
    $pending = SellerPayout::factory()->pending()->create();
    expect($pending->status)->toBe(SellerPayout::STATUS_PENDING);

    $payable = SellerPayout::factory()->payable()->create();
    expect($payable->status)->toBe(SellerPayout::STATUS_PAYABLE)
        ->and($payable->payable_at)->not->toBeNull();

    $paid = SellerPayout::factory()->paid()->create();
    expect($paid->status)->toBe(SellerPayout::STATUS_PAID)
        ->and($paid->paid_at)->not->toBeNull();

    $cancelled = SellerPayout::factory()->cancelled('Lý do hủy đơn')->create();
    expect($cancelled->status)->toBe(SellerPayout::STATUS_CANCELLED)
        ->and($cancelled->note)->toBe('Lý do hủy đơn');
});

it('hoạt động trơn tru với các shared helper: loginAs, createCart, fakeAllServices', function () {
    fakeAllServices();

    // Test fakes
    Storage::disk('public')->put('test.txt', 'hello');
    expect(Storage::disk('public')->exists('test.txt'))->toBeTrue();

    // Test login helpers
    $admin = loginAsAdmin();
    expect(auth()->id())->toBe($admin->id);

    $seller = loginAsSeller();
    expect(auth()->id())->toBe($seller->id)
        ->and($seller->payoutAccount)->not->toBeNull();

    $customer = loginAsCustomer();
    expect(auth()->id())->toBe($customer->id);

    // Test createCart helper
    $product1 = Product::factory()->available()->create();
    $product2 = Product::factory()->available()->create();

    $cartIds = createCart([$product1, $product2]);
    expect(session('cart'))->toBe([$product1->id, $product2->id])
        ->and($cartIds)->toBe([$product1->id, $product2->id]);

    // Check DB cart_items sync for logged in user
    $this->assertDatabaseHas('cart_items', [
        'user_id'    => $customer->id,
        'product_id' => $product1->id,
    ]);
});
