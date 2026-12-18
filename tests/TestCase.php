<?php

namespace Tests;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\SellerPayoutAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(true);
    }

    /**
     * Đăng nhập người dùng với vai trò Admin.
     */
    public function actingAsAdmin(?User $user = null): User
    {
        $user ??= User::factory()->admin()->create();
        $this->actingAs($user);
        return $user;
    }

    /**
     * Đăng nhập người dùng với vai trò Khách hàng (Customer).
     */
    public function actingAsCustomer(?User $user = null): User
    {
        $user ??= User::factory()->customer()->create();
        $this->actingAs($user);
        return $user;
    }

    /**
     * Đăng nhập người dùng với vai trò Người bán hàng ký gửi (Seller).
     */
    public function actingAsSeller(?User $user = null, bool $withPayoutAccount = true): User
    {
        $user ??= User::factory()->seller()->create();
        if ($withPayoutAccount && ! $user->payoutAccount()->exists()) {
            SellerPayoutAccount::factory()->create(['user_id' => $user->id]);
        }
        $this->actingAs($user);
        return $user;
    }

    /**
     * Tạo giỏ hàng (session + database nếu người dùng đã đăng nhập).
     *
     * @param array<int|Product>|Product|int $products
     * @return array<int>
     */
    public function createCart(mixed $products, ?User $user = null): array
    {
        $products = is_array($products) ? $products : [$products];
        $productIds = array_map(function ($p) {
            return $p instanceof Product ? $p->id : (int) $p;
        }, $products);

        session(['cart' => $productIds]);

        $targetUser = $user ?? auth()->user();
        if ($targetUser) {
            foreach ($productIds as $productId) {
                CartItem::firstOrCreate([
                    'user_id'    => $targetUser->id,
                    'product_id' => $productId,
                ]);
            }
        }

        return $productIds;
    }

    /**
     * Giả lập Storage filesystem.
     */
    public function fakeStorage(?string $disk = null): void
    {
        Storage::fake($disk ?? config('filesystems.default', 'public'));
    }

    /**
     * Giả lập Mail facade.
     */
    public function fakeMail(): void
    {
        Mail::fake();
    }

    /**
     * Giả lập Notification facade.
     */
    public function fakeNotification(): void
    {
        Notification::fake();
    }

    /**
     * Giả lập toàn bộ các dịch vụ phụ trợ: Storage, Mail, Notification.
     */
    public function fakeAllServices(?string $disk = null): void
    {
        $this->fakeStorage($disk);
        $this->fakeMail();
        $this->fakeNotification();
    }
}
