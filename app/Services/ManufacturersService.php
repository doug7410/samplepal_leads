<?php

namespace App\Services;

use App\Models\Office;
use App\Models\Territory;
use App\Strategies\ManufacturerStrategyFactory;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class ManufacturersService
{
    protected $strategyFactory;

    public function __construct(?ManufacturerStrategyFactory $strategyFactory = null)
    {
        $this->strategyFactory = $strategyFactory ?? new ManufacturerStrategyFactory;
    }

    /**
     * @return Collection Collection of representative territory data
     */
    public function getManufacturerReps(string $manufacturerName): Collection
    {
        try {
            $strategy = $this->strategyFactory->create($manufacturerName);

            return $strategy->collectReps();
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new \Exception("Error collecting representatives: {$e->getMessage()}", 0, $e);
        }
    }

    /**
     * @return Collection Collection of created/updated Territory models
     */
    public function saveRepresentatives(Collection $representatives): Collection
    {
        $officeFields = ['phone', 'address_line_1', 'address_line_2', 'city_or_region', 'state', 'zip_code', 'country', 'email', 'contact_name', 'contact_phone', 'contact_email'];

        return $representatives->map(function ($repData) use ($officeFields) {
            if (isset($repData['id'])) {
                unset($repData['id']);
            }

            $officeData = [];
            foreach ($officeFields as $field) {
                if (isset($repData[$field])) {
                    $officeData[$field] = $repData[$field];
                    unset($repData[$field]);
                }
            }

            $keys = [
                'name' => $repData['name'] ?? $repData['company_name'] ?? '',
                'manufacturer' => $repData['manufacturer'],
            ];

            $existingTerritory = Territory::where($keys)->first();

            if ($existingTerritory) {
                $existingTerritory->update($repData);
                $territory = $existingTerritory;
            } else {
                $territory = Territory::create($repData);
            }

            if (! empty($officeData)) {
                $existingOffice = $territory->offices()->first();
                if ($existingOffice) {
                    $existingOffice->update($officeData);
                } else {
                    Office::create(array_merge($officeData, ['territory_id' => $territory->id]));
                }
            }

            return $territory;
        });
    }
}
