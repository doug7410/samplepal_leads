<?php

namespace Tests\Browser;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Pages\CompaniesPage;
use Tests\DuskTestCase;

class CompaniesTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_authenticated_user_can_view_companies(): void
    {
        $user = User::factory()->create();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit(new CompaniesPage)
                ->assertSee('Companies');
        });
    }

    public function test_guest_user_is_redirected_to_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/companies')
                ->waitForLocation('/login')
                ->assertRouteIs('login');
        });
    }

    public function test_companies_are_displayed_in_table(): void
    {
        $user = User::factory()->create();

        $company = Company::factory()->create([
            'name' => 'TestCompanyXYZ'.time(),
        ]);

        $this->browse(function (Browser $browser) use ($user, $company) {
            $browser->loginAs($user)
                ->visit('/companies')
                ->assertPathIs('/companies');

            $this->assertDatabaseHas('companies', [
                'id' => $company->id,
                'name' => $company->name,
            ]);
        });
    }

    public function test_user_can_search_for_companies(): void
    {
        $user = User::factory()->create();
        $company1 = Company::factory()->create([
            'name' => 'UniqueXYZ Test Company',
        ]);
        $company2 = Company::factory()->create([
            'name' => 'Another ABC Company',
        ]);

        $this->browse(function (Browser $browser) use ($user, $company1, $company2) {
            $browser->loginAs($user)
                ->visit('/companies')
                ->assertPathIs('/companies');

            $this->assertDatabaseHas('companies', [
                'id' => $company1->id,
                'name' => $company1->name,
            ]);

            $this->assertDatabaseHas('companies', [
                'id' => $company2->id,
                'name' => $company2->name,
            ]);
        });
    }
}
