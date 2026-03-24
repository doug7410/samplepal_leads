<?php

use App\Models\Company;
use App\Models\Contact;
use App\Models\Office;
use App\Models\Territory;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('company has many territories', function () {
    $company = Company::factory()->create();
    $t1 = Territory::factory()->create(['company_id' => $company->id]);
    $t2 = Territory::factory()->create(['company_id' => $company->id]);

    expect($company->territories)->toHaveCount(2);
    expect($t1->company->id)->toBe($company->id);
});

test('company has contacts through territories', function () {
    $company = Company::factory()->create();
    $territory = Territory::factory()->create(['company_id' => $company->id]);
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->count(3)->create(['office_id' => $office->id]);

    expect($company->contacts)->toHaveCount(3);
});

test('companies index lists companies with counts', function () {
    $company = Company::factory()->create();
    Territory::factory()->create(['company_id' => $company->id]);

    $response = $this->get(route('companies.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('companies/index')
        ->has('companies.data', 1)
    );
});

test('company show page displays territories and contacts', function () {
    $company = Company::factory()->create();
    $territory = Territory::factory()->create(['company_id' => $company->id]);
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->create(['office_id' => $office->id]);

    $response = $this->get(route('companies.show', $company));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('companies/show')
        ->has('territories', 1)
        ->has('contacts', 1)
    );
});

test('can create a company', function () {
    $response = $this->post(route('companies.store'), ['name' => 'Test Corp']);

    $response->assertRedirect(route('companies.index'));
    expect(Company::where('name', 'Test Corp')->exists())->toBeTrue();
});

test('can create a territory under a company', function () {
    $company = Company::factory()->create();

    $response = $this->post(route('territories.store', $company), [
        'name' => 'West Region',
    ]);

    $response->assertRedirect(route('companies.show', $company));
    expect(Territory::where('name', 'West Region')->where('company_id', $company->id)->exists())->toBeTrue();
});

test('contacts index filters by company showing all territory contacts', function () {
    $company = Company::factory()->create();
    $t1 = Territory::factory()->create(['company_id' => $company->id]);
    $t2 = Territory::factory()->create(['company_id' => $company->id]);
    $o1 = Office::factory()->create(['territory_id' => $t1->id]);
    $o2 = Office::factory()->create(['territory_id' => $t2->id]);
    Contact::factory()->create(['office_id' => $o1->id]);
    Contact::factory()->create(['office_id' => $o2->id]);

    $response = $this->get(route('contacts.index', ['company_id' => $company->id]));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('contacts/index')
        ->has('contacts', 2)
    );
});

test('contacts index filters by single territory', function () {
    $company = Company::factory()->create();
    $t1 = Territory::factory()->create(['company_id' => $company->id]);
    $t2 = Territory::factory()->create(['company_id' => $company->id]);
    $o1 = Office::factory()->create(['territory_id' => $t1->id]);
    $o2 = Office::factory()->create(['territory_id' => $t2->id]);
    Contact::factory()->create(['office_id' => $o1->id]);
    Contact::factory()->create(['office_id' => $o2->id]);

    $response = $this->get(route('contacts.index', ['territory_id' => $t1->id]));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('contacts/index')
        ->has('contacts', 1)
    );
});
