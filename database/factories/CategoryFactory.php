<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $name = 'Vợt Cầu Lông ' . $this->faker->unique()->word() . ' ' . $this->faker->randomNumber(4, true);

        return [
            'parent_id'   => null,
            'name'        => $name,
            'slug'        => Str::slug($name),
            'description' => $this->faker->sentence(),
            'image'       => null,
            'is_active'   => true,
        ];
    }
}
