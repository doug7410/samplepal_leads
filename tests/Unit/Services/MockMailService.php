<?php

namespace Tests\Unit\Services;

use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Contact;
use App\Models\Territory;
use App\Services\MailServiceInterface;
use Illuminate\Support\Facades\Log;

class MockMailService implements MailServiceInterface
{
    protected bool $throwException = false;

    protected bool $returnNull = false;

    protected string $messageId = 'test-message-id-123';

    protected string $exceptionMessage = 'Test mail sending error';

    public function shouldThrowException(string $message = 'Test mail sending error'): self
    {
        $this->throwException = true;
        $this->exceptionMessage = $message;

        return $this;
    }

    public function shouldReturnNull(): self
    {
        $this->returnNull = true;

        return $this;
    }

    public function withMessageId(string $messageId): self
    {
        $this->messageId = $messageId;

        return $this;
    }

    public function sendEmail(Campaign $campaign, Contact $contact, array $options = []): ?string
    {
        if ($this->throwException) {
            throw new \Exception($this->exceptionMessage);
        }

        if ($this->returnNull) {
            return null;
        }

        $campaignContact = CampaignContact::firstOrCreate(
            [
                'campaign_id' => $campaign->id,
                'contact_id' => $contact->id,
            ],
            [
                'status' => 'pending',
            ]
        );

        if ($campaignContact->status !== 'pending') {
            Log::info("Campaign contact #{$campaignContact->id} is not pending, skipping");

            return null;
        }

        $campaignContact->status = 'sent';
        $campaignContact->sent_at = now();
        $campaignContact->message_id = $this->messageId;
        $campaignContact->save();

        return $this->messageId;
    }

    public function sendEmailToTerritory(Campaign $campaign, Territory $territory, array $options = []): array
    {
        $results = [];

        $contacts = $territory->contacts()
            ->whereNotNull('email')
            ->get();

        if ($contacts->isEmpty()) {
            Log::warning("No valid contacts found for territory #{$territory->id} ({$territory->name})");

            return $results;
        }

        Log::info("Sending campaign #{$campaign->id} to {$contacts->count()} contacts in territory #{$territory->id} ({$territory->name})");

        foreach ($contacts as $contact) {
            try {
                $messageId = $this->sendEmail($campaign, $contact, $options);
                $results[$contact->id] = $messageId;
            } catch (\Exception $e) {
                Log::error("Failed to send email to contact #{$contact->id} ({$contact->email}): ".$e->getMessage());
                $results[$contact->id] = null;
            }
        }

        return $results;
    }

    public function verifyTrackingToken(string $token, int $campaignId, int $contactId): bool
    {
        return $token === 'valid-token';
    }
}
