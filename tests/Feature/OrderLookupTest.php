<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;

/*
|--------------------------------------------------------------------------
| Nhóm 6: OrderLookupTest - Tra cứu Tiến độ Đơn hàng Bằng Mã & SĐT
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->order = Order::factory()->create([
        'order_code'       => 'ORD-20261008-TEST1',
        'customer_name'    => 'Nguyễn Bảo Ngọc',
        'customer_phone'   => '0901234567',
        'total_amount'     => 2850000,
        'status'           => 'confirmed',
    ]);

    OrderItem::factory()->create([
        'order_id'     => $this->order->id,
        'product_name' => 'Vợt Cầu Lông Victor Ryuga II Pro Cũ 97%',
        'price'        => 2850000,
    ]);
});

it('tra cứu thấy chi tiết đơn hàng khi nhập đúng mã đơn và số điện thoại người nhận', function () {
    $response = $this->post(route('orders.lookup'), [
        'order_code'     => 'ORD-20261008-TEST1',
        'customer_phone' => '0901234567',
    ]);

    $response->assertOk();
    $response->assertSee('ORD-20261008-TEST1');
    $response->assertSee('Nguyễn Bảo Ngọc');
    $response->assertSee('Vợt Cầu Lông Victor Ryuga II Pro Cũ 97%');
    $response->assertSee('Đã xác nhận');
});

it('không hiển thị thông tin đơn hàng và báo lỗi khi nhập đúng mã đơn nhưng sai số điện thoại', function () {
    $response = $this->post(route('orders.lookup'), [
        'order_code'     => 'ORD-20261008-TEST1',
        'customer_phone' => '0987654321', // SĐT khác hoàn toàn
    ]);

    $response->assertOk();
    $response->assertSee('Không tìm thấy đơn hàng nào khớp với thông tin đã nhập');
    $response->assertDontSee('Nguyễn Bảo Ngọc');
});

it('báo lỗi khi nhập mã đơn hàng không tồn tại trong hệ thống', function () {
    $response = $this->post(route('orders.lookup'), [
        'order_code'     => 'ORD-MA-KHONG-CO-THAT',
        'customer_phone' => '0901234567',
    ]);

    $response->assertOk();
    $response->assertSee('Không tìm thấy đơn hàng nào khớp với thông tin đã nhập');
});
