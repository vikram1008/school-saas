<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (tenancy()->initialized) {
            $this->call(SchoolAdminSeeder::class);

            return;
        }

        $this->call(SuperAdminSeeder::class);
        $this->call(PlanSeeder::class);
        $this->call(RealSchoolsDataSeeder::class);
    }
}
