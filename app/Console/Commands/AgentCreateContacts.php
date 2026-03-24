<?php

namespace App\Console\Commands;

use App\Jobs\CreateContactsForTerritory;
use App\Models\Territory;
use Illuminate\Console\Command;

class AgentCreateContacts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:agent-create-contacts {--limit=10 : Number of territories to process}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create contacts for territories using AI research (queued)';

    public function handle(): void
    {
        $limit = (int) $this->option('limit');
        $this->info("Dispatching jobs for up to {$limit} territories...");

        $territories = Territory::with('contacts')
            ->whereNotNull('website')
            ->where('website', '!=', '')
            ->whereDoesntHave('contacts')
            ->take($limit)->get();

        $count = 0;

        foreach ($territories as $territory) {
            $this->info("Queuing job for territory: {$territory->name} ({$territory->website})");
            CreateContactsForTerritory::dispatch($territory);
            $count++;
        }

        $this->info("Dispatched {$count} jobs for contact creation.");
        $this->info("Jobs will be processed by queue workers. Run 'php artisan queue:work' if not already running.");
    }
}
