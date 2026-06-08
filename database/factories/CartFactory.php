<?php

namespace Database\Factories;

use App\Models\Cart;
use Illuminate\Database\Eloquent\Factories\Factory;

class CartFactory extends Factory
{
    protected $model = Cart::class;

    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 5);
        $price = fake()->randomFloat(2, 10, 999);

        return [
            'user_id' => \App\Models\User::factory(),
            'product_id' => ProductFactory::new(),
            'quantity' => $quantity,
            'price' => $price,
            'sub_total' => $price * $quantity,
        ];
    }
}
