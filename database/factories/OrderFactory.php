<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => 'SHV-'.now()->format('Ymd').'-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'user_id' => User::factory(),
            'customer_name' => fake()->name(),
            'shop_name' => fake()->company().' Telecom',
            'mobile' => '9'.fake()->numerify('#########'),
            'email' => fake()->safeEmail(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'state' => 'Maharashtra',
            'pincode' => fake()->numerify('400###'),
            'price_authorized' => true,
            'total_items' => 1,
            'total_quantity' => 5,
            'subtotal' => 1250.00,
            'total_amount' => 1250.00,
            'status' => 'Pending',
        ];
    }
}
