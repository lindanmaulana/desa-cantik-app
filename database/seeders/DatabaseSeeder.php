<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Seeder akun sistem awal (wajib untuk autentikasi)
        $this->call([
            UserSeeder::class,
        ]);

        // Seeder data simulasi/testing (hanya aktif pada lingkungan local)
        if (app()->environment('local')) {
            $this->call([
                PondokpanjangSimulationSeeder::class,
            ]);
        }
    }
}
