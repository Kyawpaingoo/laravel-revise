<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $price = fake()->numberBetween(100, 5000) * 100;

        return [
            'order_id' => Order::factory(),
            'sku_id' => null,
            'product_name' => 'Linen Shirt',
            'sku_code' => fake()->unique()->bothify('SKU-####-????'),
            'option_labels' => [],
            'unit_price_cents' => $price,
            'quantity' => 1,
            'line_total_cents' => $price,
        ];
    }
}
