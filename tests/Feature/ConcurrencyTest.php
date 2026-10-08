<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Nhóm 5: ConcurrencyTest - Mô phỏng Tranh mua Cây vợt Độc bản Duy nhất
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->brand = Brand::factory()->create(['name' => 'Yonex']);
    $this->category = Category::factory()->create(['name' => 'Vợt Cầu Lông']);

    // Tạo đúng 1 cây vợt 2hand ĐỘC BẢN DUY NHẤT (Available)
    $this->uniqueRacket = Product::factory()->create([
        'brand_id'          => $this->brand->id,
        'category_id'       => $this->category->id,
        'name'              => 'Vợt Cầu Lông Yonex Astrox 100ZZ Kurenai 98%',
        'sku'               => '2H-YON-100ZZ-DOCBAN',
        'price'             => 3500000,
        'status'            => 'available',
    ]);

    $this->userA = User::factory()->create([
        'name'  => 'Khách Hàng A',
        'email' => 'khachA@gmail.com',
    ]);

    $this->userB = User::factory()->create([
        'name'  => 'Khách Hàng B',
        'email' => 'khachB@gmail.com',
    ]);
});

it('mô phỏng 2 khách cùng đặt 1 cây vợt độc bản và chỉ 1 đơn được chấp nhận', function () {
    // 1. Khách A bấm thanh toán trước
    $responseA = $this->actingAs($this->userA)
        ->withSession(['cart' => [$this->uniqueRacket->id]])
        ->post(route('checkout.process'), [
            'customer_name'    => 'Khách Hàng A',
            'customer_phone'   => '0901234567',
            'customer_email'   => 'khachA@gmail.com',
            'shipping_address' => '123 Đường A, Q1, TP.HCM',
            'payment_method'   => 'cod',
        ]);

    // Khách A thành công
    $orderA = Order::first();
    $this->assertNotNull($orderA);
    $responseA->assertRedirect(route('checkout.success', ['order_code' => $orderA->order_code]));
    $this->assertEquals('sold', $this->uniqueRacket->fresh()->status);

    // 2. Khách B cũng có cây vợt này trong giỏ từ trước và bấm thanh toán sau
    $responseB = $this->actingAs($this->userB)
        ->withSession(['cart' => [$this->uniqueRacket->id]])
        ->post(route('checkout.process'), [
            'customer_name'    => 'Khách Hàng B',
            'customer_phone'   => '0988776655',
            'customer_email'   => 'khachB@gmail.com',
            'shipping_address' => '456 Đường B, Q3, TP.HCM',
            'payment_method'   => 'cod',
        ]);

    // Khách B bị từ chối và đẩy về giỏ hàng
    $responseB->assertRedirect(route('cart.index'));
    $responseB->assertSessionHas('error');

    // Khẳng định trong hệ thống chỉ có DUY NHẤT 1 đơn hàng của khách A
    $this->assertDatabaseCount('orders', 1);
    $this->assertEquals($this->userA->id, Order::first()->user_id);
});

it('mô phỏng lockForUpdate ngăn chặn race condition ở tầng database transaction', function () {
    $successCount = 0;
    $failureCount = 0;

    $simulateCheckout = function ($customerName) use (&$successCount, &$failureCount) {
        try {
            DB::transaction(function () use ($customerName) {
                // Khóa dòng sản phẩm với lockForUpdate
                $product = Product::where('id', $this->uniqueRacket->id)
                    ->lockForUpdate()
                    ->first();

                if ($product->status !== 'available') {
                    throw new \Exception("Cây vợt đã bị khách khác mua.");
                }

                // Cập nhật trạng thái thành sold
                $product->update(['status' => 'sold']);

                // Tạo đơn hàng
                Order::create([
                    'order_code'       => 'ORD-RACE-' . rand(1000, 9999),
                    'customer_name'    => $customerName,
                    'customer_phone'   => '0901234567',
                    'shipping_address' => 'Địa chỉ test',
                    'total_amount'     => $product->price,
                    'payment_method'   => 'cod',
                    'status'           => 'pending',
                ]);
            });

            $successCount++;
        } catch (\Exception $e) {
            $failureCount++;
        }
    };

    // Chạy tuần tự 2 giao dịch mô phỏng
    $simulateCheckout('Khách Hàng 1');
    $simulateCheckout('Khách Hàng 2');

    // Đúng 1 giao dịch thành công, 1 giao dịch bị chặn lại
    $this->assertEquals(1, $successCount);
    $this->assertEquals(1, $failureCount);
    $this->assertDatabaseCount('orders', 1);
    $this->assertEquals('sold', $this->uniqueRacket->fresh()->status);
});
