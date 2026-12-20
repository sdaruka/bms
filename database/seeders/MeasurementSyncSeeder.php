<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Measurement;
use App\Models\Product;

class MeasurementSyncSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $configMeasurements = config('measurements');

        if (empty($configMeasurements)) {
            $this->command->warn('config/measurements.php is empty or not found.');
            return;
        }

        $measurementIds = [];

        foreach ($configMeasurements as $name) {
            $measurement = Measurement::firstOrCreate(['name' => $name]);
            $measurementIds[] = $measurement->id;
        }

        $this->command->info('Synced ' . count($measurementIds) . ' measurements from config.');

        $this->command->info('Synced ' . count($measurementIds) . ' measurements from config.');
    }
}
