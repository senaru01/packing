<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            OperatorSeeder::class,
            PartSeeder::class,
            Export7lPartSeeder::class,
            TmminWeighingSeeder::class,
            DeliveryHeaderSeeder::class,
        ]);
    }
}
