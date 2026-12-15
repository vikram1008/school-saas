<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the default ERP subscription plans.
     */
    public function run(): void
    {
        Plan::seedDefaults();
    }
}
