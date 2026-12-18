<?php

declare(strict_types=1);

/**
 * Script đo thời gian phản hồi (Latency Benchmark):
 * - 200 HTTP requests thực tế cho mỗi trang chính trên database 5.000 sản phẩm
 * - Tính toán chính xác: Min, Average, Median (p50), p90, p95, p99, Max (đơn vị: ms)
 */

$baseUrl = 'http://127.0.0.1:8001';
$numRequests = 200;

// Lấy slug sản phẩm thực tế từ DB test
putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = 'testing';
require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$sampleSlug = \App\Models\Product::published()->first()->slug ?? 'vot-cau-long-apacs-nano-900-power-jci6l';

$endpoints = [
    'Trang Chủ (Home)'                           => '/',
    'Danh Sách Sản Phẩm (Catalog)'              => '/vot-cau-long.html',
    'Chi Tiết Sản Phẩm (Product Detail)'         => "/vot/{$sampleSlug}.html",
    'Giỏ Hàng (Cart)'                            => '/gio-hang',
    'Tra Cứu Đơn Hàng (Order Tracking)'          => '/kiem-tra-don-hang',
];

echo "========================================================================================\n";
echo "BẮT ĐẦU BENCHMARK THỜI GIAN PHẢN HỒI (200 REQUESTS/ENDPOINT TRÊN DB TEST 5.000 VỢT)\n";
echo "Target: {$baseUrl} | Số request mỗi trang: {$numRequests}\n";
echo "========================================================================================\n\n";

$results = [];

foreach ($endpoints as $name => $path) {
    $url = $baseUrl . $path;
    echo "Đang benchmark: {$name} [{$url}]...\n";

    // Warm-up 5 requests
    for ($w = 0; $w < 5; $w++) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_exec($ch);
        curl_close($ch);
    }

    $latencies = [];
    $statusCodes = [];

    for ($i = 0; $i < $numRequests; $i++) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $t0 = microtime(true);
        $body = curl_exec($ch);
        $t1 = microtime(true);

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $totalTime = curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000; // ms
        curl_close($ch);

        $latencies[] = $totalTime;
        $statusCodes[$httpCode] = ($statusCodes[$httpCode] ?? 0) + 1;
    }

    sort($latencies);

    $min = round($latencies[0], 2);
    $max = round($latencies[$numRequests - 1], 2);
    $avg = round(array_sum($latencies) / $numRequests, 2);
    $p50 = round($latencies[(int) floor($numRequests * 0.50)], 2);
    $p90 = round($latencies[(int) floor($numRequests * 0.90)], 2);
    $p95 = round($latencies[(int) floor($numRequests * 0.95)], 2);
    $p99 = round($latencies[(int) floor($numRequests * 0.99)], 2);

    $results[$name] = [
        'path'        => $path,
        'statusCodes' => $statusCodes,
        'min'         => $min,
        'avg'         => $avg,
        'p50'         => $p50,
        'p90'         => $p90,
        'p95'         => $p95,
        'p99'         => $p99,
        'max'         => $max,
    ];

    echo "  -> Hoàn tất: p50 = {$p50}ms | p95 = {$p95}ms | p99 = {$p99}ms | Avg = {$avg}ms (Min: {$min}ms, Max: {$max}ms)\n\n";
}

echo "========================================================================================\n";
echo "BẢNG KẾT QUẢ TỔNG HỢP LATENCY (ĐƠN VỊ: MILLISECONDS - ms):\n";
echo "========================================================================================\n";
printf("%-35s | %-6s | %-6s | %-6s | %-6s | %-6s | %-6s | %-6s\n", "Endpoint", "Min", "p50", "Avg", "p90", "p95", "p99", "Max");
echo str_repeat("-", 90) . "\n";

foreach ($results as $name => $metrics) {
    printf(
        "%-35s | %6.2f | %6.2f | %6.2f | %6.2f | %6.2f | %6.2f | %6.2f\n",
        $name,
        $metrics['min'],
        $metrics['p50'],
        $metrics['avg'],
        $metrics['p90'],
        $metrics['p95'],
        $metrics['p99'],
        $metrics['max']
    );
}
echo "========================================================================================\n";
