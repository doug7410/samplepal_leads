<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\Territory;
use App\Services\MailServiceInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendTerritoryCampaignEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The campaign to send
     */
    protected Campaign $campaign;

    /**
     * The territory to send to
     */
    protected Territory $territory;

    /**
     * Create a new job instance.
     */
    public function __construct(Campaign $campaign, Territory $territory)
    {
        $this->campaign = $campaign;
        $this->territory = $territory;
    }

    /**
     * Execute the job.
     */
    public function handle(MailServiceInterface $mailService): void
    {
        if ($this->campaign->status !== Campaign::STATUS_IN_PROGRESS) {
            Log::info("Campaign #{$this->campaign->id} is not in progress. Skipping emails to territory #{$this->territory->id}");

            return;
        }

        try {
            Log::info("Sending campaign #{$this->campaign->id} to territory #{$this->territory->id} ({$this->territory->name})");

            $results = $mailService->sendEmailToTerritory($this->campaign, $this->territory);

            $successCount = count(array_filter($results));
            $failureCount = count($results) - $successCount;

            Log::info("Campaign #{$this->campaign->id} to territory #{$this->territory->id}: {$successCount} sent, {$failureCount} failed");

            if ($failureCount > 0 && $successCount === 0) {
                Log::error("All emails to territory #{$this->territory->id} failed for campaign #{$this->campaign->id}");
            } elseif ($failureCount > 0) {
                Log::warning("Some emails to territory #{$this->territory->id} failed for campaign #{$this->campaign->id}");
            } else {
                Log::info("All emails to territory #{$this->territory->id} sent successfully for campaign #{$this->campaign->id}");
            }
        } catch (\Exception $e) {
            Log::error("Error sending campaign #{$this->campaign->id} to territory #{$this->territory->id}: ".$e->getMessage());
        }
    }
}
