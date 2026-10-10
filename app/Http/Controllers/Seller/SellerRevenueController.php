<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\SellerPayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SellerRevenueController extends Controller
{
    /**
     * Hiển thị trang "Doanh thu của tôi":
     * Liệt kê các cây vợt đã bán, tiền hoa hồng bị trừ, số tiền nhận được và trạng thái chi trả.
     * Người bán CHỈ XEM ĐƯỢC dữ liệu của chính mình (thông qua SellerPayoutPolicy).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // 1. Phân quyền Policy: Kiểm tra quyền xem danh sách
        Gate::authorize('viewAny', SellerPayout::class);

        // 2. Lấy dữ liệu payout của chính người bán đang đăng nhập
        $baseQuery = SellerPayout::where('seller_id', $user->id);

        // Thống kê tổng quan tài chính của người bán
        $stats = [
            'total_paid'       => (float) (clone $baseQuery)->where('status', SellerPayout::STATUS_PAID)->sum('payout_amount'),
            'total_payable'    => (float) (clone $baseQuery)->where('status', SellerPayout::STATUS_PAYABLE)->sum('payout_amount'),
            'total_pending'    => (float) (clone $baseQuery)->where('status', SellerPayout::STATUS_PENDING)->sum('payout_amount'),
            'total_commission' => (float) (clone $baseQuery)->where('status', '!=', SellerPayout::STATUS_CANCELLED)->sum('commission_amount'),
        ];

        // Đếm số lượng theo từng trạng thái để hiển thị tab badge
        $counts = [
            'all'       => (clone $baseQuery)->count(),
            'pending'   => (clone $baseQuery)->where('status', SellerPayout::STATUS_PENDING)->count(),
            'payable'   => (clone $baseQuery)->where('status', SellerPayout::STATUS_PAYABLE)->count(),
            'paid'      => (clone $baseQuery)->where('status', SellerPayout::STATUS_PAID)->count(),
            'cancelled' => (clone $baseQuery)->where('status', SellerPayout::STATUS_CANCELLED)->count(),
        ];

        // Lọc theo tab trạng thái nếu có
        $statusFilter = $request->query('status');
        $query = (clone $baseQuery);

        if ($statusFilter && in_array($statusFilter, [
            SellerPayout::STATUS_PENDING,
            SellerPayout::STATUS_PAYABLE,
            SellerPayout::STATUS_PAID,
            SellerPayout::STATUS_CANCELLED,
        ])) {
            $query->where('status', $statusFilter);
        }

        $payouts = $query->with(['orderItem.order', 'orderItem.product.images'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('seller.revenue.index', compact('user', 'stats', 'counts', 'statusFilter', 'payouts'));
    }

    /**
     * Xem chi tiết một bản ghi thanh toán.
     * Áp dụng Policy chặt chẽ: Chặn người bán A xem bản ghi của người bán B.
     */
    public function show(Request $request, SellerPayout $payout)
    {
        Gate::authorize('view', $payout);

        return response()->json([
            'id'                => $payout->id,
            'seller_id'         => $payout->seller_id,
            'order_code'        => $payout->orderItem?->order?->order_code,
            'product_name'      => $payout->orderItem?->product_name,
            'gross_amount'      => (float) $payout->gross_amount,
            'commission_amount' => (float) $payout->commission_amount,
            'payout_amount'     => (float) $payout->payout_amount,
            'status'            => $payout->status,
            'payable_at'        => $payout->payable_at?->toIso8601String(),
            'paid_at'           => $payout->paid_at?->toIso8601String(),
            'note'              => $payout->note,
        ]);
    }
}
