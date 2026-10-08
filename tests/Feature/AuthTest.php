<?php

use App\Models\User;

/*
|--------------------------------------------------------------------------
| Nhóm 1: AuthTest - Kiểm thử Xác thực & Phân quyền
|--------------------------------------------------------------------------
*/

it('cho phép khách hàng đăng ký tài khoản mới thành công', function () {
    $response = $this->post(route('register'), [
        'name'                  => 'Nguyễn Văn Test',
        'email'                 => 'nguyenvantest@gmail.com',
        'phone'                 => '0901234567',
        'password'              => 'MatKhauBaoMat123@',
        'password_confirmation' => 'MatKhauBaoMat123@',
    ]);

    $response->assertRedirect(route('home'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'email' => 'nguyenvantest@gmail.com',
        'role'  => 'customer',
    ]);

    $this->assertAuthenticated();
});

it('báo lỗi và không cho đăng nhập khi nhập sai mật khẩu', function () {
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

it('chặn khách hàng thường role=customer truy cập vào trang quản trị /admin', function () {
    $customer = User::factory()->create([
        'role' => 'customer',
    ]);

    $response = $this->actingAs($customer)->get('/admin');

    // Filament User contract chặn role!=admin bằng HTTP 403 Forbidden
    $response->assertForbidden();
});

it('cho phép quản trị viên role=admin truy cập thành công vào trang /admin và /admin/banners', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get('/admin');
    $response->assertOk();

    $bannerResponse = $this->actingAs($admin)->get('/admin/banners');
    $bannerResponse->assertOk();
    $bannerResponse->assertSee('Banner Quảng Cáo');
});
