<?php

use App\Models\AcademicYear;
use App\Models\BookIssue;
use App\Models\ClassSubject;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\LibraryBook;
use App\Models\LibraryMember;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffAddress;
use App\Models\StaffAttendance;
use App\Models\StaffDocument;
use App\Models\StaffProfile;
use App\Models\StaffSubjectAssignment;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    view()->share('errors', new ViewErrorBag);
});

function createStaffShowTenant(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'staffshow-'.uniqid(),
        'school_name' => 'Sunrise Public School',
        'email' => 'show-'.uniqid().'@school.test',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createStaffShowUser(string $role, string $name = 'Test User'): TenantUser
{
    return TenantUser::create([
        'name' => $name,
        'email' => strtolower(str_replace(' ', '.', $name)).'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

test('admin views comprehensive teaching staff details with academics, attendance, leaves, docs, library, and permissions', function () {
    $tenant = createStaffShowTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createStaffShowUser('school_admin', 'Principal Admin');
    $teacherUser = createStaffShowUser('teacher', 'Ananya Sharma');

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class8 = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 8',
        'order' => 8,
        'has_sections' => true,
    ]);

    $sectionA = Section::create([
        'class_id' => $class8->id,
        'name' => 'A',
        'class_teacher_id' => $teacherUser->id,
        'order' => 1,
    ]);

    $staff = StaffProfile::create([
        'user_id' => $teacherUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-204',
        'first_name' => 'Ananya',
        'first_name_hi' => 'अनन्या',
        'last_name' => 'Sharma',
        'last_name_hi' => 'शर्मा',
        'date_of_birth' => '1992-05-14',
        'gender' => 'female',
        'blood_group' => 'O+',
        'phone' => '9876543210',
        'whatsapp' => '9876543210',
        'email' => 'ananya.personal@example.test',
        'aadhaar_number' => '123456789012',
        'pan_number' => 'ABCDE1234F',
        'id_proof_type' => 'voter_id',
        'id_proof_number' => 'VOT-778899',
        'designation' => 'PGT Mathematics',
        'designation_hi' => 'प्रवक्ता गणित',
        'department' => 'Mathematics',
        'qualification' => 'M.Sc, B.Ed',
        'experience_years' => 7,
        'joining_date' => now()->subYears(2)->toDateString(),
        'employment_type' => 'full_time',
        'status' => 'active',
        'salary' => 45000,
        'emergency_contact_name' => 'Rajesh Sharma',
        'emergency_contact_phone' => '9811122233',
    ]);

    StaffAddress::create([
        'staff_profile_id' => $staff->id,
        'perm_house_no' => '42B',
        'perm_street' => 'MG Road',
        'perm_village_city' => 'Jaipur',
        'perm_district' => 'Jaipur',
        'perm_state' => 'Rajasthan',
        'perm_pincode' => '302001',
        'same_as_permanent' => true,
    ]);

    // Both ClassSubject and StaffSubjectAssignment for Class 8 Mathematics should deduplicate cleanly
    ClassSubject::create([
        'class_id' => $class8->id,
        'subject_name' => 'Mathematics',
        'subject_name_hi' => 'गणित',
        'teacher_id' => $staff->id,
        'periods_per_week' => 6,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    StaffSubjectAssignment::create([
        'staff_profile_id' => $staff->id,
        'class_id' => $class8->id,
        'section_id' => null,
        'subject_name' => 'Mathematics',
        'subject_name_hi' => 'गणित',
    ]);

    StaffSubjectAssignment::create([
        'staff_profile_id' => $staff->id,
        'class_id' => $class8->id,
        'section_id' => $sectionA->id,
        'subject_name' => 'Vedic Maths',
        'subject_name_hi' => 'वैदिक गणित',
    ]);

    TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class8->id,
        'section_id' => $sectionA->id,
        'day_of_week' => 1,
        'period_number' => 2,
        'subject_name' => 'Mathematics',
        'teacher_id' => $staff->id,
        'room_number' => '204',
    ]);

    StaffAttendance::create([
        'staff_profile_id' => $staff->id,
        'date' => now()->toDateString(),
        'status' => 'present',
        'in_time' => '08:15',
        'out_time' => '14:30',
        'marked_by' => $admin->id,
    ]);

    $leaveType = LeaveType::create([
        'name' => 'Casual Leave',
        'max_days_per_year' => 12,
        'requires_document' => false,
        'applicable_to_students' => false,
        'applicable_to_staff' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    LeaveApplication::create([
        'applicant_type' => 'staff',
        'applicant_id' => $staff->id,
        'user_id' => $teacherUser->id,
        'leave_type_id' => $leaveType->id,
        'from_date' => now()->startOfMonth()->toDateString(),
        'to_date' => now()->startOfMonth()->toDateString(),
        'total_days' => 1,
        'reason' => 'Personal appointment',
        'status' => 'approved',
    ]);

    StaffDocument::create([
        'staff_profile_id' => $staff->id,
        'document_type' => 'pan_card',
        'file_path' => 'staff/documents/pan.pdf',
        'original_name' => 'ananya-pan-card.pdf',
        'is_verified' => true,
    ]);

    $book = LibraryBook::create([
        'accession_number' => 'ACC-901',
        'title' => 'Higher Algebra',
        'author' => 'Hall & Knight',
        'total_copies' => 3,
        'available_copies' => 2,
        'is_active' => true,
    ]);

    $member = LibraryMember::create([
        'member_type' => 'staff',
        'user_id' => $teacherUser->id,
        'profile_id' => $staff->id,
        'member_number' => 'LIB-2026-011',
        'membership_start' => now()->subMonth()->toDateString(),
        'max_books_allowed' => 5,
        'is_active' => true,
    ]);

    BookIssue::create([
        'issue_number' => 'ISS-101',
        'book_id' => $book->id,
        'member_id' => $member->id,
        'issued_by' => $admin->id,
        'issue_date' => now()->subDays(3)->toDateString(),
        'due_date' => now()->addDays(11)->toDateString(),
        'status' => 'issued',
    ]);

    $response = $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff/{$staff->id}")
        ->assertSuccessful();

    $response->assertSee('Ananya Sharma')
        ->assertSee('अनन्या शर्मा')
        ->assertSee('EMP-204')
        ->assertSee('PGT Mathematics')
        ->assertSee('Rajesh Sharma')
        ->assertSee('XXXX XXXX 9012')
        ->assertSee('ABCDE1234F')
        ->assertSee('Voter ID')
        ->assertSee('VOT-778899')
        ->assertSee('Same as Permanent')
        ->assertSee('Class 8 &mdash; A', false)
        ->assertSee('Vedic Maths')
        ->assertSee('Rm 204')
        ->assertSee('Today: Present')
        ->assertSee('Casual Leave')
        ->assertSee('ananya-pan-card.pdf')
        ->assertSee('LIB-2026-011')
        ->assertSee('Higher Algebra')
        ->assertSee('Configure Permissions')
        ->assertSee('Change Status')
        ->assertSee('Reset Password');

    // Mathematics appears once in the merged Subject Assignments table (deduplicated across ClassSubject and StaffSubjectAssignment)
    $html = $response->getContent();
    expect(substr_count($html, '<td class="fw-semibold">Mathematics</td>'))->toBe(1);
});

test('non-teaching staff hides academics tab and disabled modules hide attendance, leave, and library sections', function () {
    $tenant = createStaffShowTenant([
        'staff_attendance' => false,
        'leave' => false,
        'timetable' => false,
        'library' => false,
    ]);
    $domain = $tenant->domains()->first()->domain;
    $admin = createStaffShowUser('school_admin', 'School Admin');
    $clerkUser = createStaffShowUser('accountant', 'Vikash Gupta');

    $clerk = StaffProfile::create([
        'user_id' => $clerkUser->id,
        'staff_type' => 'non_teaching',
        'employee_code' => 'EMP-305',
        'first_name' => 'Vikash',
        'last_name' => 'Gupta',
        'gender' => 'male',
        'designation' => 'Accountant',
        'status' => 'active',
    ]);

    $response = $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff/{$clerk->id}")
        ->assertSuccessful();

    $response->assertSee('Vikash Gupta')
        ->assertSee('EMP-305')
        ->assertDontSee('pane-academics')
        ->assertDontSee('pane-attendance')
        ->assertDontSee('Library Membership')
        ->assertDontSee('Mark Staff Attendance')
        ->assertDontSee('Manage Library')
        ->assertDontSee('Manage Timetable')
        ->assertDontSee('Approve Student Leave');
});

test('non-admin with can_view_staff sees read-only staff details without admin actions and unauthorized user is forbidden', function () {
    $tenant = createStaffShowTenant();
    $domain = $tenant->domains()->first()->domain;

    $receptionist = createStaffShowUser('receptionist', 'Front Desk');
    $teacherUser = createStaffShowUser('teacher', 'Meera Joshi');

    $staff = StaffProfile::create([
        'user_id' => $teacherUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-401',
        'first_name' => 'Meera',
        'last_name' => 'Joshi',
        'gender' => 'female',
        'phone' => '9876501234',
        'status' => 'active',
    ]);

    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/staff/{$staff->id}")
        ->assertSuccessful()
        ->assertSee('Meera Joshi')
        ->assertSee('Login Details')
        ->assertDontSee('Change Status')
        ->assertDontSee('Reset Password')
        ->assertDontSee('Edit Profile')
        ->assertDontSee('Configure Permissions')
        ->assertDontSee('Deactivate Staff');

    $this->actingAs($teacherUser, 'tenant')
        ->get("http://{$domain}/staff/{$staff->id}")
        ->assertForbidden();
});

test('minimal staff profile renders empty states gracefully and document verify toggles cleanly', function () {
    $tenant = createStaffShowTenant();
    $domain = $tenant->domains()->first()->domain;

    $admin = createStaffShowUser('school_admin', 'Principal Admin');
    $staffUser = createStaffShowUser('librarian', 'Suman Devi');

    $staff = StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'administrative',
        'employee_code' => 'EMP-509',
        'first_name' => 'Suman',
        'last_name' => 'Devi',
        'status' => 'on_leave',
    ]);

    $doc = StaffDocument::create([
        'staff_profile_id' => $staff->id,
        'document_type' => 'aadhaar_card',
        'file_path' => 'staff/documents/aadhaar.jpg',
        'original_name' => 'suman-aadhaar.jpg',
        'is_verified' => false,
    ]);

    $response = $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff/{$staff->id}")
        ->assertSuccessful();

    $response->assertSee('Suman Devi')
        ->assertSee('SD')
        ->assertSee('On Leave')
        ->assertSee('No emergency contact recorded yet.')
        ->assertSee('No address recorded.')
        ->assertSee('No attendance records yet.')
        ->assertSee('No leave applications found.')
        ->assertSee('Pending Verification')
        ->assertSee('suman-aadhaar.jpg');

    $this->actingAs($admin, 'tenant')
        ->patch("http://{$domain}/staff/documents/{$doc->id}/verify")
        ->assertRedirect();

    expect($doc->fresh()->is_verified)->toBeTrue();
});
