<?php

namespace Tests\Unit\Services;

use App\Models\Territory;
use App\Services\ManufacturersService;
use App\Strategies\ManufacturerStrategy;
use App\Strategies\ManufacturerStrategyFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Mockery;
use Tests\TestCase;

class ManufacturersServiceTest extends TestCase
{
    use RefreshDatabase;

    private ManufacturersService $service;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_get_manufacturer_reps_returns_data_from_strategy()
    {
        $mockReps = collect([
            [
                'name' => 'Test Territory 1',
                'manufacturer' => 'Acuity',
                'state' => 'NY',
            ],
            [
                'name' => 'Test Territory 2',
                'manufacturer' => 'Acuity',
                'state' => 'CA',
            ],
        ]);

        $mockStrategy = Mockery::mock(ManufacturerStrategy::class);
        $mockStrategy->shouldReceive('collectReps')
            ->once()
            ->andReturn($mockReps);

        $mockFactory = Mockery::mock(ManufacturerStrategyFactory::class);
        $mockFactory->shouldReceive('create')
            ->once()
            ->with('acuity')
            ->andReturn($mockStrategy);

        $this->service = new ManufacturersService($mockFactory);

        $result = $this->service->getManufacturerReps('acuity');

        expect($result)->toBeCollection()
            ->and($result)->toHaveCount(2)
            ->and($result[0]['name'])->toBe('Test Territory 1')
            ->and($result[1]['name'])->toBe('Test Territory 2');
    }

    public function test_get_manufacturer_reps_passes_through_invalid_manufacturer_exception()
    {
        $mockFactory = Mockery::mock(ManufacturerStrategyFactory::class);
        $mockFactory->shouldReceive('create')
            ->once()
            ->with('invalid')
            ->andThrow(new InvalidArgumentException('Unsupported manufacturer: invalid'));

        $this->service = new ManufacturersService($mockFactory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported manufacturer: invalid');

        $this->service->getManufacturerReps('invalid');
    }

    public function test_get_manufacturer_reps_wraps_other_exceptions()
    {
        $mockFactory = Mockery::mock(ManufacturerStrategyFactory::class);
        $mockFactory->shouldReceive('create')
            ->once()
            ->with('acuity')
            ->andThrow(new \Exception('API Connection Error'));

        $this->service = new ManufacturersService($mockFactory);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Error collecting representatives: API Connection Error');

        $this->service->getManufacturerReps('acuity');
    }

    public function test_save_representatives_creates_new_territories_with_offices()
    {
        $this->service = new ManufacturersService;

        $representatives = collect([
            [
                'name' => 'New Territory 1',
                'manufacturer' => 'Acuity',
                'state' => 'NY',
                'phone' => '555-123-4567',
            ],
            [
                'name' => 'New Territory 2',
                'manufacturer' => 'Signify',
                'state' => 'CA',
                'phone' => '555-987-6543',
            ],
        ]);

        $result = $this->service->saveRepresentatives($representatives);

        expect($result)->toHaveCount(2);

        $this->assertDatabaseHas('territories', [
            'name' => 'New Territory 1',
            'manufacturer' => 'Acuity',
        ]);

        $this->assertDatabaseHas('offices', [
            'state' => 'NY',
            'phone' => '555-123-4567',
        ]);

        $this->assertDatabaseHas('territories', [
            'name' => 'New Territory 2',
            'manufacturer' => 'Signify',
        ]);

        $this->assertDatabaseHas('offices', [
            'state' => 'CA',
            'phone' => '555-987-6543',
        ]);
    }

    public function test_save_representatives_updates_existing_territories()
    {
        $this->service = new ManufacturersService;

        $existingTerritory = Territory::factory()->create([
            'name' => 'Existing Territory',
            'manufacturer' => 'Cooper',
        ]);

        $representatives = collect([
            [
                'name' => 'Existing Territory',
                'manufacturer' => 'Cooper',
                'state' => 'CA',
                'phone' => '555-999-8888',
            ],
        ]);

        $result = $this->service->saveRepresentatives($representatives);

        expect($result)->toHaveCount(1);

        $this->assertDatabaseHas('territories', [
            'id' => $existingTerritory->id,
            'name' => 'Existing Territory',
            'manufacturer' => 'Cooper',
        ]);

        $this->assertDatabaseHas('offices', [
            'territory_id' => $existingTerritory->id,
            'state' => 'CA',
            'phone' => '555-999-8888',
        ]);
    }

    public function test_save_representatives_removes_id_from_data()
    {
        $this->service = new ManufacturersService;

        $representatives = collect([
            [
                'id' => 9999,
                'name' => 'Territory With ID',
                'manufacturer' => 'Acuity',
                'state' => 'WA',
            ],
        ]);

        $result = $this->service->saveRepresentatives($representatives);

        expect($result)->toHaveCount(1)
            ->and($result[0]->id)->not->toBe(9999);

        $this->assertDatabaseHas('territories', [
            'name' => 'Territory With ID',
            'manufacturer' => 'Acuity',
        ]);

        $this->assertDatabaseHas('offices', [
            'state' => 'WA',
        ]);
    }

    public function test_save_representatives_maps_all_fields_correctly()
    {
        $this->service = new ManufacturersService;

        $representatives = collect([
            [
                'name' => 'Full Data Territory',
                'manufacturer' => 'Signify',
                'phone' => '555-123-4567',
                'address_line_1' => '123 Main St',
                'address_line_2' => 'Suite 100',
                'zip_code' => '12345',
                'city_or_region' => 'Anytown',
                'state' => 'NY',
                'country' => 'USA',
                'website' => 'https://example.com',
                'email' => 'info@example.com',
                'contact_name' => 'John Doe',
                'contact_phone' => '555-987-6543',
            ],
        ]);

        $result = $this->service->saveRepresentatives($representatives);

        expect($result)->toHaveCount(1);

        $this->assertDatabaseHas('territories', [
            'name' => 'Full Data Territory',
            'manufacturer' => 'Signify',
            'website' => 'https://example.com',
        ]);

        $this->assertDatabaseHas('offices', [
            'phone' => '555-123-4567',
            'address_line_1' => '123 Main St',
            'address_line_2' => 'Suite 100',
            'zip_code' => '12345',
            'city_or_region' => 'Anytown',
            'state' => 'NY',
            'country' => 'USA',
            'email' => 'info@example.com',
            'contact_name' => 'John Doe',
            'contact_phone' => '555-987-6543',
        ]);
    }
}
