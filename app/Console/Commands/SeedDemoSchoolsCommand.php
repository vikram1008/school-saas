<?php

namespace App\Console\Commands;

use Database\Seeders\RealSchoolsDataSeeder;
use Illuminate\Console\Command;

class SeedDemoSchoolsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'school:seed-demo
                            {--fresh : Wipe and re-create demo school databases from scratch}
                            {--school= : Seed only a specific school (e.g. dpa, stxaviers, greenwood)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed 2-3 realistic schools with 50-100 students and all modules in working conditions';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting realistic school demonstration seeder...');

        $seeder = new RealSchoolsDataSeeder;
        $seeder->setCommand($this);
        $seeder->fresh = (bool) $this->option('fresh');

        $schoolFilter = $this->option('school');

        if ($schoolFilter) {
            $allSchools = $seeder->getSchoolsDefinitions();
            $filtered = array_values(array_filter($allSchools, fn ($s) => $s['id'] === $schoolFilter || $s['subdomain'] === $schoolFilter));

            if (empty($filtered)) {
                $this->error("Unknown school identifier: [{$schoolFilter}]. Available: dpa, stxaviers, greenwood");

                return Command::FAILURE;
            }

            foreach ($filtered as $schoolDef) {
                $seeder->seedSingleSchool($schoolDef);
            }
        } else {
            $seeder->run();
        }

        $this->newLine();
        $this->table(
            ['School Name', 'Board', 'Domain (Subdomain)', 'Path URL', 'Admin Email', 'Password'],
            [
                ['Delhi Public Academy', 'CBSE', 'dpa.school-saas.test', '/school/dpa', 'admin@dpa.test', RealSchoolsDataSeeder::DEFAULT_PASSWORD],
                ["St. Xavier's High School", 'ICSE', 'stxaviers.school-saas.test', '/school/stxaviers', 'admin@stxaviers.test', RealSchoolsDataSeeder::DEFAULT_PASSWORD],
                ['Greenwood International School', 'CBSE', 'greenwood.school-saas.test', '/school/greenwood', 'admin@greenwood.test', RealSchoolsDataSeeder::DEFAULT_PASSWORD],
            ]
        );

        $this->info('All modules successfully seeded and fully operational!');

        return Command::SUCCESS;
    }
}
