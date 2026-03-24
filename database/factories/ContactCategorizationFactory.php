<?php

namespace Database\Factories;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ContactCategorization>
 */
class ContactCategorizationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'source' => fake()->randomElement(['ai', 'human', 'system']),
            'old_category' => fake()->optional()->randomElement(['Principal', 'Sales', 'Operations', 'Project Manager', 'Other']),
            'new_category' => fake()->randomElement(['Principal', 'Sales', 'Operations', 'Project Manager', 'Other']),
            'reasoning' => fake()->sentence(),
        ];
    }
}
