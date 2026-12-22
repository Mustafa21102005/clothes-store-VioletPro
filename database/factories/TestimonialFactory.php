<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->firstName() . ' ' . fake()->lexify('?') . '.', // e.g. "Omar A."
            'location' => fake()->randomElement(['Riyadh', 'Jeddah', 'Dammam', 'Madinah']),
            'rating' => fake()->numberBetween(3, 5),
            'quote' => fake()->sentence(14),
            'is_active' => true,
        ];
    }

    // A REAL testimonial: written by the order's customer, about that order.
    // Usage: Testimonial::factory()->forOrder($order)->create();
    public function forOrder(Order $order): static
    {
        return $this->state(fn() => [
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'location' => null,
        ]);
    }

    // A testimonial the admin has hidden.
    public function hidden(): static
    {
        return $this->state(fn() => ['is_active' => false]);
    }
}
