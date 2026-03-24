<?php

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Office;
use App\Models\Territory;
use App\Models\User;
use App\Services\CampaignService;
use App\Services\SequenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('soft deletes a territory via the destroy endpoint', function () {
    $user = User::factory()->create();
    $territory = Territory::factory()->create();

    $response = $this->actingAs($user)->delete(route('territories.destroy', $territory));

    $response->assertRedirect();
    $this->assertSoftDeleted('territories', ['id' => $territory->id]);
});

it('excludes contacts from deleted territories when adding to a new campaign', function () {
    $user = User::factory()->create();

    $activeTerritory = Territory::factory()->create();
    $deletedTerritory = Territory::factory()->create();
    $activeOffice = Office::factory()->create(['territory_id' => $activeTerritory->id]);
    $deletedOffice = Office::factory()->create(['territory_id' => $deletedTerritory->id]);
    $deletedTerritory->delete();

    $activeContact = Contact::factory()->create([
        'office_id' => $activeOffice->id,
        'email' => 'active@example.com',
        'has_unsubscribed' => false,
    ]);

    $deletedTerritoryContact = Contact::factory()->create([
        'office_id' => $deletedOffice->id,
        'email' => 'deleted@example.com',
        'has_unsubscribed' => false,
    ]);

    $campaign = Campaign::factory()->create(['user_id' => $user->id]);

    $service = app(CampaignService::class);
    $count = $service->addContacts($campaign, [$activeContact->id, $deletedTerritoryContact->id]);

    expect($count)->toBe(1);
    $this->assertDatabaseHas('campaign_contacts', [
        'campaign_id' => $campaign->id,
        'contact_id' => $activeContact->id,
    ]);
    $this->assertDatabaseMissing('campaign_contacts', [
        'campaign_id' => $campaign->id,
        'contact_id' => $deletedTerritoryContact->id,
    ]);
});

it('excludes contacts from deleted territories when adding via filter', function () {
    $user = User::factory()->create();

    $activeTerritory = Territory::factory()->create();
    $deletedTerritory = Territory::factory()->create();
    $activeOffice = Office::factory()->create(['territory_id' => $activeTerritory->id]);
    $deletedOffice = Office::factory()->create(['territory_id' => $deletedTerritory->id]);
    $deletedTerritory->delete();

    Contact::factory()->create([
        'office_id' => $activeOffice->id,
        'email' => 'active@example.com',
        'has_unsubscribed' => false,
    ]);

    Contact::factory()->create([
        'office_id' => $deletedOffice->id,
        'email' => 'deleted@example.com',
        'has_unsubscribed' => false,
    ]);

    $campaign = Campaign::factory()->create(['user_id' => $user->id]);

    $service = app(CampaignService::class);
    $count = $service->addContactsFromFilter($campaign, []);

    expect($count)->toBe(1);
});

it('excludes contacts from deleted territories when adding to a sequence', function () {
    $user = User::factory()->create();

    $activeTerritory = Territory::factory()->create();
    $deletedTerritory = Territory::factory()->create();
    $activeOffice = Office::factory()->create(['territory_id' => $activeTerritory->id]);
    $deletedOffice = Office::factory()->create(['territory_id' => $deletedTerritory->id]);
    $deletedTerritory->delete();

    $activeContact = Contact::factory()->create([
        'office_id' => $activeOffice->id,
        'email' => 'active@example.com',
        'has_unsubscribed' => false,
        'deal_status' => 'none',
    ]);

    $deletedTerritoryContact = Contact::factory()->create([
        'office_id' => $deletedOffice->id,
        'email' => 'deleted@example.com',
        'has_unsubscribed' => false,
        'deal_status' => 'none',
    ]);

    $sequence = \App\Models\Sequence::create([
        'name' => 'Test Sequence',
        'user_id' => $user->id,
        'status' => 'draft',
    ]);
    $sequence->steps()->create([
        'step_order' => 0,
        'name' => 'Step 1',
        'subject' => 'Test',
        'content' => 'Test content',
        'delay_days' => 0,
    ]);

    $service = app(SequenceService::class);
    $count = $service->addContactsToSequence($sequence, [$activeContact->id, $deletedTerritoryContact->id]);

    expect($count)->toBe(1);
    $this->assertDatabaseHas('sequence_contacts', [
        'sequence_id' => $sequence->id,
        'contact_id' => $activeContact->id,
    ]);
    $this->assertDatabaseMissing('sequence_contacts', [
        'sequence_id' => $sequence->id,
        'contact_id' => $deletedTerritoryContact->id,
    ]);
});
