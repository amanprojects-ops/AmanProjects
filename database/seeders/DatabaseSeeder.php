<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AdminUserSeeder::class,
            SettingSeeder::class,
            DemoDataSeeder::class,
            ServiceDataSeeder::class,
            LagcyIntegrationSeeder::class,
        ]);
    }
}
