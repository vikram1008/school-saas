<?php

use App\Http\Controllers\Tenant\ClassController;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
    view()->share('errors', new ViewErrorBag);
});

test('classes index defaults add class modal to single tier and uses responsive header layout', function () {
    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'classes-ui-'.uniqid(),
        'school_name' => 'Classes UI Academy',
        'email' => 'contact@classesui.test',
        'per_student_rate' => 20,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 6',
        'has_sections' => true,
        'order' => 1,
    ]);

    $html = (new ClassController)->index()->render();

    expect($html)
        ->toContain('id="hasSectionsNo" checked')
        ->not->toContain('id="hasSectionsYes" checked')
        ->toContain('custom-option custom-option-icon custom-option-label checked')
        ->toContain('id="singleTierFields" style="display:block;"')
        ->toContain('d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-3')
        ->toContain('d-flex flex-wrap align-items-center justify-content-end gap-2 flex-shrink-0');
});

test('deleting a class with sections allows recreating the same class name without sections', function () {
    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $controller = new ClassController;

    $controller->store(Request::create('/classes', 'POST', [
        'academic_year_id' => $year->id,
        'name' => 'Class 2',
        'has_sections' => '1',
    ]));

    $created = SchoolClass::where('academic_year_id', $year->id)->where('name', 'Class 2')->firstOrFail();

    $controller->storeSection(Request::create("/classes/{$created->id}/sections", 'POST', [
        'name' => 'A',
    ]), $created);

    $controller->destroy($created);

    $response = $controller->store(Request::create('/classes', 'POST', [
        'academic_year_id' => $year->id,
        'name' => 'Class 2',
        'has_sections' => '0',
    ]));

    $recreated = SchoolClass::where('academic_year_id', $year->id)->where('name', 'Class 2')->first();

    expect($response->isRedirect(route('tenant.classes.index')))->toBeTrue()
        ->and($recreated)->not->toBeNull()
        ->and($recreated->has_sections)->toBeFalse()
        ->and(Section::where('class_id', $recreated->id)->count())->toBe(0);
});

test('deleting a section allows recreating the same section name on the class', function () {
    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 6',
        'has_sections' => true,
        'order' => 1,
    ]);

    $controller = new ClassController;

    $controller->storeSection(Request::create("/classes/{$class->id}/sections", 'POST', [
        'name' => 'A',
    ]), $class);

    $section = Section::where('class_id', $class->id)->where('name', 'A')->firstOrFail();
    $controller->destroySection($class, $section);

    $response = $controller->storeSection(Request::create("/classes/{$class->id}/sections", 'POST', [
        'name' => 'A',
    ]), $class);

    expect($response->isRedirect(route('tenant.classes.index')))->toBeTrue()
        ->and(Section::where('class_id', $class->id)->where('name', 'A')->count())->toBe(1);
});

test('duplicate active class name is still rejected on store and update', function () {
    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class1 = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 1',
        'has_sections' => false,
        'order' => 1,
    ]);

    $class2 = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 2',
        'has_sections' => false,
        'order' => 2,
    ]);

    $controller = new ClassController;

    $storeResponse = $controller->store(Request::create('/classes', 'POST', [
        'academic_year_id' => $year->id,
        'name' => 'Class 1',
        'has_sections' => '0',
    ]));

    $updateResponse = $controller->update(Request::create("/classes/{$class2->id}", 'PUT', [
        'name' => 'Class 1',
    ]), $class2);

    expect($storeResponse->getSession()->get('errors')->first('name'))
        ->toBe('A class with this name already exists in the selected academic year.')
        ->and($updateResponse->getSession()->get('errors')->first('name'))
        ->toBe('A class with this name already exists in the selected academic year.')
        ->and($class1->fresh()->name)->toBe('Class 1')
        ->and($class2->fresh()->name)->toBe('Class 2');
});
