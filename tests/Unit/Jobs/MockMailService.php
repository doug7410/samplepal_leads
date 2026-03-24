<?php

namespace Tests\Unit\Jobs;

use App\Models\Campaign;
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
        Log::info('MockMailService.sendEmail called');

        if ($this->throwException) {
            throw new \Exception($this->exceptionMessage);
        }

        if ($this->returnNull) {
            return null;
        }

        return $this->messageId;
    }

    public function sendEmailToTerritory(Campaign $campaign, Territory $territory, array $options = []): array
    {
        Log::info('MockMailService.sendEmailToTerritory called');

        $results = [];

        $contacts = $territory->contacts()
            ->whereNotNull('email')
            ->get();

        if ($contacts->isEmpty()) {
            Log::warning("No valid contacts found for territory #{$territory->id} ({$territory->name})");

            return $results;
        }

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
        return true;
    }
}
