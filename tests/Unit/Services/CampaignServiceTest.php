<?php

namespace Tests\Unit\Services;

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Office;
use App\Models\Territory;
use App\Models\User;
use App\Services\CampaignService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignServiceTest extends TestCase
{
    use RefreshDatabase;

    private CampaignService $campaignService;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->campaignService = new CampaignService;
        $this->user = User::factory()->create();
    }

    /** @test */
    public function it_can_create_a_company_type_campaign()
    {
        $data = [
            'name' => 'Test Territory Campaign',
            'subject' => 'Test with {{recipients}}',
            'content' => 'Hello {{recipients}}',
            'status' => Campaign::STATUS_DRAFT,
            'user_id' => $this->user->id,
            'from_email' => 'test@example.com',
            'from_name' => 'Test Sender',
            'type' => 'company',
        ];

        $campaign = $this->campaignService->createCampaign($data);

        $this->assertDatabaseHas('campaigns', [
            'id' => $campaign->id,
            'name' => 'Test Territory Campaign',
            'type' => 'company',
        ]);
    }

    /** @test */
    public function it_can_add_territories_to_company_campaign()
    {
        $campaign = Campaign::factory()
            ->companyCampaign()
            ->create([
                'user_id' => $this->user->id,
            ]);

        $territory1 = Territory::factory()->create();
        $territory2 = Territory::factory()->create();

        $count = $this->campaignService->addTerritories($campaign, [$territory1->id, $territory2->id]);

        $this->assertEquals(2, $count);
        $this->assertCount(2, $campaign->territories);
    }

    /** @test */
    public function it_processes_all_contacts_in_a_territory_for_company_campaigns()
    {
        $campaign = Campaign::factory()
            ->companyCampaign()
            ->create([
                'user_id' => $this->user->id,
            ]);

        $territory = Territory::factory()->create();
        $office = Office::factory()->create(['territory_id' => $territory->id]);

        $contact1 = Contact::factory()->create([
            'user_id' => $this->user->id,
            'office_id' => $office->id,
            'email' => 'contact1@example.com',
        ]);

        $contact2 = Contact::factory()->create([
            'user_id' => $this->user->id,
            'office_id' => $office->id,
            'email' => 'contact2@example.com',
        ]);

        $this->campaignService->addTerritories($campaign, [$territory->id]);

        $result = $this->campaignService->prepareTerritoryContactsForProcessing($campaign);

        $this->assertEquals(2, $result);
        $this->assertDatabaseHas('campaign_contacts', [
            'campaign_id' => $campaign->id,
            'contact_id' => $contact1->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('campaign_contacts', [
            'campaign_id' => $campaign->id,
            'contact_id' => $contact2->id,
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function it_can_get_territory_recipients_list_for_template()
    {
        $campaign = Campaign::factory()
            ->companyCampaign()
            ->create([
                'user_id' => $this->user->id,
            ]);

        $territory = Territory::factory()->create();
        $office = Office::factory()->create(['territory_id' => $territory->id]);

        Contact::factory()->create([
            'user_id' => $this->user->id,
            'office_id' => $office->id,
            'first_name' => 'Doug',
            'last_name' => 'Steinberg',
            'email' => 'doug@example.com',
        ]);

        Contact::factory()->create([
            'user_id' => $this->user->id,
            'office_id' => $office->id,
            'first_name' => 'Angela',
            'last_name' => 'Todd',
            'email' => 'angela@example.com',
        ]);

        $this->campaignService->addTerritories($campaign, [$territory->id]);

        $recipientsList = $this->campaignService->getRecipientsListForTerritory($territory);

        $this->assertEquals('Doug and Angela', $recipientsList);
    }

    /** @test */
    public function it_uses_last_names_when_first_names_conflict_in_recipients_list()
    {
        $campaign = Campaign::factory()
            ->companyCampaign()
            ->create([
                'user_id' => $this->user->id,
            ]);

        $territory = Territory::factory()->create();
        $office = Office::factory()->create(['territory_id' => $territory->id]);

        Contact::factory()->create([
            'user_id' => $this->user->id,
            'office_id' => $office->id,
            'first_name' => 'Doug',
            'last_name' => 'Steinberg',
            'email' => 'doug.s@example.com',
        ]);

        Contact::factory()->create([
            'user_id' => $this->user->id,
            'office_id' => $office->id,
            'first_name' => 'Doug',
            'last_name' => 'Todd',
            'email' => 'doug.t@example.com',
        ]);

        Contact::factory()->create([
            'user_id' => $this->user->id,
            'office_id' => $office->id,
            'first_name' => 'Angela',
            'last_name' => 'Smith',
            'email' => 'angela@example.com',
        ]);

        $this->campaignService->addTerritories($campaign, [$territory->id]);

        $recipientsList = $this->campaignService->getRecipientsListForTerritory($territory);

        $this->assertEquals('Doug Steinberg, Doug Todd and Angela', $recipientsList);
    }
}
