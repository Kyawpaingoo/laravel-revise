<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->name(),
            'phone' => fake()->numerify('09#########'),
            'line1' => fake()->streetAddress(),
            'line2' => null,
            'city' => 'Kamayut',
            'state' => 'Yangon Region',
            'postal_code' => '11041',
            'country' => 'Myanmar',
        ];
    }
}
