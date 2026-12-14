<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucwords(fake()->words(3, true));
        $sku = 'SHV-'.strtoupper(Str::random(6));
        $price = fake()->numberBetween(99, 1999);

        return [
            'category_id' => Category::factory(),
            'sku' => $sku,
            'name' => $name,
            'slug' => Str::slug($name.'-'.$sku),
            'short_description' => fake()->sentence(8),
            'description' => fake()->paragraph(2),
            'price' => $price,
            'mrp' => $price + 250,
            'stock' => fake()->numberBetween(15, 250),
            'min_order_qty' => 1,
            'unit' => 'Piece',
            'warranty' => '6 Months',
            'is_new_launch' => false,
            'is_featured' => false,
            'is_hot' => false,
            'is_active' => true,
        ];
    }
}
