<?php

namespace Tests\Feature\Campaigns;

use App\Enums\DealStatus;
use App\Jobs\ProcessCampaignJob;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Contact;
use App\Models\Office;
use App\Models\Territory;
use App\Models\User;
use App\Services\CampaignService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EmailCampaignWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private CampaignService $campaignService;

    private User $user;

    private Territory $territory1;

    private Territory $territory2;

    private $contacts1;

    private $contacts2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->territory1 = Territory::factory()->create([
            'manufacturer' => 'Acuity',
            'name' => 'Acuity Lighting',
        ]);

        $this->territory2 = Territory::factory()->create([
            'manufacturer' => 'Cooper',
            'name' => 'Cooper Lighting',
        ]);

        $office1 = Office::factory()->create(['territory_id' => $this->territory1->id]);
        $office2 = Office::factory()->create(['territory_id' => $this->territory2->id]);

        $this->contacts1 = Contact::factory()->count(5)->create([
            'office_id' => $office1->id,
            'relevance_score' => 8,
            'deal_status' => DealStatus::None,
        ]);

        $this->contacts2 = Contact::factory()->count(5)->create([
            'office_id' => $office2->id,
            'relevance_score' => 6,
            'deal_status' => DealStatus::None,
        ]);

        $this->campaignService = new CampaignService;

        Bus::fake();
        Queue::fake();
        Mail::fake();

        $this->actingAs($this->user);
    }

    public function test_creates_a_campaign_adds_contacts_and_starts_the_campaign(): void
    {
        $campaignData = [
            'name' => 'Test Campaign',
            'description' => 'A test campaign for feature testing',
            'subject' => 'Important announcement for {{first_name}}',
            'content' => '<p>Hello {{first_name}},</p><p>This is a test email.</p><p><a href="https://example.com">Click here</a> to learn more.</p>',
            'from_email' => 'test@example.com',
            'from_name' => 'Test Sender',
            'reply_to' => 'reply@example.com',
            'user_id' => $this->user->id,
            'status' => Campaign::STATUS_DRAFT,
            'filter_criteria' => [
                'manufacturer' => 'Acuity',
                'relevance_min' => 7,
            ],
        ];

        $campaign = $this->campaignService->createCampaign($campaignData);

        $this->assertInstanceOf(Campaign::class, $campaign);
        $this->assertEquals('Test Campaign', $campaign->name);
        $this->assertEquals(Campaign::STATUS_DRAFT, $campaign->status);

        $this->campaignService->addContactsFromFilter($campaign, $campaignData['filter_criteria']);

        $campaign->refresh();

        $this->assertCount(count($this->contacts1->where('relevance_score', '>=', 7)), $campaign->contacts);

        $campaign = $this->campaignService->updateCampaign($campaign, [
            'status' => Campaign::STATUS_SCHEDULED,
            'scheduled_at' => now()->addMinutes(5),
        ]);

        $this->assertEquals(Campaign::STATUS_SCHEDULED, $campaign->status);
        $this->assertNotNull($campaign->scheduled_at);

        $campaign = $this->campaignService->updateStatus($campaign, Campaign::STATUS_IN_PROGRESS);

        $this->assertEquals(Campaign::STATUS_IN_PROGRESS, $campaign->status);

        ProcessCampaignJob::dispatch($campaign);

        Bus::assertDispatched(ProcessCampaignJob::class);
    }

    public function test_creates_a_campaign_and_adds_specific_contacts(): void
    {
        $campaignData = [
            'name' => 'Test Campaign with Specific Contacts',
            'description' => 'A test campaign for specific contacts',
            'subject' => 'Important announcement for {{first_name}}',
            'content' => '<p>Hello {{first_name}},</p><p>This is a test email.</p>',
            'from_email' => 'test@example.com',
            'from_name' => 'Test Sender',
            'reply_to' => 'reply@example.com',
            'user_id' => $this->user->id,
            'status' => Campaign::STATUS_DRAFT,
        ];

        $campaign = $this->campaignService->createCampaign($campaignData);

        $specificContacts = [
            $this->contacts1[0]->id,
            $this->contacts1[1]->id,
            $this->contacts1[2]->id,
            $this->contacts2[0]->id,
            $this->contacts2[1]->id,
            $this->contacts2[2]->id,
        ];

        $this->campaignService->addContacts($campaign, $specificContacts);

        $campaign->refresh();

        $this->assertCount(6, $campaign->contacts);

        foreach ($specificContacts as $contactId) {
            $this->assertDatabaseHas('campaign_contacts', [
                'campaign_id' => $campaign->id,
                'contact_id' => $contactId,
                'status' => CampaignContact::STATUS_PENDING,
            ]);
        }
    }

    public function test_removes_contacts_from_a_campaign(): void
    {
        $campaignData = [
            'name' => 'Test Campaign for Removing Contacts',
            'description' => 'A test campaign for removing contacts',
            'subject' => 'Test Subject',
            'content' => 'Test content',
            'from_email' => 'test@example.com',
            'from_name' => 'Test Sender',
            'user_id' => $this->user->id,
            'status' => Campaign::STATUS_DRAFT,
        ];

        $campaign = $this->campaignService->createCampaign($campaignData);

        $allContactIds = array_merge(
            $this->contacts1->pluck('id')->toArray(),
            $this->contacts2->pluck('id')->toArray()
        );

        $this->campaignService->addContacts($campaign, $allContactIds);

        $campaign->refresh();

        $this->assertCount(10, $campaign->contacts);

        $contactsToRemove = [
            $this->contacts1[0]->id,
            $this->contacts1[1]->id,
            $this->contacts2[0]->id,
        ];

        $this->campaignService->removeContacts($campaign, $contactsToRemove);

        $campaign->refresh();

        $this->assertCount(7, $campaign->contacts);

        foreach ($contactsToRemove as $contactId) {
            $this->assertDatabaseMissing('campaign_contacts', [
                'campaign_id' => $campaign->id,
                'contact_id' => $contactId,
            ]);
        }
    }

    public function test_calculates_campaign_statistics_correctly(): void
    {
        $campaignData = [
            'name' => 'Test Campaign for Statistics',
            'description' => 'A test campaign for statistics',
            'subject' => 'Test Subject',
            'content' => 'Test content',
            'from_email' => 'test@example.com',
            'from_name' => 'Test Sender',
            'user_id' => $this->user->id,
            'status' => Campaign::STATUS_IN_PROGRESS,
        ];

        $campaign = $this->campaignService->createCampaign($campaignData);

        $allContactIds = array_merge(
            $this->contacts1->pluck('id')->toArray(),
            $this->contacts2->pluck('id')->toArray()
        );

        $this->campaignService->addContacts($campaign, $allContactIds);

        CampaignContact::where('campaign_id', $campaign->id)
            ->where('contact_id', $this->contacts1[0]->id)
            ->update(['status' => CampaignContact::STATUS_DELIVERED, 'delivered_at' => now()]);

        CampaignContact::where('campaign_id', $campaign->id)
            ->where('contact_id', $this->contacts1[1]->id)
            ->update(['status' => CampaignContact::STATUS_DELIVERED, 'delivered_at' => now()]);

        CampaignContact::where('campaign_id', $campaign->id)
            ->where('contact_id', $this->contacts1[2]->id)
            ->update(['status' => CampaignContact::STATUS_DELIVERED, 'delivered_at' => now()]);

        CampaignContact::where('campaign_id', $campaign->id)
            ->where('contact_id', $this->contacts1[3]->id)
            ->update(['status' => CampaignContact::STATUS_OPENED, 'delivered_at' => now(), 'opened_at' => now()]);

        CampaignContact::where('campaign_id', $campaign->id)
            ->where('contact_id', $this->contacts1[4]->id)
            ->update(['status' => CampaignContact::STATUS_OPENED, 'delivered_at' => now(), 'opened_at' => now()]);

        CampaignContact::where('campaign_id', $campaign->id)
            ->where('contact_id', $this->contacts2[0]->id)
            ->update(['status' => CampaignContact::STATUS_CLICKED, 'delivered_at' => now(), 'opened_at' => now(), 'clicked_at' => now()]);

        CampaignContact::where('campaign_id', $campaign->id)
            ->where('contact_id', $this->contacts2[1]->id)
            ->update(['status' => CampaignContact::STATUS_CLICKED, 'delivered_at' => now(), 'opened_at' => now(), 'clicked_at' => now()]);

        CampaignContact::where('campaign_id', $campaign->id)
            ->where('contact_id', $this->contacts2[2]->id)
            ->update(['status' => CampaignContact::STATUS_RESPONDED, 'delivered_at' => now(), 'opened_at' => now(), 'clicked_at' => now(), 'responded_at' => now()]);

        CampaignContact::where('campaign_id', $campaign->id)
            ->where('contact_id', $this->contacts2[3]->id)
            ->update(['status' => CampaignContact::STATUS_FAILED, 'failed_at' => now()]);

        CampaignContact::where('campaign_id', $campaign->id)
            ->where('contact_id', $this->contacts2[4]->id)
            ->update(['status' => CampaignContact::STATUS_FAILED, 'failed_at' => now()]);

        $stats = $this->campaignService->getStatistics($campaign);

        $this->assertIsArray($stats);
        $this->assertEquals(10, $stats['total']);

        $this->assertEquals(0, $stats['statuses']['pending']);
        $this->assertEquals(3, $stats['statuses']['delivered']);
        $this->assertEquals(2, $stats['statuses']['opened']);
        $this->assertEquals(2, $stats['statuses']['clicked']);
        $this->assertEquals(1, $stats['statuses']['responded']);
        $this->assertEquals(2, $stats['statuses']['failed']);

        $this->assertIsArray($stats['rates']);
        $this->assertIsNumeric($stats['rates']['delivery']);
        $this->assertIsNumeric($stats['rates']['open']);
        $this->assertIsNumeric($stats['rates']['click']);
        $this->assertIsNumeric($stats['rates']['response']);
    }
}
