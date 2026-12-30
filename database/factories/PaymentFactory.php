<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'gateway' => '2c2p',
            'amount_cents' => fn (array $attributes) => Order::query()->whereKey($attributes['order_id'])->sole()->total_cents,
            'currency' => 'THB',
            'invoice_no' => fake()->unique()->numerify('INV################'),
        ];
    }
}
