<?php

use App\Support\ModuleRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plans')) {
            return;
        }

        $targetSlugs = ['growth', 'advanced', 'professional'];

        $plans = DB::table('plans')->whereIn('slug', $targetSlugs)->get(['id', 'slug', 'included_modules']);

        foreach ($plans as $plan) {
            $modules = json_decode((string) $plan->included_modules, true);
            if (! is_array($modules)) {
                $modules = [];
            }

            $requiredForPlan = $plan->slug === 'professional'
                ? ModuleRegistry::keys()
                : ['transport'];

            $changed = false;
            foreach ($requiredForPlan as $moduleKey) {
                if (! in_array($moduleKey, $modules, true)) {
                    $modules[] = $moduleKey;
                    $changed = true;
                }
            }

            if ($changed) {
                DB::table('plans')
                    ->where('id', $plan->id)
                    ->update([
                        'included_modules' => json_encode(array_values($modules)),
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('plans')) {
            return;
        }

        $plans = DB::table('plans')->get(['id', 'included_modules']);

        foreach ($plans as $plan) {
            $modules = json_decode((string) $plan->included_modules, true);
            if (! is_array($modules)) {
                continue;
            }

            $filtered = array_values(array_filter(
                $modules,
                static fn (mixed $key): bool => $key !== 'transport'
            ));

            if (count($filtered) !== count($modules)) {
                DB::table('plans')
                    ->where('id', $plan->id)
                    ->update([
                        'included_modules' => json_encode($filtered),
                        'updated_at' => now(),
                    ]);
            }
        }
    }
};
