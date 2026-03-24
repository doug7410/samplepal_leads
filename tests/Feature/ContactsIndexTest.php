<?php

use App\Models\Contact;
use App\Models\Office;
use App\Models\Territory;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('displays contacts with job_title_category', function () {
    $territory = Territory::factory()->create(['name' => 'Acme Corp']);
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->create([
        'office_id' => $office->id,
        'first_name' => 'John',
        'last_name' => 'Doe',
        'job_title' => 'Quality Manager',
        'job_title_category' => 'Quality',
    ]);

    $response = $this->actingAs($this->user)->get(route('contacts.index'));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('contacts/index')
        ->has('contacts', 1)
        ->where('contacts.0.job_title_category', 'Quality')
    );
});

it('returns all contacts without filters', function () {
    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->count(3)->create(['office_id' => $office->id]);

    $response = $this->actingAs($this->user)->get(route('contacts.index'));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('contacts/index')
        ->has('contacts', 3)
    );
});

it('filters contacts by territory', function () {
    $territory1 = Territory::factory()->create();
    $territory2 = Territory::factory()->create();
    $office1 = Office::factory()->create(['territory_id' => $territory1->id]);
    $office2 = Office::factory()->create(['territory_id' => $territory2->id]);
    Contact::factory()->count(2)->create(['office_id' => $office1->id]);
    Contact::factory()->create(['office_id' => $office2->id]);

    $response = $this->actingAs($this->user)->get(route('contacts.index', ['territory_id' => $territory1->id]));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('contacts/index')
        ->has('contacts', 2)
    );
});

it('filters contacts by job title', function () {
    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->count(2)->create(['office_id' => $office->id, 'job_title' => 'Quality Manager']);
    Contact::factory()->create(['office_id' => $office->id, 'job_title' => 'Sales Rep']);

    $response = $this->actingAs($this->user)->get(route('contacts.index', ['job_title' => 'Quality Manager']));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('contacts/index')
        ->has('contacts', 2)
    );
});

it('filters contacts by job category', function () {
    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->count(2)->create(['office_id' => $office->id, 'job_title_category' => 'Quality']);
    Contact::factory()->create(['office_id' => $office->id, 'job_title_category' => 'Sales']);

    $response = $this->actingAs($this->user)->get(route('contacts.index', ['job_title_category' => 'Quality']));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('contacts/index')
        ->has('contacts', 2)
    );
});

it('filters contacts with emails', function () {
    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->count(2)->create(['office_id' => $office->id, 'email' => 'test@example.com']);
    Contact::factory()->create(['office_id' => $office->id, 'email' => null]);
    Contact::factory()->create(['office_id' => $office->id, 'email' => '']);

    $response = $this->actingAs($this->user)->get(route('contacts.index', ['has_email' => 'with']));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('contacts/index')
        ->has('contacts', 2)
    );
});

it('filters contacts without emails', function () {
    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->count(2)->create(['office_id' => $office->id, 'email' => 'test@example.com']);
    Contact::factory()->create(['office_id' => $office->id, 'email' => null]);
    Contact::factory()->create(['office_id' => $office->id, 'email' => '']);

    $response = $this->actingAs($this->user)->get(route('contacts.index', ['has_email' => 'without']));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('contacts/index')
        ->has('contacts', 2)
    );
});

it('passes job titles and job categories to the frontend', function () {
    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->create(['office_id' => $office->id, 'job_title' => 'Quality Manager', 'job_title_category' => 'Quality']);
    Contact::factory()->create(['office_id' => $office->id, 'job_title' => 'Sales Rep', 'job_title_category' => 'Sales']);

    $response = $this->actingAs($this->user)->get(route('contacts.index'));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('contacts/index')
        ->has('jobTitles', 2)
        ->has('jobCategories', 2)
    );
});
