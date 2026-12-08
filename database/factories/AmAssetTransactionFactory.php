<?php

namespace Database\Factories;

use App\Models\AmAssetTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AmAssetTransaction> */
class AmAssetTransactionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => AmAssetTransaction::Purchase,
            'quantity' => 1,
            'vendor_name' => fake()->company(),
            'invoice_number' => fake()->unique()->numerify('INV-######'),
            'unit_cost' => 1500,
            'opened_on' => today(),
        ];
    }
}
