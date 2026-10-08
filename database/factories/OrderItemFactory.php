<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrderItem>
 */
class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    public function definition(): array
    {
        return [
            'order_id'     => Order::factory(),
            'product_id'   => Product::factory(),
            'product_name' => 'Vợt Cầu Lông Yonex Test',
            'product_sku'  => '2H-TEST-' . fake()->unique()->numerify('#####'),
            'price'        => 2500000,
        ];
    }
}
