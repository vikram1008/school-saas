<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Support\ModuleRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolModuleController extends Controller
{
    public function edit(Tenant $school): View
    {
        $groupedModules = ModuleRegistry::grouped();
        $coreModules = ModuleRegistry::core();
        $resolvedModules = $school->resolvedModules();
        $totalModules = count($resolvedModules);
        $enabledCount = count(array_filter($resolvedModules));

        return view('superadmin.schools.modules', compact(
            'school',
            'groupedModules',
            'coreModules',
            'resolvedModules',
            'totalModules',
            'enabledCount'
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
}
