<?php

namespace Database\Factories;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ChampionAssessment>
 */
class ChampionAssessmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'is_champion' => true,
            'source' => fake()->randomElement(['ai', 'human']),
            'reasoning' => fake()->sentence(),
        ];
    }
}
