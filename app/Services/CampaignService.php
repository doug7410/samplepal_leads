<?php

namespace App\Services;

use App\Helpers\RecipientsFormatter;
use App\Jobs\SendTerritoryCampaignEmailJob;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Contact;
use App\Models\Territory;
use Illuminate\Support\Facades\DB;

class CampaignService
{
    /**
     * Create a new campaign.
     */
    public function createCampaign(array $data): Campaign
    {
        return DB::transaction(function () use ($data) {
            return Campaign::create($data);
        });
    }

    /**
     * Update an existing campaign.
     */
    public function updateCampaign(Campaign $campaign, array $data): Campaign
    {
        return DB::transaction(function () use ($campaign, $data) {
            $campaign->update($data);

            return $campaign;
        });
    }

    /**
     * Delete a campaign.
     */
    public function deleteCampaign(Campaign $campaign): bool
    {
        return DB::transaction(function () use ($campaign) {
            return $campaign->delete();
        });
    }

    /**
     * Add contacts to a campaign based on filter criteria.
     *
     * @return int Number of contacts added
     */
    public function addContactsFromFilter(Campaign $campaign, array $filterCriteria): int
    {
        return DB::transaction(function () use ($campaign, $filterCriteria) {
            // Start with query builder
            $query = Contact::query();

            // Apply filters
            if (! empty($filterCriteria['territory_id'])) {
                $officeIds = \App\Models\Office::where('territory_id', $filterCriteria['territory_id'])->pluck('id');
                $query->whereIn('office_id', $officeIds);
            }

            if (! empty($filterCriteria['relevance_min'])) {
                $query->where('relevance_score', '>=', $filterCriteria['relevance_min']);
            }

            if (! empty($filterCriteria['exclude_deal_status'])) {
                $query->whereNotIn('deal_status', (array) $filterCriteria['exclude_deal_status']);
            }

            $query->whereHas('office.territory')
                ->whereNotNull('email')
                ->where('has_unsubscribed', false)
                ->whereNotIn('id', function ($subquery) use ($campaign) {
                    $subquery->select('contact_id')
                        ->from('campaign_contacts')
                        ->where('campaign_id', $campaign->id);
                });

            // Get the contacts
            $contacts = $query->get();

            // Add them to the campaign
            $contactData = $contacts->map(function ($contact) use ($campaign) {
                return [
                    'campaign_id' => $campaign->id,
                    'contact_id' => $contact->id,
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->toArray();

            if (! empty($contactData)) {
                CampaignContact::insert($contactData);
            }

            return count($contactData);
        });
    }

    /**
     * Add specific contacts to a campaign.
     *
     * @return int Number of contacts added
     */
    public function addContacts(Campaign $campaign, array $contactIds): int
    {
        return DB::transaction(function () use ($campaign, $contactIds) {
            $contacts = Contact::whereIn('id', $contactIds)
                ->whereHas('office.territory')
                ->whereNotNull('email')
                ->where('has_unsubscribed', false)
                ->whereNotIn('id', function ($query) use ($campaign) {
                    $query->select('contact_id')
                        ->from('campaign_contacts')
                        ->where('campaign_id', $campaign->id);
                })
                ->get();

            // Add them to the campaign
            $contactData = $contacts->map(function ($contact) use ($campaign) {
                return [
                    'campaign_id' => $campaign->id,
                    'contact_id' => $contact->id,
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->toArray();

            if (! empty($contactData)) {
                CampaignContact::insert($contactData);
            }

            return count($contactData);
        });
    }

    /**
     * Remove contacts from a campaign.
     *
     * @return int Number of contacts removed
     */
    public function removeContacts(Campaign $campaign, array $contactIds): int
    {
        return DB::transaction(function () use ($campaign, $contactIds) {
            return CampaignContact::where('campaign_id', $campaign->id)
                ->whereIn('contact_id', $contactIds)
                ->delete();
        });
    }

    /**
     * Update campaign status.
     */
    public function updateStatus(Campaign $campaign, string $status): Campaign
    {
        return DB::transaction(function () use ($campaign, $status) {
            $campaign->status = $status;

            if ($status === 'completed') {
                $campaign->completed_at = now();
            }

            $campaign->save();

            return $campaign;
        });
    }

    /**
     * Add territories to a campaign.
     *
     * @return int Number of territories added
     */
    public function addTerritories(Campaign $campaign, array $territoryIds): int
    {
        return DB::transaction(function () use ($campaign, $territoryIds) {
            // Find territories not already in the campaign
            $territories = Territory::whereIn('id', $territoryIds)
                ->whereNotIn('id', function ($query) use ($campaign) {
                    $query->select('territory_id')
                        ->from('campaign_territories')
                        ->where('campaign_id', $campaign->id);
                })
                ->get();

            // Add them to the campaign
            if ($territories->isNotEmpty()) {
                $campaign->territories()->attach($territories->pluck('id')->toArray());
            }

            return $territories->count();
        });
    }

    /**
     * Remove territories from a campaign.
     *
     * @return int Number of territories removed
     */
    public function removeTerritories(Campaign $campaign, array $territoryIds): int
    {
        return DB::transaction(function () use ($campaign, $territoryIds) {
            return $campaign->territories()->detach($territoryIds);
        });
    }

    /**
     * Prepare all contacts from associated territories for processing in a territory campaign.
     *
     * @return int Number of contacts added to the campaign
     */
    public function prepareTerritoryContactsForProcessing(Campaign $campaign): int
    {
        return DB::transaction(function () use ($campaign) {
            if ($campaign->type !== Campaign::TYPE_COMPANY) {
                return 0;
            }

            $contactsAdded = 0;

            $territories = $campaign->territories;

            foreach ($territories as $territory) {
                $contacts = $territory->contacts()
                    ->whereNotNull('email')
                    ->where('has_unsubscribed', false)
                    ->whereNotIn('id', function ($query) use ($campaign) {
                        $query->select('contact_id')
                            ->from('campaign_contacts')
                            ->where('campaign_id', $campaign->id);
                    })
                    ->get();

                $contactData = $contacts->map(function ($contact) use ($campaign) {
                    return [
                        'campaign_id' => $campaign->id,
                        'contact_id' => $contact->id,
                        'status' => 'pending',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                })->toArray();

                if (! empty($contactData)) {
                    CampaignContact::insert($contactData);
                    $contactsAdded += count($contactData);
                }
            }

            return $contactsAdded;
        });
    }

    /**
     * Get a formatted list of recipients for a territory.
     *
     * @return string Formatted recipient list (e.g., "Doug, Angela, and John")
     */
    public function getRecipientsListForTerritory(Territory $territory): string
    {
        $contacts = $territory->contacts()->whereNotNull('email')->get();

        return RecipientsFormatter::format($contacts);
    }

    /**
     * Get campaign statistics.
     */
    public function getStatistics(Campaign $campaign): array
    {
        $statusCounts = CampaignContact::where('campaign_id', $campaign->id)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // Initialize all possible statuses with zero count
        $allStatuses = [
            'pending' => 0,
            'processing' => 0,
            'sent' => 0,
            'delivered' => 0,
            'opened' => 0,
            'clicked' => 0,
            'responded' => 0,
            'bounced' => 0,
            'failed' => 0,
            'cancelled' => 0,
            'unsubscribed' => 0,
            'demo_scheduled' => 0,
        ];

        // Merge with actual counts
        $statuses = array_merge($allStatuses, $statusCounts);

        // Calculate total and rates
        $total = array_sum($statuses);

        // Delivered count includes all emails that were successfully delivered
        // (delivered, opened, clicked, responded all imply successful delivery)
        $deliveredCount = $statuses['delivered'] + $statuses['opened'] + $statuses['clicked'] + $statuses['responded'];

        $deliveryRate = $total > 0 ? round(($deliveredCount / $total) * 100, 2) : 0;
        $openRate = $deliveredCount > 0 ? round(($statuses['opened'] / $deliveredCount) * 100, 2) : 0;
        $clickRate = $deliveredCount > 0 ? round(($statuses['clicked'] / $deliveredCount) * 100, 2) : 0;
        $responseRate = $deliveredCount > 0 ? round(($statuses['responded'] / $deliveredCount) * 100, 2) : 0;

        return [
            'total' => $total,
            'statuses' => $statuses,
            'rates' => [
                'delivery' => $deliveryRate,
                'open' => $openRate,
                'click' => $clickRate,
                'response' => $responseRate,
            ],
        ];
    }

    /**
     * Process territory campaigns by dispatching jobs for each territory
     *
     * @param  Campaign  $campaign  The campaign to process
     * @return bool Whether the operation was successful
     */
    public function processTerritoryCampaign(Campaign $campaign): bool
    {
        if ($campaign->type !== Campaign::TYPE_COMPANY) {
            return false;
        }

        $territories = $campaign->territories;

        if ($territories->isEmpty()) {
            return false;
        }

        foreach ($territories as $territory) {
            SendTerritoryCampaignEmailJob::dispatch($campaign, $territory);
        }

        return true;
    }
}
