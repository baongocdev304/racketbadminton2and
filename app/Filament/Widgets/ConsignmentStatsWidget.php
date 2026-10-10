<?php

namespace App\Filament\Widgets;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerPayout;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ConsignmentStatsWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        // 1. Doanh thu hoa hồng tháng này (Tổng hoa hồng từ các đơn hoàn tất / payout trong tháng hiện tại)
        $monthlyCommission = OrderItem::whereHas('order', function ($query) {
            $query->where('status', 'completed')
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year);
        })->sum('commission_amount');

        // Dự phòng nếu chưa có trong order_item, tính từ seller_payouts tháng này
        if ($monthlyCommission == 0) {
            $monthlyCommission = SellerPayout::where('status', '!=', SellerPayout::STATUS_CANCELLED)
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->sum('commission_amount');
        }

        // 2. Số tin chờ duyệt (Sản phẩm ký gửi đang ở trạng thái pending)
        $pendingApprovalsCount = Product::where('approval_status', Product::APPROVAL_PENDING)->count();

        // 3. Tiền đang nợ người bán (Tổng tiền ở trạng thái payable chờ admin chuyển khoản)
        $debtToSellers = SellerPayout::where('status', SellerPayout::STATUS_PAYABLE)->sum('payout_amount');

        return [
            Stat::make('Hoa Hồng Tháng Này', number_format((float) $monthlyCommission, 0, ',', '.') . 'đ')
                ->description('Lợi nhuận sàn thu từ phí ký gửi tháng ' . now()->format('m/Y'))
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),

            Stat::make('Tin Chờ Duyệt', "{$pendingApprovalsCount} tin")
                ->description('Vợt ký gửi mới cần admin kiểm tra và định giá')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendingApprovalsCount > 0 ? 'warning' : 'gray'),

            Stat::make('Tiền Đang Nợ Người Bán', number_format((float) $debtToSellers, 0, ',', '.') . 'đ')
                ->description('Tổng số tiền đủ điều kiện đang chờ chuyển khoản')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color($debtToSellers > 0 ? 'danger' : 'primary'),
        ];
    }
}
