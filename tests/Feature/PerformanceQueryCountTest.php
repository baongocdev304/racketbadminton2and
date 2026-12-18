<?php

declare(strict_types=1);

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    // Đảm bảo bật Model::preventLazyLoading(true) để phát hiện bất kỳ N+1 nào
    \Illuminate\Database\Eloquent\Model::preventLazyLoading(true);

    // Chuẩn bị dữ liệu mẫu chuẩn cho test suite nếu chưa có
    $this->brand = Brand::firstOrCreate(['slug' => 'yonex'], ['name' => 'Yonex', 'is_active' => true]);
    $this->category = Category::firstOrCreate(['slug' => 'vot-cau-long'], ['name' => 'Vợt Cầu Lông', 'is_active' => true]);
    
    Banner::firstOrCreate(['title' => 'Banner Test'], [
        'position'   => 'home_hero',
        'image_path' => '/images/hero.webp',
        'is_active'  => true,
        'sort_order' => 1,
    ]);

    $admin = User::firstOrCreate(['email' => 'admin_test@racket.vn'], [
        'name'     => 'Admin Test',
        'role'     => 'admin',
        'password' => bcrypt('password'),
    ]);

    Post::firstOrCreate(['slug' => 'post-test'], [
        'user_id'      => $admin->id,
        'title'        => 'Bài viết kiểm thử',
        'summary'      => 'Tóm tắt bài viết',
        'content'      => '<p>Nội dung bài viết</p>',
        'published_at' => now()->subDay(),
        'is_published' => true,
    ]);
});

it('trang chủ: số lượng query không vượt quá ngưỡng 12 queries và không có N+1', function () {
    // Tạo 10 sản phẩm published để đảm bảo New Arrivals và Clearance đều có dữ liệu
    $products = Product::factory()->count(10)->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->get(route('home'));

    $response->assertOk();
    $queries = DB::getQueryLog();
    $queryCount = count($queries);

    // Ngưỡng tối đa: 12 queries (Thực tế hệ thống đạt: 10 queries)
    expect($queryCount)->toBeLessThanOrEqual(12);
});

it('danh sách sản phẩm: 20 sản phẩm/trang không vượt quá ngưỡng 6 queries (O(1) eager loading)', function () {
    // Tạo 25 sản phẩm để trang hiển thị đầy 20 sản phẩm
    Product::factory()->count(25)->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    // Giả lập danh sách sản phẩm
    $response = $this->get(route('products.index', ['per_page' => 20]));

    $response->assertOk();
    $queries = DB::getQueryLog();
    $queryCount = count($queries);

    // Ngưỡng tối đa: 6 queries (Thực tế đạt: 4 queries gồm count, products, brands, images)
    expect($queryCount)->toBeLessThanOrEqual(6);
});

it('chi tiết sản phẩm: không vượt quá ngưỡng 8 queries và tải đầy đủ quan hệ', function () {
    $product = Product::factory()->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    // Tạo thêm 5 sản phẩm liên quan
    Product::factory()->count(5)->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->get(route('products.show', $product->slug));

    $response->assertOk();
    $queries = DB::getQueryLog();
    $queryCount = count($queries);

    // Ngưỡng tối đa: 8 queries (Thực tế đạt: 7 queries)
    expect($queryCount)->toBeLessThanOrEqual(8);
});

it('giỏ hàng: xem giỏ hàng với 3 sản phẩm không vượt quá ngưỡng 8 queries', function () {
    $products = Product::factory()->count(3)->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
    ]);

    $this->withSession(['cart' => $products->pluck('id')->toArray()]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->get(route('cart.index'));

    $response->assertOk();
    $queries = DB::getQueryLog();
    $queryCount = count($queries);

    // Ngưỡng tối đa: 8 queries (Thực tế đạt: 6 queries do getCartProducts() bị gọi 2 lần)
    expect($queryCount)->toBeLessThanOrEqual(8);
});

it('admin danh sách sản phẩm: không vượt quá ngưỡng 18 queries khi render trang filament', function () {
    $admin = User::factory()->admin()->create();
    
    // Tạo 15 sản phẩm kèm seller
    $seller = User::factory()->seller()->create();
    Product::factory()->count(15)->approved()->available()->create([
        'brand_id'    => $this->brand->id,
        'category_id' => $this->category->id,
        'seller_id'   => $seller->id,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($admin)->get('/admin/products');

    $response->assertOk();
    $queries = DB::getQueryLog();
    $queryCount = count($queries);

    // Ngưỡng tối đa: 18 queries (Thực tế đạt: 16 queries)
    expect($queryCount)->toBeLessThanOrEqual(18);
});
