<?php

namespace App\Commands\Campaigns;

use App\Models\Campaign;
use App\Services\CampaignService;

class AddTerritoriesCommand extends CampaignCommand
{
    /**
     * Territory IDs to add
     */
    protected array $territoryIds;

    /**
     * Campaign service
     */
    protected CampaignService $campaignService;

    /**
     * Create a new AddTerritoriesCommand instance
     */
    public function __construct(Campaign $campaign, array $territoryIds)
    {
        parent::__construct($campaign);
        $this->territoryIds = $territoryIds;
        $this->campaignService = app(CampaignService::class);
    }

    /**
     * Execute the command to add territories to the campaign
     *
     * @return int Number of territories added
     */
    public function execute(): int
    {
        return $this->campaignService->addTerritories($this->campaign, $this->territoryIds);
    }
}
