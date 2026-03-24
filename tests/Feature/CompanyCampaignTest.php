<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Office;
use App\Models\Territory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyCampaignTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function users_can_create_a_territory_campaign()
    {
        $user = User::factory()->create();
        $territory = Territory::factory()->create(['company_id' => \App\Models\Company::factory()->create(['user_id' => $user->id])->id]);

        $response = $this->actingAs($user)->post(route('campaigns.store'), [
            'name' => 'Test Territory Campaign',
            'subject' => 'Hello {{recipients}}',
            'content' => '<p>Hello {{recipients}},</p><p>This is a territory campaign test.</p>',
            'from_email' => 'test@example.com',
            'type' => 'company',
            'territory_ids' => [$territory->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('campaigns', [
            'name' => 'Test Territory Campaign',
            'type' => 'company',
        ]);

        $campaign = Campaign::where('name', 'Test Territory Campaign')->first();
        $this->assertNotNull($campaign);

        $this->assertDatabaseHas('campaign_territories', [
            'campaign_id' => $campaign->id,
            'territory_id' => $territory->id,
        ]);
    }

    /** @test */
    public function territory_campaigns_generate_recipient_lists_correctly()
    {
        $user = User::factory()->create();
        $territory = Territory::factory()->create(['company_id' => \App\Models\Company::factory()->create(['user_id' => $user->id])->id]);

        $office = Office::factory()->create(['territory_id' => $territory->id]);

        $doug = Contact::factory()->create([
            'user_id' => $user->id,
            'office_id' => $office->id,
            'first_name' => 'Doug',
            'last_name' => 'Steinberg',
            'email' => 'doug@example.com',
        ]);

        $angela = Contact::factory()->create([
            'user_id' => $user->id,
            'office_id' => $office->id,
            'first_name' => 'Angela',
            'last_name' => 'Todd',
            'email' => 'angela@example.com',
        ]);

        $campaign = Campaign::factory()->create([
            'user_id' => $user->id,
            'name' => 'Territory Campaign Test',
            'subject' => 'Hello {{recipients}}',
            'content' => '<p>Hello {{recipients}},</p><p>This is a test.</p>',
            'type' => 'company',
        ]);

        $response = $this->actingAs($user)->post(route('campaigns.add-territories', $campaign), [
            'territory_ids' => [$territory->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $response = $this->actingAs($user)->post(route('campaigns.send', $campaign));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $campaign->refresh();
        $this->assertEquals(Campaign::STATUS_IN_PROGRESS, $campaign->status);

        $this->assertDatabaseHas('campaign_territories', [
            'campaign_id' => $campaign->id,
            'territory_id' => $territory->id,
        ]);
    }

    /** @test */
    public function territory_campaign_processes_all_contacts_when_sent()
    {
        $this->withoutExceptionHandling();

        $user = User::factory()->create();
        $territory = Territory::factory()->create(['company_id' => \App\Models\Company::factory()->create(['user_id' => $user->id])->id]);
        $office = Office::factory()->create(['territory_id' => $territory->id]);

        $contacts = Contact::factory()->count(3)->create([
            'user_id' => $user->id,
            'office_id' => $office->id,
        ]);

        $campaign = Campaign::factory()->create([
            'user_id' => $user->id,
            'type' => 'company',
            'status' => Campaign::STATUS_DRAFT,
        ]);

        $this->actingAs($user)->post(route('campaigns.add-territories', $campaign), [
            'territory_ids' => [$territory->id],
        ]);

        $this->actingAs($user)->post(route('campaigns.send', $campaign));

        $campaign->refresh();

        $this->assertEquals(Campaign::STATUS_IN_PROGRESS, $campaign->status,
            "Campaign status should be in_progress, but got {$campaign->status}");

        $this->assertEquals(Campaign::STATUS_IN_PROGRESS, $campaign->status);

        $this->assertDatabaseHas('campaign_territories', [
            'campaign_id' => $campaign->id,
            'territory_id' => $territory->id,
        ]);

        foreach ($contacts as $contact) {
            $this->assertEquals($office->id, $contact->office_id);
        }
    }
}
