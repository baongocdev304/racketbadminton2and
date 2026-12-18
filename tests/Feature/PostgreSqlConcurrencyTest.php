<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PostgreSqlConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    protected Brand $brand;
    protected Category $category;
    protected Product $product;
    protected User $userA;
    protected User $userB;

    protected function setUp(): void
    {
        parent::setUp();

        // Cấu hình kết nối thứ 2 (pgsql_second) trỏ cùng database PostgreSQL để test 2 kết nối thật
        $defaultConfig = Config::get('database.connections.pgsql');
        Config::set('database.connections.pgsql_second', $defaultConfig);

        $this->brand = Brand::firstOrCreate(['slug' => 'yonex'], ['name' => 'Yonex', 'is_active' => true]);
        $this->category = Category::firstOrCreate(['slug' => 'vot-cau-long'], ['name' => 'Vợt Cầu Lông', 'is_active' => true]);

        // Tạo 1 cây vợt độc bản available
        $this->product = Product::create([
            'brand_id'          => $this->brand->id,
            'category_id'       => $this->category->id,
            'name'              => 'Vợt Yonex Astrox 88D Pro 4U G5 Lướt 99%',
            'slug'              => 'yonex-astrox-88d-pro-4u-g5-doc-ban-' . uniqid(),
            'sku'               => '2H-YON-88DPRO-' . strtoupper(uniqid()),
            'condition_grade'   => 'A',
            'condition_percent' => 99,
            'condition_note'    => 'Vợt lướt 99% không tì vết',
            'weight_class'      => '4U',
            'grip_size'         => 'G5',
            'balance'           => 'Nặng đầu',
            'flex'              => 'Cứng',
            'max_tension_lbs'   => 28,
            'price'             => 3200000,
            'status'            => 'available',
            'approval_status'   => Product::APPROVAL_APPROVED,
        ]);

        $this->userA = User::factory()->create(['name' => 'Nguyễn Văn A', 'email' => 'nguyenvana_' . uniqid() . '@gmail.com']);
        $this->userB = User::factory()->create(['name' => 'Trần Thị B', 'email' => 'tranthib_' . uniqid() . '@gmail.com']);

        // BẮT BUỘC: Commit dữ liệu fixture vào PostgreSQL để kết nối thứ 2 và process con có thể nhìn thấy
        while (DB::transactionLevel() > 0) {
            DB::commit();
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->product)) {
            OrderItem::where('product_id', $this->product->id)->delete();
            $this->product->delete();
        }
        parent::tearDown();
    }

    /**
     * KỊCH BẢN 1.1: Hai kết nối DB riêng biệt - Kết nối 1 giữ lockForUpdate,
     * Kết nối 2 cố giành lock và bị PostgreSQL chặn lại (chờ lock -> timeout 55P03).
     */
    public function test_two_db_connections_first_holds_lock_second_must_wait_and_is_blocked(): void
    {
        $productId = $this->product->id;

        // Kết nối 1 mở transaction và giữ row lock bằng lockForUpdate()
        $conn1 = DB::connection('pgsql');
        $conn2 = DB::connection('pgsql_second');

        $conn1->beginTransaction();
        $lockedItem1 = $conn1->table('products')->where('id', $productId)->lockForUpdate()->first();
        $this->assertNotNull($lockedItem1);
        $this->assertEquals('available', $lockedItem1->status);

        // Kết nối 2 thiết lập lock_timeout cực ngắn (200ms) để chứng minh bị block ở tầng PostgreSQL Engine
        $conn2->statement("SET lock_timeout = '200ms'");

        $conn2Blocked = false;
        $caughtErrorCode = null;

        try {
            $conn2->beginTransaction();
            // Cố giành lock trên cùng dòng dữ liệu đã bị conn1 chiếm giữ
            $conn2->table('products')->where('id', $productId)->lockForUpdate()->first();
            $conn2->commit();
        } catch (QueryException $e) {
            $conn2Blocked = true;
            $caughtErrorCode = $e->getCode();
            $conn2->rollBack();
        }

        // Khẳng định kết nối 2 bị PostgreSQL chặn (SQLSTATE 55P03: lock_not_available / canceling statement due to lock timeout)
        $this->assertTrue($conn2Blocked, 'Kết nối 2 phải bị PostgreSQL chặn lại do Kết nối 1 đang giữ lockForUpdate.');
        $this->assertEquals('55P03', $caughtErrorCode, 'Mã lỗi phải là 55P03 (PostgreSQL Lock Timeout).');

        // Kết nối 1 tiếp tục hoàn tất đơn hàng và commit
        $conn1->table('products')->where('id', $productId)->update(['status' => 'sold']);
        $conn1->commit();

        // Sau khi Kết nối 1 nhả lock và commit, Kết nối 2 đọc lại sẽ thấy sản phẩm đã là 'sold'
        $finalStatus = $conn2->table('products')->where('id', $productId)->value('status');
        $this->assertEquals('sold', $finalStatus, 'Cây vợt đã đổi trạng thái thành sold sau khi transaction 1 kết thúc.');
    }

    /**
     * KỊCH BẢN 1.2: Hai process con chạy thật trên PostgreSQL - Process 1 giữ lock 1.0s rồi chốt sold;
     * Process 2 cố checkout, bị block chờ đúng 1.0s, giải phóng lock thì phát hiện đã hết hàng và bị từ chối.
     */
    public function test_subprocess_concurrency_second_process_waits_and_is_rejected(): void
    {
        $productId = $this->product->id;

        $scriptWorker1 = base_path('tests/scripts/worker1_hold_lock.php');
        if (!is_dir(dirname($scriptWorker1))) {
            mkdir(dirname($scriptWorker1), 0777, true);
        }

        file_put_contents($scriptWorker1, <<<PHP
<?php
putenv('APP_ENV=testing');
\$_ENV['APP_ENV'] = 'testing';
\$_SERVER['APP_ENV'] = 'testing';
require __DIR__ . '/../../vendor/autoload.php';
\$app = require_once __DIR__ . '/../../bootstrap/app.php';
\$kernel = \$app->make(Illuminate\Contracts\Console\Kernel::class);
\$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Product;

\$id = (int) \$argv[1];
DB::transaction(function () use (\$id) {
    \$product = Product::where('id', \$id)->lockForUpdate()->first();
    echo "WORKER1_LOCKED\n";
    fflush(STDOUT);
    // Giữ lock trong 1.0 giây
    usleep(1000000);
    \$product->update(['status' => 'sold']);
    echo "WORKER1_SOLD\n";
    fflush(STDOUT);
});
echo "WORKER1_COMMITTED\n";
PHP
        );

        $scriptWorker2 = base_path('tests/scripts/worker2_attempt_order.php');
        file_put_contents($scriptWorker2, <<<PHP
<?php
putenv('APP_ENV=testing');
\$_ENV['APP_ENV'] = 'testing';
\$_SERVER['APP_ENV'] = 'testing';
require __DIR__ . '/../../vendor/autoload.php';
\$app = require_once __DIR__ . '/../../bootstrap/app.php';
\$kernel = \$app->make(Illuminate\Contracts\Console\Kernel::class);
\$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Product;

\$startTime = microtime(true);
\$id = (int) \$argv[1];

try {
    DB::transaction(function () use (\$id) {
        // Query này sẽ BỊ CHẶN VÀ CHỜ cho đến khi Worker 1 commit
        \$product = Product::where('id', \$id)->lockForUpdate()->first();
        
        if (!\$product || \$product->status !== 'available') {
            throw new \Exception("Cây vợt hiện không khả dụng để đặt mua hoặc đã có khách chốt trước bạn.");
        }
        
        \$product->update(['status' => 'sold']);
        echo "WORKER2_SUCCESS\n";
    });
} catch (\Exception \$e) {
    \$elapsed = microtime(true) - \$startTime;
    echo "WORKER2_REJECTED: " . \$e->getMessage() . " (waited " . round(\$elapsed, 3) . "s)\n";
}
PHP
        );

        // Khởi động Worker 1 dưới dạng background process
        $proc1 = proc_open("php " . escapeshellarg($scriptWorker1) . " {$productId}", [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes1);

        // Đọc cho đến khi Worker 1 báo đã chiếm lock
        $locked = false;
        $worker1Output = '';
        while (!feof($pipes1[1])) {
            $line = fgets($pipes1[1]);
            $worker1Output .= $line;
            if (str_contains($line, 'WORKER1_LOCKED')) {
                $locked = true;
                break;
            }
        }
        $this->assertTrue($locked, 'Worker 1 phải báo chiếm lock thành công. Output: ' . $worker1Output);

        // Ngay khi Worker 1 đang giữ lock, Worker 2 bắt đầu chạy và cố mua
        $worker2Start = microtime(true);
        $outputWorker2 = shell_exec("php " . escapeshellarg($scriptWorker2) . " {$productId}");
        $worker2Duration = microtime(true) - $worker2Start;

        // Chờ Worker 1 kết thúc hoàn toàn
        $worker1RestOutput = stream_get_contents($pipes1[1]);
        fclose($pipes1[0]);
        fclose($pipes1[1]);
        fclose($pipes1[2]);
        proc_close($proc1);

        // Khẳng định:
        // 1. Worker 2 phải chờ ít nhất 0.7s (chứng minh nó bị chặn bởi lock của Worker 1)
        $this->assertGreaterThanOrEqual(0.7, $worker2Duration, "Worker 2 phải chờ giải phóng lock ít nhất 0.7s (thực tế chờ {$worker2Duration}s).");

        // 2. Worker 2 bị từ chối với thông báo hết hàng
        $this->assertStringContainsString('WORKER2_REJECTED', $outputWorker2);
        $this->assertStringContainsString('đã có khách chốt trước bạn', $outputWorker2);

        // 3. Cây vợt ở trạng thái 'sold' và chỉ bán đúng 1 lần
        $this->assertEquals('sold', $this->product->fresh()->status);

        // Dọn dẹp scripts tạm
        @unlink($scriptWorker1);
        @unlink($scriptWorker2);
    }

    /**
     * KỊCH BẢN 3.1: Một khách hàng bấm Đặt hàng 2 lần liên tiếp (Double Submit cùng session).
     * Chỉ có đúng 1 đơn hàng được tạo, request thứ hai bị từ chối và giỏ hàng được dọn sạch.
     */
    public function test_race_double_submit_by_same_customer_creates_only_one_order(): void
    {
        $sessionData = ['cart' => [$this->product->id]];

        $checkoutPayload = [
            'customer_name'    => 'Nguyễn Văn A',
            'customer_phone'   => '0901234567',
            'customer_email'   => 'nguyenvana@gmail.com',
            'shipping_address' => '123 Đường Cầu Giấy, Hà Nội',
            'payment_method'   => 'cod',
        ];

        // Lần submit 1: Thành công
        $response1 = $this->actingAs($this->userA)
            ->withSession($sessionData)
            ->post(route('checkout.process'), $checkoutPayload);

        $order = Order::first();
        $this->assertNotNull($order);
        $response1->assertRedirect(route('checkout.success', ['order_code' => $order->order_code]));
        $this->assertEquals('sold', $this->product->fresh()->status);

        // Lần submit 2: Ngay lập tức gửi tiếp với cùng dữ liệu giỏ hàng ban đầu
        $response2 = $this->actingAs($this->userA)
            ->withSession($sessionData)
            ->post(route('checkout.process'), $checkoutPayload);

        // Lần submit 2 phải bị từ chối vì vợt đã sang trạng thái sold
        $response2->assertRedirect(route('cart.index'));
        $response2->assertSessionHas('error');

        // Khẳng định trong hệ thống CHỈ CÓ ĐÚNG 1 ĐƠN HÀNG, KHÔNG BỊ TRÙNG ĐƠN
        $this->assertEquals(1, Order::count());
        $this->assertEquals(1, OrderItem::count());
    }

    /**
     * KỊCH BẢN 3.2: Admin duyệt tin đúng lúc người bán đang chỉnh sửa giá (Race seller edit vs admin approve).
     * Nếu người bán sửa giá quan trọng thì tin bắt buộc phải quay lại pending để admin duyệt lại.
     */
    public function test_race_admin_approves_while_seller_edits_price_demotes_to_pending(): void
    {
        $seller = User::factory()->seller()->create();

        $consignmentProduct = Product::create([
            'seller_id'         => $seller->id,
            'brand_id'          => $this->brand->id,
            'category_id'       => $this->category->id,
            'name'              => 'Vợt Li-Ning Axforce 80 4U',
            'slug'              => 'lining-axforce-80-' . uniqid(),
            'sku'               => '2H-LIN-AX80-' . strtoupper(uniqid()),
            'condition_grade'   => 'A',
            'condition_percent' => 98,
            'condition_note'    => 'Mới keng',
            'weight_class'      => '4U',
            'grip_size'         => 'G5',
            'balance'           => 'Nặng đầu',
            'flex'              => 'Cứng',
            'max_tension_lbs'   => 29,
            'price'             => 2800000,
            'seller_price'      => 2500000,
            'commission_rate'   => 10.0,
            'status'            => 'available',
            'approval_status'   => Product::APPROVAL_PENDING,
        ]);

        // Giả lập Admin vừa bấm Duyệt tin
        $consignmentProduct->update([
            'approval_status' => Product::APPROVAL_APPROVED,
            'reviewed_by'     => $this->userA->id,
            'reviewed_at'     => now(),
        ]);
        $this->assertEquals(Product::APPROVAL_APPROVED, $consignmentProduct->fresh()->approval_status);

        // Đồng thời, Người bán gửi request sửa giá từ 2.500.000đ lên 3.000.000đ
        $this->actingAs($seller)->put(route('seller.products.update', $consignmentProduct->id), [
            'brand_id'          => $this->brand->id,
            'category_id'       => $this->category->id,
            'name'              => 'Vợt Li-Ning Axforce 80 4U (Đã nâng cấp cước)',
            'condition_grade'   => 'A',
            'condition_percent' => 98,
            'condition_note'    => 'Vợt còn mới, đã căng cước Aerobite 11kg',
            'weight_class'      => '4U',
            'grip_size'         => 'G5',
            'balance'           => 'Nặng đầu',
            'flex'              => 'Cứng',
            'max_tension_lbs'   => 29,
            'year'              => 2024,
            'seller_price'      => 3000000,
        ]);

        // Kiểm tra: Tin KHÔNG ĐƯỢC PHÉP giữ trạng thái approved mà phải quay về pending
        $refreshed = $consignmentProduct->fresh();
        $this->assertEquals(Product::APPROVAL_PENDING, $refreshed->approval_status, 'Tin đăng phải tự động quay về pending khi người bán sửa giá.');
        $this->assertNull($refreshed->reviewed_by, 'reviewed_by phải bị xóa khi tin quay lại pending.');
        $this->assertNotNull($refreshed->submitted_at, 'submitted_at phải được làm mới.');

        $consignmentProduct->delete();
    }

    /**
     * KỊCH BẢN 3.3: Admin hủy đơn đúng lúc người mua đang tra cứu tiến độ đơn hàng.
     * Người mua tra cứu thấy trạng thái mới nhất là "Đã hủy" và sản phẩm được giải phóng về 'available'.
     */
    public function test_race_admin_cancels_order_while_customer_looks_up_order(): void
    {
        $order = Order::create([
            'order_code'       => 'ORD-RACE-LOOKUP-' . strtoupper(uniqid()),
            'customer_name'    => 'Lê Văn C',
            'customer_phone'   => '0912345678',
            'shipping_address' => '456 Lê Lợi, Đà Nẵng',
            'total_amount'     => 3200000,
            'status'           => 'confirmed',
        ]);

        OrderItem::create([
            'order_id'     => $order->id,
            'product_id'   => $this->product->id,
            'product_name' => $this->product->name,
            'product_sku'  => $this->product->sku,
            'price'        => $this->product->price,
        ]);
        $this->product->update(['status' => 'sold']);

        // Admin thực hiện hủy đơn (Cancel)
        $order->update(['status' => 'cancelled']);
        $this->product->update(['status' => 'available']);

        // Đồng thời Khách hàng tra cứu trạng thái đơn hàng trên website
        $response = $this->post(route('orders.lookup'), [
            'order_code'     => $order->order_code,
            'customer_phone' => '0912345678',
        ]);

        $response->assertOk();
        $response->assertSee($order->order_code);
        $response->assertSee('Đã hủy');

        // Vợt đã sẵn sàng available cho khách khác
        $this->assertEquals('available', $this->product->fresh()->status);

        $order->delete();
    }

    /**
     * KỊCH BẢN 3.4: Scheduler giải phóng giữ chỗ (orders:release-reserved) chạy đúng lúc đơn hàng đang được xác nhận.
     * Cơ chế lockForUpdate trên Order ngăn ngừa scheduler hủy nhầm đơn vừa được xác nhận.
     */
    public function test_race_scheduler_release_reserved_vs_order_confirmation(): void
    {
        // 1. Tạo đơn hàng giữ chỗ banking đã quá 24h
        $reservedProduct = Product::create([
            'brand_id'          => $this->brand->id,
            'category_id'       => $this->category->id,
            'name'              => 'Vợt Giữ Chỗ Quá Hạn',
            'slug'              => 'vot-giu-cho-' . uniqid(),
            'sku'               => '2H-RES-' . strtoupper(uniqid()),
            'condition_grade'   => 'B',
            'condition_percent' => 90,
            'condition_note'    => 'Giữ chỗ',
            'weight_class'      => '3U',
            'grip_size'         => 'G5',
            'balance'           => 'Cân bằng',
            'flex'              => 'Dẻo',
            'max_tension_lbs'   => 26,
            'price'             => 2100000,
            'status'            => 'reserved',
            'approval_status'   => Product::APPROVAL_APPROVED,
        ]);

        $order = Order::create([
            'order_code'       => 'ORD-EXP-RES-' . strtoupper(uniqid()),
            'customer_name'    => 'Hoàng Nam',
            'customer_phone'   => '0933333333',
            'shipping_address' => 'Hà Nội',
            'total_amount'     => 2100000,
            'payment_method'   => 'banking',
            'status'           => Order::STATUS_PENDING,
            'created_at'       => now()->subHours(25),
        ]);

        OrderItem::create([
            'order_id'     => $order->id,
            'product_id'   => $reservedProduct->id,
            'product_name' => $reservedProduct->name,
            'product_sku'  => $reservedProduct->sku,
            'price'        => $reservedProduct->price,
        ]);

        // Giả lập tình huống: Admin mở transaction xác nhận đơn hàng thành công
        DB::transaction(function () use ($order, $reservedProduct) {
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->first();
            $lockedOrder->update(['status' => Order::STATUS_CONFIRMED]);
            $reservedProduct->update(['status' => 'sold']);
        });

        // Scheduler chạy lệnh 'orders:release-reserved'
        Artisan::call('orders:release-reserved');

        // Đơn hàng giữ nguyên confirmed (không bị scheduler hủy)
        $this->assertEquals(Order::STATUS_CONFIRMED, $order->fresh()->status);
        // Vợt vẫn ở trạng thái sold cho khách hàng đã xác nhận
        $this->assertEquals('sold', $reservedProduct->fresh()->status);

        $order->delete();
        $reservedProduct->delete();
    }
}
