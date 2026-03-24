<?php

namespace App\Repositories;

use App\Models\Territory;
use Illuminate\Support\Collection;

class EloquentTerritoryRepository extends EloquentRepository implements TerritoryRepositoryInterface
{
    /**
     * EloquentTerritoryRepository constructor.
     */
    public function __construct(Territory $model)
    {
        parent::__construct($model);
    }

    /**
     * Find territories by manufacturer
     */
    public function findByManufacturer(string $manufacturer): Collection
    {
        return $this->model->where('manufacturer', $manufacturer)->get();
    }

    /**
     * Search territories by name
     */
    public function search(string $searchTerm): Collection
    {
        return $this->model
            ->where('name', 'like', "%{$searchTerm}%")
            ->orWhere('manufacturer', 'like', "%{$searchTerm}%")
            ->get();
    }

    /**
     * Get territories with counts of their contacts
     */
    public function getWithContactCounts(): Collection
    {
        return $this->model->withCount('contacts')->get();
    }
}
