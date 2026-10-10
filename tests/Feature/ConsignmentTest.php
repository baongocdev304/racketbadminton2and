<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerPayoutAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seller = User::factory()->create([
        'name'  => 'Nguyễn Văn Bán Vợt',
        'email' => 'seller@example.com',
        'role'  => 'customer',
        'phone' => '0912345678',
    ]);

    $this->otherUser = User::factory()->create([
        'name'  => 'Trần Người Mua',
        'email' => 'buyer@example.com',
        'role'  => 'customer',
    ]);

    $this->admin = User::factory()->admin()->create([
        'email' => 'admin@example.com',
    ]);

    $this->brand = Brand::factory()->create(['name' => 'Yonex', 'slug' => 'yonex']);
    $this->category = Category::factory()->create(['name' => 'Vợt Chuyên Công', 'slug' => 'vot-chuyen-cong']);
});

it('chỉ hiển thị các cây vợt đã được duyệt (published) ở trang danh sách và tìm kiếm', function () {
    // 1. Tạo 1 cây vợt đã duyệt
    $approvedRacket = Product::factory()->create([
        'name'            => 'Vợt Yonex Approved 100ZZ',
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'approval_status' => Product::APPROVAL_APPROVED,
        'status'          => 'available',
    ]);

    // 2. Tạo các cây vợt chưa duyệt: pending, draft, rejected
    $pendingRacket = Product::factory()->create([
        'name'            => 'Vợt Yonex Pending Chờ Duyệt',
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'approval_status' => Product::APPROVAL_PENDING,
        'status'          => 'available',
    ]);

    $draftRacket = Product::factory()->create([
        'name'            => 'Vợt Yonex Draft Bản Nháp',
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'approval_status' => Product::APPROVAL_DRAFT,
        'status'          => 'available',
    ]);

    // Truy cập trang danh sách
    $responseIndex = $this->get(route('products.index'));
    $responseIndex->assertOk();
    $responseIndex->assertSee($approvedRacket->name);
    $responseIndex->assertDontSee($pendingRacket->name);
    $responseIndex->assertDontSee($draftRacket->name);

    // Truy cập tìm kiếm
    $responseSearch = $this->get(route('products.search', ['q' => 'Yonex']));
    $responseSearch->assertOk();
    $responseSearch->assertSee($approvedRacket->name);
    $responseSearch->assertDontSee($pendingRacket->name);
    $responseSearch->assertDontSee($draftRacket->name);
});

it('trả về lỗi 404 khi truy cập chi tiết tin chưa approved (trừ chủ tin và admin)', function () {
    $pendingRacket = Product::factory()->consignment($this->seller)->create([
        'name'            => 'Vợt Ký Gửi Chưa Duyệt',
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'approval_status' => Product::APPROVAL_PENDING,
    ]);

    // 1. Khách vãng lai xem -> 404
    $guestResponse = $this->get(route('products.show', ['slug' => $pendingRacket->slug]));
    $guestResponse->assertNotFound();

    // 2. Người dùng khác (không phải chủ tin) xem -> 404
    $otherUserResponse = $this->actingAs($this->otherUser)->get(route('products.show', ['slug' => $pendingRacket->slug]));
    $otherUserResponse->assertNotFound();

    // 3. Chính chủ tin (người bán) xem -> 200 OK
    $sellerResponse = $this->actingAs($this->seller)->get(route('products.show', ['slug' => $pendingRacket->slug]));
    $sellerResponse->assertOk();
    $sellerResponse->assertSee($pendingRacket->name);

    // 4. Admin xem -> 200 OK
    $adminResponse = $this->actingAs($this->admin)->get(route('products.show', ['slug' => $pendingRacket->slug]));
    $adminResponse->assertOk();
    $adminResponse->assertSee($pendingRacket->name);
});

it('chặn khách thêm cây vợt chưa approved vào giỏ hàng', function () {
    $pendingRacket = Product::factory()->consignment($this->seller)->create([
        'approval_status' => Product::APPROVAL_PENDING,
        'status'          => 'available',
    ]);

    $response = $this->post(route('cart.add'), [
        'product_id' => $pendingRacket->id,
    ]);

    // Không thêm được vào giỏ hàng và redirect về kèm thông báo lỗi
    $response->assertRedirect();
    $response->assertSessionHas('error');
    $this->assertEmpty(session('cart', []));
});

it('phân quyền ProductPolicy: người bán chỉ được sửa/xóa tin của mình và không được tự duyệt', function () {
    $sellerProduct = Product::factory()->consignment($this->seller)->create([
        'approval_status' => Product::APPROVAL_PENDING,
    ]);

    $otherSeller = User::factory()->create(['role' => 'customer']);
    $otherProduct = Product::factory()->consignment($otherSeller)->create([
        'approval_status' => Product::APPROVAL_PENDING,
    ]);

    // 1. Người bán được quyền update và delete tin của mình
    expect(Gate::forUser($this->seller)->allows('update', $sellerProduct))->toBeTrue();
    expect(Gate::forUser($this->seller)->allows('delete', $sellerProduct))->toBeTrue();

    // 2. Người bán KHÔNG được quyền update hoặc delete tin của người khác
    expect(Gate::forUser($this->seller)->allows('update', $otherProduct))->toBeFalse();
    expect(Gate::forUser($this->seller)->allows('delete', $otherProduct))->toBeFalse();

    // 3. Người bán KHÔNG được quyền tự duyệt tin (approve)
    expect(Gate::forUser($this->seller)->allows('approve', $sellerProduct))->toBeFalse();

    // 4. Admin có toàn quyền trên mọi sản phẩm
    expect(Gate::forUser($this->admin)->allows('update', $sellerProduct))->toBeTrue();
    expect(Gate::forUser($this->admin)->allows('delete', $sellerProduct))->toBeTrue();
    expect(Gate::forUser($this->admin)->allows('approve', $sellerProduct))->toBeTrue();
});

it('tự động chuyển trạng thái về pending khi người bán sửa trường quan trọng của tin đã approved', function () {
    // Tạo tin ký gửi đã được duyệt trước đó
    $product = Product::factory()->consignment($this->seller)->create([
        'approval_status' => Product::APPROVAL_APPROVED,
        'price'           => 3000000,
        'condition_grade' => 'A',
    ]);

    expect($product->fresh()->approval_status)->toBe(Product::APPROVAL_APPROVED);

    // Người bán đăng nhập và sửa giá bán từ 3.000.000đ xuống 2.800.000đ
    auth()->login($this->seller);

    $product->update([
        'price' => 2800000,
    ]);

    $freshProduct = $product->fresh();
    // Tự động chuyển về pending và xóa thông tin duyệt cũ
    expect($freshProduct->approval_status)->toBe(Product::APPROVAL_PENDING)
        ->and($freshProduct->submitted_at)->not->toBeNull()
        ->and($freshProduct->reviewed_by)->toBeNull();
});

it('không chuyển về pending khi admin sửa tin đã approved', function () {
    $product = Product::factory()->consignment($this->seller)->create([
        'approval_status' => Product::APPROVAL_APPROVED,
        'price'           => 3000000,
    ]);

    // Admin sửa giá sản phẩm
    auth()->login($this->admin);

    $product->update([
        'price' => 3100000,
    ]);

    // Vẫn giữ nguyên trạng thái approved
    expect($product->fresh()->approval_status)->toBe(Product::APPROVAL_APPROVED);
});

it('ngăn chặn người bán tự ý gán approval_status sang approved', function () {
    $product = Product::factory()->consignment($this->seller)->create([
        'approval_status' => Product::APPROVAL_PENDING,
    ]);

    // Người bán cố tình gửi cập nhật approval_status = approved
    auth()->login($this->seller);

    $product->update([
        'approval_status' => Product::APPROVAL_APPROVED,
    ]);

    // Trạng thái vẫn là pending
    expect($product->fresh()->approval_status)->toBe(Product::APPROVAL_PENDING);
});

it('quản lý tài khoản thanh toán seller_payout_accounts và tính hoa hồng ký gửi', function () {
    // 1. Tạo tài khoản ngân hàng nhận tiền cho người bán
    $payoutAccount = SellerPayoutAccount::create([
        'user_id'        => $this->seller->id,
        'bank_name'      => 'Vietcombank',
        'account_number' => '0071001234567',
        'account_holder' => 'NGUYEN VAN BAN VOT',
    ]);

    expect($this->seller->payoutAccount->id)->toBe($payoutAccount->id)
        ->and($payoutAccount->user->id)->toBe($this->seller->id);

    // 2. Tính tiền thực nhận của người bán: giá bán mong muốn 2.000.000đ, hoa hồng 10% -> thực nhận 1.800.000đ
    $product = Product::factory()->consignment($this->seller, 2000000)->create([
        'commission_rate' => 10.00,
    ]);

    expect($product->seller_payout_amount)->toBe(1800000.0);
});
