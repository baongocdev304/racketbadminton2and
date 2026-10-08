<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Nhóm 3: CartTest - Quản lý Giỏ hàng Độc bản 2Hand
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->brand = Brand::factory()->create();
    $this->category = Category::factory()->create();

    $this->product = Product::factory()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Cầu Lông Yonex Arcsaber 11 Pro 98%',
        'status'      => 'available',
    ]);
});

it('cho phép khách thêm cây vợt có sẵn vào giỏ hàng thành công', function () {
    $response = $this->post(route('cart.add'), [
        'product_id' => $this->product->id,
    ]);

    $response->assertSessionHas('success');
    $this->assertEquals([$this->product->id], session('cart'));
});

it('xóa cây vợt khỏi giỏ hàng thành công', function () {
    // Thêm vào giỏ trước
    session(['cart' => [$this->product->id]]);

    $response = $this->post(route('cart.remove', ['id' => $this->product->id]));

    $response->assertSessionHas('success');
    $this->assertEmpty(session('cart'));
});

it('thêm trùng một cây vợt không làm tăng số lượng vì là hàng độc bản duy nhất', function () {
    // Bấm thêm lần 1
    $this->post(route('cart.add'), ['product_id' => $this->product->id]);
    $this->assertCount(1, session('cart'));

    // Bấm thêm lần 2 cùng cây vợt đó
    $this->post(route('cart.add'), ['product_id' => $this->product->id]);

    // Số lượng trong giỏ vẫn chỉ là 1 cây duy nhất
    $this->assertCount(1, session('cart'));
    $this->assertEquals([$this->product->id], session('cart'));
});

it('tự động gộp giỏ hàng từ session vào cơ sở dữ liệu khi khách hàng đăng nhập', function () {
    $user = User::factory()->create([
        'email'    => 'khach@gmail.com',
        'password' => bcrypt('password123'),
        'role'     => 'customer',
    ]);

    $product2 = Product::factory()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'status'      => 'available',
    ]);

    // Khách vãng lai thêm 2 cây vợt vào giỏ hàng trước khi đăng nhập
    $this->withSession(['cart' => [$this->product->id, $product2->id]]);

    // Thực hiện đăng nhập
    $response = $this->post(route('login'), [
        'email'    => 'khach@gmail.com',
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('home'));

    // Giỏ hàng trong cơ sở dữ liệu đã có đủ 2 cây vợt của user
    $this->assertDatabaseHas('cart_items', [
        'user_id'    => $user->id,
        'product_id' => $this->product->id,
    ]);
    $this->assertDatabaseHas('cart_items', [
        'user_id'    => $user->id,
        'product_id' => $product2->id,
    ]);

    // Session cart cũ đã được dọn sạch để chuyển giao cho DB cart
    $this->assertEmpty(session('cart'));
});
