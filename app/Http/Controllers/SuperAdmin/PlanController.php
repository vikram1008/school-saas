<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Support\ModuleRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        $plans = Plan::ordered()
            ->withCount('tenants')
            ->get();

        $totalModulesCount = count(ModuleRegistry::keys());
        $coreModules = ModuleRegistry::core();

        return view('superadmin.plans.index', compact(
            'plans',
            'totalModulesCount',
            'coreModules'
        ));
    }

    public function create(): View
    {
        $groupedModules = ModuleRegistry::grouped();
        $coreModules = ModuleRegistry::core();
        $badgeColors = Plan::BADGE_COLORS;
        $nextDisplayOrder = ((int) Plan::max('display_order')) + 1;
        $selectedModules = array_fill_keys(ModuleRegistry::keys(), false);

        return view('superadmin.plans.create', compact(
            'groupedModules',
            'coreModules',
            'badgeColors',
            'nextDisplayOrder',
            'selectedModules'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePlan($request);
        $validated['slug'] = $this->resolveUniqueSlug($validated['slug'] ?? null, $validated['name']);
        $validated['included_modules'] = $this->extractIncludedModules($request->input('modules', []));
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_popular'] = $request->boolean('is_popular');

        $plan = Plan::create($validated);

        return redirect()
            ->route('superadmin.plans.index')
            ->with('success', "ERP Plan \"{$plan->name}\" created with {$plan->includedModuleCount()} included modules.");
    }

    public function edit(Plan $plan): View
    {
        $groupedModules = ModuleRegistry::grouped();
        $coreModules = ModuleRegistry::core();
        $badgeColors = Plan::BADGE_COLORS;
        $selectedModules = $plan->resolvedModulesMap();
        $assignedSchoolsCount = $plan->tenants()->count();

        return view('superadmin.plans.edit', compact(
            'plan',
            'groupedModules',
            'coreModules',
            'badgeColors',
            'selectedModules',
            'assignedSchoolsCount'
        ));
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $validated = $this->validatePlan($request, $plan);
        $validated['slug'] = $this->resolveUniqueSlug($validated['slug'] ?? null, $validated['name'], $plan->id);
        $validated['included_modules'] = $this->extractIncludedModules($request->input('modules', []));
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_popular'] = $request->boolean('is_popular');

        $plan->update($validated);

        $syncedCount = 0;
        if ($request->boolean('sync_existing_schools')) {
            $preserveAddons = $request->boolean('preserve_addons', true);
            $tenants = $plan->tenants()->get();
            foreach ($tenants as $tenant) {
                $tenant->assignPlan($plan, preserveAddons: $preserveAddons);
                $syncedCount++;
            }
        }

        $message = "ERP Plan \"{$plan->name}\" updated.";
        if ($syncedCount > 0) {
            $message .= " Synced modules to {$syncedCount} assigned school(s).";
        }

        return redirect()
            ->route('superadmin.plans.index')
            ->with('success', $message);
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        $assignedCount = $plan->tenants()->count();
        if ($assignedCount > 0) {
            return redirect()
                ->route('superadmin.plans.index')
                ->with('error', "Cannot delete \"{$plan->name}\" because {$assignedCount} school(s) are currently assigned to it.");
        }

        $name = $plan->name;
        $plan->delete();

        return redirect()
            ->route('superadmin.plans.index')
            ->with('success', "ERP Plan \"{$name}\" deleted.");
    }

    /**
     * Validate plan creation and update requests.
     *
     * @return array<string, mixed>
     */
    private function validatePlan(Request $request, ?Plan $plan = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'nullable',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('plans', 'slug')->ignore($plan?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'badge_label' => ['nullable', 'string', 'max:50'],
            'badge_color' => ['required', 'string', Rule::in(Plan::BADGE_COLORS)],
            'monthly_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'annual_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'per_student_rate' => ['required', 'integer', 'min:0', 'max:100000'],
            'display_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'is_popular' => ['nullable', 'boolean'],
            'modules' => ['nullable', 'array'],
        ]);
    }

    /**
     * Extract ordered module keys from submitted checkbox toggles.
     *
     * @param  array<string, mixed>  $submitted
     * @return list<string>
     */
    private function extractIncludedModules(array $submitted): array
    {
        $normalized = ModuleRegistry::fromFormInput($submitted);

        return array_keys(array_filter($normalized));
    }

    /**
     * Generate a unique slug for the plan.
     */
    private function resolveUniqueSlug(?string $rawSlug, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($rawSlug ?: $name) ?: 'plan';
        $slug = $base;
        $counter = 1;

        while (
            Plan::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
