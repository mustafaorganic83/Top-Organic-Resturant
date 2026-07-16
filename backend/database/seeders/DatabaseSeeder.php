<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            RestaurantSeeder::class,
            MenuSeeder::class,
            TableSeeder::class,
            InventorySeeder::class,
            HrSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
