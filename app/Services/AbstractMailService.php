<?php

namespace App\Services;

use App\Decorators\EmailContent\EmailContentProcessorFactory;
use App\Decorators\EmailContent\EmailContentProcessorInterface;
use App\Helpers\HtmlToTextConverter;
use App\Helpers\RecipientsFormatter;
use App\Jobs\SendCampaignEmailJob;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Contact;
use App\Models\Territory;
use Illuminate\Support\Facades\Log;

abstract class AbstractMailService implements MailServiceInterface
{
    /**
     * Email content processor
     */
    protected EmailContentProcessorInterface $contentProcessor;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->contentProcessor = EmailContentProcessorFactory::createBasicProcessor();
    }

    /**
     * Send an email using the template method pattern
     *
     * @param  Campaign  $campaign  Campaign containing email content and subject
     * @param  Contact  $contact  Contact to send email to
     * @param  array  $options  Additional options for email sending
     * @return string|null Message ID on success, null on failure
     */
    public function sendEmail(Campaign $campaign, Contact $contact, array $options = []): ?string
    {
        try {
            // 1. Prepare campaign contact (validate and mark as processing)
            $campaignContact = $this->prepareCampaignContact($campaign, $contact);
            if (! $campaignContact) {
                return null;
            }

            // 2. Process subject and email content (use segment overrides if available)
            $segment = $campaignContact->segment;
            $subjectTemplate = ($segment?->subject) ?? $campaign->subject;
            $contentTemplate = ($segment?->content) ?? $campaign->content;
            $subject = $this->parseTemplate($subjectTemplate, $contact);
            $htmlBody = $this->contentProcessor->process($contentTemplate, $campaign, $contact);
            $plainText = HtmlToTextConverter::convert($htmlBody);

            // 3. Perform the actual email delivery (implemented by concrete classes)
            $messageId = $this->deliverEmail($campaign, $contact, $subject, $htmlBody, $plainText, $options);

            // 4. Update the campaign contact status based on delivery result
            if ($messageId) {
                $this->markCampaignContactSent($campaignContact, $messageId);
            } else {
                $this->markCampaignContactFailed($campaignContact, 'Email delivery failed - no message ID returned');
            }

            return $messageId;
        } catch (\Exception $e) {
            Log::error("Failed to send email to {$contact->email}: ".$e->getMessage());

            // Try to mark the campaign contact as failed
            try {
                $this->markCampaignContactFailed(
                    $campaignContact ?? null,
                    $e->getMessage()
                );
            } catch (\Exception $ex) {
                Log::error('Error marking campaign contact as failed: '.$ex->getMessage());
            }

            return null;
        }
    }

    /**
     * Email all contacts in a territory
     *
     * @param  Campaign  $campaign  Campaign containing email content and subject
     * @param  Territory  $territory  Territory whose contacts should receive the email
     * @param  array  $options  Additional options for email sending
     * @return array Array of contact IDs mapped to message IDs or null values
     */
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
                $campaignContact = CampaignContact::where('campaign_id', $campaign->id)
                    ->where('contact_id', $contact->id)
                    ->first();

                if (! $campaignContact) { // TODO: the mail service should not have to create contacts.
                    Log::info("Creating campaign contact record for campaign #{$campaign->id} and contact #{$contact->id}");
                    $campaignContact = new CampaignContact([
                        'campaign_id' => $campaign->id,
                        'contact_id' => $contact->id,
                        'status' => CampaignContact::STATUS_PENDING,
                    ]);
                    $campaignContact->save();
                }

                if ($campaignContact->status === CampaignContact::STATUS_PENDING) {
                    SendCampaignEmailJob::dispatch($campaignContact);
                    Log::info("Queued email for contact #{$contact->id}");
                    $results[$contact->id] = 'queued';
                } else {
                    $results[$contact->id] = $campaignContact->status;
                }
            } catch (\Exception $e) {
                Log::error("Failed to queue email for contact #{$contact->id} ({$contact->email}): ".$e->getMessage());
                $results[$contact->id] = null;
            }
        }

        return $results;
    }

    /**
     * Verify a tracking token. (No longer used)
     */
    public function verifyTrackingToken(string $token, int $campaignId, int $contactId): bool
    {
        return false;
    }

    /**
     * Prepare campaign contact for email sending
     *
     * @return CampaignContact|null The prepared campaign contact or null on failure
     */
    protected function prepareCampaignContact(Campaign $campaign, Contact $contact): ?CampaignContact
    {
        try {
            if (! $contact->id) {
                Log::error('Contact has no ID: '.json_encode($contact->toArray()));
                throw new \Exception('Contact has no ID');
            }

            $campaignContact = CampaignContact::where('campaign_id', $campaign->id)
                ->where('contact_id', $contact->id)
                ->first();

            if (! $campaignContact) {
                Log::error("Campaign contact record not found for campaign #{$campaign->id} and contact #{$contact->id}");

                $existingCount = CampaignContact::where('campaign_id', $campaign->id)->count();
                Log::error("Campaign has {$existingCount} contacts total");

                throw new \Exception('Campaign contact record not found');
            }

            if ($campaignContact->status !== CampaignContact::STATUS_PENDING) {
                Log::warning("Campaign contact #{$campaignContact->id} has status '{$campaignContact->status}', not processing again");

                return null;
            }

            $campaignContact->status = CampaignContact::STATUS_PROCESSING;
            $campaignContact->save();

            if ($campaignContact->fresh()->status !== CampaignContact::STATUS_PROCESSING) {
                Log::error("Failed to update campaign contact #{$campaignContact->id} status to 'processing'. Current status: ".$campaignContact->fresh()->status);
                throw new \Exception('Failed to update campaign contact status');
            }

            return $campaignContact;
        } catch (\Exception $e) {
            Log::error('Failed to prepare campaign contact: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Parse template variables in content.
     */
    protected function parseTemplate(string $content, Contact $contact): string
    {
        $replacements = [
            '{{first_name}}' => $contact->first_name,
            '{{last_name}}' => $contact->last_name,
            '{{full_name}}' => trim($contact->first_name.' '.$contact->last_name),
            '{{email}}' => $contact->email,
            '{{company}}' => optional($contact->office?->territory)->name ?? '',
            '{{job_title}}' => $contact->job_title ?? '',
        ];

        // Handle {{recipients}} variable for territory campaigns
        if (strpos($content, '{{recipients}}') !== false && $contact->office_id) {
            $territory = $contact->office?->territory;
            $territoryContacts = $territory
                ? $territory->contacts()->whereNotNull('email')->where('contacts.id', '!=', $contact->id)->get()
                : collect();

            $territoryContacts->prepend($contact);

            $replacements['{{recipients}}'] = RecipientsFormatter::format($territoryContacts);
        }

        return str_replace(array_keys($replacements), array_values($replacements), $content);
    }

    /**
     * Set a custom email content processor
     */
    public function setContentProcessor(EmailContentProcessorInterface $processor): self
    {
        $this->contentProcessor = $processor;

        return $this;
    }

    /**
     * Mark a campaign contact as sent
     */
    protected function markCampaignContactSent(CampaignContact $campaignContact, string $messageId): void
    {
        try {
            $campaignContact = CampaignContact::find($campaignContact->id);

            if ($campaignContact) {
                $campaignContact->message_id = $messageId;
                $campaignContact->status = CampaignContact::STATUS_SENT;
                $campaignContact->sent_at = now();
                $campaignContact->save();

                Log::info("Updated campaign contact #{$campaignContact->id} status to sent");
            } else {
                Log::warning("Campaign contact #{$campaignContact->id} not found, could not update status to sent");
            }
        } catch (\Exception $e) {
            Log::error('Error updating campaign contact status: '.$e->getMessage());
            throw $e;
        }
    }

    /**
     * Mark a campaign contact as failed
     */
    protected function markCampaignContactFailed(?CampaignContact $campaignContact, string $reason): void
    {
        if (! $campaignContact) {
            return;
        }

        try {
            $contactToUpdate = CampaignContact::where('id', $campaignContact->id)
                ->whereIn('status', [CampaignContact::STATUS_PENDING, CampaignContact::STATUS_PROCESSING])
                ->first();

            if ($contactToUpdate) {
                $contactToUpdate->status = CampaignContact::STATUS_FAILED;
                $contactToUpdate->failed_at = now();
                $contactToUpdate->failure_reason = $reason;
                $contactToUpdate->save();

                Log::info("Marked campaign contact #{$contactToUpdate->id} as failed: {$reason}");
            } else {
                $current = CampaignContact::find($campaignContact->id);
                $currentStatus = $current ? $current->status : 'unknown';
                Log::warning("Campaign contact #{$campaignContact->id} has status '{$currentStatus}', could not mark as failed");
            }
        } catch (\Exception $e) {
            Log::error('Error marking campaign contact as failed: '.$e->getMessage());
        }
    }

    /**
     * Deliver the email (to be implemented by concrete mail service classes)
     *
     * @param  Campaign  $campaign  Campaign containing email content and subject
     * @param  Contact  $contact  Contact to send email to
     * @param  string  $subject  Processed email subject
     * @param  string  $htmlBody  Processed HTML body with tracking elements
     * @param  array  $options  Additional options for email sending
     * @return string|null Message ID on success, null on failure
     */
    abstract protected function deliverEmail(
        Campaign $campaign,
        Contact $contact,
        string $subject,
        string $htmlBody,
        string $plainText,
        array $options
    ): ?string;
}
