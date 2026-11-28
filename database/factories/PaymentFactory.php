<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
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
            'order_id' => fn () => Order::query()->forceCreate([])->id,
            'dining_session_id' => null,
            'user_id' => User::factory(),
            'amount' => fake()->randomFloat(2, 5, 250),
            'payment_method' => fake()->randomElement(PaymentMethod::cases()),
            'status' => PaymentStatus::Pending,
            'transaction_ref' => null,
            'paid_at' => null,
            'notes' => null,
        ];
    }

    public function paid(?string $transactionRef = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Paid,
            'transaction_ref' => $transactionRef ?? 'TXN-'.fake()->unique()->numerify('########'),
            'paid_at' => now(),
        ]);
    }

    public function failed(?string $notes = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Failed,
            'paid_at' => null,
            'notes' => $notes ?? 'Payment authorization failed',
        ]);
    }

    public function refunded(?string $notes = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Refunded,
            'paid_at' => $attributes['paid_at'] ?? now()->subMinutes(10),
            'notes' => $notes ?? 'Refund issued',
        ]);
    }

    public function method(PaymentMethod $method): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_method' => $method,
        ]);
    }
}
