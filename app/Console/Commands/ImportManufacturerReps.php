<?php

namespace App\Console\Commands;

use App\Services\ManufacturersService;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportManufacturerReps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-manufacturer-reps {manufacturer : The manufacturer name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import territories from a specific manufacturer';

    /**
     * Execute the console command.
     */
    public function handle(ManufacturersService $manufacturersService): int
    {
        $manufacturerName = $this->argument('manufacturer');
        $this->info("Importing territories from manufacturer: {$manufacturerName}");

        try {
            $this->info("Collecting representatives from {$manufacturerName}...");
            $representatives = $manufacturersService->getManufacturerReps($manufacturerName);

            $this->info('Found '.$representatives->count().' representatives.');

            $this->info('Saving representatives to the database...');
            $savedTerritories = $manufacturersService->saveRepresentatives($representatives);

            $this->newLine();
            $this->info("Successfully imported {$savedTerritories->count()} territories from {$manufacturerName}.");

            $this->table(
                ['Company Name', 'Phone', 'Email', 'Location'],
                $savedTerritories->map(function ($territory) {
                    return [
                        'name' => $territory->name,
                        'phone' => $territory->phone,
                        'email' => $territory->email,
                        'location' => "{$territory->city_or_region}, {$territory->state}",
                    ];
                })
            );

            return Command::SUCCESS;
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());
            $this->newLine();
            $this->info("Supported manufacturer: 'signify'");

            return Command::FAILURE;
        } catch (\Exception $e) {
            $this->error('Error: '.$e->getMessage());

            return Command::FAILURE;
        }
    }
}
