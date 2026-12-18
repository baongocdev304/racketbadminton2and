<?php

declare(strict_types=1);

/**
 * Script seed dữ liệu lớn cho môi trường kiểm thử hiệu năng (Task T9):
 * - 500 Users (10 Admins, 50 Sellers có Payout Account, 440 Customers)
 * - 5.000 Vợt Cầu Lông (kèm 20.000 Product Images) với đầy đủ phân bổ trạng thái
 * - 2.000 Đơn Hàng (kèm Order Items và Seller Payouts)
 */

putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = 'testing';

require __DIR__ . '/../../vendor/autoload.php';

$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\SellerPayout;
use App\Models\SellerPayoutAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$startTime = microtime(true);
$startMemory = memory_get_usage();

echo "============================================================\n";
echo "BẮT ĐẦU SEED DỮ LIỆU HIỆU NĂNG T9 TRÊN DB TEST: " . config('database.connections.pgsql.database') . "\n";
echo "Thời gian bắt đầu: " . date('Y-m-d H:i:s') . "\n";
echo "============================================================\n\n";

// 1. TẠO 500 USERS
echo "[1/4] Tạo 500 Users (10 Admins, 50 Sellers có Payout Account, 440 Customers)...\n";
$usersTime = microtime(true);

$adminUsers = [];
$sellerUsers = [];
$customerUsers = [];

DB::transaction(function () use (&$adminUsers, &$sellerUsers, &$customerUsers) {
    // 10 Admins
    for ($i = 1; $i <= 10; $i++) {
        $adminUsers[] = User::factory()->admin()->create([
            'email' => "admin{$i}@racketshop.test",
            'name'  => "Admin Quản Trị {$i}",
        ]);
    }

    // 50 Sellers
    for ($i = 1; $i <= 50; $i++) {
        $seller = User::factory()->seller()->create([
            'email' => "seller{$i}@racketshop.test",
            'name'  => "Người Bán Ký Gửi {$i}",
            'phone' => '09' . str_pad((string)$i, 8, '0', STR_PAD_LEFT),
        ]);
        SellerPayoutAccount::factory()->create([
            'user_id'        => $seller->id,
            'bank_name'      => 'Vietcombank',
            'account_holder' => mb_strtoupper($seller->name, 'UTF-8'),
            'account_number' => '10' . str_pad((string)$seller->id, 8, '0', STR_PAD_LEFT),
        ]);
        $sellerUsers[] = $seller;
    }

    // 440 Customers
    $customers = User::factory()->count(440)->customer()->create();
    foreach ($customers as $c) {
        $customerUsers[] = $c;
    }
});
echo "  -> Đã tạo 500 Users trong " . round(microtime(true) - $usersTime, 2) . "s\n";

// 2. TẠO BRANDS, CATEGORIES, BANNERS, POSTS NỀN TẢNG
echo "[2/4] Khởi tạo Brands, Categories, Banners, Posts cơ sở...\n";
$brandNames = ['Yonex', 'Victor', 'Lining', 'Mizuno', 'Apacs', 'VS'];
$brands = [];
foreach ($brandNames as $bName) {
    $brands[$bName] = Brand::firstOrCreate(
        ['slug' => Str::slug($bName)],
        ['name' => $bName, 'description' => "Thương hiệu vợt cầu lông {$bName} chính hãng", 'is_active' => true]
    );
}

$categories = [
    Category::firstOrCreate(
        ['slug' => 'vot-cau-long'],
        ['name' => 'Vợt Cầu Lông Cũ (2Hand)', 'description' => 'Các dòng vợt cầu lông cũ tuyển chọn chính hãng', 'is_active' => true]
    ),
    Category::firstOrCreate(
        ['slug' => 'vot-chuyen-cong'],
        ['name' => 'Vợt Chuyên Công (Nặng Đầu)', 'description' => 'Vợt đập cầu uy lực, smash rát', 'is_active' => true]
    ),
    Category::firstOrCreate(
        ['slug' => 'vot-cong-thu-toan-dien'],
        ['name' => 'Vợt Công Thủ Toàn Diện', 'description' => 'Cân bằng, linh hoạt phản tạt và phòng thủ', 'is_active' => true]
    ),
];

// Tạo Banners cho trang chủ
for ($b = 1; $b <= 3; $b++) {
    Banner::firstOrCreate(
        ['title' => "Săn Vợt Cũ Chính Hãng Sale {$b}0%"],
        [
            'position'   => 'home_hero',
            'image_path' => "/images/banners/hero-{$b}.webp",
            'link_url'   => '/vot-cau-long.html',
            'is_active'  => true,
            'sort_order' => $b,
        ]
    );
}

// Tạo Posts kiến thức cho trang chủ
for ($p = 1; $p <= 5; $p++) {
    Post::firstOrCreate(
        ['slug' => "kinh-nghiem-chon-vot-cu-{$p}"],
        [
            'user_id'      => $adminUsers[0]->id,
            'title'        => "Kinh nghiệm chọn vợt cầu lông 2hand chuẩn chính hãng phần {$p}",
            'summary'      => 'Hướng dẫn soi nứt ngầm, kiểm tra tem phân phối và mã code vợt cũ.',
            'content'      => '<p>Nội dung chi tiết bài viết chia sẻ kinh nghiệm chọn vợt cũ uy tín...</p>',
            'published_at' => now()->subDays($p),
            'is_published' => true,
        ]
    );
}

// 3. TẠO 5.000 VỢT CẦU LÔNG (KÈM 20.000 PRODUCT IMAGES)
echo "[3/4] Tạo 5.000 Vợt Cầu Lông (kèm 20.000 Product Images) theo từng lô 250 sản phẩm...\n";
$productsTime = microtime(true);

$totalProducts = 5000;
$batchSize = 250;
$createdProducts = [];

// Định nghĩa cơ cấu:
// - 3.500 Approved & Available (70%)
// - 500 Approved & Reserved (10%)
// - 500 Approved & Sold (10%)
// - 500 Unpublished (Pending: 250, Needs Changes: 150, Rejected: 100) (10%)
$sellerIds = array_map(fn ($s) => $s->id, $sellerUsers);
$adminId = $adminUsers[0]->id;

for ($offset = 0; $offset < $totalProducts; $offset += $batchSize) {
    DB::transaction(function () use ($offset, $batchSize, $sellerIds, $adminId, &$createdProducts) {
        for ($i = $offset; $i < $offset + $batchSize; $i++) {
            $isConsignment = ($i % 2 === 0);
            $sellerId = $isConsignment ? $sellerIds[$i % count($sellerIds)] : null;
            $sellerPrice = $isConsignment ? 2000000 : null;
            $commissionRate = $isConsignment ? 10.00 : 0.00;

            if ($i < 3500) {
                // 3500 Approved & Available
                $status = 'available';
                $approvalStatus = Product::APPROVAL_APPROVED;
            } elseif ($i < 4000) {
                // 500 Approved & Reserved
                $status = 'reserved';
                $approvalStatus = Product::APPROVAL_APPROVED;
            } elseif ($i < 4500) {
                // 500 Approved & Sold
                $status = 'sold';
                $approvalStatus = Product::APPROVAL_APPROVED;
            } else {
                // 500 Unpublished
                $status = 'available';
                $mod = $i - 4500;
                if ($mod < 250) {
                    $approvalStatus = Product::APPROVAL_PENDING;
                } elseif ($mod < 400) {
                    $approvalStatus = Product::APPROVAL_NEEDS_CHANGES;
                } else {
                    $approvalStatus = Product::APPROVAL_REJECTED;
                }
            }

            $product = Product::factory()->create([
                'status'           => $status,
                'approval_status'  => $approvalStatus,
                'seller_id'        => $sellerId,
                'seller_price'     => $sellerPrice,
                'commission_rate'  => $commissionRate,
                'submitted_at'     => $isConsignment ? now()->subDays(rand(1, 30)) : null,
                'reviewed_by'      => ($approvalStatus === Product::APPROVAL_APPROVED) ? $adminId : null,
                'reviewed_at'      => ($approvalStatus === Product::APPROVAL_APPROVED) ? now()->subDays(rand(1, 20)) : null,
                'rejection_reason' => in_array($approvalStatus, [Product::APPROVAL_NEEDS_CHANGES, Product::APPROVAL_REJECTED]) ? 'Thông tin mô tả chưa rõ ràng hoặc hình ảnh bị mờ' : null,
            ]);

            $createdProducts[] = $product;
        }
    });

    $currentCount = $offset + $batchSize;
    $elapsed = round(microtime(true) - $productsTime, 2);
    echo "  -> Đã tạo {$currentCount} / {$totalProducts} sản phẩm ({$elapsed}s)...\n";
}
echo "  -> Đã tạo xong 5.000 Vợt và " . ProductImage::count() . " Images trong " . round(microtime(true) - $productsTime, 2) . "s\n";

// 4. TẠO 2.000 ĐƠN HÀNG (KÈM ORDER ITEMS VÀ SELLER PAYOUTS)
echo "[4/4] Tạo 2.000 Đơn Hàng kèm Order Items và Seller Payouts...\n";
$ordersTime = microtime(true);

$totalOrders = 2000;
$orderBatchSize = 200;

// Phân bổ trạng thái:
// - 300 Pending (150 đơn cũ quá 24h để test release-reserved, 150 đơn mới trong ngày)
// - 200 Confirmed
// - 200 Shipping / Inspected
// - 1.200 Completed (kèm Seller Payouts: 500 pending cũ > 7 ngày để test promote-payable, 300 payable, 300 paid, 100 cancelled)
// - 100 Cancelled

$soldProducts = array_filter($createdProducts, fn ($p) => $p->status === 'sold');
$reservedProducts = array_filter($createdProducts, fn ($p) => $p->status === 'reserved');
$availableProducts = array_filter($createdProducts, fn ($p) => $p->status === 'available' && $p->isApproved());

$soldList = array_values($soldProducts);
$reservedList = array_values($reservedProducts);
$availableList = array_values($availableProducts);

$reservedIdx = 0;
$soldIdx = 0;
$availableIdx = 0;

for ($offset = 0; $offset < $totalOrders; $offset += $orderBatchSize) {
    DB::transaction(function () use (
        $offset,
        $orderBatchSize,
        &$reservedIdx,
        &$soldIdx,
        &$availableIdx,
        $reservedList,
        $soldList,
        $availableList,
        $customerUsers,
        $sellerUsers
    ) {
        for ($i = $offset; $i < $offset + $orderBatchSize; $i++) {
            $customer = $customerUsers[$i % count($customerUsers)];

            if ($i < 300) {
                // Pending orders
                $isExpiredPending = ($i < 150);
                $createdAt = $isExpiredPending ? now()->subHours(rand(25, 72)) : now()->subMinutes(rand(5, 600));
                $orderStatus = Order::STATUS_PENDING;
                $paymentStatus = 'unpaid';
                
                // Gán vợt reserved
                $product = $reservedList[$reservedIdx % count($reservedList)];
                $reservedIdx++;
            } elseif ($i < 500) {
                // Confirmed orders
                $createdAt = now()->subHours(rand(2, 24));
                $orderStatus = Order::STATUS_CONFIRMED;
                $paymentStatus = 'unpaid';
                $product = $availableList[$availableIdx % count($availableList)];
                $availableIdx++;
            } elseif ($i < 700) {
                // Shipping / Inspected orders
                $createdAt = now()->subDays(rand(1, 3));
                $orderStatus = ($i % 2 === 0) ? Order::STATUS_SHIPPING : Order::STATUS_INSPECTED;
                $paymentStatus = 'unpaid';
                $product = $availableList[$availableIdx % count($availableList)];
                $availableIdx++;
            } elseif ($i < 1900) {
                // Completed orders (1200 đơn)
                $completedSubIndex = $i - 700;
                $createdAt = now()->subDays(rand(8, 60));
                $orderStatus = Order::STATUS_COMPLETED;
                $paymentStatus = 'paid';
                $product = $soldList[$soldIdx % count($soldList)];
                $soldIdx++;
            } else {
                // Cancelled orders (100 đơn)
                $createdAt = now()->subDays(rand(2, 15));
                $orderStatus = Order::STATUS_CANCELLED;
                $paymentStatus = 'unpaid';
                $product = $availableList[$availableIdx % count($availableList)];
                $availableIdx++;
            }

            $order = Order::factory()->create([
                'user_id'          => $customer->id,
                'customer_name'    => $customer->name,
                'customer_email'   => $customer->email,
                'customer_phone'   => $customer->phone ?? '0912345678',
                'status'           => $orderStatus,
                'payment_status'   => $paymentStatus,
                'total_amount'     => $product->price,
                'created_at'       => $createdAt,
                'updated_at'       => $createdAt,
            ]);

            $orderItem = OrderItem::create([
                'order_id'     => $order->id,
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'product_sku'  => $product->sku,
                'price'        => $product->price,
                'created_at'   => $createdAt,
                'updated_at'   => $createdAt,
            ]);

            // Nếu đơn hàng Completed và là hàng ký gửi, tạo SellerPayout tương ứng
            if ($orderStatus === Order::STATUS_COMPLETED && $product->seller_id) {
                $gross = (float) $product->price;
                $commission = round($gross * 0.10);
                $payoutAmount = $gross - $commission;
                $payoutSubIdx = $i - 700;

                if ($payoutSubIdx < 500) {
                    // 500 Pending payouts tạo cách đây > 7 ngày (đủ điều kiện chuyển payable bởi scheduled command!)
                    $pStatus = SellerPayout::STATUS_PENDING;
                    $pCreatedAt = now()->subDays(rand(8, 30));
                    $payableAt = null;
                    $paidAt = null;
                } elseif ($payoutSubIdx < 800) {
                    // 300 Payable payouts
                    $pStatus = SellerPayout::STATUS_PAYABLE;
                    $pCreatedAt = now()->subDays(rand(10, 35));
                    $payableAt = now()->subDays(rand(1, 5));
                    $paidAt = null;
                } elseif ($payoutSubIdx < 1100) {
                    // 300 Paid payouts
                    $pStatus = SellerPayout::STATUS_PAID;
                    $pCreatedAt = now()->subDays(rand(15, 45));
                    $payableAt = now()->subDays(rand(8, 14));
                    $paidAt = now()->subDays(rand(1, 7));
                } else {
                    // 100 Cancelled payouts
                    $pStatus = SellerPayout::STATUS_CANCELLED;
                    $pCreatedAt = now()->subDays(rand(10, 20));
                    $payableAt = null;
                    $paidAt = null;
                }

                SellerPayout::create([
                    'seller_id'         => $product->seller_id,
                    'order_item_id'     => $orderItem->id,
                    'gross_amount'      => $gross,
                    'commission_amount' => $commission,
                    'payout_amount'     => $payoutAmount,
                    'status'            => $pStatus,
                    'payable_at'        => $payableAt,
                    'paid_at'           => $paidAt,
                    'created_at'        => $pCreatedAt,
                    'updated_at'        => $pCreatedAt,
                ]);
            }
        }
    });

    $currentOrderCount = $offset + $orderBatchSize;
    $elapsed = round(microtime(true) - $ordersTime, 2);
    echo "  -> Đã tạo {$currentOrderCount} / {$totalOrders} đơn hàng ({$elapsed}s)...\n";
}
echo "  -> Đã tạo xong 2.000 Đơn hàng và " . SellerPayout::count() . " Seller Payouts trong " . round(microtime(true) - $ordersTime, 2) . "s\n";

$totalElapsed = round(microtime(true) - $startTime, 2);
$peakMemory = round(memory_get_peak_usage(true) / 1024 / 1024, 2);

echo "\n============================================================\n";
echo "HOÀN TẤT SEEDING DỮ LIỆU HIỆU NĂNG T9!\n";
echo "Tổng thời gian thực thi: {$totalElapsed} giây\n";
echo "Bộ nhớ RAM đỉnh (Peak Memory): {$peakMemory} MB\n";
echo "Thống kê thực tế trong Database test (" . config('database.connections.pgsql.database') . "):\n";
echo "  - Users: " . User::count() . " (Admins: " . User::where('role', 'admin')->count() . ", Sellers: " . User::where('role', 'seller')->count() . ", Customers: " . User::where('role', 'customer')->count() . ")\n";
echo "  - Payout Accounts: " . SellerPayoutAccount::count() . "\n";
echo "  - Brands: " . Brand::count() . "\n";
echo "  - Categories: " . Category::count() . "\n";
echo "  - Products: " . Product::count() . " (Available: " . Product::where('status', 'available')->count() . ", Reserved: " . Product::where('status', 'reserved')->count() . ", Sold: " . Product::where('status', 'sold')->count() . ", Published: " . Product::published()->count() . ")\n";
echo "  - Product Images: " . ProductImage::count() . "\n";
echo "  - Orders: " . Order::count() . " (Pending: " . Order::where('status', 'pending')->count() . ", Confirmed: " . Order::where('status', 'confirmed')->count() . ", Shipping: " . Order::where('status', 'shipping')->count() . ", Completed: " . Order::where('status', 'completed')->count() . ", Cancelled: " . Order::where('status', 'cancelled')->count() . ")\n";
echo "  - Order Items: " . OrderItem::count() . "\n";
echo "  - Seller Payouts: " . SellerPayout::count() . " (Pending: " . SellerPayout::where('status', 'pending')->count() . ", Payable: " . SellerPayout::where('status', 'payable')->count() . ", Paid: " . SellerPayout::where('status', 'paid')->count() . ", Cancelled: " . SellerPayout::where('status', 'cancelled')->count() . ")\n";
echo "============================================================\n";
