<?php

use App\Models\Contact;
use App\Models\Office;
use App\Models\Territory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('can create a territory with valid attributes', function () {
    $territory = Territory::factory()->make();

    expect($territory)->toBeInstanceOf(Territory::class)
        ->and($territory->name)->not->toBeEmpty()
        ->and($territory->manufacturer)->not->toBeEmpty();

    $territory->save();

    $this->assertDatabaseHas('territories', [
        'id' => $territory->id,
        'name' => $territory->name,
    ]);
});

it('can be created with mass assignment', function () {
    $attributes = [
        'company_id' => \App\Models\Company::factory()->create()->id,
        'manufacturer' => 'Test Manufacturer',
        'name' => 'Test Territory',
        'website' => 'https://test.com',
    ];

    $territory = Territory::create($attributes);

    expect($territory)->toBeInstanceOf(Territory::class)
        ->and($territory->name)->toBe('Test Territory')
        ->and($territory->manufacturer)->toBe('Test Manufacturer')
        ->and($territory->website)->toBe('https://test.com');

    $this->assertDatabaseHas('territories', [
        'id' => $territory->id,
        'name' => 'Test Territory',
    ]);
});

it('has contacts through offices', function () {
    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    $contact1 = Contact::factory()->create(['office_id' => $office->id]);
    $contact2 = Contact::factory()->create(['office_id' => $office->id]);

    expect($territory->contacts)->toHaveCount(2)
        ->and($territory->contacts->contains($contact1))->toBeTrue()
        ->and($territory->contacts->contains($contact2))->toBeTrue();
});

it('casts timestamps to datetime', function () {
    $territory = Territory::factory()->create();

    expect($territory->created_at)->toBeInstanceOf(\Illuminate\Support\Carbon::class)
        ->and($territory->updated_at)->toBeInstanceOf(\Illuminate\Support\Carbon::class);
});

it('can update territory attributes', function () {
    $territory = Territory::factory()->create();

    $territory->update([
        'name' => 'Updated Territory',
        'website' => 'https://updated.com',
    ]);

    $territory->refresh();

    expect($territory->name)->toBe('Updated Territory')
        ->and($territory->website)->toBe('https://updated.com');

    $this->assertDatabaseHas('territories', [
        'id' => $territory->id,
        'name' => 'Updated Territory',
        'website' => 'https://updated.com',
    ]);
});

it('can be filtered by manufacturer', function () {
    Territory::factory()->create(['manufacturer' => 'Acuity']);
    Territory::factory()->create(['manufacturer' => 'Cooper']);
    Territory::factory()->create(['manufacturer' => 'Signify']);
    Territory::factory()->create(['manufacturer' => 'Other']);

    $acuityTerritories = Territory::where('manufacturer', 'Acuity')->get();
    $cooperTerritories = Territory::where('manufacturer', 'Cooper')->get();

    expect($acuityTerritories)->toHaveCount(1)
        ->and($acuityTerritories->first()->manufacturer)->toBe('Acuity')
        ->and($cooperTerritories)->toHaveCount(1)
        ->and($cooperTerritories->first()->manufacturer)->toBe('Cooper');
});
