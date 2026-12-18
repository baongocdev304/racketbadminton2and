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
use App\Notifications\ProductApprovedNotification;
use App\Notifications\ProductNeedsChangesNotification;
use App\Notifications\ProductRejectedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| T4: Bộ Test Pest Cho Luồng Người Bán (Seller) và Quản Trị Viên (Admin)
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    auth()->logout();
    Storage::fake('public');

    $this->sellerA = User::factory()->seller()->create([
        'name'  => 'Người Bán A',
        'email' => 'seller_a@example.com',
        'phone' => '0901111111',
    ]);

    $this->sellerB = User::factory()->seller()->create([
        'name'  => 'Người Bán B',
        'email' => 'seller_b@example.com',
        'phone' => '0902222222',
    ]);

    $this->customer = User::factory()->customer()->create([
        'name'  => 'Khách Hàng Mua',
        'email' => 'customer_buyer@example.com',
        'phone' => '0903333333',
    ]);

    $this->admin = User::factory()->admin()->create([
        'name'  => 'Quản Trị Viên',
        'email' => 'admin_shop@example.com',
    ]);

    $this->brand = Brand::factory()->create(['name' => 'Yonex', 'slug' => 'yonex']);
    $this->category = Category::factory()->create(['name' => 'Vợt Cầu Lông', 'slug' => 'vot-cau-long']);
});

/*
|--------------------------------------------------------------------------
| 1. Nhóm Người Bán (Seller)
|--------------------------------------------------------------------------
*/

it('người bán: gửi tin hợp lệ thì pending và submitted_at có giá trị', function () {
    $images = [
        UploadedFile::fake()->image('img1.jpg', 800, 800),
        UploadedFile::fake()->image('img2.jpg', 800, 800),
        UploadedFile::fake()->image('img3.jpg', 800, 800),
        UploadedFile::fake()->image('img4.jpg', 800, 800),
    ];

    $response = $this->actingAs($this->sellerA)->post(route('seller.products.store'), [
        'name'              => 'Vợt Cầu Lông Yonex Nanoflare 800 Pro 2Hand',
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => '4U',
        'grip_size'         => 'G5',
        'balance'           => 'Cân bằng (~293mm)',
        'flex'              => 'Cứng (Stiff)',
        'max_tension_lbs'   => 28,
        'year'              => 2023,
        'condition_grade'   => 'A',
        'condition_percent' => 96,
        'condition_note'    => 'Vợt like new 96%, phôi carbon nguyên zin, tem Sunrise đầy đủ.',
        'seller_price'      => 2700000,
        'images'            => $images,
    ]);

    $response->assertRedirect(route('seller.products.index'));
    $response->assertSessionHas('success');

    $product = Product::where('name', 'Vợt Cầu Lông Yonex Nanoflare 800 Pro 2Hand')->first();
    expect($product)->not->toBeNull()
        ->and($product->seller_id)->toBe($this->sellerA->id)
        ->and($product->approval_status)->toBe(Product::APPROVAL_PENDING)
        ->and($product->submitted_at)->not->toBeNull()
        ->and($product->status)->toBe('available')
        ->and($product->images)->toHaveCount(4);
});

it('người bán: thiếu ảnh hoặc ít hơn 4 ảnh hoặc quá 8 ảnh bị từ chối', function () {
    $basePayload = [
        'name'              => 'Vợt Test Ảnh',
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => '3U',
        'grip_size'         => 'G5',
        'balance'           => 'Nặng đầu',
        'flex'              => 'Cứng',
        'max_tension_lbs'   => 28,
        'condition_grade'   => 'A',
        'condition_percent' => 95,
        'condition_note'    => 'Mô tả chi tiết trên 10 ký tự',
        'seller_price'      => 2000000,
    ];

    // 1. Không gửi ảnh nào
    $resNoImg = $this->actingAs($this->sellerA)->from(route('seller.products.create'))
        ->post(route('seller.products.store'), $basePayload);
    $resNoImg->assertSessionHasErrors(['images']);

    // 2. Chỉ gửi 3 ảnh (thiếu so với tối thiểu 4)
    $res3Img = $this->actingAs($this->sellerA)->from(route('seller.products.create'))
        ->post(route('seller.products.store'), array_merge($basePayload, [
            'images' => [
                UploadedFile::fake()->image('1.jpg'),
                UploadedFile::fake()->image('2.jpg'),
                UploadedFile::fake()->image('3.jpg'),
            ],
        ]));
    $res3Img->assertSessionHasErrors(['images']);

    // 3. Gửi 9 ảnh (vượt quá tối đa 8)
    $res9Img = $this->actingAs($this->sellerA)->from(route('seller.products.create'))
        ->post(route('seller.products.store'), array_merge($basePayload, [
            'images' => [
                UploadedFile::fake()->image('1.jpg'),
                UploadedFile::fake()->image('2.jpg'),
                UploadedFile::fake()->image('3.jpg'),
                UploadedFile::fake()->image('4.jpg'),
                UploadedFile::fake()->image('5.jpg'),
                UploadedFile::fake()->image('6.jpg'),
                UploadedFile::fake()->image('7.jpg'),
                UploadedFile::fake()->image('8.jpg'),
                UploadedFile::fake()->image('9.jpg'),
            ],
        ]));
    $res9Img->assertSessionHasErrors(['images']);
});

it('người bán: file không phải ảnh (php đổi đuôi jpg, svg chứa script, file quá 5MB) bị từ chối', function () {
    $basePayload = [
        'name'              => 'Vợt Test File Độc Hại',
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => '3U',
        'grip_size'         => 'G5',
        'balance'           => 'Nặng đầu',
        'flex'              => 'Cứng',
        'max_tension_lbs'   => 28,
        'condition_grade'   => 'A',
        'condition_percent' => 95,
        'condition_note'    => 'Mô tả chi tiết trên 10 ký tự',
        'seller_price'      => 2000000,
    ];

    // 1. File mã độc đuôi .php bị chặn bởi mimes
    $resPhpExt = $this->actingAs($this->sellerA)->from(route('seller.products.create'))
        ->post(route('seller.products.store'), array_merge($basePayload, [
            'images' => [
                UploadedFile::fake()->create('malware.php', 100),
                UploadedFile::fake()->image('2.jpg'),
                UploadedFile::fake()->image('3.jpg'),
                UploadedFile::fake()->image('4.jpg'),
            ],
        ]));
    $resPhpExt->assertSessionHasErrors(['images.0']);

    // 2. File mã độc PHP đổi đuôi thành .jpg (vượt mime đuôi nhưng bị chặn bởi ImageProcessingService)
    $fakePhpJpg = UploadedFile::fake()->createWithContent('malware.jpg', '<?php system($_GET["cmd"]); ?>');
    $resPhpContent = $this->actingAs($this->sellerA)->from(route('seller.products.create'))
        ->post(route('seller.products.store'), array_merge($basePayload, [
            'images' => [
                $fakePhpJpg,
                UploadedFile::fake()->image('2.jpg'),
                UploadedFile::fake()->image('3.jpg'),
                UploadedFile::fake()->image('4.jpg'),
            ],
        ]));
    $resPhpContent->assertSessionHas('error');

    // 3. File SVG chứa mã độc script (SVG không nằm trong danh sách mimes cho phép)
    $fakeSvg = UploadedFile::fake()->createWithContent('xss.svg', '<svg><script>alert(1)</script></svg>');
    $resSvg = $this->actingAs($this->sellerA)->from(route('seller.products.create'))
        ->post(route('seller.products.store'), array_merge($basePayload, [
            'images' => [
                $fakeSvg,
                UploadedFile::fake()->image('2.jpg'),
                UploadedFile::fake()->image('3.jpg'),
                UploadedFile::fake()->image('4.jpg'),
            ],
        ]));
    $resSvg->assertSessionHasErrors(['images.0']);

    // 4. File ảnh quá 5MB (vd: 6MB = 6144 KB)
    $hugeImg = UploadedFile::fake()->image('huge.jpg')->size(6144);
    $resHuge = $this->actingAs($this->sellerA)->from(route('seller.products.create'))
        ->post(route('seller.products.store'), array_merge($basePayload, [
            'images' => [
                $hugeImg,
                UploadedFile::fake()->image('2.jpg'),
                UploadedFile::fake()->image('3.jpg'),
                UploadedFile::fake()->image('4.jpg'),
            ],
        ]));
    $resHuge->assertSessionHasErrors(['images.0']);
});

it('người bán: giá âm hoặc bằng 0 bị từ chối', function () {
    $basePayload = [
        'name'              => 'Vợt Test Giá',
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => '3U',
        'grip_size'         => 'G5',
        'balance'           => 'Nặng đầu',
        'flex'              => 'Cứng',
        'max_tension_lbs'   => 28,
        'condition_grade'   => 'A',
        'condition_percent' => 95,
        'condition_note'    => 'Mô tả chi tiết trên 10 ký tự',
        'images'            => [
            UploadedFile::fake()->image('1.jpg'),
            UploadedFile::fake()->image('2.jpg'),
            UploadedFile::fake()->image('3.jpg'),
            UploadedFile::fake()->image('4.jpg'),
        ],
    ];

    // Giá bằng 0
    $resZero = $this->actingAs($this->sellerA)->from(route('seller.products.create'))
        ->post(route('seller.products.store'), array_merge($basePayload, ['seller_price' => 0]));
    $resZero->assertSessionHasErrors(['seller_price']);

    // Giá âm (-500.000đ)
    $resNeg = $this->actingAs($this->sellerA)->from(route('seller.products.create'))
        ->post(route('seller.products.store'), array_merge($basePayload, ['seller_price' => -500000]));
    $resNeg->assertSessionHasErrors(['seller_price']);
});

it('người bán: vượt 5 tin pending bị chặn đăng tin mới', function () {
    // Tạo sẵn 5 tin pending cho sellerA
    Product::factory()->count(5)->pending()->create([
        'seller_id'   => $this->sellerA->id,
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    // 1. Chặn ngay khi truy cập GET trang đăng tin
    $resGet = $this->actingAs($this->sellerA)->get(route('seller.products.create'));
    $resGet->assertRedirect(route('seller.products.index'));
    $resGet->assertSessionHas('error');

    // 2. Chặn nếu cố tình gửi POST
    $images = [
        UploadedFile::fake()->image('1.jpg'),
        UploadedFile::fake()->image('2.jpg'),
        UploadedFile::fake()->image('3.jpg'),
        UploadedFile::fake()->image('4.jpg'),
    ];

    $resPost = $this->actingAs($this->sellerA)->from(route('seller.products.create'))
        ->post(route('seller.products.store'), [
            'name'              => 'Cây Vợt Thứ 6 Vượt Quá Giới Hạn',
            'brand_id'          => $this->brand->id,
            'category_id'       => $this->category->id,
            'weight_class'      => '4U',
            'grip_size'         => 'G5',
            'balance'           => 'Cân bằng',
            'flex'              => 'Cứng',
            'max_tension_lbs'   => 28,
            'condition_grade'   => 'A',
            'condition_percent' => 96,
            'condition_note'    => 'Mô tả chi tiết đủ dài',
            'seller_price'      => 2000000,
            'images'            => $images,
        ]);

    $resPost->assertSessionHas('error');
    expect(Product::where('seller_id', $this->sellerA->id)->count())->toBe(5);
});

it('người bán: vượt throttle 10 lần trên giờ bị chặn HTTP 429', function () {
    // Gửi liên tiếp 10 request
    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($this->sellerA)->post(route('seller.products.store'), []);
    }

    // Request thứ 11 trong cùng khung giờ phải bị chặn 429 Too Many Requests
    $response = $this->actingAs($this->sellerA)->post(route('seller.products.store'), []);
    $response->assertStatus(429);
});

it('người bán: sửa tin approved ở trường quan trọng thì về pending', function () {
    $product = Product::factory()->consignment($this->sellerA, 2000000)->approved()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    expect($product->approval_status)->toBe(Product::APPROVAL_APPROVED);

    // Người bán sửa giá mong muốn (seller_price - trường quan trọng)
    $response = $this->actingAs($this->sellerA)->put(route('seller.products.update', ['id' => $product->id]), [
        'name'              => $product->name,
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => $product->weight_class,
        'grip_size'         => $product->grip_size,
        'balance'           => $product->balance,
        'flex'              => $product->flex,
        'max_tension_lbs'   => $product->max_tension_lbs,
        'condition_grade'   => $product->condition_grade,
        'condition_percent' => $product->condition_percent,
        'condition_note'    => $product->condition_note,
        'seller_price'      => 3000000, // Đổi từ 2.000.000 lên 3.000.000
    ]);

    $response->assertRedirect(route('seller.products.index'));

    $product->refresh();
    expect($product->approval_status)->toBe(Product::APPROVAL_PENDING)
        ->and((float) $product->seller_price)->toBe(3000000.0);
});

it('người bán: sửa tin approved ở trường không quan trọng thì giữ nguyên approved', function () {
    $sellerPrice = 2000000;
    $listingPrice = (int) (round(($sellerPrice / (1 - 0.10)) / 10000) * 10000); // 2.220.000đ

    $product = Product::factory()->consignment($this->sellerA, $sellerPrice)->approved()->create([
        'brand_id'     => $this->brand->id,
        'category_id'  => $this->category->id,
        'year'         => 2022,
        'seller_price' => $sellerPrice,
        'price'        => $listingPrice,
    ]);

    expect($product->approval_status)->toBe(Product::APPROVAL_APPROVED);

    // Sửa trường năm sản xuất (year) mà không đổi bất kỳ thông số hay giá nào
    $response = $this->actingAs($this->sellerA)->put(route('seller.products.update', ['id' => $product->id]), [
        'name'              => $product->name,
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => $product->weight_class,
        'grip_size'         => $product->grip_size,
        'balance'           => $product->balance,
        'flex'              => $product->flex,
        'max_tension_lbs'   => $product->max_tension_lbs,
        'year'              => 2024, // Sửa năm
        'condition_grade'   => $product->condition_grade,
        'condition_percent' => $product->condition_percent,
        'condition_note'    => $product->condition_note,
        'seller_price'      => $sellerPrice, // Giữ nguyên giá
    ]);

    $response->assertRedirect(route('seller.products.index'));

    $product->refresh();
    expect($product->year)->toBe(2024)
        ->and($product->approval_status)->toBe(Product::APPROVAL_APPROVED);
});

it('người bán: tin needs_changes hoặc rejected sửa xong thì pending lại và xóa lý do cũ', function () {
    $productNeedsChanges = Product::factory()->consignment($this->sellerA)->needsChanges('Ảnh bị mờ')->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $response = $this->actingAs($this->sellerA)->put(route('seller.products.update', ['id' => $productNeedsChanges->id]), [
        'name'              => $productNeedsChanges->name,
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => $productNeedsChanges->weight_class,
        'grip_size'         => $productNeedsChanges->grip_size,
        'balance'           => $productNeedsChanges->balance,
        'flex'              => $productNeedsChanges->flex,
        'max_tension_lbs'   => $productNeedsChanges->max_tension_lbs,
        'condition_grade'   => $productNeedsChanges->condition_grade,
        'condition_percent' => $productNeedsChanges->condition_percent,
        'condition_note'    => 'Đã chụp lại ảnh siêu rõ nét',
        'seller_price'      => $productNeedsChanges->seller_price,
    ]);

    $response->assertRedirect(route('seller.products.index'));

    $productNeedsChanges->refresh();
    expect($productNeedsChanges->approval_status)->toBe(Product::APPROVAL_PENDING)
        ->and($productNeedsChanges->rejection_reason)->toBeNull();
});

it('người bán: rút tin thành công khi chưa bán và chặn rút tin khi đã bán', function () {
    $productAvailable = Product::factory()->consignment($this->sellerA)->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    // 1. Rút tin khi còn available -> Thành công
    $resDelete = $this->actingAs($this->sellerA)->post(route('seller.products.destroy', ['id' => $productAvailable->id]));
    $resDelete->assertRedirect(route('seller.products.index'));
    $this->assertDatabaseMissing('products', ['id' => $productAvailable->id]);

    // 2. Chặn rút tin khi cây vợt đã bán (status = sold)
    $productSold = Product::factory()->consignment($this->sellerA)->sold()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $resDeleteSold = $this->actingAs($this->sellerA)->from(route('seller.products.index'))
        ->post(route('seller.products.destroy', ['id' => $productSold->id]));
    $resDeleteSold->assertSessionHas('error');
    $this->assertDatabaseHas('products', ['id' => $productSold->id]);
});

it('người bán: người bán A không xem, không sửa, không xóa tin của người bán B (403 hoặc 404)', function () {
    $productB = Product::factory()->consignment($this->sellerB)->pending()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    // 1. Người bán A cố tình vào trang chỉnh sửa tin của B -> 403 Forbidden
    $this->actingAs($this->sellerA)->get(route('seller.products.edit', ['id' => $productB->id]))
        ->assertForbidden();

    // 2. Người bán A cố tình gửi request PUT để sửa tin của B -> 403 Forbidden
    $this->actingAs($this->sellerA)->put(route('seller.products.update', ['id' => $productB->id]), [
        'name'              => 'Tên bị hack bởi A',
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => '3U',
        'grip_size'         => 'G5',
        'balance'           => 'Cân bằng',
        'flex'              => 'Cứng',
        'max_tension_lbs'   => 28,
        'condition_grade'   => 'A',
        'condition_percent' => 95,
        'condition_note'    => 'Mô tả hợp lệ',
        'seller_price'      => 1500000,
    ])->assertForbidden();

    // 3. Người bán A cố tình gửi request rút tin của B -> 403 Forbidden
    $this->actingAs($this->sellerA)->post(route('seller.products.destroy', ['id' => $productB->id]))
        ->assertForbidden();

    // 4. Tin của B chưa approved, A truy cập URL chi tiết ngoài web -> 404 Not Found
    $this->actingAs($this->sellerA)->get(route('products.show', ['slug' => $productB->slug]))
        ->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| 2. Nhóm Mass Assignment & Parameter Tampering
|--------------------------------------------------------------------------
*/

it('mass assignment: bỏ qua các trường can thiệp trái phép (approval_status, seller_id, commission_rate, price, reviewed_by, status)', function () {
    $images = [
        UploadedFile::fake()->image('1.jpg'),
        UploadedFile::fake()->image('2.jpg'),
        UploadedFile::fake()->image('3.jpg'),
        UploadedFile::fake()->image('4.jpg'),
    ];

    // Người bán A cố tình chèn các trường đặc quyền vào POST data
    $maliciousPayload = [
        'name'              => 'Vợt Bị Cố Tình Hack Mass Assignment',
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'weight_class'      => '3U',
        'grip_size'         => 'G5',
        'balance'           => 'Cân bằng',
        'flex'              => 'Cứng',
        'max_tension_lbs'   => 28,
        'condition_grade'   => 'A',
        'condition_percent' => 95,
        'condition_note'    => 'Mô tả chi tiết trên 10 ký tự',
        'seller_price'      => 2000000,
        'images'            => $images,
        // Các trường hack:
        'approval_status'   => Product::APPROVAL_APPROVED, // Tự duyệt
        'seller_id'         => $this->sellerB->id,          // Đẩy cho B
        'commission_rate'   => 0.00,                       // 0% hoa hồng
        'price'             => 1000,                       // Ép giá niêm yết
        'reviewed_by'       => $this->admin->id,           // Giả danh reviewer
        'status'            => 'sold',                     // Tự chuyển sold
    ];

    $this->actingAs($this->sellerA)->post(route('seller.products.store'), $maliciousPayload);

    $product = Product::where('name', 'Vợt Bị Cố Tình Hack Mass Assignment')->first();
    expect($product)->not->toBeNull()
        ->and($product->approval_status)->toBe(Product::APPROVAL_PENDING) // Vẫn là pending
        ->and($product->seller_id)->toBe($this->sellerA->id)              // Vẫn là sellerA
        ->and((float) $product->commission_rate)->toBe(10.0)             // Hoa hồng mặc định 10%
        ->and($product->reviewed_by)->toBeNull()                          // Chưa có reviewer
        ->and($product->status)->toBe('available')                       // Vẫn là available
        ->and($product->price)->not->toBe(1000);                          // Không nhận giá hack
});

/*
|--------------------------------------------------------------------------
| 3. Nhóm Quản Trị Viên (Admin)
|--------------------------------------------------------------------------
*/

it('admin: duyệt tin và tùy chỉnh price cùng commission_rate, ghi nhận reviewed_by và reviewed_at', function () {
    $product = Product::factory()->consignment($this->sellerA, 2000000)->pending()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    // Admin duyệt tin: chỉnh giá bán 2.300.000đ và hoa hồng 15%
    $this->actingAs($this->admin);

    $product->update([
        'approval_status'  => Product::APPROVAL_APPROVED,
        'price'            => 2300000,
        'commission_rate'  => 15.00,
        'rejection_reason' => null,
        'reviewed_by'      => $this->admin->id,
        'reviewed_at'      => now(),
    ]);

    $product->refresh();
    expect($product->approval_status)->toBe(Product::APPROVAL_APPROVED)
        ->and($product->price)->toBe(2300000)
        ->and((float) $product->commission_rate)->toBe(15.0)
        ->and($product->reviewed_by)->toBe($this->admin->id)
        ->and($product->reviewed_at)->not->toBeNull();
});

it('admin: yêu cầu sửa và từ chối bắt buộc có lý do (ném ngoại lệ nếu thiếu)', function () {
    $this->actingAs($this->admin);

    $product1 = Product::factory()->consignment($this->sellerA)->pending()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    // Từ chối không có lý do -> ném ngoại lệ InvalidArgumentException
    expect(fn () => $product1->update([
        'approval_status'  => Product::APPROVAL_REJECTED,
        'rejection_reason' => '',
    ]))->toThrow(\InvalidArgumentException::class);

    // Yêu cầu sửa không có lý do -> ném ngoại lệ InvalidArgumentException
    expect(fn () => $product1->update([
        'approval_status'  => Product::APPROVAL_NEEDS_CHANGES,
        'rejection_reason' => null,
    ]))->toThrow(\InvalidArgumentException::class);

    // Có lý do hợp lệ -> thành công
    $product1->update([
        'approval_status'  => Product::APPROVAL_REJECTED,
        'rejection_reason' => 'Vợt bị nứt khung carbon, không đạt chuẩn ký gửi.',
        'reviewed_by'      => $this->admin->id,
        'reviewed_at'      => now(),
    ]);

    expect($product1->fresh()->approval_status)->toBe(Product::APPROVAL_REJECTED)
        ->and($product1->fresh()->rejection_reason)->toBe('Vợt bị nứt khung carbon, không đạt chuẩn ký gửi.');
});

it('admin: duyệt hàng loạt (bulk approve) nhiều tin đăng cùng lúc', function () {
    $this->actingAs($this->admin);

    $products = Product::factory()->count(3)->consignment($this->sellerA)->pending()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $now = now();
    foreach ($products as $p) {
        $p->update([
            'approval_status'  => Product::APPROVAL_APPROVED,
            'rejection_reason' => null,
            'reviewed_by'      => $this->admin->id,
            'reviewed_at'      => $now,
        ]);
    }

    foreach ($products as $p) {
        $p->refresh();
        expect($p->approval_status)->toBe(Product::APPROVAL_APPROVED)
            ->and($p->reviewed_by)->toBe($this->admin->id);
    }
});

it('admin: tin approved mới hiện ở trang khách, tin chưa approved trả về 404', function () {
    $product = Product::factory()->consignment($this->sellerA)->pending()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Chưa Duyệt Ẩn Danh',
    ]);

    // 1. Khi đang pending: Không xuất hiện ở danh sách và URL chi tiết trả 404
    $this->get(route('products.index'))->assertDontSee($product->name);
    $this->get(route('products.show', ['slug' => $product->slug]))->assertNotFound();

    // 2. Admin duyệt tin
    $this->actingAs($this->admin);
    $product->update([
        'approval_status' => Product::APPROVAL_APPROVED,
        'reviewed_by'     => $this->admin->id,
        'reviewed_at'     => now(),
    ]);

    // 3. Sau khi approved: Khách xem thấy ở danh sách và chi tiết trả 200 OK
    auth()->logout();
    $this->get(route('products.index'))->assertSee($product->name);
    $this->get(route('products.show', ['slug' => $product->slug]))->assertOk();
});

it('admin: người bán nhận đúng Notification khi duyệt, yêu cầu sửa và từ chối tin', function () {
    Notification::fake();

    $product = Product::factory()->consignment($this->sellerA)->pending()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    // 1. Admin duyệt tin -> Bắn ProductApprovedNotification
    $this->actingAs($this->admin);
    $product->update([
        'approval_status' => Product::APPROVAL_APPROVED,
        'reviewed_by'     => $this->admin->id,
        'reviewed_at'     => now(),
    ]);
    Notification::assertSentTo($this->sellerA, ProductApprovedNotification::class);

    // 2. Admin yêu cầu sửa -> Bắn ProductNeedsChangesNotification
    $product->update([
        'approval_status'  => Product::APPROVAL_NEEDS_CHANGES,
        'rejection_reason' => 'Vui lòng bổ sung ảnh góc chụp 6h.',
        'reviewed_by'      => $this->admin->id,
        'reviewed_at'      => now(),
    ]);
    Notification::assertSentTo($this->sellerA, ProductNeedsChangesNotification::class);

    // 3. Admin từ chối tin -> Bắn ProductRejectedNotification
    $product->update([
        'approval_status'  => Product::APPROVAL_REJECTED,
        'rejection_reason' => 'Vợt giả mạo SP Yonex.',
        'reviewed_by'      => $this->admin->id,
        'reviewed_at'      => now(),
    ]);
    Notification::assertSentTo($this->sellerA, ProductRejectedNotification::class);
});

it('admin: customer thường không gọi được action duyệt (bị chặn 403 kể cả gọi thẳng admin route)', function () {
    // Khách hàng role customer truy cập route admin
    $response = $this->actingAs($this->customer)->get('/admin/products');
    $response->assertForbidden();

    // Khách hàng role customer cố gọi approve trên ProductPolicy
    $product = Product::factory()->pending()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    expect($this->customer->can('approve', $product))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| 4. Phân Quyền Thông Tin (Data Leakage / Privacy)
|--------------------------------------------------------------------------
*/

it('phân quyền thông tin: SĐT và thông tin ngân hàng người bán không xuất hiện ở bất kỳ response công khai nào (chi tiết, danh sách, đơn hàng)', function () {
    // Tạo tài khoản nhận tiền bí mật cho người bán
    SellerPayoutAccount::factory()->create([
        'user_id'        => $this->sellerA->id,
        'bank_name'      => 'Vietcombank Private',
        'account_number' => '999888777666',
        'account_holder' => 'NGUYEN VAN BI MAT',
    ]);

    $product = Product::factory()->consignment($this->sellerA)->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Cầu Lông Độc Bản Bảo Mật Cao',
    ]);

    $secretPhone = $this->sellerA->phone; // '0901111111'
    $secretBankNumber = '999888777666';
    $secretHolder = 'NGUYEN VAN BI MAT';

    // 1. Quét response trang chi tiết sản phẩm ngoài website
    $resDetail = $this->get(route('products.show', ['slug' => $product->slug]));
    $resDetail->assertOk();
    $resDetail->assertDontSee($secretPhone);
    $resDetail->assertDontSee($secretBankNumber);
    $resDetail->assertDontSee($secretHolder);

    // 2. Quét response trang danh sách sản phẩm
    $resList = $this->get(route('products.index'));
    $resList->assertOk();
    $resList->assertDontSee($secretPhone);
    $resList->assertDontSee($secretBankNumber);
    $resList->assertDontSee($secretHolder);

    // 3. Khách mua cây vợt này -> Quét trang xem đơn hàng của khách
    $order = Order::factory()->create([
        'user_id'          => $this->customer->id,
        'customer_name'    => 'Khách Mua Hàng',
        'customer_phone'   => '0933333333',
        'shipping_address' => '123 Đường Test',
        'status'           => 'confirmed',
    ]);

    OrderItem::factory()->create([
        'order_id'             => $order->id,
        'product_id'           => $product->id,
        'product_name'         => $product->name,
        'price'                => $product->price,
        'commission_rate'      => 10.0,
        'seller_payout_status' => 'unpaid',
    ]);

    $resOrder = $this->actingAs($this->customer)->get(route('customer.orders.show', ['order_code' => $order->order_code]));
    $resOrder->assertOk();
    $resOrder->assertDontSee($secretPhone);
    $resOrder->assertDontSee($secretBankNumber);
    $resOrder->assertDontSee($secretHolder);
});
