<?php

namespace App\Commands\Campaigns;

use App\Models\Campaign;
use App\Services\CampaignService;

class RemoveTerritoriesCommand extends CampaignCommand
{
    /**
     * Territory IDs to remove
     */
    protected array $territoryIds;

    /**
     * Campaign service
     */
    protected CampaignService $campaignService;

    /**
     * Create a new RemoveTerritoriesCommand instance
     */
    public function __construct(Campaign $campaign, array $territoryIds)
    {
        parent::__construct($campaign);
        $this->territoryIds = $territoryIds;
        $this->campaignService = app(CampaignService::class);
    }

    /**
     * Execute the command to remove territories from the campaign
     *
     * @return int Number of territories removed
     */
    public function execute(): int
    {
        return $this->campaignService->removeTerritories($this->campaign, $this->territoryIds);
    }
}
