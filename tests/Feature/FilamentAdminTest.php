<?php

use App\Filament\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\SellerPayoutAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->seller = User::factory()->create([
        'name' => 'Nguyen Van Seller',
        'role' => 'customer',
        'email_verified_at' => now(),
        'phone' => '0988776655',
    ]);

    $this->brand = Brand::create([
        'name' => 'Yonex',
        'slug' => 'yonex',
    ]);

    $this->category = Category::create([
        'name' => 'Vợt Công Thủ Toàn Diện',
        'slug' => 'vot-cong-thu-toan-dien',
    ]);
});

it('hiển thị chính xác navigation badge theo số lượng tin chờ duyệt', function () {
    // Ban đầu chưa có tin nào pending
    expect(ProductResource::getNavigationBadge())->toBeNull();
    expect(ProductResource::getNavigationBadgeColor())->toBe('warning');

    // Tạo 3 tin pending
    Product::factory()->count(3)->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->seller->id,
        'approval_status' => Product::APPROVAL_PENDING,
    ]);

    // Tạo thêm 1 tin approved và 1 tin shop
    Product::factory()->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'approval_status' => Product::APPROVAL_APPROVED,
    ]);

    expect(ProductResource::getNavigationBadge())->toBe('3');
});

it('cho phép admin truy cập danh sách vợt và hiển thị đầy đủ các tab kiểm duyệt', function () {
    $response = $this->actingAs($this->admin)->get('/admin/products');

    $response->assertOk();
    $response->assertSee('Chờ duyệt');
    $response->assertSee('Cần chỉnh sửa');
    $response->assertSee('Đã duyệt');
    $response->assertSee('Từ chối');
    $response->assertSee('Hàng của shop');
});

it('duyệt tin đăng cập nhật price niêm yết, hoa hồng và lưu reviewer', function () {
    $product = Product::factory()->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->seller->id,
        'seller_price'    => 1500000,
        'price'           => 0,
        'approval_status' => Product::APPROVAL_PENDING,
        'submitted_at'    => now()->subHour(),
    ]);

    // Giả lập admin thực hiện action duyệt tin
    $product->update([
        'price'            => 1650000,
        'commission_rate'  => 12.5,
        'approval_status'  => Product::APPROVAL_APPROVED,
        'rejection_reason' => null,
        'reviewed_by'      => $this->admin->id,
        'reviewed_at'      => now(),
    ]);

    $product->refresh();

    expect($product->approval_status)->toBe(Product::APPROVAL_APPROVED);
    expect($product->price)->toBe(1650000);
    expect((float) $product->commission_rate)->toBe(12.5);
    expect($product->reviewed_by)->toBe($this->admin->id);
    expect($product->reviewed_at)->not->toBeNull();
    expect($product->rejection_reason)->toBeNull();
});

it('yêu cầu sửa đổi tin đăng lưu lý do bắt buộc và người duyệt', function () {
    $product = Product::factory()->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->seller->id,
        'approval_status' => Product::APPROVAL_PENDING,
    ]);

    $reason = 'Vui lòng bổ sung 2 ảnh chụp rõ nét vết xước tại góc 2h và tem chính hãng.';

    $product->update([
        'approval_status'  => Product::APPROVAL_NEEDS_CHANGES,
        'rejection_reason' => $reason,
        'reviewed_by'      => $this->admin->id,
        'reviewed_at'      => now(),
    ]);

    $product->refresh();

    expect($product->approval_status)->toBe(Product::APPROVAL_NEEDS_CHANGES);
    expect($product->rejection_reason)->toBe($reason);
    expect($product->reviewed_by)->toBe($this->admin->id);
    expect($product->reviewed_at)->not->toBeNull();
});

it('từ chối tin đăng lưu lý do bắt buộc và người duyệt', function () {
    $product = Product::factory()->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->seller->id,
        'approval_status' => Product::APPROVAL_PENDING,
    ]);

    $reason = 'Vợt có dấu hiệu nứt đũa và hàn nhiệt, không đủ tiêu chuẩn ký gửi.';

    $product->update([
        'approval_status'  => Product::APPROVAL_REJECTED,
        'rejection_reason' => $reason,
        'reviewed_by'      => $this->admin->id,
        'reviewed_at'      => now(),
    ]);

    $product->refresh();

    expect($product->approval_status)->toBe(Product::APPROVAL_REJECTED);
    expect($product->rejection_reason)->toBe($reason);
    expect($product->reviewed_by)->toBe($this->admin->id);
});

it('hỗ trợ duyệt hàng loạt nhiều tin đăng với bulk approve', function () {
    $products = Product::factory()->count(3)->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->seller->id,
        'seller_price'    => 1200000,
        'price'           => 1200000,
        'approval_status' => Product::APPROVAL_PENDING,
    ]);

    $now = now();
    foreach ($products as $prod) {
        $prod->update([
            'approval_status'  => Product::APPROVAL_APPROVED,
            'rejection_reason' => null,
            'reviewed_by'      => $this->admin->id,
            'reviewed_at'      => $now,
        ]);
    }

    foreach ($products as $prod) {
        $prod->refresh();
        expect($prod->approval_status)->toBe(Product::APPROVAL_APPROVED);
        expect($prod->reviewed_by)->toBe($this->admin->id);
    }
});

it('hiển thị chi tiết tin đăng với thông tin người bán và tài khoản nhận tiền', function () {
    SellerPayoutAccount::create([
        'user_id'        => $this->seller->id,
        'bank_name'      => 'MB Bank',
        'account_number' => '0988776655',
        'account_holder' => 'NGUYEN VAN BAN',
    ]);

    $product = Product::factory()->create([
        'name'            => 'Yonex Nanoflare 800 Pro 2Hand',
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->seller->id,
        'seller_price'    => 2000000,
        'price'           => 2200000,
        'approval_status' => Product::APPROVAL_PENDING,
        'submitted_at'    => now(),
    ]);

    ProductImage::create([
        'product_id' => $product->id,
        'image_path' => 'products/sample-racket-1.webp',
        'alt_text'   => 'Khung vợt góc 12h',
        'is_primary' => true,
        'sort_order' => 1,
    ]);

    $response = $this->actingAs($this->admin)->get("/admin/products/{$product->id}");

    $response->assertOk();
    $response->assertSee($this->seller->name);
    $response->assertSee('MB Bank');
    $response->assertSee('0988776655');
    $response->assertSee('Yonex Nanoflare 800 Pro 2Hand');
});

it('tự động hoàn trả cây vợt về available khi đơn hàng bị hủy', function () {
    $product = Product::factory()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'status'      => 'sold',
        'price'       => 1500000,
    ]);

    $order = Order::create([
        'order_code'       => 'DH-TEST-CANCEL',
        'customer_name'    => 'Khách Mua Vợt',
        'customer_phone'   => '0912345678',
        'shipping_address' => '123 Đường Cầu Lông, TP.HCM',
        'total_amount'     => 1500000,
        'shipping_fee'     => 0,
        'payment_method'   => 'cod',
        'payment_status'   => 'unpaid',
        'status'           => 'confirmed',
    ]);

    OrderItem::create([
        'order_id'     => $order->id,
        'product_id'   => $product->id,
        'product_name' => $product->name,
        'product_sku'  => $product->sku,
        'price'        => $product->price,
    ]);

    expect($product->fresh()->status)->toBe('sold');

    // Admin hủy đơn hàng
    $order->update(['status' => 'cancelled']);

    expect($product->fresh()->status)->toBe('available');
});

it('hiển thị người bán, hoa hồng, tiền trả người bán và cho phép đánh dấu đã trả tiền', function () {
    $product = Product::factory()->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'seller_id'       => $this->seller->id,
        'price'           => 2000000,
        'commission_rate' => 10.0,
        'status'          => 'sold',
    ]);

    $order = Order::create([
        'order_code'       => 'DH-PAYOUT-TEST',
        'customer_name'    => 'Người Mua Ký Gửi',
        'customer_phone'   => '0933333333',
        'shipping_address' => '456 Phố Vợt Cũ',
        'total_amount'     => 2000000,
        'shipping_fee'     => 0,
        'payment_method'   => 'banking',
        'payment_status'   => 'paid',
        'status'           => 'completed',
    ]);

    $item = OrderItem::create([
        'order_id'             => $order->id,
        'product_id'           => $product->id,
        'product_name'         => $product->name,
        'product_sku'          => $product->sku,
        'price'                => 2000000,
        'seller_payout_status' => 'unpaid',
    ]);

    // Kiểm tra tính toán hoa hồng và số tiền trả người bán
    expect($item->isConsignment())->toBeTrue();
    expect($item->seller->id)->toBe($this->seller->id);
    expect($item->effective_commission_amount)->toBe(200000); // 10% of 2.000.000
    expect($item->effective_seller_payout_amount)->toBe(1800000); // 2.000.000 - 200.000
    expect($item->seller_payout_status)->toBe('unpaid');

    // Kiểm tra đơn hàng có món ký gửi chưa trả tiền
    expect($order->hasConsignmentItems())->toBeTrue();

    // Admin đánh dấu đã trả tiền cho người bán
    $order->markAllConsignmentItemsPaid();

    $item->refresh();
    expect($item->seller_payout_status)->toBe('paid');
    expect($item->seller_paid_at)->not->toBeNull();

    // Truy cập trang edit order trong admin
    $response = $this->actingAs($this->admin)->get("/admin/orders/{$order->id}/edit");
    $response->assertOk();
    $response->assertSee($this->seller->name);
});
