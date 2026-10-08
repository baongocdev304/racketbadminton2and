<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

/*
|--------------------------------------------------------------------------
| Nhóm 7: SecurityTest - An toàn thông tin, Chống XSS & Phân quyền truy cập
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->brand = Brand::factory()->create();
    $this->category = Category::factory()->create();

    $this->product = Product::factory()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'status'      => 'available',
    ]);
});

it('escape an toàn mã độc XSS ở tên người nhận và ghi chú khi hiển thị đơn hàng', function () {
    $xssName = '<script>alert("XSS_NAME_ATTACK")</script>';
    $xssNote = '<img src=x onerror=alert("XSS_NOTE_ATTACK")>';

    // Khách gửi đơn hàng kèm payload XSS
    $response = $this->withSession(['cart' => [$this->product->id]])
        ->post(route('checkout.process'), [
            'customer_name'    => $xssName,
            'customer_phone'   => '0901234567',
            'shipping_address' => 'Địa chỉ bảo mật 123',
            'payment_method'   => 'cod',
            'note'             => $xssNote,
        ]);

    $order = Order::first();
    $this->assertNotNull($order);

    // Truy cập trang thành công để kiểm tra render HTML
    $successPage = $this->get(route('checkout.success', ['order_code' => $order->order_code]));

    $successPage->assertOk();

    // Mã HTML thô KHÔNG BAO GIỜ được xuất trực tiếp
    $successPage->assertDontSee($xssName, false);
    $successPage->assertDontSee($xssNote, false);

    // Đã được Blade htmlspecialchars() escape an toàn thành thực thể HTML
    $successPage->assertSee(e($xssName), false);
});

it('escape an toàn ô tìm kiếm khi người dùng nhập payload tấn công XSS', function () {
    $xssQuery = '<script>alert("SEARCH_XSS")</script>';

    $response = $this->get(route('products.search', ['q' => $xssQuery]));

    $response->assertOk();

    // Khẳng định mã script không bị thực thi dưới dạng HTML thô
    $response->assertDontSee($xssQuery, false);
    $response->assertSee(e($xssQuery), false);
});

it('chặn khách hàng A truy cập trái phép vào trang xem đơn hàng của khách hàng B', function () {
    $userA = User::factory()->create(['email' => 'khachA_sec@gmail.com']);
    $userB = User::factory()->create(['email' => 'khachB_sec@gmail.com']);

    // Đơn hàng thuộc sở hữu của User B
    $orderB = Order::factory()->forUser($userB)->create([
        'order_code' => 'ORD-SECRET-USER-B',
    ]);

    // Khách hàng A đăng nhập vào hệ thống và cố tình đoán URL đơn hàng của Khách B
    $response = $this->actingAs($userA)->get(route('customer.orders.show', [
        'order_code' => $orderB->order_code,
    ]));

    // Hệ thống chặn đứng và trả về 404 Not Found (nhờ scope Auth::user()->orders()->firstOrFail)
    $response->assertNotFound();
});

it('từ chối tệp tải lên nếu không phải là định dạng hình ảnh hợp lệ (chống upload mã độc .php/.exe)', function () {
    // Giả lập tệp script php độc hại mạo danh ảnh
    $maliciousPhp = UploadedFile::fake()->create('shell_backdoor.php', 150, 'application/x-php');
    $maliciousExe = UploadedFile::fake()->create('virus_trojan.exe', 500, 'application/x-msdownload');
    $validImage   = UploadedFile::fake()->image('racket_real_photo.jpg', 800, 600);

    $rules = [
        'photo' => ['required', 'file', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
    ];

    // 1. File PHP bị từ chối
    $validatorPhp = Validator::make(['photo' => $maliciousPhp], $rules);
    $this->assertTrue($validatorPhp->fails());
    $this->assertArrayHasKey('photo', $validatorPhp->errors()->toArray());

    // 2. File EXE bị từ chối
    $validatorExe = Validator::make(['photo' => $maliciousExe], $rules);
    $this->assertTrue($validatorExe->fails());

    // 3. File hình ảnh hợp lệ được chấp thuận
    $validatorImage = Validator::make(['photo' => $validImage], $rules);
    $this->assertTrue($validatorImage->passes());
});
