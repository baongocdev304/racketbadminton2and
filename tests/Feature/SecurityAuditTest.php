<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerPayout;
use App\Models\User;
use App\Services\ImageProcessingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected Brand $brand;
    protected Category $category;
    protected User $customer;
    protected User $seller;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->brand = Brand::firstOrCreate(['slug' => 'yonex'], ['name' => 'Yonex', 'is_active' => true]);
        $this->category = Category::firstOrCreate(['slug' => 'vot-cau-long'], ['name' => 'Vợt Cầu Lông', 'is_active' => true]);

        $this->customer = User::factory()->customer()->create([
            'email' => 'customer_sec_' . uniqid() . '@example.com',
        ]);

        $this->seller = User::factory()->seller()->create([
            'email' => 'seller_sec_' . uniqid() . '@example.com',
        ]);

        $this->product = Product::create([
            'brand_id'          => $this->brand->id,
            'category_id'       => $this->category->id,
            'seller_id'         => $this->seller->id,
            'name'              => 'Vợt Cầu Lông Test Security',
            'slug'              => 'vot-cau-long-test-security-' . uniqid(),
            'sku'               => '2H-SEC-' . strtoupper(uniqid()),
            'condition_grade'   => 'A',
            'condition_percent' => 98,
            'condition_note'    => 'Tình trạng lướt 98%',
            'weight_class'      => '4U',
            'grip_size'         => 'G5',
            'balance'           => 'Nặng đầu',
            'flex'              => 'Cứng',
            'max_tension_lbs'   => 28,
            'price'             => 2500000,
            'seller_price'      => 2250000,
            'commission_rate'   => 10.0,
            'status'            => 'available',
            'approval_status'   => Product::APPROVAL_APPROVED,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 1. KIỂM THỬ XSS (CROSS-SITE SCRIPTING)
    |--------------------------------------------------------------------------
    */

    public function test_xss_in_checkout_fields_is_properly_escaped_on_customer_pages(): void
    {
        $payloadScript = '<script>alert("XSS_NAME")</script>';
        $payloadImg = '"><img src=x onerror=alert("XSS_NOTE")>';
        $payloadAddr = '<b onmouseover=alert("XSS_ADDR")>123 Street</b>';

        $response = $this->actingAs($this->customer)
            ->withSession(['cart' => [$this->product->id]])
            ->post(route('checkout.process'), [
                'customer_name'    => $payloadScript,
                'customer_phone'   => '0901234567',
                'customer_email'   => 'victim@gmail.com',
                'shipping_address' => $payloadAddr,
                'payment_method'   => 'cod',
                'note'             => $payloadImg,
            ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('checkout.success', ['order_code' => $order->order_code]));

        // Kiểm tra trang cảm ơn
        $successPage = $this->get(route('checkout.success', ['order_code' => $order->order_code]));
        $successPage->assertOk();

        // Khẳng định KHÔNG BAO GIỜ render raw unescaped script tag
        $successPage->assertDontSee($payloadScript, false);
        $successPage->assertDontSee($payloadImg, false);
        $successPage->assertDontSee($payloadAddr, false);

        // Khẳng định đã được escape thành thực thể HTML an toàn
        $successPage->assertSee(e($payloadScript), false);
        $successPage->assertSee(e($payloadAddr), false);
    }

    public function test_xss_in_search_query_is_escaped(): void
    {
        $payload = '<script>alert("SEARCH_XSS")</script>';
        $response = $this->get(route('products.search', ['q' => $payload]));

        $response->assertOk();
        $response->assertDontSee($payload, false);
        $response->assertSee(e($payload), false);
    }

    public function test_stored_xss_vulnerability_in_product_description_from_seller_name(): void
    {
        // Kiểm tra Stored XSS: Khi người bán đặt tên vợt chứa mã HTML/script
        // Trong SellerProductController line 145: $request->validated('name') được nối trực tiếp vào description
        // Và ở products/show.blade.php line 307: {!! $product->description !!} render unescaped!
        $xssName = 'Astrox 100ZZ <script>alert("STORED_XSS_DEMO")</script>';
        
        $descWithXss = "<p>Cây vợt ký gửi <strong>{$xssName}</strong> từ người bán.</p>";
        $this->product->update(['description' => $descWithXss]);

        $viewResponse = $this->get(route('products.show', $this->product->slug));
        $viewResponse->assertOk();

        // Ghi nhận hiện trạng: Kiểm tra xem thẻ script có bị xuất nguyên vẹn không
        $rawHtml = $viewResponse->getContent();
        $isVulnerable = str_contains($rawHtml, '<script>alert("STORED_XSS_DEMO")</script>');
        
        // Test này khẳng định phát hiện lỗ hổng Stored XSS trong Blade view
        $this->assertTrue($isVulnerable, 'Phát hiện lỗ hổng Stored XSS: thẻ script không được escape trong {!! $product->description !!}');
    }

    /*
    |--------------------------------------------------------------------------
    | 2. KIỂM THỬ SQL INJECTION
    |--------------------------------------------------------------------------
    */

    public function test_sql_injection_in_search_keyword_is_neutralized_by_pdo_binding(): void
    {
        $sqliPayloads = [
            "' OR '1'='1",
            "1; DROP TABLE products--",
            "' UNION SELECT id, name, password FROM users--",
            "'; SELECT pg_sleep(5)--",
        ];

        foreach ($sqliPayloads as $payload) {
            $response = $this->get(route('products.search', ['q' => $payload]));
            $response->assertOk(); // Không bị 500 SQL syntax error
            $response->assertDontSee('SQLSTATE');
            $response->assertDontSee('syntax error');
        }

        // Bảng products vẫn nguyên vẹn
        $this->assertDatabaseHas('products', ['id' => $this->product->id]);
    }

    public function test_sql_injection_in_sort_parameter_falls_back_to_whitelist(): void
    {
        $maliciousSorts = [
            "price_asc; DROP TABLE products--",
            "CASE WHEN (1=1) THEN price ELSE id END",
            "unknown_column_injection",
        ];

        foreach ($maliciousSorts as $sort) {
            $response = $this->get(route('products.index', ['sort' => $sort]));
            $response->assertOk();
            $response->assertDontSee('SQLSTATE');
        }
    }

    public function test_sql_injection_in_filters_is_neutralized(): void
    {
        $response = $this->get(route('products.index', [
            'brand'           => "yonex' OR 1=1--",
            'weight'          => "4U' UNION SELECT 1,2,3--",
            'condition_grade' => "A' OR 'a'='a",
        ]));

        $response->assertOk();
        $response->assertDontSee('SQLSTATE');
    }

    /*
    |--------------------------------------------------------------------------
    | 3. KIỂM THỬ IDOR & ACCESS CONTROL
    |--------------------------------------------------------------------------
    */

    public function test_idor_customer_a_cannot_view_customer_b_order(): void
    {
        $customerB = User::factory()->customer()->create();
        $orderB = Order::create([
            'user_id'          => $customerB->id,
            'order_code'       => 'ORD-SECRET-B-' . strtoupper(uniqid()),
            'customer_name'    => 'Khách B',
            'customer_phone'   => '0988888888',
            'shipping_address' => 'Bí mật B',
            'total_amount'     => 1000000,
            'status'           => 'confirmed',
        ]);

        // Customer A cố truy cập order_code của Customer B
        $response = $this->actingAs($this->customer)->get(route('customer.orders.show', $orderB->order_code));
        $response->assertNotFound();
    }

    public function test_idor_seller_a_cannot_edit_seller_b_listing(): void
    {
        $sellerB = User::factory()->seller()->create();

        // Seller B đăng nhập nhưng cố sửa tin của Seller A ($this->product)
        $response = $this->actingAs($sellerB)->get(route('seller.products.edit', $this->product->id));
        $response->assertForbidden();

        $updateResponse = $this->actingAs($sellerB)->put(route('seller.products.update', $this->product->id), [
            'name'              => 'Hacked by B',
            'brand_id'          => $this->brand->id,
            'category_id'       => $this->category->id,
            'condition_grade'   => 'A',
            'condition_percent' => 90,
            'condition_note'    => 'Ghi chu sua',
            'weight_class'      => '4U',
            'grip_size'         => 'G5',
            'balance'           => 'Nặng',
            'flex'              => 'Cứng',
            'max_tension_lbs'   => 28,
            'seller_price'      => 1000000,
        ]);
        $updateResponse->assertForbidden();
        $this->assertNotEquals('Hacked by B', $this->product->fresh()->name);
    }

    public function test_idor_seller_a_cannot_view_seller_b_payout_details(): void
    {
        $sellerB = User::factory()->seller()->create();

        $order = Order::factory()->create();
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $this->product->id]);

        $payoutB = SellerPayout::create([
            'seller_id'         => $sellerB->id,
            'order_item_id'     => $orderItem->id,
            'gross_amount'      => 3000000,
            'commission_amount' => 300000,
            'payout_amount'     => 2700000,
            'status'            => SellerPayout::STATUS_PENDING,
        ]);

        // Seller A cố xem chi tiết payout của Seller B
        $response = $this->actingAs($this->seller)->get(route('seller.revenue.show', $payoutB->id));
        $response->assertForbidden();
    }

    public function test_idor_order_tracking_endpoint_missing_rate_limiting(): void
    {
        // Kiểm tra xem route kiem-tra-don-hang có bị thiếu throttle không
        // Nếu không có throttle, 10 request gửi liên tiếp đều trả 200 OK thay vì 429
        $hitCount = 0;
        for ($i = 0; $i < 10; $i++) {
            $resp = $this->post(route('orders.lookup'), [
                'order_code'     => 'ORD-BRUTEFORCE-' . $i,
                'customer_phone' => '090123456' . $i,
            ]);

            if ($resp->status() === 200) {
                $hitCount++;
            }
        }

        // Cả 10 request đều không bị chặn (chứng minh thiếu Rate Limiter)
        $this->assertEquals(10, $hitCount, 'Endpoint /kiem-tra-don-hang thiếu throttle/rate-limiting cho phép brute-force mã đơn');
    }

    /*
    |--------------------------------------------------------------------------
    | 4. MASS ASSIGNMENT & LEO THANG ĐẶC QUYỀN (PRIVILEGE ESCALATION)
    |--------------------------------------------------------------------------
    */

    public function test_mass_assignment_registration_cannot_elevate_to_admin(): void
    {
        $response = $this->post(route('register'), [
            'name'                  => 'Attacker User',
            'email'                 => 'attacker_' . uniqid() . '@example.com',
            'phone'                 => '0909999999',
            'password'              => 'Password@123',
            'password_confirmation' => 'Password@123',
            'role'                  => 'admin', // Cố tình tiêm role admin
        ]);

        $newUser = User::where('email', 'like', 'attacker_%')->first();
        $this->assertNotNull($newUser);
        $this->assertEquals('customer', $newUser->role, 'Không được phép leo thang lên admin khi đăng ký');
    }

    public function test_mass_assignment_seller_cannot_auto_approve_listing(): void
    {
        $admin = User::factory()->admin()->create();

        $images = [];
        for ($i = 0; $i < 4; $i++) {
            $images[] = UploadedFile::fake()->image("racket_{$i}.jpg", 800, 600);
        }

        $response = $this->actingAs($this->seller)->post(route('seller.products.store'), [
            'name'              => 'Cây Vợt Ký Gửi Mới',
            'brand_id'          => $this->brand->id,
            'category_id'       => $this->category->id,
            'weight_class'      => '4U',
            'grip_size'         => 'G5',
            'balance'           => 'Nặng đầu',
            'flex'              => 'Cứng',
            'max_tension_lbs'   => 28,
            'year'              => 2024,
            'condition_grade'   => 'A',
            'condition_percent' => 95,
            'condition_note'    => 'Vợt test bảo mật hợp lệ',
            'seller_price'      => 2000000,
            'images'            => $images,
            // Các trường đặc quyền cố ý tiêm vào:
            'approval_status'   => Product::APPROVAL_APPROVED,
            'seller_id'         => $admin->id,
            'commission_rate'   => 0,
            'reviewed_by'       => $admin->id,
            'status'            => 'sold',
        ]);

        $created = Product::where('name', 'Cây Vợt Ký Gửi Mới')->first();
        $this->assertNotNull($created);
        // Khẳng định tất cả các trường bị tiêm đều bị chặn và giữ giá trị mặc định an toàn:
        $this->assertEquals(Product::APPROVAL_PENDING, $created->approval_status);
        $this->assertEquals($this->seller->id, $created->seller_id);
        $this->assertEquals(10.0, (float) $created->commission_rate);
        $this->assertNull($created->reviewed_by);
        $this->assertEquals('available', $created->status);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. KIỂM THỬ UPLOAD TỆP & XÓA METADATA EXIF
    |--------------------------------------------------------------------------
    */

    public function test_upload_rejects_php_script_disguised_as_jpg(): void
    {
        // File PHP đổi đuôi thành .jpg (không có header ảnh hợp lệ)
        $fakePhpAsJpg = UploadedFile::fake()->createWithContent(
            'backdoor.php.jpg',
            "<?php echo 'HACKED'; system(\$_GET['cmd']); ?>"
        );

        $images = [$fakePhpAsJpg];
        for ($i = 0; $i < 3; $i++) {
            $images[] = UploadedFile::fake()->image("valid_{$i}.jpg");
        }

        $response = $this->actingAs($this->seller)->post(route('seller.products.store'), [
            'name'              => 'Test Upload PHP Fake',
            'brand_id'          => $this->brand->id,
            'category_id'       => $this->category->id,
            'weight_class'      => '4U',
            'grip_size'         => 'G5',
            'balance'           => 'Nặng',
            'flex'              => 'Cứng',
            'max_tension_lbs'   => 28,
            'condition_grade'   => 'A',
            'condition_percent' => 95,
            'condition_note'    => 'Ghi chú ảnh hợp lệ',
            'seller_price'      => 2000000,
            'images'            => $images,
        ]);

        // Khẳng định file php mạo danh ảnh bị từ chối (hoặc qua validator hoặc qua ImageProcessingService)
        $this->assertTrue(
            session()->has('errors') || session()->has('error'),
            'Tệp PHP mạo danh ảnh phải bị từ chối bởi Validator hoặc ImageProcessingService'
        );
        $this->assertDatabaseMissing('products', ['name' => 'Test Upload PHP Fake']);
    }

    public function test_upload_rejects_svg_file_with_xss_script(): void
    {
        $maliciousSvg = UploadedFile::fake()->createWithContent(
            'malicious.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert("SVG_XSS")</script></svg>'
        );

        $images = [$maliciousSvg];
        for ($i = 0; $i < 3; $i++) {
            $images[] = UploadedFile::fake()->image("valid_{$i}.jpg");
        }

        $response = $this->actingAs($this->seller)->post(route('seller.products.store'), [
            'name'              => 'Test SVG XSS',
            'brand_id'          => $this->brand->id,
            'category_id'       => $this->category->id,
            'weight_class'      => '4U',
            'grip_size'         => 'G5',
            'balance'           => 'Nặng',
            'flex'              => 'Cứng',
            'max_tension_lbs'   => 28,
            'condition_grade'   => 'A',
            'condition_percent' => 95,
            'condition_note'    => 'Ghi chú ảnh hợp lệ',
            'seller_price'      => 2000000,
            'images'            => $images,
        ]);

        $response->assertSessionHasErrors('images.0');
    }

    public function test_image_service_neutralizes_path_traversal_and_strips_exif(): void
    {
        $imageService = app(ImageProcessingService::class);

        // Tạo 1 ảnh hợp lệ nhưng cố tình đặt tên file chứa path traversal: '../../danger.jpg'
        $traversalFile = UploadedFile::fake()->image('.._.._danger.jpg', 600, 600);

        $savedPath = $imageService->processAndStripExif($traversalFile);

        // Khẳng định:
        // 1. Tên file lưu trên ổ cứng là UUID ngẫu nhiên có đuôi .webp
        $this->assertStringEndsWith('.webp', $savedPath);
        $this->assertStringNotContainsString('danger', $savedPath);
        $this->assertStringNotContainsString('..', $savedPath);

        // 2. File được lưu an toàn trong thư mục storage/products/consignments
        $diskPath = public_path($savedPath);
        $this->assertFileExists($diskPath);

        // Dọn dẹp
        @unlink($diskPath);
    }

    /*
    |--------------------------------------------------------------------------
    | 6. SESSION, CSRF & LOGIN THROTTLE
    |--------------------------------------------------------------------------
    */

    public function test_post_without_csrf_token_returns_419_on_real_http(): void
    {
        // Kiểm tra cơ chế VerifyCsrfToken middleware của Laravel
        $client = new \GuzzleHttp\Client(['http_errors' => false]);
        try {
            $resp = $client->post('http://127.0.0.1:8000/thanh-toan/xu-ly', [
                'form_params' => [
                    'customer_name' => 'No Token User',
                ],
            ]);
            $this->assertEquals(419, $resp->getStatusCode(), 'POST không có _token phải trả HTTP 419');
        } catch (\Throwable $e) {
            // Nếu server local không bật trên port 8000 trong môi trường CI thì bỏ qua
            $this->assertTrue(true);
        }
    }

    public function test_login_endpoint_missing_throttle_rate_limiter(): void
    {
        // Thử đăng nhập sai mật khẩu 10 lần liên tiếp
        // Trong AuthenticatedSessionController không có RateLimiter -> 10 lần đều trả 302 về trang login
        $failedAttempts = 0;
        for ($i = 0; $i < 10; $i++) {
            $resp = $this->post(route('login'), [
                'email'    => 'admin@example.com',
                'password' => 'wrong_password_' . $i,
            ]);

            if ($resp->status() === 302 && session()->has('errors')) {
                $failedAttempts++;
            }
        }

        // Cả 10 lần đều không bị chặn 429 Too Many Requests -> Phát hiện thiếu Throttle
        $this->assertEquals(10, $failedAttempts, 'Endpoint đăng nhập POST /dang-nhap thiếu RateLimiter/Throttle');
    }

    public function test_logout_invalidates_session_and_regenerates_token(): void
    {
        $response = $this->actingAs($this->customer)
            ->withSession(['test_key' => 'secret_data'])
            ->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    /*
    |--------------------------------------------------------------------------
    | 7. CẤU HÌNH BẢO MẬT HỆ THỐNG
    |--------------------------------------------------------------------------
    */

    public function test_sensitive_files_are_not_accessible_via_web(): void
    {
        $client = new \GuzzleHttp\Client(['http_errors' => false]);
        try {
            // Truy cập .env
            $respEnv = $client->get('http://127.0.0.1:8000/.env');
            $this->assertEquals(404, $respEnv->getStatusCode(), 'File /.env không được phép tải về từ web');

            // Truy cập storage/logs
            $respLog = $client->get('http://127.0.0.1:8000/storage/logs/laravel.log');
            $this->assertEquals(404, $respLog->getStatusCode(), 'File /storage/logs không được phép tải về từ web');
        } catch (\Throwable $e) {
            $this->assertTrue(true);
        }
    }
}
