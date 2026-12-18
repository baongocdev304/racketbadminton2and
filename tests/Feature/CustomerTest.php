<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| T3: Bộ Test Pest Dành Riêng Cho Phía Khách Hàng (Customer Feature Tests)
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->brand = Brand::factory()->create(['name' => 'Yonex', 'slug' => 'yonex']);
    $this->category = Category::factory()->create(['name' => 'Vợt Cầu Lông', 'slug' => 'vot-cau-long']);
});

/*
|--------------------------------------------------------------------------
| 1. Nhóm Tài khoản
|--------------------------------------------------------------------------
*/

it('tài khoản: đăng ký hợp lệ', function () {
    $response = $this->post(route('register'), [
        'name'                  => 'Nguyễn Văn Test',
        'email'                 => 'nguyenvantest@example.com',
        'phone'                 => '0901234567',
        'password'              => 'MatKhauBaoMat123@',
        'password_confirmation' => 'MatKhauBaoMat123@',
    ]);

    $response->assertRedirect(route('home'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'email' => 'nguyenvantest@example.com',
        'role'  => 'customer',
    ]);

    $this->assertAuthenticated();
});

it('tài khoản: trùng email', function () {
    User::factory()->create([
        'email' => 'trungemail@example.com',
    ]);

    $response = $this->from(route('register'))->post(route('register'), [
        'name'                  => 'Người Dùng Thứ Hai',
        'email'                 => 'trungemail@example.com',
        'phone'                 => '0912345678',
        'password'              => 'MatKhau123@',
        'password_confirmation' => 'MatKhau123@',
    ]);

    $response->assertRedirect(route('register'));
    $response->assertSessionHasErrors(['email']);
    $this->assertGuest();
});

it('tài khoản: đăng nhập sai mật khẩu', function () {
    $user = User::factory()->create([
        'email'    => 'khachhang@example.com',
        'password' => bcrypt('matkhau_dung_123'),
        'role'     => 'customer',
    ]);

    $response = $this->from(route('login'))->post(route('login'), [
        'email'    => $user->email,
        'password' => 'matkhau_sai_hoan_toan',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['email']);
    $this->assertGuest();
});

it('tài khoản: customer vào /admin bị chặn', function () {
    $customer = User::factory()->customer()->create();

    $response = $this->actingAs($customer)->get('/admin');

    $response->assertForbidden();
});

it('tài khoản: admin vào được', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get('/admin');

    $response->assertOk();
});

it('tài khoản: chưa verify email không vào được trang đăng bán', function () {
    $unverifiedUser = User::factory()->unverified()->create();

    $response = $this->actingAs($unverifiedUser)->get(route('seller.products.create'));

    $response->assertRedirect(route('verification.notice'));
});

/*
|--------------------------------------------------------------------------
| 2. Nhóm Danh sách / Tìm kiếm
|--------------------------------------------------------------------------
*/

it('danh sách/tìm kiếm: lọc brand', function () {
    $brandVictor = Brand::factory()->create(['name' => 'Victor', 'slug' => 'victor']);

    $racketYonex = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Yonex Astrox 88D Pro',
    ]);

    $racketVictor = Product::factory()->approved()->available()->create([
        'brand_id'    => $brandVictor->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Victor Thruster Ryuga II',
    ]);

    $response = $this->get(route('products.index', ['brand' => 'yonex']));

    $response->assertOk();
    $response->assertSee($racketYonex->name);
    $response->assertDontSee($racketVictor->name);
});

it('danh sách/tìm kiếm: khoảng giá', function () {
    $cheapRacket = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Yonex Phân Khúc Học Sinh 800k',
        'price'       => 800000,
    ]);

    $expensiveRacket = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Yonex Cao Cấp Thi Đấu 3.5Tr',
        'price'       => 3500000,
    ]);

    $response = $this->get(route('products.index', ['price_range' => 'under_1m']));

    $response->assertOk();
    $response->assertSee($cheapRacket->name);
    $response->assertDontSee($expensiveRacket->name);
});

it('danh sách/tìm kiếm: 3U + tình trạng A cùng lúc', function () {
    $targetRacket = Product::factory()->approved()->available()->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Vợt Yonex Chuẩn 3U Hạng A Cực Phẩm',
        'weight_class'    => '3U',
        'condition_grade' => 'A',
    ]);

    $wrongGradeRacket = Product::factory()->approved()->available()->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Vợt Yonex 3U Nhưng Hạng C Trầy Xước',
        'weight_class'    => '3U',
        'condition_grade' => 'C',
    ]);

    $wrongWeightRacket = Product::factory()->approved()->available()->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Vợt Yonex Hạng A Nhưng Bản 4U Nhẹ',
        'weight_class'    => '4U',
        'condition_grade' => 'A',
    ]);

    $response = $this->get(route('products.index', [
        'weight'          => '3U',
        'condition_grade' => 'A',
    ]));

    $response->assertOk();
    $response->assertSee($targetRacket->name);
    $response->assertDontSee($wrongGradeRacket->name);
    $response->assertDontSee($wrongWeightRacket->name);
});

it('danh sách/tìm kiếm: sắp xếp giá tăng/giảm', function () {
    $racketLow = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Yonex Giá Thấp Nhất',
        'price'       => 1000000,
    ]);

    $racketHigh = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Yonex Giá Cao Nhất',
        'price'       => 4000000,
    ]);

    $resAsc = $this->get(route('products.index', ['sort' => 'price_asc']));
    $resAsc->assertOk();
    $resAsc->assertSeeInOrder([$racketLow->name, $racketHigh->name]);

    $resDesc = $this->get(route('products.index', ['sort' => 'price_desc']));
    $resDesc->assertOk();
    $resDesc->assertSeeInOrder([$racketHigh->name, $racketLow->name]);
});

it('danh sách/tìm kiếm: tìm không phân biệt hoa thường', function () {
    $racket = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Cầu Lông Yonex Astrox 100ZZ Kurenai',
    ]);

    $response = $this->get(route('products.search', ['q' => 'asTRox 100zz']));

    $response->assertOk();
    $response->assertSee($racket->name);
});

it('danh sách/tìm kiếm: từ khóa không có kết quả', function () {
    $response = $this->get(route('products.search', ['q' => 'tu-khoa-chac-chan-khong-ton-tai-xyz999']));

    $response->assertOk();
    $response->assertSee('Không tìm thấy cây vợt phù hợp');
});

it('danh sách/tìm kiếm: tham số sort/filter lạ không gây 500', function () {
    $response = $this->get(route('products.index', [
        'sort'            => "hack_or_inject' OR '1'='1",
        'price_range'     => 'invalid_range_payload',
        'weight'          => '99U',
        'condition_grade' => 'Z',
    ]));

    $response->assertOk();
});

it('danh sách/tìm kiếm: trang vượt quá số trang', function () {
    Product::factory()->count(3)->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $response = $this->get(route('products.index', ['page' => 9999]));

    $response->assertOk();
    $response->assertSee('Không tìm thấy cây vợt phù hợp');
});

it('danh sách/tìm kiếm: vợt sold hiện nhãn Đã bán và không có nút mua', function () {
    $soldRacket = Product::factory()->approved()->sold()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Yonex Nanoflare Đã Bán Xong',
        'slug'        => 'vot-yonex-nanoflare-da-ban-xong',
    ]);

    $response = $this->get(route('products.show', ['slug' => $soldRacket->slug]));

    $response->assertOk();
    $response->assertSee('Cây vợt độc bản này đã bán');
    $response->assertDontSee('Mua Ngay Cây Này');
    $response->assertDontSee('Thêm Vào Giỏ Hàng');
});

/*
|--------------------------------------------------------------------------
| 3. Nhóm Chi tiết sản phẩm
|--------------------------------------------------------------------------
*/

it('chi tiết: slug hợp lệ hiện đủ thông tin', function () {
    $racket = Product::factory()->approved()->available()->create([
        'brand_id'        => $this->brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Vợt Cầu Lông Yonex Arcsaber 11 Pro 99%',
        'slug'            => 'vot-yonex-arcsaber-11-pro-99',
        'price'           => 3400000,
        'condition_grade' => 'A',
    ]);

    $response = $this->get(route('products.show', ['slug' => $racket->slug]));

    $response->assertOk();
    $response->assertSee($racket->name);
    $response->assertSee($this->brand->name);
    $response->assertSee($racket->formatted_price);
    $response->assertSee('Hạng A');
});

it('chi tiết: slug không tồn tại 404', function () {
    $response = $this->get('/vot/slug-hoan-toan-khong-ton-tai-123456.html');

    $response->assertNotFound();
});

it('chi tiết: vợt pending/needs_changes/rejected/draft trả 404 với khách (chủ tin và admin xem được)', function () {
    $seller = User::factory()->seller()->create();
    $otherCustomer = User::factory()->customer()->create();
    $admin = User::factory()->admin()->create();

    $unapprovedProducts = [
        'pending'       => Product::factory()->pending()->create(['seller_id' => $seller->id, 'slug' => 'racket-pending']),
        'needs_changes' => Product::factory()->needsChanges()->create(['seller_id' => $seller->id, 'slug' => 'racket-needs-changes']),
        'rejected'      => Product::factory()->rejected()->create(['seller_id' => $seller->id, 'slug' => 'racket-rejected']),
        'draft'         => Product::factory()->draft()->create(['seller_id' => $seller->id, 'slug' => 'racket-draft']),
    ];

    foreach ($unapprovedProducts as $status => $product) {
        // 1. Khách vãng lai (Guest) -> 404
        auth()->logout();
        $this->get(route('products.show', ['slug' => $product->slug]))
            ->assertNotFound();

        // 2. Khách hàng khác (Other Customer) -> 404
        $this->actingAs($otherCustomer)->get(route('products.show', ['slug' => $product->slug]))
            ->assertNotFound();

        // 3. Chủ tin (Seller) -> 200 OK
        $this->actingAs($seller)->get(route('products.show', ['slug' => $product->slug]))
            ->assertOk();

        // 4. Quản trị viên (Admin) -> 200 OK
        $this->actingAs($admin)->get(route('products.show', ['slug' => $product->slug]))
            ->assertOk();
    }
});

/*
|--------------------------------------------------------------------------
| 4. Nhóm Giỏ hàng
|--------------------------------------------------------------------------
*/

it('giỏ hàng: thêm', function () {
    $racket = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $response = $this->post(route('cart.add'), [
        'product_id' => $racket->id,
    ]);

    $response->assertSessionHas('success');
    expect(session('cart'))->toBe([$racket->id]);
});

it('giỏ hàng: thêm trùng không tăng số lượng', function () {
    $racket = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $this->post(route('cart.add'), ['product_id' => $racket->id]);
    expect(session('cart'))->toHaveCount(1);

    // Bấm thêm lần 2
    $this->post(route('cart.add'), ['product_id' => $racket->id]);
    expect(session('cart'))->toHaveCount(1)
        ->and(session('cart'))->toBe([$racket->id]);
});

it('giỏ hàng: xóa', function () {
    $racket = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $this->withSession(['cart' => [$racket->id]]);

    $response = $this->post(route('cart.remove', ['id' => $racket->id]));

    $response->assertSessionHas('success');
    expect(session('cart'))->toBeEmpty();
});

it('giỏ hàng: tổng tiền đúng', function () {
    // Trường hợp 1: Dưới 2 triệu -> có phí ship 30.000đ
    $cheap = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'price'       => 800000,
    ]);

    $this->withSession(['cart' => [$cheap->id]]);
    $resUnder2m = $this->get(route('cart.index'));
    $resUnder2m->assertOk();
    $resUnder2m->assertSee('800.000đ');
    $resUnder2m->assertSee('30.000đ'); // Phí vận chuyển
    $resUnder2m->assertSee('830.000đ'); // Tổng thanh toán

    // Trường hợp 2: Trên 2 triệu -> Miễn phí ship
    $expensive = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'price'       => 2500000,
    ]);

    $this->withSession(['cart' => [$expensive->id]]);
    $resOver2m = $this->get(route('cart.index'));
    $resOver2m->assertOk();
    $resOver2m->assertSee('2.500.000đ');
    $resOver2m->assertSee('MIỄN PHÍ');
});

it('giỏ hàng: giỏ giữ lại sau đăng nhập', function () {
    $racket1 = Product::factory()->approved()->available()->create(['brand_id' => $this->brand->id, 'category_id' => $this->category->id]);
    $racket2 = Product::factory()->approved()->available()->create(['brand_id' => $this->brand->id, 'category_id' => $this->category->id]);

    $user = User::factory()->create([
        'email'    => 'usergiothang@example.com',
        'password' => bcrypt('matkhau123'),
        'role'     => 'customer',
    ]);

    // Khách vãng lai thêm vào giỏ trước khi đăng nhập
    $this->withSession(['cart' => [$racket1->id, $racket2->id]]);

    $response = $this->post(route('login'), [
        'email'    => 'usergiothang@example.com',
        'password' => 'matkhau123',
    ]);

    $response->assertRedirect(route('home'));

    $this->assertDatabaseHas('cart_items', [
        'user_id'    => $user->id,
        'product_id' => $racket1->id,
    ]);
    $this->assertDatabaseHas('cart_items', [
        'user_id'    => $user->id,
        'product_id' => $racket2->id,
    ]);
});

it('giỏ hàng: vợt trong giỏ bị mua trước thì bị loại và có thông báo', function () {
    $racket = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Yonex Đang Trong Giỏ Bị Mua Mất',
    ]);

    $this->withSession(['cart' => [$racket->id]]);

    // Cây vợt bị người khác chốt mua -> đổi thành sold
    $racket->update(['status' => 'sold']);

    // Khách truy cập vào trang thanh toán
    $response = $this->get(route('checkout.index'));

    // Chuyển hướng về giỏ kèm thông báo
    $response->assertRedirect(route('cart.index'));
    $response->assertSessionHas('error');

    // Kiểm tra xem cây vợt không khả dụng có được tự động loại khỏi giỏ hay không
    expect(session('cart'))->not->toContain($racket->id);
});

it('giỏ hàng: vợt chưa duyệt không thêm được vào giỏ dù gửi request trực tiếp', function () {
    $pendingRacket = Product::factory()->pending()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $response = $this->post(route('cart.add'), [
        'product_id' => $pendingRacket->id,
    ]);

    // Cây vợt chưa approved không được thêm vào giỏ
    expect(session('cart', []))->not->toContain($pendingRacket->id);
});

/*
|--------------------------------------------------------------------------
| 5. Nhóm Đặt hàng
|--------------------------------------------------------------------------
*/

it('đặt hàng: COD thành công (tạo order, order_items lưu snapshot tên/giá, vợt đổi status)', function () {
    $racket = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Yonex COD Test',
        'sku'         => '2H-COD-TEST-001',
        'price'       => 2800000,
    ]);

    $response = $this->withSession(['cart' => [$racket->id]])
        ->post(route('checkout.process'), [
            'customer_name'    => 'Lê Hoàng Nam',
            'customer_phone'   => '0909123456',
            'customer_email'   => 'nam@gmail.com',
            'shipping_address' => 'Số 123 Nguyễn Thị Minh Khai, Q1',
            'payment_method'   => 'cod',
        ]);

    $order = Order::first();
    expect($order)->not->toBeNull();
    $response->assertRedirect(route('checkout.success', ['order_code' => $order->order_code]));

    // Vợt chuyển trạng thái sang sold
    expect($racket->fresh()->status)->toBe('sold');

    // order_items lưu snapshot đầy đủ
    $this->assertDatabaseHas('order_items', [
        'order_id'     => $order->id,
        'product_id'   => $racket->id,
        'product_name' => 'Vợt Yonex COD Test',
        'product_sku'  => '2H-COD-TEST-001',
        'price'        => 2800000,
    ]);
});

it('đặt hàng: thiếu/sai SĐT', function () {
    $racket = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    // Thiếu SĐT
    $resMissing = $this->withSession(['cart' => [$racket->id]])
        ->from(route('checkout.index'))
        ->post(route('checkout.process'), [
            'customer_name'    => 'Khách Thiếu SĐT',
            'customer_phone'   => '',
            'shipping_address' => 'Địa chỉ mẫu',
            'payment_method'   => 'cod',
        ]);
    $resMissing->assertSessionHasErrors(['customer_phone']);
    $this->assertDatabaseCount('orders', 0);

    // Sai định dạng SĐT (chỉ 4 chữ số)
    $resInvalid = $this->withSession(['cart' => [$racket->id]])
        ->from(route('checkout.index'))
        ->post(route('checkout.process'), [
            'customer_name'    => 'Khách Sai SĐT',
            'customer_phone'   => '1234',
            'shipping_address' => 'Địa chỉ mẫu',
            'payment_method'   => 'cod',
        ]);
    $resInvalid->assertSessionHasErrors(['customer_phone']);
    $this->assertDatabaseCount('orders', 0);
});

it('đặt hàng: giỏ trống', function () {
    // 1. GET /thanh-toan khi giỏ trống
    $resGet = $this->withSession(['cart' => []])->get(route('checkout.index'));
    $resGet->assertRedirect(route('cart.index'));
    $resGet->assertSessionHas('warning');

    // 2. POST /thanh-toan/xu-ly khi giỏ trống
    $resPost = $this->withSession(['cart' => []])->post(route('checkout.process'), [
        'customer_name'    => 'Khách Đặt Ảo',
        'customer_phone'   => '0901234567',
        'shipping_address' => 'Địa chỉ mẫu',
        'payment_method'   => 'cod',
    ]);
    $resPost->assertRedirect(route('cart.index'));
    $resPost->assertSessionHas('error');
    $this->assertDatabaseCount('orders', 0);
});

it('đặt hàng: đổi giá sản phẩm sau khi đặt không ảnh hưởng đơn cũ', function () {
    $racket = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'price'       => 2000000,
    ]);

    $this->withSession(['cart' => [$racket->id]])
        ->post(route('checkout.process'), [
            'customer_name'    => 'Nguyễn Văn Đặt',
            'customer_phone'   => '0909888999',
            'shipping_address' => 'Địa chỉ test',
            'payment_method'   => 'cod',
        ]);

    $orderItem = OrderItem::first();
    expect($orderItem->price)->toBe(2000000);

    // Sau khi đặt, admin đổi giá niêm yết trong bảng products
    $racket->update(['price' => 5000000]);

    // Giá snapshot trong order_items vẫn giữ nguyên 2.000.000đ
    expect($orderItem->fresh()->price)->toBe(2000000)
        ->and($racket->fresh()->price)->toBe(5000000);
});

it('đặt hàng: lỗi giữa chừng thì rollback hoàn toàn', function () {
    $racket = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    // Giả lập vợt đã bị người khác mua trước ngay trước transaction
    $racket->update(['status' => 'sold']);

    $response = $this->withSession(['cart' => [$racket->id]])
        ->post(route('checkout.process'), [
            'customer_name'    => 'Khách Đến Sau',
            'customer_phone'   => '0988776655',
            'shipping_address' => 'Địa chỉ mẫu',
            'payment_method'   => 'cod',
        ]);

    $response->assertRedirect(route('cart.index'));
    $response->assertSessionHas('error');

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('order_items', 0);
});

it('đặt hàng: tra cứu đơn đúng mã+SĐT', function () {
    $order = Order::factory()->confirmed()->create([
        'order_code'     => 'ORD-20261014-MATCH1',
        'customer_name'  => 'Trương Gia Bảo',
        'customer_phone' => '0933112233',
        'total_amount'   => 3100000,
    ]);

    OrderItem::factory()->create([
        'order_id'     => $order->id,
        'product_name' => 'Vợt Cầu Lông Yonex Nanoflare 800 Pro 99%',
        'price'        => 3100000,
    ]);

    $response = $this->post(route('orders.lookup'), [
        'order_code'     => 'ORD-20261014-MATCH1',
        'customer_phone' => '0933112233',
    ]);

    $response->assertOk();
    $response->assertSee('ORD-20261014-MATCH1');
    $response->assertSee('Trương Gia Bảo');
    $response->assertSee('Vợt Cầu Lông Yonex Nanoflare 800 Pro 99%');
});

it('đặt hàng: sai SĐT không lộ dữ liệu', function () {
    $order = Order::factory()->confirmed()->create([
        'order_code'     => 'ORD-20261014-SECRET1',
        'customer_name'  => 'Người Nhận Tuyệt Mật',
        'customer_phone' => '0933112233',
    ]);

    $response = $this->post(route('orders.lookup'), [
        'order_code'     => 'ORD-20261014-SECRET1',
        'customer_phone' => '0999999999', // SĐT sai
    ]);

    $response->assertOk();
    $response->assertSee('Không tìm thấy đơn hàng nào khớp với thông tin đã nhập');
    $response->assertDontSee('Người Nhận Tuyệt Mật');
});
