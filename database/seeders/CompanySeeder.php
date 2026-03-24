<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Office;
use App\Models\Territory;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        Company::factory()->count(5)->create()->each(function ($company) {
            Territory::factory()->count(2)->create(['company_id' => $company->id])->each(function ($territory) {
                Office::factory()->count(rand(1, 2))->create(['territory_id' => $territory->id]);
            });
        });
    }
}
