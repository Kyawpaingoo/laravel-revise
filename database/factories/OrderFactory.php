<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(100, 5000) * 100;

        return [
            'user_id' => User::factory(),
            'number' => fake()->unique()->bothify('ORD-######-########'),
            'status' => OrderStatus::PendingPayment,
            'subtotal_cents' => $subtotal,
            'shipping_cents' => 0,
            'total_cents' => $subtotal,
            'shipping_address' => Address::factory()->make(['user_id' => null])->toShippingAddress(),
            'placed_at' => now(),
        ];
    }

    /**
     * Indicate that the order is paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Paid,
        ]);
    }
}
