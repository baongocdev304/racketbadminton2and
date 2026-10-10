<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Notifications\ProductApprovedNotification;
use App\Notifications\ProductNeedsChangesNotification;
use App\Notifications\ProductRejectedNotification;
use App\Notifications\ProductSoldNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    auth()->logout();
    Storage::fake('public');

    $this->seller = User::factory()->create([
        'name'              => 'Nguyễn Văn Người Bán',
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
        'name'              => 'Lê Khách Mua Hàng',
        'email'             => 'customer@example.com',
        'role'              => 'customer',
        'email_verified_at' => now(),
        'phone'             => '0903333333',
    ]);

    $this->admin = User::factory()->admin()->create([
        'name'  => 'Admin Quản Trị',
        'email' => 'admin@example.com',
    ]);

    $this->brand = Brand::create([
        'name'      => 'Yonex',
        'slug'      => 'yonex',
        'is_active' => true,
    ]);

    $this->category = Category::create([
        'name'      => 'Vợt Chuyên Công',
        'slug'      => 'vot-chuyen-cong',
        'is_active' => true,
    ]);
});

/*
|--------------------------------------------------------------------------
| 1. Kiểm thử Notification (Mail + Database qua Queue)
|--------------------------------------------------------------------------
*/

it('gửi ProductApprovedNotification qua mail và database khi tin được duyệt', function () {
    Mail::fake();

    $product = Product::factory()->consignment($this->seller)->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Yonex Astrox 88D Pro Ký Gửi',
        'approval_status' => Product::APPROVAL_PENDING,
        'price'           => 2500000,
        'commission_rate' => 10.0,
    ]);

    // Admin duyệt tin đăng
    $product->update([
        'approval_status'  => Product::APPROVAL_APPROVED,
        'reviewed_by'      => $this->admin->id,
        'reviewed_at'      => now(),
        'rejection_reason' => null,
    ]);

    // Kiểm tra lưu vào database notifications của người bán
    expect($this->seller->notifications()->count())->toBe(1);
    $notif = $this->seller->notifications()->first();
    expect($notif->data['type'])->toBe('product_approved');
    expect($notif->data['product_id'])->toBe($product->id);
    expect($notif->data['title'])->toBe('Tin đăng đã được duyệt thành công');

    // Kiểm tra cấu trúc email thông báo duyệt tin
    $mailMessage = (new ProductApprovedNotification($product))->toMail($this->seller);
    expect($mailMessage->subject)->toContain('đã được phê duyệt');
    expect($mailMessage->actionUrl)->toBe(route('products.show', $product->slug));
});

it('gửi ProductNeedsChangesNotification kèm lý do qua mail và database khi cần chỉnh sửa', function () {
    Mail::fake();

    $product = Product::factory()->consignment($this->seller)->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Yonex Nanoflare 700 Ký Gửi',
        'approval_status' => Product::APPROVAL_PENDING,
    ]);

    $reason = 'Ảnh chụp góc vành 12h bị mờ, vui lòng chụp bổ sung 2 ảnh rõ nét vết trầy.';

    // Admin yêu cầu chỉnh sửa kèm lý do
    $product->update([
        'approval_status'  => Product::APPROVAL_NEEDS_CHANGES,
        'rejection_reason' => $reason,
        'reviewed_by'      => $this->admin->id,
        'reviewed_at'      => now(),
    ]);

    // Kiểm tra database notification
    expect($this->seller->notifications()->count())->toBe(1);
    $notif = $this->seller->notifications()->first();
    expect($notif->data['type'])->toBe('product_needs_changes');
    expect($notif->data['rejection_reason'])->toBe($reason);
    expect($notif->data['title'])->toBe('Yêu cầu chỉnh sửa tin đăng');
});

it('gửi ProductRejectedNotification kèm lý do qua mail và database khi bị từ chối', function () {
    Mail::fake();

    $product = Product::factory()->consignment($this->seller)->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Lining Axforce 80 Ký Gửi',
        'approval_status' => Product::APPROVAL_PENDING,
    ]);

    $reason = 'Khung vợt có dấu hiệu hàn nhiệt và nứt carbon, không nhận ký gửi.';

    // Admin từ chối tin đăng kèm lý do
    $product->update([
        'approval_status'  => Product::APPROVAL_REJECTED,
        'rejection_reason' => $reason,
        'reviewed_by'      => $this->admin->id,
        'reviewed_at'      => now(),
    ]);

    // Kiểm tra database notification
    expect($this->seller->notifications()->count())->toBe(1);
    $notif = $this->seller->notifications()->first();
    expect($notif->data['type'])->toBe('product_rejected');
    expect($notif->data['rejection_reason'])->toBe($reason);
    expect($notif->data['title'])->toBe('Tin đăng bị từ chối');
});

it('gửi ProductSoldNotification qua mail và database khi cây vợt đã được bán thành công', function () {
    Mail::fake();

    $product = Product::factory()->consignment($this->seller)->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Victor Thruster K Ký Gửi',
        'approval_status' => Product::APPROVAL_APPROVED,
        'status'          => 'available',
        'seller_price'    => 3000000,
        'price'           => 3000000,
        'commission_rate' => 10.0,
    ]);

    // Khi cây vợt được chuyển sang trạng thái sold
    $product->update([
        'status' => 'sold',
    ]);

    // Kiểm tra database notification gửi người bán
    expect($this->seller->notifications()->count())->toBe(1);
    $notif = $this->seller->notifications()->first();
    expect($notif->data['type'])->toBe('product_sold');
    expect($notif->data['product_id'])->toBe($product->id);
    expect($notif->data['seller_payout_amount'])->toBe(2700000); // 3.000.000 - 10%
    expect($notif->data['title'])->toBe('Vợt ký gửi đã được bán thành công!');
});

/*
|--------------------------------------------------------------------------
| 2. Kịch bản 1: Tin pending không hiện ngoài trang khách và URL trả 404
|--------------------------------------------------------------------------
*/

it('kịch bản 1: tin pending không hiện ngoài danh sách khách và URL trả 404', function () {
    $pendingProduct = Product::factory()->consignment($this->seller)->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Vợt Chưa Duyệt Ẩn Khỏi Khách',
        'approval_status' => Product::APPROVAL_PENDING,
        'status'          => 'available',
    ]);

    // 1. Không xuất hiện trong trang danh mục khách
    $catalogResponse = $this->get(route('products.index'));
    $catalogResponse->assertOk();
    $catalogResponse->assertDontSee($pendingProduct->name);

    // 2. Khách vãng lai truy cập URL trực tiếp -> 404
    $guestResponse = $this->get(route('products.show', ['slug' => $pendingProduct->slug]));
    $guestResponse->assertNotFound();

    // 3. Khách hàng thông thường khác truy cập -> 404
    $otherCustomerResponse = $this->actingAs($this->customer)->get(route('products.show', ['slug' => $pendingProduct->slug]));
    $otherCustomerResponse->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| 3. Kịch bản 2: Admin duyệt thì hiển thị trên trang khách
|--------------------------------------------------------------------------
*/

it('kịch bản 2: admin duyệt thì tin đăng hiển thị công khai trên website', function () {
    $product = Product::factory()->consignment($this->seller)->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Vợt Sau Khi Được Duyệt Sẽ Hiện',
        'approval_status' => Product::APPROVAL_PENDING,
        'status'          => 'available',
        'price'           => 1800000,
    ]);

    // Admin duyệt tin đăng
    $product->update([
        'approval_status'  => Product::APPROVAL_APPROVED,
        'price'            => 1800000,
        'reviewed_by'      => $this->admin->id,
        'reviewed_at'      => now(),
        'rejection_reason' => null,
    ]);

    // 1. Hiển thị ở danh mục sản phẩm
    $catalogResponse = $this->get(route('products.index'));
    $catalogResponse->assertOk();
    $catalogResponse->assertSee($product->name);

    // 2. Khách vãng lai truy cập URL chi tiết -> 200 OK
    $showResponse = $this->get(route('products.show', ['slug' => $product->slug]));
    $showResponse->assertOk();
    $showResponse->assertSee($product->name);
});

/*
|--------------------------------------------------------------------------
| 4. Kịch bản 3: Từ chối hoặc yêu cầu sửa bắt buộc phải có lý do
|--------------------------------------------------------------------------
*/

it('kịch bản 3: từ chối hoặc yêu cầu sửa bắt buộc phải có lý do không được để trống', function () {
    $product = Product::factory()->consignment($this->seller)->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'approval_status' => Product::APPROVAL_PENDING,
    ]);

    // Cố tình từ chối nhưng để lý do null/rỗng -> Bị chặn bằng InvalidArgumentException
    expect(function () use ($product) {
        $product->update([
            'approval_status'  => Product::APPROVAL_REJECTED,
            'rejection_reason' => '',
        ]);
    })->toThrow(\InvalidArgumentException::class);

    // Cố tình yêu cầu sửa nhưng để lý do null -> Bị chặn
    expect(function () use ($product) {
        $product->update([
            'approval_status'  => Product::APPROVAL_NEEDS_CHANGES,
            'rejection_reason' => null,
        ]);
    })->toThrow(\InvalidArgumentException::class);

    // Có lý do hợp lệ -> Cập nhật thành công
    $product->update([
        'approval_status'  => Product::APPROVAL_REJECTED,
        'rejection_reason' => 'Không đủ tiêu chuẩn tiếp nhận ký gửi.',
        'reviewed_by'      => $this->admin->id,
        'reviewed_at'      => now(),
    ]);

    expect($product->fresh()->approval_status)->toBe(Product::APPROVAL_REJECTED)
        ->and($product->fresh()->rejection_reason)->toBe('Không đủ tiêu chuẩn tiếp nhận ký gửi.');
});

/*
|--------------------------------------------------------------------------
| 5. Kịch bản 4: Người bán sửa giá tin đã duyệt thì quay lại pending
|--------------------------------------------------------------------------
*/

it('kịch bản 4: người bán sửa giá tin đã duyệt thì tự động quay lại pending', function () {
    $product = Product::factory()->consignment($this->seller)->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'approval_status' => Product::APPROVAL_APPROVED,
        'seller_price'    => 2000000,
        'price'           => 2250000,
        'reviewed_by'     => $this->admin->id,
        'reviewed_at'     => now(),
    ]);

    // Người bán đăng nhập và cập nhật giá mong muốn mới
    $response = $this->actingAs($this->seller)->put(route('seller.products.update', $product->id), [
        'name'              => $product->name,
        'brand_id'          => $product->brand_id,
        'category_id'       => $product->category_id,
        'weight_class'      => $product->weight_class,
        'grip_size'         => $product->grip_size,
        'balance'           => $product->balance,
        'flex'              => $product->flex,
        'max_tension_lbs'   => $product->max_tension_lbs,
        'condition_grade'   => $product->condition_grade,
        'condition_percent' => $product->condition_percent,
        'condition_note'    => 'Cập nhật lại giá mong muốn phù hợp thị trường.',
        'seller_price'      => 1800000,
    ]);

    $response->assertRedirect(route('seller.products.index'));

    $fresh = $product->fresh();
    // Tự động chuyển về pending để admin duyệt lại giá mới
    expect($fresh->approval_status)->toBe(Product::APPROVAL_PENDING);
    expect($fresh->reviewed_by)->toBeNull();
    expect($fresh->reviewed_at)->toBeNull();
});

/*
|--------------------------------------------------------------------------
| 6. Kịch bản 5: Người bán A không sửa được tin của người bán B
|--------------------------------------------------------------------------
*/

it('kịch bản 5: người bán A không sửa được tin của người bán B (trả về 403 Forbidden)', function () {
    $productOfB = Product::factory()->consignment($this->sellerB)->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Vợt Của Người Bán B',
        'approval_status' => Product::APPROVAL_PENDING,
    ]);

    // Người bán A cố tình truy cập trang sửa tin của B -> 403 Forbidden
    $editResponse = $this->actingAs($this->seller)->get(route('seller.products.edit', $productOfB->id));
    $editResponse->assertForbidden();

    // Người bán A cố tình gửi request update tin của B -> 403 Forbidden
    $updateResponse = $this->actingAs($this->seller)->put(route('seller.products.update', $productOfB->id), [
        'name'              => 'Cố tình đổi tên cây vợt của B',
        'brand_id'          => $productOfB->brand_id,
        'category_id'       => $productOfB->category_id,
        'weight_class'      => '4U',
        'grip_size'         => 'G5',
        'balance'           => 'Cân bằng',
        'flex'              => 'Cứng',
        'max_tension_lbs'   => 28,
        'condition_grade'   => 'A',
        'condition_percent' => 95,
        'condition_note'    => 'Tấn công trái phép tài nguyên',
        'seller_price'      => 1000000,
    ]);
    $updateResponse->assertForbidden();

    // Dữ liệu của B vẫn an toàn nguyên vẹn
    expect($productOfB->fresh()->name)->toBe('Vợt Của Người Bán B');
});

/*
|--------------------------------------------------------------------------
| 7. Kịch bản 6: Upload file không phải ảnh hoặc dưới 4 ảnh bị từ chối
|--------------------------------------------------------------------------
*/

it('kịch bản 6: upload file không phải ảnh hoặc dưới 4 ảnh bị từ chối validate', function () {
    // 1. Gửi ít hơn 4 ảnh (chỉ gửi 3 ảnh) -> Bị từ chối
    $responseFewImages = $this->actingAs($this->seller)->post(route('seller.products.store'), [
        'name'              => 'Vợt Test Thiếu Ảnh',
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => '4U',
        'grip_size'         => 'G5',
        'balance'           => 'Nặng đầu',
        'flex'              => 'Cứng',
        'max_tension_lbs'   => 28,
        'condition_grade'   => 'A',
        'condition_percent' => 95,
        'condition_note'    => 'Tình trạng vợt siêu mới chưa vết xước nào.',
        'seller_price'      => 1500000,
        'images'            => [
            UploadedFile::fake()->image('img1.jpg'),
            UploadedFile::fake()->image('img2.jpg'),
            UploadedFile::fake()->image('img3.jpg'),
        ],
    ]);

    $responseFewImages->assertSessionHasErrors(['images']);

    // 2. Gửi tệp không phải định dạng hình ảnh (PDF / TXT) -> Bị từ chối
    $responseNonImage = $this->actingAs($this->seller)->post(route('seller.products.store'), [
        'name'              => 'Vợt Test File Giả Mạo',
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => '4U',
        'grip_size'         => 'G5',
        'balance'           => 'Nặng đầu',
        'flex'              => 'Cứng',
        'max_tension_lbs'   => 28,
        'condition_grade'   => 'A',
        'condition_percent' => 95,
        'condition_note'    => 'Tình trạng vợt siêu mới chưa vết xước nào.',
        'seller_price'      => 1500000,
        'images'            => [
            UploadedFile::fake()->image('img1.jpg'),
            UploadedFile::fake()->image('img2.jpg'),
            UploadedFile::fake()->image('img3.jpg'),
            UploadedFile::fake()->create('document.pdf', 500, 'application/pdf'),
        ],
    ]);

    $responseNonImage->assertSessionHasErrors(['images.3']);
});

/*
|--------------------------------------------------------------------------
| 8. Kịch bản 7: Đặt hàng vợt của người bán tính đúng hoa hồng
|--------------------------------------------------------------------------
*/

it('kịch bản 7: đặt hàng vợt của người bán tính chính xác hoa hồng và tiền người bán nhận', function () {
    $consignmentRacket = Product::factory()->consignment($this->seller)->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Yonex Astrox 100ZZ Ký Gửi',
        'price'           => 4000000,
        'commission_rate' => 12.5, // 12.5% hoa hồng
        'approval_status' => Product::APPROVAL_APPROVED,
        'status'          => 'available',
    ]);

    // Thêm vào giỏ hàng
    $this->actingAs($this->customer)->post(route('cart.add'), [
        'product_id' => $consignmentRacket->id,
    ]);

    // Đặt hàng thành công
    $checkoutResponse = $this->actingAs($this->customer)
        ->withSession(['cart' => [$consignmentRacket->id]])
        ->post(route('checkout.process'), [
            'customer_name'    => 'Nguyễn Người Mua',
            'customer_phone'   => '0988123456',
            'customer_email'   => 'nguoimua@gmail.com',
            'shipping_address' => 'Số 99 Đường Cầu Lông, Quận 1',
            'shipping_city'    => 'Hồ Chí Minh',
            'payment_method'   => 'cod',
        ]);

    $checkoutResponse->assertRedirect();

    // Kiểm tra bản ghi OrderItem đã lưu đúng snapshot hoa hồng
    $orderItem = OrderItem::where('product_id', $consignmentRacket->id)->firstOrFail();

    expect((float) $orderItem->commission_rate)->toBe(12.5);
    expect($orderItem->commission_amount)->toBe(500000); // 12.5% của 4.000.000 = 500.000
    expect($orderItem->seller_payout_amount)->toBe(3500000); // 4.000.000 - 500.000 = 3.500.000
    expect($orderItem->seller_payout_status)->toBe('unpaid');
});

/*
|--------------------------------------------------------------------------
| 9. Kịch bản 8: Tin rejected hoặc needs_changes không thể mua được
|--------------------------------------------------------------------------
*/

it('kịch bản 8: tin rejected hoặc needs_changes không thể thêm vào giỏ và không mua được', function () {
    // 1. Cây vợt bị rejected
    $rejectedRacket = Product::factory()->consignment($this->seller)->create([
        'brand_id'         => $this->brand->id,
        'category_id'      => $this->category->id,
        'name'             => 'Vợt Bị Từ Chối Không Bán',
        'approval_status'  => Product::APPROVAL_REJECTED,
        'rejection_reason' => 'Nứt khung',
        'status'           => 'available',
    ]);

    // 2. Cây vợt đang cần chỉnh sửa needs_changes
    $needsChangesRacket = Product::factory()->consignment($this->seller)->create([
        'brand_id'         => $this->brand->id,
        'category_id'      => $this->category->id,
        'name'             => 'Vợt Cần Sửa Không Bán',
        'approval_status'  => Product::APPROVAL_NEEDS_CHANGES,
        'rejection_reason' => 'Thiếu ảnh tem',
        'status'           => 'available',
    ]);

    // Khách cố tình gửi request thêm vợt rejected vào giỏ -> Bị từ chối
    $rejectedResponse = $this->actingAs($this->customer)->post(route('cart.add'), [
        'product_id' => $rejectedRacket->id,
    ]);
    $rejectedResponse->assertRedirect();
    $rejectedResponse->assertSessionHas('error');

    // Khách cố tình gửi request thêm vợt needs_changes vào giỏ -> Bị từ chối
    $needsChangesResponse = $this->actingAs($this->customer)->post(route('cart.add'), [
        'product_id' => $needsChangesRacket->id,
    ]);
    $needsChangesResponse->assertRedirect();
    $needsChangesResponse->assertSessionHas('error');

    // Giỏ hàng hoàn toàn trống
    expect(session('cart', []))->toBeEmpty();
});
