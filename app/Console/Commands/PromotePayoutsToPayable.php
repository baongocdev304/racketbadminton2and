<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\SellerPayout;
use Illuminate\Console\Command;

class PromotePayoutsToPayable extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payouts:promote-payable';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Chuyển các khoản payout ký gửi chờ quá hạn đổi trả (RETURN_WINDOW_DAYS) sang trạng thái payable (Chờ trả tiền)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) config('shop.return_window_days', 7);
        $threshold = now()->subDays($days);

        $this->info("Đang kiểm tra các khoản payout ký gửi quá {$days} ngày đổi trả (trước {$threshold->toDateTimeString()})...");

        // Lấy các payout pending đã quá hạn đổi trả và đơn hàng vẫn đang ở trạng thái completed
        $payouts = SellerPayout::where('status', SellerPayout::STATUS_PENDING)
            ->where('created_at', '<=', $threshold)
            ->whereHas('orderItem.order', function ($query) {
                $query->where('status', Order::STATUS_COMPLETED);
            })
            ->get();

        $promotedCount = 0;

        foreach ($payouts as $payout) {
            $payout->update([
                'status'     => SellerPayout::STATUS_PAYABLE,
                'payable_at' => now(),
            ]);

            $promotedCount++;
        }

        $this->info("Đã chuyển thành công {$promotedCount} khoản payout sang trạng thái 'payable'.");

        return self::SUCCESS;
    }
}
