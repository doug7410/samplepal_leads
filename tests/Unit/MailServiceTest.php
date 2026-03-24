<?php

use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Contact;
use App\Models\Office;
use App\Models\Territory;
use App\Services\MailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
use Tests\Unit\Services\MockMailService;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {

    $territory = Territory::factory()->create([
        'name' => 'Test Territory',
    ]);
    $office = Office::factory()->create(['territory_id' => $territory->id]);

    $this->campaign = Campaign::factory()->create([
        'status' => Campaign::STATUS_IN_PROGRESS,
        'subject' => 'Test Subject for {{first_name}}',
        'content' => 'Hello {{first_name}}, this is a test email from {{company}}.',
        'from_email' => 'sender@example.com',
        'from_name' => 'Test Sender',
        'reply_to' => 'reply@example.com',
    ]);

    $this->contact = Contact::factory()->create([
        'office_id' => $office->id,
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john.doe@example.com',
        'job_title' => 'Developer',
    ]);

    $this->campaignContact = CampaignContact::create([
        'campaign_id' => $this->campaign->id,
        'contact_id' => $this->contact->id,
        'status' => CampaignContact::STATUS_PENDING,
    ]);

    Mail::fake();

    $this->mailService = new MailService;
});

it('parses template variables correctly', function () {
    $reflector = new ReflectionClass(MailService::class);
    $method = $reflector->getMethod('parseTemplate');
    $method->setAccessible(true);

    $content = 'Hello {{first_name}} {{last_name}}, your email is {{email}} and you work at {{company}} as a {{job_title}}.';
    $result = $method->invoke($this->mailService, $content, $this->contact);

    expect($result)->toContain('Hello John Doe');
    expect($result)->toContain('your email is john.doe@example.com');
    expect($result)->toContain('you work at');
    expect($result)->toContain('as a Developer');
});

it('verifies tracking tokens', function () {
    $verified = $this->mailService->verifyTrackingToken(
        'invalid-token',
        $this->campaign->id,
        $this->contact->id
    );

    expect($verified)->toBeFalse();
});

it('sends an email and updates the campaign contact status', function () {
    $mockMailService = new MockMailService;

    $messageId = $mockMailService->sendEmail($this->campaign, $this->contact);

    $this->campaignContact->refresh();
    expect($this->campaignContact->status)->toBe(CampaignContact::STATUS_SENT);
    expect($this->campaignContact->sent_at)->not->toBeNull();
    expect($this->campaignContact->message_id)->toBe('test-message-id-123');
});

it('skips sending if campaign contact is not pending', function () {
    $this->campaignContact->status = CampaignContact::STATUS_SENT;
    $this->campaignContact->sent_at = now();
    $this->campaignContact->save();

    $mockMailService = new MockMailService;

    $result = $mockMailService->sendEmail($this->campaign, $this->contact);

    expect($result)->toBeNull();
});
