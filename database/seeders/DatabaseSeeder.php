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
            RolesAndPermissionsSeeder::class,
            ShopStaffSeeder::class,
            UnitSeeder::class,
        ]);

        // Locally, "migrate:fresh --seed" also loads the demo data.
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
