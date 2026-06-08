<?php

namespace Database\Factories;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'order_id' => OrderFactory::new(),
            'payment_method' => Payment::METHOD_PAYPAL,
            'amount' => fake()->randomFloat(2, 10, 999),
            'transaction_id' => null,
            'transaction_json' => null,
            'status' => Payment::STATUS_PENDING,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Payment::STATUS_COMPLETED,
            'transaction_id' => 'PAYPAL-' . fake()->uuid(),
            'transaction_json' => ['capture' => ['id' => fake()->uuid()]],
        ]);
    }
}
