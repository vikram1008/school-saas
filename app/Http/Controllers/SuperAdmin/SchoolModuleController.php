<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use App\Support\ModuleRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolModuleController extends Controller
{
    public function edit(Tenant $school): View
    {
        $school->load('plan');
        $plans = Plan::ordered()
            ->where(function ($query) use ($school): void {
                $query->where('is_active', true);
                if ($school->plan_id) {
                    $query->orWhere('id', $school->plan_id);
                }
            })
            ->get();
        $groupedModules = ModuleRegistry::grouped();
        $coreModules = ModuleRegistry::core();
        $resolvedModules = $school->resolvedModules();
        $totalModules = count($resolvedModules);
        $enabledCount = count(array_filter($resolvedModules));
        $addonModules = $school->addonModuleKeys();
        $removedPlanModules = $school->removedPlanModuleKeys();

        return view('superadmin.schools.modules', compact(
            'school',
            'plans',
            'groupedModules',
            'coreModules',
            'resolvedModules',
            'totalModules',
            'enabledCount',
            'addonModules',
            'removedPlanModules'
        ));
    }

    public function update(Request $request, Tenant $school): RedirectResponse
    {
        $request->validate([
            'modules' => ['nullable', 'array'],
        ]);

        $normalized = ModuleRegistry::fromFormInput($request->input('modules', []));

        $school->update([
            'enabled_modules' => $normalized,
        ]);

        $enabledCount = count(array_filter($normalized));
        $totalCount = count($normalized);

        return redirect()
            ->route('superadmin.schools.modules.edit', $school)
            ->with('success', "Module permissions updated for {$school->school_name} ({$enabledCount} of {$totalCount} modules enabled).");
    }

    /**
     * Assign or switch the school's ERP Plan and sync its included modules.
     */
    public function assignPlan(Request $request, Tenant $school): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'preserve_addons' => ['nullable', 'boolean'],
            'apply_plan_rate' => ['nullable', 'boolean'],
        ]);

        $plan = Plan::findOrFail($validated['plan_id']);
        $preserveAddons = $request->boolean('preserve_addons');
        $applyPlanRate = $request->boolean('apply_plan_rate');

        $school->assignPlan($plan, preserveAddons: $preserveAddons, applyPlanRate: $applyPlanRate);

        $message = "Assigned \"{$plan->name}\" plan to {$school->school_name} and synced modules.";
        if ($applyPlanRate) {
            $message .= " Standard rate ₹{$plan->per_student_rate}/student applied.";
        }

        return redirect()
            ->route('superadmin.schools.modules.edit', $school)
            ->with('success', $message);
    }

    /**
     * Reset the school's enabled modules back to its currently assigned plan defaults.
     */
    public function resetToPlan(Tenant $school): RedirectResponse
    {
        if (! $school->plan) {
            return redirect()
                ->route('superadmin.schools.modules.edit', $school)
                ->with('error', 'No ERP plan is currently assigned to this school.');
        }

        $plan = $school->plan;
        $school->assignPlan($plan, preserveAddons: false, applyPlanRate: false);

        return redirect()
            ->route('superadmin.schools.modules.edit', $school)
            ->with('success', "Reset {$school->school_name} modules to the \"{$plan->name}\" plan defaults.");
    }
}
