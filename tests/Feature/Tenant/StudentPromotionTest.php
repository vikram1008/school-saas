<?php

use App\Http\Controllers\Tenant\StudentPromotionController;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentProfile;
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
});

test('student promotion index renders without errors and lists students', function () {
    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-school-'.uniqid(),
        'school_name' => 'Test School Academy',
        'email' => 'contact@school.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $fromYear = AcademicYear::create([
        'name' => '2025-2026',
        'start_date' => '2025-04-01',
        'end_date' => '2026-03-31',
        'is_active' => false,
    ]);

    $toYear = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class9 = SchoolClass::create([
        'name' => 'Class 9',
        'order' => 9,
        'academic_year_id' => $fromYear->id,
    ]);

    $sectionA = Section::create([
        'class_id' => $class9->id,
        'name' => 'A',
        'order' => 1,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Pooja Verma',
        'email' => 'pooja@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2025-555',
        'first_name' => 'Pooja',
        'last_name' => 'Verma',
        'gender' => 'female',
        'status' => 'active',
        'academic_year_id' => $fromYear->id,
        'class_id' => $class9->id,
        'section_id' => $sectionA->id,
    ]);

    $controller = new StudentPromotionController;
    $request = Request::create('/students/promotion', 'GET', [
        'from_year_id' => $fromYear->id,
        'from_class_id' => $class9->id,
    ]);

    $response = $controller->index($request);
    expect($response->getName())->toBe('tenant.students.promotion.index')
        ->and($response->getData()['students']->count())->toBe(1);

    view()->share('errors', new ViewErrorBag);
    $html = $response->render();
    expect($html)->toContain('Pooja Verma')
        ->and($html)->toContain('ADM-2025-555');
});
