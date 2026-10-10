<?php

namespace App\Filament\Resources\PayoutResource\Widgets;

use App\Models\SellerPayout;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

class SellerPayoutSummaryWidget extends Widget
{
    protected static string $view = 'filament.resources.payout-resource.widgets.seller-payout-summary';

    protected int | string | array $columnSpan = 'full';

    public function getSellerSummaries()
    {
        return SellerPayout::where('status', SellerPayout::STATUS_PAYABLE)
            ->with(['seller.payoutAccount'])
            ->select('seller_id', DB::raw('SUM(payout_amount) as total_payable'), DB::raw('COUNT(*) as total_items'))
            ->groupBy('seller_id')
            ->orderByDesc('total_payable')
            ->get();
    }

    public function getTotalPayableAmount(): float
    {
        return (float) SellerPayout::where('status', SellerPayout::STATUS_PAYABLE)->sum('payout_amount');
    }

    public function getTotalPendingAmount(): float
    {
        return (float) SellerPayout::where('status', SellerPayout::STATUS_PENDING)->sum('payout_amount');
    }
}
