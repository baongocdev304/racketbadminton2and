<?php

namespace Database\Factories;

use App\Models\OrderItem;
use App\Models\SellerPayout;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SellerPayout>
 */
class SellerPayoutFactory extends Factory
{
    protected $model = SellerPayout::class;

    public function definition(): array
    {
        $gross = 2500000;
        $commission = 250000;
        $payout = $gross - $commission;

        return [
            'seller_id'         => User::factory()->seller(),
            'order_item_id'     => OrderItem::factory(),
            'gross_amount'      => $gross,
            'commission_amount' => $commission,
            'payout_amount'     => $payout,
            'status'            => SellerPayout::STATUS_PENDING,
            'payable_at'        => null,
            'paid_at'           => null,
            'note'              => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'     => SellerPayout::STATUS_PENDING,
            'payable_at' => null,
            'paid_at'    => null,
        ]);
    }

    public function payable(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'     => SellerPayout::STATUS_PAYABLE,
            'payable_at' => now()->subDay(),
            'paid_at'    => null,
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'     => SellerPayout::STATUS_PAID,
            'payable_at' => now()->subDays(2),
            'paid_at'    => now(),
            'note'       => 'Đã chuyển khoản thành công',
        ]);
    }

    public function cancelled(?string $reason = 'Đơn hàng bị hủy hoặc hoàn trả'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SellerPayout::STATUS_CANCELLED,
            'note'   => $reason,
        ]);
    }
}
