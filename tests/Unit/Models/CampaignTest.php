<?php

namespace Tests\Unit\Models;

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Territory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_has_campaign_type_contact_by_default()
    {
        $campaign = new Campaign;

        $this->assertEquals('contact', $campaign->type);
    }

    /** @test */
    public function it_can_have_campaign_type_company()
    {
        $campaign = new Campaign;
        $campaign->type = 'company';

        $this->assertEquals('company', $campaign->type);
    }

    /** @test */
    public function it_stores_campaign_type_in_database()
    {
        $user = User::factory()->create();

        $campaign = Campaign::factory()
            ->companyCampaign()
            ->create([
                'user_id' => $user->id,
            ]);

        $this->assertDatabaseHas('campaigns', [
            'id' => $campaign->id,
            'type' => 'company',
        ]);
    }

    /** @test */
    public function it_can_get_territory_ids_for_company_campaigns()
    {
        $user = User::factory()->create();
        $territory1 = Territory::factory()->create();
        $territory2 = Territory::factory()->create();

        $campaign = Campaign::factory()
            ->companyCampaign()
            ->create([
                'user_id' => $user->id,
            ]);

        $campaign->territories()->attach([$territory1->id, $territory2->id]);

        $this->assertCount(2, $campaign->territories);
        $this->assertTrue($campaign->territories->contains($territory1));
        $this->assertTrue($campaign->territories->contains($territory2));
    }

    /** @test */
    public function it_supports_both_contact_and_company_types_with_proper_relationships()
    {
        $user = User::factory()->create();
        $territory = Territory::factory()->create();
        $contact1 = Contact::factory()->create(['user_id' => $user->id]);
        $contact2 = Contact::factory()->create(['user_id' => $user->id]);

        $contactCampaign = Campaign::factory()->create([
            'user_id' => $user->id,
        ]);

        $companyCampaign = Campaign::factory()
            ->companyCampaign()
            ->create([
                'user_id' => $user->id,
            ]);

        $contactCampaign->contacts()->attach([$contact1->id, $contact2->id]);

        $companyCampaign->territories()->attach([$territory->id]);

        $this->assertEquals('contact', $contactCampaign->type);
        $this->assertEquals('company', $companyCampaign->type);

        $this->assertCount(2, $contactCampaign->contacts);
        $this->assertCount(1, $companyCampaign->territories);
    }
}
