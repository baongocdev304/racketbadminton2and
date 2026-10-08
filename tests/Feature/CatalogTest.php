<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;

/*
|--------------------------------------------------------------------------
| Nhóm 2: CatalogTest - Danh mục, Bộ lọc thông số 2Hand & Tìm kiếm
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->category = Category::factory()->create([
        'name' => 'Vợt Cầu Lông',
        'slug' => 'vot-cau-long',
    ]);
});

it('lọc danh sách vợt chính xác theo thương hiệu', function () {
    $brandYonex = Brand::factory()->create(['name' => 'Yonex', 'slug' => 'yonex']);
    $brandVictor = Brand::factory()->create(['name' => 'Victor', 'slug' => 'victor']);

    $racketYonex = Product::factory()->create([
        'brand_id'    => $brandYonex->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Yonex Astrox 88D Pro Cũ 99%',
        'status'      => 'available',
    ]);

    $racketVictor = Product::factory()->create([
        'brand_id'    => $brandVictor->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Victor Ryuga II Cũ 95%',
        'status'      => 'available',
    ]);

    $response = $this->get(route('products.index', ['brand' => 'yonex']));

    $response->assertOk();
    $response->assertSee($racketYonex->name);
    $response->assertDontSee($racketVictor->name);
});

it('lọc danh sách vợt chính xác theo khoảng giá', function () {
    $brand = Brand::factory()->create();

    $cheapRacket = Product::factory()->create([
        'brand_id'    => $brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Giá Rẻ Học Sinh 800k',
        'price'       => 800000,
        'status'      => 'available',
    ]);

    $expensiveRacket = Product::factory()->create([
        'brand_id'    => $brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Cao Cấp Thi Đấu 3.5Tr',
        'price'       => 3500000,
        'status'      => 'available',
    ]);

    // Lọc phân khúc dưới 1 triệu
    $response = $this->get(route('products.index', ['price_range' => 'under_1m']));

    $response->assertOk();
    $response->assertSee($cheapRacket->name);
    $response->assertDontSee($expensiveRacket->name);
});

it('lọc danh sách vợt theo trọng lượng weight_class 3U hoặc 4U', function () {
    $brand = Brand::factory()->create();

    $racket3U = Product::factory()->create([
        'brand_id'     => $brand->id,
        'category_id'  => $this->category->id,
        'name'         => 'Vợt Nặng Tay Bản 3U Đầm Đầu',
        'weight_class' => '3U',
        'status'       => 'available',
    ]);

    $racket4U = Product::factory()->create([
        'brand_id'     => $brand->id,
        'category_id'  => $this->category->id,
        'name'         => 'Vợt Vừa Tay Bản 4U Dễ Thuần',
        'weight_class' => '4U',
        'status'       => 'available',
    ]);

    $response = $this->get(route('products.index', ['weight' => '3U']));

    $response->assertOk();
    $response->assertSee($racket3U->name);
    $response->assertDontSee($racket4U->name);
});

it('lọc danh sách vợt theo phân hạng tình trạng ngoại hình condition_grade', function () {
    $brand = Brand::factory()->create();

    $gradeARacket = Product::factory()->create([
        'brand_id'        => $brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Vợt Hạng A Keng 99% Không Tì Vết',
        'condition_grade' => 'A',
        'status'          => 'available',
    ]);

    $gradeCRacket = Product::factory()->create([
        'brand_id'        => $brand->id,
        'category_id'     => $this->category->id,
        'name'            => 'Vợt Hạng C Tróc Sơn Viền Giá Mềm',
        'condition_grade' => 'C',
        'status'          => 'available',
    ]);

    $response = $this->get(route('products.index', ['condition_grade' => 'A']));

    $response->assertOk();
    $response->assertSee($gradeARacket->name);
    $response->assertDontSee($gradeCRacket->name);
});

it('sắp xếp danh sách vợt theo giá tăng dần và giảm dần', function () {
    $brand = Brand::factory()->create();

    $racketLow = Product::factory()->create([
        'brand_id'    => $brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Apacs Giá Thấp',
        'price'       => 1000000,
        'status'      => 'available',
    ]);

    $racketHigh = Product::factory()->create([
        'brand_id'    => $brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Yonex Giá Cao',
        'price'       => 4000000,
        'status'      => 'available',
    ]);

    // Giá tăng dần: Thấp xuất hiện trước Cao
    $resAsc = $this->get(route('products.index', ['sort' => 'price_asc']));
    $resAsc->assertOk();
    $resAsc->assertSeeInOrder([$racketLow->name, $racketHigh->name]);

    // Giá giảm dần: Cao xuất hiện trước Thấp
    $resDesc = $this->get(route('products.index', ['sort' => 'price_desc']));
    $resDesc->assertOk();
    $resDesc->assertSeeInOrder([$racketHigh->name, $racketLow->name]);
});

it('tìm kiếm vợt không phân biệt chữ hoa chữ thường', function () {
    $brand = Brand::factory()->create(['name' => 'Yonex']);

    $racket = Product::factory()->create([
        'brand_id'    => $brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Cầu Lông Yonex Astrox 100ZZ Kurenai',
        'status'      => 'available',
    ]);

    // Tìm kiếm chữ hoa/thường xen kẽ: "asTRox 100zz"
    $response = $this->get(route('products.search', ['q' => 'asTRox 100zz']));

    $response->assertOk();
    $response->assertSee($racket->name);
});

it('hiển thị nhãn đã bán và khóa nút đặt hàng khi cây vợt có status là sold', function () {
    $brand = Brand::factory()->create();

    $soldRacket = Product::factory()->create([
        'brand_id'    => $brand->id,
        'category_id' => $this->category->id,
        'name'        => 'Vợt Yonex Đã Được Khách Mua Hết',
        'slug'        => 'vot-yonex-da-ban',
        'status'      => 'sold',
    ]);

    $response = $this->get(route('products.show', ['slug' => $soldRacket->slug]));

    $response->assertOk();
    $response->assertSee('Cây vợt độc bản này đã bán');
    $response->assertDontSee('Mua Ngay Cây Này');
    $response->assertDontSee('Thêm Vào Giỏ Hàng');
});

it('trả về mã lỗi 404 khi truy cập chi tiết cây vợt với slug không tồn tại', function () {
    $response = $this->get('/vot/slug-khong-he-ton-tai-trong-he-thong.html');

    $response->assertNotFound();
});
