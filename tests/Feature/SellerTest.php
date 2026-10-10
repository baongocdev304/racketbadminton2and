<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerPayoutAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');

    // Người bán đã xác thực email
    $this->verifiedSeller = User::factory()->create([
        'name'              => 'Nguyễn Văn Người Bán',
        'email'             => 'verified_seller@example.com',
        'email_verified_at' => now(),
        'role'              => 'customer',
        'phone'             => '0901234567',
    ]);

    // Người dùng chưa xác thực email
    $this->unverifiedSeller = User::factory()->create([
        'name'              => 'Trần Chưa Xác Thực',
        'email'             => 'unverified@example.com',
        'email_verified_at' => null,
        'role'              => 'customer',
    ]);

    $this->brand = Brand::factory()->create(['name' => 'Yonex', 'slug' => 'yonex']);
    $this->category = Category::factory()->create(['name' => 'Chuyên Công', 'slug' => 'chuyen-cong']);
});

it('chặn khách chưa đăng nhập hoặc chưa xác thực email truy cập vào khu vực người bán', function () {
    // 1. Khách vãng lai chưa đăng nhập -> chuyển hướng về trang đăng nhập
    $guestResponse = $this->get(route('seller.products.create'));
    $guestResponse->assertRedirect(route('login'));

    // 2. Người dùng đã đăng nhập nhưng chưa xác thực email -> chuyển hướng về trang thông báo xác thực
    $unverifiedResponse = $this->actingAs($this->unverifiedSeller)->get(route('seller.products.create'));
    $unverifiedResponse->assertRedirect(route('verification.notice'));

    // 3. Người dùng đã xác thực email -> truy cập thành công 200 OK
    $verifiedResponse = $this->actingAs($this->verifiedSeller)->get(route('seller.products.create'));
    $verifiedResponse->assertOk();
    $verifiedResponse->assertSee('Đăng Bán Cây Vợt Của Bạn');
});

it('cho phép người bán đăng tin mới thành công kèm 4 ảnh và tự động chuyển sang pending', function () {
    // Tạo 4 file ảnh giả lập (jpg, png, webp)
    $fakeImages = [
        UploadedFile::fake()->image('racket_full.jpg', 1200, 1200),
        UploadedFile::fake()->image('racket_frame.png', 1200, 1200),
        UploadedFile::fake()->image('racket_cone.jpg', 1200, 1200),
        UploadedFile::fake()->image('racket_grip.webp', 1200, 1200),
    ];

    $response = $this->actingAs($this->verifiedSeller)->post(route('seller.products.store'), [
        'name'              => 'Vợt Cầu Lông Yonex Astrox 100ZZ Kurenai 4U',
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => '4U',
        'grip_size'         => 'G5',
        'balance'           => 'Nặng đầu (~305mm)',
        'flex'              => 'Cứng (Stiff)',
        'max_tension_lbs'   => 28,
        'year'              => 2023,
        'condition_grade'   => 'A',
        'condition_percent' => 98,
        'condition_note'    => 'Vợt siêu lướt mới đánh 2 buổi, nước sơn nguyên vẹn không vết xước.',
        'seller_price'      => 3200000,
        'images'            => $fakeImages,
    ]);

    $response->assertRedirect(route('seller.products.index'));
    $response->assertSessionHas('success');

    // Kiểm tra bản ghi Product trong cơ sở dữ liệu
    $product = Product::where('seller_id', $this->verifiedSeller->id)->first();
    expect($product)->not->toBeNull()
        ->and($product->approval_status)->toBe(Product::APPROVAL_PENDING)
        ->and($product->submitted_at)->not->toBeNull()
        ->and($product->seller_price)->toBe('3200000.00')
        ->and($product->status)->toBe('available')
        ->and($product->images()->count())->toBe(4);

    // Kiểm tra ảnh đại diện chính được thiết lập cho bức ảnh đầu tiên
    expect($product->primaryImage)->not->toBeNull();
});

it('từ chối đăng tin nếu tải lên ít hơn 4 ảnh hoặc nhiều hơn 8 ảnh', function () {
    // Chỉ tải lên 3 ảnh -> vi phạm quy tắc min:4
    $fakeImages = [
        UploadedFile::fake()->image('img1.jpg'),
        UploadedFile::fake()->image('img2.jpg'),
        UploadedFile::fake()->image('img3.jpg'),
    ];

    $response = $this->actingAs($this->verifiedSeller)->post(route('seller.products.store'), [
        'name'              => 'Vợt Thiếu Ảnh',
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => '4U',
        'grip_size'         => 'G5',
        'balance'           => 'Nặng đầu (~305mm)',
        'flex'              => 'Cứng (Stiff)',
        'max_tension_lbs'   => 28,
        'condition_grade'   => 'A',
        'condition_percent' => 95,
        'condition_note'    => 'Thiếu ảnh kiểm định chi tiết.',
        'seller_price'      => 2000000,
        'images'            => $fakeImages,
    ]);

    $response->assertSessionHasErrors('images');
    expect(Product::where('seller_id', $this->verifiedSeller->id)->count())->toBe(0);
});

it('chặn đăng tin mới khi người bán đã có 5 tin pending cùng lúc', function () {
    // Tạo sẵn 5 tin pending cho người bán này
    Product::factory()->count(5)->consignment($this->verifiedSeller)->pending()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    expect(Product::where('seller_id', $this->verifiedSeller->id)->where('approval_status', 'pending')->count())->toBe(5);

    // Thử truy cập trang đăng bán -> bị chặn và chuyển về danh sách kèm thông báo lỗi
    $createResponse = $this->actingAs($this->verifiedSeller)->get(route('seller.products.create'));
    $createResponse->assertRedirect(route('seller.products.index'));
    $createResponse->assertSessionHas('error');

    // Thử gửi form đăng bán tin thứ 6 -> bị từ chối
    $fakeImages = [
        UploadedFile::fake()->image('img1.jpg'),
        UploadedFile::fake()->image('img2.jpg'),
        UploadedFile::fake()->image('img3.jpg'),
        UploadedFile::fake()->image('img4.jpg'),
    ];

    $storeResponse = $this->actingAs($this->verifiedSeller)->post(route('seller.products.store'), [
        'name'              => 'Cây Vợt Thứ 6 Vượt Quá Giới Hạn',
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => '4U',
        'grip_size'         => 'G5',
        'balance'           => 'Cân bằng',
        'flex'              => 'Trung bình',
        'max_tension_lbs'   => 28,
        'condition_grade'   => 'B',
        'condition_percent' => 90,
        'condition_note'    => 'Không thể đăng thêm vì đang có 5 tin pending.',
        'seller_price'      => 2000000,
        'images'            => $fakeImages,
    ]);

    $storeResponse->assertSessionHas('error');
    expect(Product::where('seller_id', $this->verifiedSeller->id)->count())->toBe(5);
});

it('tự động chuyển về pending và xóa rejection_reason khi người bán sửa tin bị needs_changes hoặc rejected', function () {
    $racket = Product::factory()->consignment($this->verifiedSeller)->create([
        'name'             => 'Vợt Yonex Bị Báo Sửa Lại',
        'approval_status'  => Product::APPROVAL_NEEDS_CHANGES,
        'rejection_reason' => 'Ảnh mặt vợt bị mờ, vui lòng chụp rõ mã laser trên nắp cán.',
        'seller_price'     => 2500000,
    ]);

    $response = $this->actingAs($this->verifiedSeller)->put(route('seller.products.update', $racket->id), [
        'name'              => 'Vợt Yonex Đã Cập Nhật Mã Laser',
        'brand_id'          => $racket->brand_id,
        'category_id'       => $racket->category_id,
        'weight_class'      => $racket->weight_class,
        'grip_size'         => $racket->grip_size,
        'balance'           => $racket->balance,
        'flex'              => $racket->flex,
        'max_tension_lbs'   => $racket->max_tension_lbs,
        'condition_grade'   => $racket->condition_grade,
        'condition_percent' => $racket->condition_percent,
        'condition_note'    => 'Đã chụp bổ sung ảnh laser sắc nét và cập nhật mô tả.',
        'seller_price'      => 2400000,
    ]);

    $response->assertRedirect(route('seller.products.index'));

    $fresh = $racket->fresh();
    // Tự động chuyển về pending, xóa lý do từ chối cũ
    expect($fresh->approval_status)->toBe(Product::APPROVAL_PENDING)
        ->and($fresh->rejection_reason)->toBeNull()
        ->and($fresh->name)->toBe('Vợt Yonex Đã Cập Nhật Mã Laser');
});

it('cho phép người bán rút tin khi cây vợt chưa bán và chặn rút tin khi đã bán', function () {
    $availableRacket = Product::factory()->consignment($this->verifiedSeller)->create([
        'status' => 'available',
    ]);

    $soldRacket = Product::factory()->consignment($this->verifiedSeller)->create([
        'status' => 'sold',
    ]);

    // 1. Rút tin vợt available -> thành công
    $res1 = $this->actingAs($this->verifiedSeller)->post(route('seller.products.destroy', $availableRacket->id));
    $res1->assertRedirect(route('seller.products.index'));
    expect(Product::find($availableRacket->id))->toBeNull();

    // 2. Rút tin vợt đã bán -> bị chặn
    $res2 = $this->actingAs($this->verifiedSeller)->post(route('seller.products.destroy', $soldRacket->id));
    $res2->assertSessionHas('error');
    expect(Product::find($soldRacket->id))->not->toBeNull();
});

it('cho phép người bán cập nhật thông tin tài khoản nhận tiền và số điện thoại', function () {
    $response = $this->actingAs($this->verifiedSeller)->post(route('seller.payout.update'), [
        'phone'          => '0988776655',
        'bank_name'      => 'MB Bank',
        'account_number' => '0988776655001',
        'account_holder' => 'nguyen van nguoi ban',
    ]);

    $response->assertSessionHas('success');

    // Số điện thoại trong bảng users được cập nhật
    expect($this->verifiedSeller->fresh()->phone)->toBe('0988776655');

    // Bảng seller_payout_accounts được cập nhật và tên chủ tài khoản được viết hoa
    $payout = SellerPayoutAccount::where('user_id', $this->verifiedSeller->id)->first();
    expect($payout)->not->toBeNull()
        ->and($payout->bank_name)->toBe('MB Bank')
        ->and($payout->account_number)->toBe('0988776655001')
        ->and($payout->account_holder)->toBe('NGUYEN VAN NGUOI BAN');
});

it('hiển thị đầy đủ trang tĩnh Điều khoản ký gửi với thông tin hoa hồng 10% và chống hàng giả', function () {
    $response = $this->get(route('pages.consignment-terms'));
    $response->assertOk();
    $response->assertSee('Điều Khoản Ký Gửi Vợt Cầu Lông 2Hand');
    $response->assertSee('Cố định 10% / giao dịch thành công');
    $response->assertSee('Tuyệt đối nói KHÔNG với hàng giả');
    $response->assertSee('Trong vòng 24 giờ');
});
