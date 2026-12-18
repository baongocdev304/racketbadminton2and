<?php

namespace Database\Factories;

use App\Models\SellerPayoutAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SellerPayoutAccount>
 */
class SellerPayoutAccountFactory extends Factory
{
    protected $model = SellerPayoutAccount::class;

    public function definition(): array
    {
        return [
            'user_id'        => User::factory(),
            'bank_name'      => fake()->randomElement(['Vietcombank', 'MB Bank', 'Techcombank', 'ACB', 'BIDV']),
            'account_number' => fake()->numerify('##########'),
            'account_holder' => strtoupper(fake()->name()),
        ];
    }
}
