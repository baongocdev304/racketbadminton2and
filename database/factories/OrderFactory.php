<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = fake()->numberBetween(1000000, 5000000);
        $shippingFee = ($subtotal >= 2000000) ? 0 : 30000;

        return [
            'user_id'           => null,
            'order_code'        => 'ORD-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
            'customer_name'     => fake()->name(),
            'customer_phone'    => '09' . fake()->numerify('########'),
            'customer_email'    => fake()->safeEmail(),
            'shipping_address'  => fake()->streetAddress(),
            'shipping_city'     => 'TP. Hồ Chí Minh',
            'shipping_district' => 'Quận 1',
            'shipping_ward'     => 'Phường Bến Nghé',
            'total_amount'      => $subtotal + $shippingFee,
            'shipping_fee'      => $shippingFee,
            'payment_method'    => fake()->randomElement(['cod', 'banking']),
            'payment_status'    => 'unpaid',
            'status'            => 'pending',
            'note'              => fake()->optional()->sentence(),
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id'        => $user->id,
            'customer_name'  => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => $user->phone ?? '0912345678',
        ]);
    }
}
