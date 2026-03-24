<?php

namespace Database\Factories;

use App\Enums\DealStatus;
use App\Models\Contact;
use App\Models\Office;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Contact>
 */
class ContactFactory extends Factory
{
    protected $model = Contact::class;

    public function definition(): array
    {
        return [
            'office_id' => Office::factory(),
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'email' => $this->faker->unique()->safeEmail(),
            'email_source' => 'scraped',
            'cell_phone' => $this->faker->phoneNumber(),
            'office_phone' => $this->faker->phoneNumber(),
            'job_title' => $this->faker->jobTitle(),
            'job_title_category' => $this->faker->optional()->randomElement(['Principal', 'Sales', 'Operations', 'Quotations', 'Project Manager']),
            'deal_status' => $this->faker->randomElement(DealStatus::cases()),
            'is_enrichment_unusable' => false,
        ];
    }
}
