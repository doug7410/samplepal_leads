<?php

namespace App\Repositories;

use Illuminate\Support\Collection;

interface TerritoryRepositoryInterface extends RepositoryInterface
{
    /**
     * Find territories by manufacturer
     */
    public function findByManufacturer(string $manufacturer): Collection;

    /**
     * Search territories by name
     */
    public function search(string $searchTerm): Collection;

    /**
     * Get territories with counts of their contacts
     */
    public function getWithContactCounts(): Collection;
}
