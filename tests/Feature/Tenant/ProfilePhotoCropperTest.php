<?php

use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

function createPhotoTestTenant(): Tenant
{
    return Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'photo-test-'.uniqid(),
        'school_name' => 'Sunrise Public School',
        'email' => 'photo-'.uniqid().'@school.test',
        'per_student_rate' => 100.00,
        'is_active' => true,
    ]));
}

function createPhotoTestAdmin(): TenantUser
{
    return TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);
}

test('student add and edit pages display profile placeholder and cropper modal instead of dummy avatar', function () {
    $tenant = createPhotoTestTenant();
    $admin = createPhotoTestAdmin();

    $studentUser = TenantUser::create([
        'name' => 'Aarav Sharma',
        'email' => 'aarav-'.uniqid().'@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $studentWithoutPhoto = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-PH-001',
        'first_name' => 'Aarav',
        'last_name' => 'Sharma',
        'gender' => 'male',
        'status' => 'active',
        'photo' => null,
    ]);

    $studentWithPhoto = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-PH-002',
        'first_name' => 'Diya',
        'last_name' => 'Sharma',
        'gender' => 'female',
        'status' => 'active',
        'photo' => 'students/photos/diya.jpg',
    ]);

    $createResponse = $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/students/create");

    $createResponse->assertSuccessful()
        ->assertSee('assets/img/profile-placeholder.svg', false)
        ->assertDontSee('assets/img/avatars/1.png', false)
        ->assertSee('data-photo-cropper', false)
        ->assertSee('id="sharedPhotoCropperModal"', false)
        ->assertSee('id="photoCropApplyBtn"', false);

    $editWithoutPhotoResponse = $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/students/{$studentWithoutPhoto->id}/edit");

    $editWithoutPhotoResponse->assertSuccessful()
        ->assertSee('assets/img/profile-placeholder.svg', false)
        ->assertDontSee('assets/img/avatars/1.png', false)
        ->assertSee('data-photo-cropper', false)
        ->assertSee('id="sharedPhotoCropperModal"', false);

    $editWithPhotoResponse = $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/students/{$studentWithPhoto->id}/edit");

    $editWithPhotoResponse->assertSuccessful()
        ->assertSee(Storage::url('students/photos/diya.jpg'), false)
        ->assertDontSee('assets/img/avatars/1.png', false)
        ->assertSee('data-photo-recrop', false);
});

test('staff add and edit pages display profile placeholder and cropper modal instead of dummy avatar', function () {
    $tenant = createPhotoTestTenant();
    $admin = createPhotoTestAdmin();

    $staffUser = TenantUser::create([
        'name' => 'Meera Verma',
        'email' => 'meera-'.uniqid().'@staff.test',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $staffWithoutPhoto = StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-PH-001',
        'first_name' => 'Meera',
        'last_name' => 'Verma',
        'gender' => 'female',
        'is_active' => true,
        'photo' => null,
    ]);

    $staffWithPhoto = StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-PH-002',
        'first_name' => 'Rohan',
        'last_name' => 'Verma',
        'gender' => 'male',
        'is_active' => true,
        'photo' => 'staff/photos/rohan.jpg',
    ]);

    $createResponse = $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/staff/create");

    $createResponse->assertSuccessful()
        ->assertSee('assets/img/profile-placeholder.svg', false)
        ->assertDontSee('assets/img/avatars/1.png', false)
        ->assertSee('data-photo-cropper', false)
        ->assertSee('id="sharedPhotoCropperModal"', false)
        ->assertSee('id="photoCropApplyBtn"', false);

    $editWithoutPhotoResponse = $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/staff/{$staffWithoutPhoto->id}/edit");

    $editWithoutPhotoResponse->assertSuccessful()
        ->assertSee('assets/img/profile-placeholder.svg', false)
        ->assertDontSee('assets/img/avatars/1.png', false)
        ->assertSee('data-photo-cropper', false)
        ->assertSee('id="sharedPhotoCropperModal"', false);

    $editWithPhotoResponse = $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/staff/{$staffWithPhoto->id}/edit");

    $editWithPhotoResponse->assertSuccessful()
        ->assertSee(Storage::url('staff/photos/rohan.jpg'), false)
        ->assertDontSee('assets/img/avatars/1.png', false)
        ->assertSee('data-photo-recrop', false);
});

test('cropped student and staff photos upload cleanly through existing endpoints', function () {
    Storage::fake('public');

    $tenant = createPhotoTestTenant();
    $admin = createPhotoTestAdmin();

    $studentUser = TenantUser::create([
        'name' => 'Kabir Joshi',
        'email' => 'kabir-'.uniqid().'@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-PH-003',
        'first_name' => 'Kabir',
        'last_name' => 'Joshi',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $staffUser = TenantUser::create([
        'name' => 'Neha Gupta',
        'email' => 'neha-'.uniqid().'@staff.test',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $staff = StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-PH-003',
        'first_name' => 'Neha',
        'last_name' => 'Gupta',
        'gender' => 'female',
        'is_active' => true,
    ]);

    $croppedStudentPhoto = UploadedFile::fake()->image('cropped-student.jpg', 600, 600);
    $croppedStaffPhoto = UploadedFile::fake()->image('cropped-staff.jpg', 600, 600);

    $this->actingAs($admin, 'tenant')
        ->put("/school/{$tenant->id}/students/{$student->id}", [
            'admission_number' => $student->admission_number,
            'first_name' => 'Kabir',
            'last_name' => 'Joshi',
            'gender' => 'male',
            'photo' => $croppedStudentPhoto,
        ])
        ->assertRedirect();

    $student->refresh();
    expect($student->photo)->not->toBeNull();
    Storage::disk('public')->assertExists($student->photo);

    $this->actingAs($admin, 'tenant')
        ->put("/school/{$tenant->id}/staff/{$staff->id}", [
            'first_name' => 'Neha',
            'last_name' => 'Gupta',
            'gender' => 'female',
            'photo' => $croppedStaffPhoto,
        ])
        ->assertRedirect();

    $staff->refresh();
    expect($staff->photo)->not->toBeNull();
    Storage::disk('public')->assertExists($staff->photo);
});
