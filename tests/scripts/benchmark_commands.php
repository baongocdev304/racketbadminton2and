<?php

declare(strict_types=1);

/**
 * Script đo đạc hiệu năng thực thi của các Scheduled Commands trên tập dữ liệu lớn:
 * - payouts:promote-payable
 * - orders:release-reserved
 * Đo: Thời gian thực thi (ms), Bộ nhớ RAM khởi đầu, RAM đỉnh (Peak Memory), RAM tiêu thụ thêm, và phân tích mã nguồn.
 */

putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = 'testing';

require __DIR__ . '/../../vendor/autoload.php';

$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Order;
use App\Models\Product;
use App\Models\SellerPayout;
use Illuminate\Support\Facades\Artisan;

echo "========================================================================================\n";
echo "BẮT ĐẦU ĐO HIỆU NĂNG SCHEDULED COMMANDS TRÊN DB TEST LỚN (" . config('database.connections.pgsql.database') . ")\n";
echo "========================================================================================\n\n";

// 1. COMMAND 1: payouts:promote-payable
echo "--- [1] BENCHMARK COMMAND: payouts:promote-payable ---\n";
$payoutsPendingBefore = SellerPayout::where('status', SellerPayout::STATUS_PENDING)->count();
$payoutsPayableBefore = SellerPayout::where('status', SellerPayout::STATUS_PAYABLE)->count();
echo "Trạng thái trước khi chạy:\n";
echo "  - Payouts Pending: {$payoutsPendingBefore}\n";
echo "  - Payouts Payable: {$payoutsPayableBefore}\n";

gc_collect_cycles();
$memBefore1 = memory_get_usage(true);
$t0 = microtime(true);

$exitCode1 = Artisan::call('payouts:promote-payable');
$output1 = trim(Artisan::output());

$t1 = microtime(true);
$memAfter1 = memory_get_usage(true);
$peakMem1 = memory_get_peak_usage(true);

$time1 = round(($t1 - $t0) * 1000, 2);
$payoutsPendingAfter = SellerPayout::where('status', SellerPayout::STATUS_PENDING)->count();
$payoutsPayableAfter = SellerPayout::where('status', SellerPayout::STATUS_PAYABLE)->count();

echo "Kết quả thực thi:\n";
echo "  - Artisan Output: {$output1}\n";
echo "  - Exit Code: {$exitCode1}\n";
echo "  - Thời gian thực thi: {$time1} ms (" . round($time1 / 1000, 3) . "s)\n";
echo "  - RAM trước khi chạy: " . round($memBefore1 / 1024 / 1024, 2) . " MB\n";
echo "  - RAM đỉnh (Peak Memory): " . round($peakMem1 / 1024 / 1024, 2) . " MB\n";
echo "  - Payouts Pending sau: {$payoutsPendingAfter} (giảm " . ($payoutsPendingBefore - $payoutsPendingAfter) . ")\n";
echo "  - Payouts Payable sau: {$payoutsPayableAfter} (tăng " . ($payoutsPayableAfter - $payoutsPayableBefore) . ")\n\n";


// 2. COMMAND 2: orders:release-reserved
echo "--- [2] BENCHMARK COMMAND: orders:release-reserved ---\n";
$ordersPendingBefore = Order::where('status', Order::STATUS_PENDING)->count();
$ordersCancelledBefore = Order::where('status', Order::STATUS_CANCELLED)->count();
$productsReservedBefore = Product::where('status', 'reserved')->count();
$productsAvailableBefore = Product::where('status', 'available')->count();

echo "Trạng thái trước khi chạy:\n";
echo "  - Orders Pending: {$ordersPendingBefore}\n";
echo "  - Orders Cancelled: {$ordersCancelledBefore}\n";
echo "  - Products Reserved: {$productsReservedBefore}\n";
echo "  - Products Available: {$productsAvailableBefore}\n";

gc_collect_cycles();
$memBefore2 = memory_get_usage(true);
$t2 = microtime(true);

$exitCode2 = Artisan::call('orders:release-reserved');
$output2 = trim(Artisan::output());

$t3 = microtime(true);
$memAfter2 = memory_get_usage(true);
$peakMem2 = memory_get_peak_usage(true);

$time2 = round(($t3 - $t2) * 1000, 2);
$ordersPendingAfter = Order::where('status', Order::STATUS_PENDING)->count();
$ordersCancelledAfter = Order::where('status', Order::STATUS_CANCELLED)->count();
$productsReservedAfter = Product::where('status', 'reserved')->count();
$productsAvailableAfter = Product::where('status', 'available')->count();

echo "Kết quả thực thi:\n";
echo "  - Artisan Output: {$output2}\n";
echo "  - Exit Code: {$exitCode2}\n";
echo "  - Thời gian thực thi: {$time2} ms (" . round($time2 / 1000, 3) . "s)\n";
echo "  - RAM trước khi chạy: " . round($memBefore2 / 1024 / 1024, 2) . " MB\n";
echo "  - RAM đỉnh (Peak Memory): " . round($peakMem2 / 1024 / 1024, 2) . " MB\n";
echo "  - Orders Pending sau: {$ordersPendingAfter} (giảm " . ($ordersPendingBefore - $ordersPendingAfter) . ")\n";
echo "  - Orders Cancelled sau: {$ordersCancelledAfter} (tăng " . ($ordersCancelledAfter - $ordersCancelledBefore) . ")\n";
echo "  - Products Reserved sau: {$productsReservedAfter} (giảm " . ($productsReservedBefore - $productsReservedAfter) . ")\n";
echo "  - Products Available sau: {$productsAvailableAfter} (tăng " . ($productsAvailableAfter - $productsAvailableBefore) . ")\n\n";

echo "========================================================================================\n";
echo "KIỂM TRA CẤU TRÚC CODE THỰC TẾ (CHUNK VS LOAD HẾT VÀO RAM - GET()):\n";
echo "========================================================================================\n";
$promoteCode = file_get_contents(__DIR__ . '/../../app/Console/Commands/PromotePayoutsToPayable.php');
$hasChunkPromote = str_contains($promoteCode, 'chunk(') || str_contains($promoteCode, 'chunkById(') || str_contains($promoteCode, 'lazy(');
$hasGetPromote = str_contains($promoteCode, '->get()');

echo "1. Command PromotePayoutsToPayable:\n";
echo "  - Dùng chunk()/lazy(): " . ($hasChunkPromote ? 'CÓ (TỐT)' : 'KHÔNG (NGUY CƠ)') . "\n";
echo "  - Dùng ->get() load hết: " . ($hasGetPromote ? 'CÓ (Đang load toàn bộ model vào RAM cùng lúc)' : 'KHÔNG') . "\n";

$releaseCode = file_get_contents(__DIR__ . '/../../app/Console/Commands/ReleaseReservedProducts.php');
$hasChunkRelease = str_contains($releaseCode, 'chunk(') || str_contains($releaseCode, 'chunkById(') || str_contains($releaseCode, 'lazy(');
$hasGetRelease = str_contains($releaseCode, '->get()');

echo "2. Command ReleaseReservedProducts:\n";
echo "  - Dùng chunk()/lazy(): " . ($hasChunkRelease ? 'CÓ (TỐT)' : 'KHÔNG (NGUY CƠ)') . "\n";
echo "  - Dùng ->get() load hết: " . ($hasGetRelease ? 'CÓ (Đang load toàn bộ model vào RAM cùng lúc)' : 'KHÔNG') . "\n";
echo "========================================================================================\n";
