<?php

namespace Tests\Feature\Campaigns;

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Office;
use App\Models\Territory;
use App\Models\User;
use App\Services\MailServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
use Tests\Unit\Services\MockMailService;

class CompanyCampaignEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    /** @test */
    public function it_can_send_emails_to_all_contacts_in_a_territory()
    {
        $user = User::factory()->create();

        $territory = Territory::factory()->create([
            'company_id' => \App\Models\Company::factory()->create(['user_id' => $user->id])->id,
        ]);
        $office = Office::factory()->create(['territory_id' => $territory->id]);

        $contacts = Contact::factory()->count(3)->create([
            'office_id' => $office->id,
            'user_id' => $user->id,
        ]);

        $campaign = Campaign::factory()->create([
            'user_id' => $user->id,
            'type' => Campaign::TYPE_COMPANY,
            'status' => Campaign::STATUS_IN_PROGRESS,
        ]);

        $campaign->territories()->attach($territory->id);

        $mockMailService = new MockMailService;
        $this->app->instance(MailServiceInterface::class, $mockMailService);

        $result = $mockMailService->sendEmailToTerritory($campaign, $territory);

        $this->assertCount($contacts->count(), $result);
        foreach ($contacts as $contact) {
            $this->assertArrayHasKey($contact->id, $result);
            $this->assertNotNull($result[$contact->id]);
        }
    }

    /** @test */
    public function it_handles_empty_territory_contacts_gracefully()
    {
        $user = User::factory()->create();

        $territory = Territory::factory()->create([
            'company_id' => \App\Models\Company::factory()->create(['user_id' => $user->id])->id,
        ]);

        $campaign = Campaign::factory()->create([
            'user_id' => $user->id,
            'type' => Campaign::TYPE_COMPANY,
            'status' => Campaign::STATUS_IN_PROGRESS,
        ]);

        $campaign->territories()->attach($territory->id);

        $mailService = $this->app->make(MailServiceInterface::class);

        $result = $mailService->sendEmailToTerritory($campaign, $territory);

        $this->assertEmpty($result);
    }

    /** @test */
    public function it_skips_contacts_without_email_addresses()
    {
        $user = User::factory()->create();

        $territory = Territory::factory()->create([
            'company_id' => \App\Models\Company::factory()->create(['user_id' => $user->id])->id,
        ]);
        $office = Office::factory()->create(['territory_id' => $territory->id]);

        $contactWithEmail = Contact::factory()->create([
            'office_id' => $office->id,
            'user_id' => $user->id,
            'email' => 'valid@example.com',
        ]);

        $contactWithoutEmail = Contact::factory()->create([
            'office_id' => $office->id,
            'user_id' => $user->id,
            'email' => null,
        ]);

        $campaign = Campaign::factory()->create([
            'user_id' => $user->id,
            'type' => Campaign::TYPE_COMPANY,
            'status' => Campaign::STATUS_IN_PROGRESS,
        ]);

        $campaign->territories()->attach($territory->id);

        $mockMailService = new MockMailService;
        $this->app->instance(MailServiceInterface::class, $mockMailService);

        $result = $mockMailService->sendEmailToTerritory($campaign, $territory);

        $this->assertCount(1, $result);
        $this->assertArrayHasKey($contactWithEmail->id, $result);
        $this->assertArrayNotHasKey($contactWithoutEmail->id, $result);
    }
}
