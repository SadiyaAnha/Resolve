<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleSeeder::class, AdminSeeder::class, DemoUserSeeder::class, LocationHierarchySeeder::class, SlaPolicySeeder::class]);
    }
}
