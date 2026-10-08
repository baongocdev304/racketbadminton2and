<?php

namespace Database\Factories;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Brand>
 */
class BrandFactory extends Factory
{
    protected $model = Brand::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->randomElement([
            'Yonex', 'Victor', 'Lining', 'Mizuno', 'Apacs', 'VS', 'Kumpoo', 'Proace', 'Felet'
        ]) . ' ' . $this->faker->randomNumber(4, true);

        return [
            'name'        => $name,
            'slug'        => Str::slug($name),
            'description' => $this->faker->sentence(),
            'logo'        => null,
            'website'     => $this->faker->url(),
            'is_active'   => true,
        ];
    }
}
