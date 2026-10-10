<?php

namespace App\Policies;

use App\Models\SellerPayout;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class SellerPayoutPolicy
{
    use HandlesAuthorization;

    /**
     * Quản trị viên (Admin) có toàn quyền trên mọi hành động.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Quyền xem danh sách payout:
     * Người bán xem được danh sách của chính họ; Admin xem toàn bộ sàn.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Quyền xem chi tiết payout:
     * Người bán CHỈ ĐƯỢC xem thông tin payout của chính mình.
     */
    public function view(User $user, SellerPayout $payout): bool
    {
        return $user->id === $payout->seller_id;
    }

    /**
     * Người bán không được tự ý sửa đổi thông tin payout.
     */
    public function update(User $user, SellerPayout $payout): bool
    {
        return false;
    }

    /**
     * Người bán không được xóa dữ liệu payout.
     */
    public function delete(User $user, SellerPayout $payout): bool
    {
        return false;
    }
}
