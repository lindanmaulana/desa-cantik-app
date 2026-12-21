<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class RealVillageDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PondokpanjangSimulationSeeder::class);
    }
}
