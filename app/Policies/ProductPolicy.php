<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProductPolicy
{
    use HandlesAuthorization;

    /**
     * Quản trị viên (Admin) có toàn quyền trên mọi hành động (Admin làm được mọi thứ).
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Quyền xem danh sách tin đăng quản lý của người bán.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Quyền xem tin đăng chi tiết:
     * - Khách & Người dùng thông thường chỉ xem được tin đã duyệt (approved).
     * - Tin chưa duyệt (draft, pending, rejected...): Chỉ người bán sở hữu tin đó hoặc admin mới xem được.
     */
    public function view(?User $user, Product $product): bool
    {
        if ($product->isApproved()) {
            return true;
        }

        if ($user && $user->id === $product->seller_id) {
            return true;
        }

        return false;
    }

    /**
     * Quyền đăng bán cây vợt ký gửi mới: Mọi người dùng đã đăng ký tài khoản đều có thể đăng.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Quyền chỉnh sửa tin đăng: Người bán chỉ được sửa tin của chính mình.
     */
    public function update(User $user, Product $product): bool
    {
        return $user->id === $product->seller_id;
    }

    /**
     * Quyền xóa tin đăng: Người bán chỉ được xóa tin của chính mình.
     */
    public function delete(User $user, Product $product): bool
    {
        return $user->id === $product->seller_id;
    }

    /**
     * Quyền phê duyệt tin đăng:
     * Người bán TUYỆT ĐỐI KHÔNG được tự đổi approval_status sang approved.
     * Chỉ Admin mới có quyền duyệt (thông qua before hook).
     */
    public function approve(User $user, Product $product): bool
    {
        return false;
    }

    /**
     * Quyền thay đổi trạng thái phê duyệt:
     * Người bán chỉ có thể chuyển tin sang 'draft' hoặc 'pending' để nộp duyệt.
     */
    public function changeApprovalStatus(User $user, Product $product, string $newStatus): bool
    {
        if ($newStatus === Product::APPROVAL_APPROVED) {
            return false;
        }

        return $user->id === $product->seller_id;
    }
}
