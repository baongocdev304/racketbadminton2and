<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReleaseReservedProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:release-reserved';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tự động giải phóng các vợt reserved từ đơn hàng chưa được xác nhận sau 24 giờ về trạng thái available (Dùng lockForUpdate và ghi log)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $threshold = now()->subHours(24);
        $this->info("Đang kiểm tra các đơn hàng giữ chỗ (reserved) quá 24 giờ (trước {$threshold->toDateTimeString()})...");

        // Tìm các đơn hàng pending tạo quá 24h
        $expiredOrders = Order::where('status', Order::STATUS_PENDING)
            ->where('created_at', '<=', $threshold)
            ->get();

        $releasedCount = 0;
        $cancelledOrdersCount = 0;

        foreach ($expiredOrders as $order) {
            DB::transaction(function () use ($order, &$releasedCount, &$cancelledOrdersCount) {
                // Khóa đơn hàng với lockForUpdate
                $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->first();
                if (!$lockedOrder || $lockedOrder->status !== Order::STATUS_PENDING) {
                    return;
                }

                // Lấy danh sách product_id thuộc đơn hàng và khóa với lockForUpdate
                $productIds = $lockedOrder->items()->pluck('product_id')->filter()->all();
                $lockedProducts = Product::whereIn('id', $productIds)
                    ->where('status', 'reserved')
                    ->lockForUpdate()
                    ->get();

                foreach ($lockedProducts as $product) {
                    $product->update(['status' => 'available']);
                    $releasedCount++;

                    Log::info("Tự động giải phóng giữ chỗ: Cây vợt ID {$product->id} [{$product->name} - SKU: {$product->sku}] đã trả về 'available' do đơn hàng #{$lockedOrder->order_code} chưa được xác nhận sau 24 giờ.");
                }

                // Cập nhật trạng thái đơn hàng sang cancelled do hết hạn giữ chỗ
                $lockedOrder->update([
                    'status' => Order::STATUS_CANCELLED,
                    'note'   => trim(($lockedOrder->note ? $lockedOrder->note . "\n" : '') . '[Hệ thống]: Tự động hủy đơn do quá 24 giờ chưa được xác nhận giữ chỗ.'),
                ]);

                $cancelledOrdersCount++;
            });
        }

        $this->info("Đã giải phóng {$releasedCount} cây vợt về 'available' và hủy {$cancelledOrdersCount} đơn hàng quá hạn giữ chỗ.");

        return self::SUCCESS;
    }
}
