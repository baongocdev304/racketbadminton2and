<?php

namespace App\Filament\Resources\PayoutResource\Pages;

use App\Filament\Resources\PayoutResource;
use App\Filament\Resources\PayoutResource\Widgets\SellerPayoutSummaryWidget;
use App\Models\SellerPayout;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPayouts extends ListRecords
{
    protected static string $resource = PayoutResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            SellerPayoutSummaryWidget::class,
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'payable';
    }

    public function getTabs(): array
    {
        $payableCount = SellerPayout::where('status', SellerPayout::STATUS_PAYABLE)->count();
        $pendingCount = SellerPayout::where('status', SellerPayout::STATUS_PENDING)->count();
        $paidCount    = SellerPayout::where('status', SellerPayout::STATUS_PAID)->count();

        return [
            'payable' => Tab::make('Chờ trả tiền')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', SellerPayout::STATUS_PAYABLE))
                ->badge($payableCount > 0 ? (string) $payableCount : null)
                ->badgeColor('danger'),

            'pending' => Tab::make('Chờ đủ ngày')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', SellerPayout::STATUS_PENDING))
                ->badge($pendingCount > 0 ? (string) $pendingCount : null)
                ->badgeColor('warning'),

            'paid' => Tab::make('Đã trả')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', SellerPayout::STATUS_PAID))
                ->badge($paidCount > 0 ? (string) $paidCount : null)
                ->badgeColor('success'),

            'cancelled' => Tab::make('Đã hủy')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', SellerPayout::STATUS_CANCELLED)),

            'all' => Tab::make('Tất cả'),
        ];
    }
}
