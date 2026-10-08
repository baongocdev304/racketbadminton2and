<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;

/*
|--------------------------------------------------------------------------
| Nhóm 4: CheckoutTest - Quy trình Đặt hàng, Validate & Snapshot Giá
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->brand = Brand::factory()->create();
    $this->category = Category::factory()->create();

    $this->racket = Product::factory()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Cầu Lông Yonex Nanoflare 1000Z 97%',
        'sku'         => '2H-YON-NF1000Z-999',
        'price'       => 3200000,
        'status'      => 'available',
    ]);
});

it('cho phép đặt hàng thành công và tự động chuyển trạng thái vợt sang sold', function () {
    $response = $this->withSession(['cart' => [$this->racket->id]])
        ->post(route('checkout.process'), [
            'customer_name'    => 'Trần Hoàng Long',
            'customer_phone'   => '0912345678',
            'customer_email'   => 'long@gmail.com',
            'shipping_address' => 'Số 10 Lê Duẩn, Bến Nghé, Quận 1',
            'payment_method'   => 'cod',
        ]);

    $order = Order::first();
    $this->assertNotNull($order);
    $response->assertRedirect(route('checkout.success', ['order_code' => $order->order_code]));

    // Cây vợt chuyển sang sold
    $this->assertEquals('sold', $this->racket->fresh()->status);

    // Snapshot lưu vào order_items
    $this->assertDatabaseHas('order_items', [
        'order_id'     => $order->id,
        'product_id'   => $this->racket->id,
        'product_name' => $this->racket->name,
        'product_sku'  => $this->racket->sku,
        'price'        => 3200000,
    ]);
});

it('từ chối đặt hàng khi thiếu hoặc sai định dạng số điện thoại người nhận', function () {
    // 1. Số điện thoại sai định dạng (chỉ 5 chữ số)
    $responseInvalid = $this->withSession(['cart' => [$this->racket->id]])
        ->from(route('checkout.index'))
        ->post(route('checkout.process'), [
            'customer_name'    => 'Trần Văn Sai',
            'customer_phone'   => '12345',
            'shipping_address' => 'Địa chỉ mẫu',
            'payment_method'   => 'cod',
        ]);

    $responseInvalid->assertSessionHasErrors(['customer_phone']);
    $this->assertDatabaseCount('orders', 0);
    $this->assertEquals('available', $this->racket->fresh()->status);

    // 2. Không nhập số điện thoại
    $responseEmpty = $this->withSession(['cart' => [$this->racket->id]])
        ->from(route('checkout.index'))
        ->post(route('checkout.process'), [
            'customer_name'    => 'Trần Văn Thiếu',
            'customer_phone'   => '',
            'shipping_address' => 'Địa chỉ mẫu',
            'payment_method'   => 'cod',
        ]);

    $responseEmpty->assertSessionHasErrors(['customer_phone']);
    $this->assertDatabaseCount('orders', 0);
});

it('chặn truy cập thanh toán và chuyển về giỏ hàng khi giỏ trống', function () {
    // Truy cập GET trang thanh toán khi giỏ rỗng
    $responseGet = $this->withSession(['cart' => []])->get(route('checkout.index'));
    $responseGet->assertRedirect(route('cart.index'));
    $responseGet->assertSessionHas('warning');

    // Gửi POST xử lý đặt hàng khi giỏ rỗng
    $responsePost = $this->withSession(['cart' => []])->post(route('checkout.process'), [
        'customer_name'    => 'Khách Ảo',
        'customer_phone'   => '0901234567',
        'shipping_address' => 'Địa chỉ mẫu',
        'payment_method'   => 'cod',
    ]);
    $responsePost->assertRedirect(route('cart.index'));
    $responsePost->assertSessionHas('error');
});

it('bảo toàn snapshot giá trong order_items không đổi ngay cả khi giá sản phẩm gốc bị sửa đổi', function () {
    // 1. Khách mua cây vợt với giá ban đầu là 3.200.000đ
    $this->withSession(['cart' => [$this->racket->id]])
        ->post(route('checkout.process'), [
            'customer_name'    => 'Nguyễn Văn A',
            'customer_phone'   => '0901234567',
            'shipping_address' => 'Địa chỉ test',
            'payment_method'   => 'cod',
        ]);

    $orderItem = OrderItem::first();
    $this->assertEquals(3200000, $orderItem->price);

    // 2. Sau đó, quản trị viên sửa giá gốc cây vợt tăng lên 4.500.000đ trong bảng products
    $this->racket->update(['price' => 4500000]);

    // 3. Snapshot giá trong đơn hàng của khách vẫn giữ nguyên 3.200.000đ
    $this->assertEquals(3200000, $orderItem->fresh()->price);
    $this->assertEquals(4500000, $this->racket->fresh()->price);
});

it('tự động rollback toàn bộ dữ liệu và không tạo đơn hàng rác nếu xảy ra lỗi giữa chừng', function () {
    // Giả lập cây vợt đã bị người khác đặt mua ngay trước khi transaction bắt đầu
    $this->racket->update(['status' => 'sold']);

    $response = $this->withSession(['cart' => [$this->racket->id]])
        ->post(route('checkout.process'), [
            'customer_name'    => 'Khách Đến Muộn',
            'customer_phone'   => '0988888888',
            'shipping_address' => 'Địa chỉ test',
            'payment_method'   => 'cod',
        ]);

    // Bị chuyển hướng về giỏ kèm thông báo lỗi
    $response->assertRedirect(route('cart.index'));
    $response->assertSessionHas('error');

    // Rollback hoàn toàn: Không có đơn hàng hay dòng order_item nào được tạo
    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('order_items', 0);
});
