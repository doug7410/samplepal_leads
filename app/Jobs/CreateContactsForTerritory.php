<?php

namespace App\Jobs;

use App\Agents\CustomerResearchAgent;
use App\Models\Contact;
use App\Models\Territory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CreateContactsForTerritory implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 300;

    /**
     * The territory for which to create contacts.
     */
    protected Territory $territory;

    /**
     * Create a new job instance.
     */
    public function __construct(Territory $territory)
    {
        $this->territory = $territory;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info("Processing territory: {$this->territory->name} ({$this->territory->website})");

        try {
            $researchAgent = new CustomerResearchAgent;
            $researchResults = $researchAgent->researchByTerritory($this->territory);

            if (isset($researchResults['contacts']) && ! empty($researchResults['contacts'])) {
                Log::info('Found '.count($researchResults['contacts']).' potential contacts for '.$this->territory->name);

                foreach ($researchResults['contacts'] as $contactData) {
                    $newContact = Contact::create($contactData);
                    Log::info("Created contact: {$newContact->first_name} {$newContact->last_name} for {$this->territory->name}");
                }

                Log::info("Successfully processed all contacts for {$this->territory->name}.");
            } else {
                Log::warning("No valid contacts data found in the research results for {$this->territory->name}.");
            }
        } catch (\Exception $e) {
            Log::error("Error processing territory {$this->territory->name}: ".$e->getMessage());
            throw $e;
        }
    }
}
