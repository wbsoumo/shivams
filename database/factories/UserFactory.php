<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'mobile' => '9'.fake()->unique()->numerify('#########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'customer',
            'shop_name' => fake()->company().' Mobiles',
            'business_type' => fake()->randomElement(['retailer', 'wholesaler']),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'state' => 'Maharashtra',
            'pincode' => fake()->numerify('400###'),
            'is_active' => true,
            'price_access' => false,
            'price_tier' => 'default',
            'stock_access' => false,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user is an admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => 'admin',
            'is_active' => true,
            'price_access' => true,
            'stock_access' => true,
        ]);
    }

    /**
     * Indicate that the customer has price access enabled.
     */
    public function priceApproved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => true,
            'price_access' => true,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }
}
