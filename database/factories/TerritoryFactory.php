<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Territory>
 */
class TerritoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'manufacturer' => fake()->company(),
            'name' => fake()->company(),
            'website' => fake()->url(),
            'website_status' => null,
            'website_checked_at' => null,
        ];
    }
}
