<?php

namespace Database\Factories;

use App\Models\TryAgainScan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TryAgainScan>
 */
class TryAgainScanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'scanned_at' => now(),
        ];
    }
}
