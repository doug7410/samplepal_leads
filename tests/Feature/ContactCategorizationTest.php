<?php

use App\Models\Contact;
use App\Models\ContactCategorization;
use App\Models\Office;
use App\Models\Territory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $territory = Territory::factory()->create();
    $this->office = Office::factory()->create(['territory_id' => $territory->id]);
});

test('updateCategory creates a categorization history record', function () {
    $contact = Contact::factory()->create([
        'office_id' => $this->office->id,
        'job_title_category' => 'Sales',
    ]);

    $this->patch(route('contacts.update-category', $contact->id), [
        'job_title_category' => 'Principal',
        'reasoning' => 'Actually a VP',
    ]);

    $this->assertDatabaseHas('contact_categorizations', [
        'contact_id' => $contact->id,
        'source' => 'human',
        'old_category' => 'Sales',
        'new_category' => 'Principal',
        'reasoning' => 'Actually a VP',
    ]);
});

test('updateCategory sets categorization_approved to true', function () {
    $contact = Contact::factory()->create([
        'office_id' => $this->office->id,
        'job_title_category' => 'Sales',
        'categorization_approved' => false,
    ]);

    $this->patch(route('contacts.update-category', $contact->id), [
        'job_title_category' => 'Principal',
    ]);

    expect($contact->fresh()->categorization_approved)->toBeTrue();
});

test('updateCategory does not create history when category unchanged', function () {
    $contact = Contact::factory()->create([
        'office_id' => $this->office->id,
        'job_title_category' => 'Sales',
    ]);

    $this->patch(route('contacts.update-category', $contact->id), [
        'job_title_category' => 'Sales',
    ]);

    expect(ContactCategorization::where('contact_id', $contact->id)->count())->toBe(0);
});

test('update creates categorization history when category changes', function () {
    $contact = Contact::factory()->create([
        'office_id' => $this->office->id,
        'job_title_category' => 'Operations',
    ]);

    $this->put(route('contacts.update', $contact->id), [
        'office_id' => $this->office->id,
        'first_name' => $contact->first_name,
        'last_name' => $contact->last_name,
        'job_title_category' => 'Other',
        'categorization_reasoning' => 'Controls role, not operations',
        'has_been_contacted' => false,
    ]);

    $this->assertDatabaseHas('contact_categorizations', [
        'contact_id' => $contact->id,
        'source' => 'human',
        'old_category' => 'Operations',
        'new_category' => 'Other',
        'reasoning' => 'Controls role, not operations',
    ]);

    expect($contact->fresh()->categorization_approved)->toBeTrue();
});

test('update does not create history when category stays the same', function () {
    $contact = Contact::factory()->create([
        'office_id' => $this->office->id,
        'job_title_category' => 'Sales',
    ]);

    $this->put(route('contacts.update', $contact->id), [
        'office_id' => $this->office->id,
        'first_name' => 'Updated',
        'last_name' => $contact->last_name,
        'job_title_category' => 'Sales',
        'has_been_contacted' => false,
    ]);

    expect(ContactCategorization::where('contact_id', $contact->id)->count())->toBe(0);
});

test('toggleApproval toggles categorization_approved', function () {
    $contact = Contact::factory()->create([
        'office_id' => $this->office->id,
        'categorization_approved' => false,
    ]);

    $this->post(route('contacts.toggle-approval', $contact->id));
    expect($contact->fresh()->categorization_approved)->toBeTrue();

    $this->post(route('contacts.toggle-approval', $contact->id));
    expect($contact->fresh()->categorization_approved)->toBeFalse();
});

test('contact has categorizations relationship', function () {
    $contact = Contact::factory()->create(['office_id' => $this->office->id]);
    ContactCategorization::factory()->count(3)->create(['contact_id' => $contact->id]);

    expect($contact->categorizations)->toHaveCount(3);
});

test('contact has latestCategorization relationship', function () {
    $contact = Contact::factory()->create(['office_id' => $this->office->id]);
    ContactCategorization::factory()->create(['contact_id' => $contact->id, 'reasoning' => 'first']);
    ContactCategorization::factory()->create(['contact_id' => $contact->id, 'reasoning' => 'latest']);

    expect($contact->latestCategorization->reasoning)->toBe('latest');
});

test('contacts index loads latest categorization', function () {
    $contact = Contact::factory()->create(['office_id' => $this->office->id]);
    ContactCategorization::factory()->create([
        'contact_id' => $contact->id,
        'reasoning' => 'Test reasoning',
    ]);

    $response = $this->get(route('contacts.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('contacts/index')
        ->has('contacts', 1)
    );
});
