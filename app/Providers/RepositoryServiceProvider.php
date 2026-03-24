<?php

namespace App\Providers;

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Territory;
use App\Repositories\CampaignRepositoryInterface;
use App\Repositories\ContactRepositoryInterface;
use App\Repositories\EloquentCampaignRepository;
use App\Repositories\EloquentContactRepository;
use App\Repositories\EloquentTerritoryRepository;
use App\Repositories\TerritoryRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Bind Territory repository
        $this->app->bind(TerritoryRepositoryInterface::class, function () {
            return new EloquentTerritoryRepository(new Territory);
        });

        // Bind Contact repository
        $this->app->bind(ContactRepositoryInterface::class, function () {
            return new EloquentContactRepository(new Contact);
        });

        // Bind Campaign repository
        $this->app->bind(CampaignRepositoryInterface::class, function () {
            return new EloquentCampaignRepository(new Campaign);
        });
    }
}
