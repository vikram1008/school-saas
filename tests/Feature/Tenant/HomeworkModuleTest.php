<?php

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Homework;
use App\Models\HomeworkAttachment;
use App\Models\HomeworkSubmission;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\SectionSubjectTeacher;
use App\Models\StaffPermission;
use App\Models\StaffProfile;
use App\Models\StaffSubjectAssignment;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Notifications\HomeworkAssigned;
use App\Services\HomeworkService;
use App\Support\LocaleManager;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    view()->share('errors', new ViewErrorBag);
    Storage::fake(HomeworkService::ATTACHMENT_DISK);
});

function createHomeworkTenant(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'hw-'.uniqid(),
        'school_name' => 'Vidya Niketan School',
        'email' => 'info@vidya-'.uniqid().'.test',
        'phone' => '+91 98765 00001',
        'city' => 'Jaipur',
        'state' => 'Rajasthan',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createHomeworkUser(string $role, string $prefix = 'user'): TenantUser
{
    return TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' '.$prefix,
        'email' => $prefix.'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function createHomeworkStaffWithProfile(string $role, array $permissionOverrides = [], string $prefix = 'staff'): array
{
    $user = createHomeworkUser($role, $prefix);

    $profile = StaffProfile::create([
        'user_id' => $user->id,
        'staff_type' => $role === 'teacher' ? 'teaching' : 'non_teaching',
        'employee_code' => 'EMP-'.uniqid(),
        'first_name' => ucfirst($prefix),
        'last_name' => 'Staff',
        'status' => 'active',
    ]);

    StaffPermission::create(array_merge(
        ['user_id' => $user->id],
        StaffPermission::defaultsForRole($role),
        $permissionOverrides
    ));

    return [$user, $profile];
}

function createHomeworkStudent(AcademicYear $year, SchoolClass $class, ?Section $section = null, string $prefix = 'stu'): array
{
    $user = createHomeworkUser('student', $prefix);

    $profile = StudentProfile::create([
        'user_id' => $user->id,
        'admission_number' => 'ADM-'.uniqid(),
        'first_name' => ucfirst($prefix),
        'last_name' => 'Student',
        'gender' => 'male',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section?->id,
        'status' => 'active',
    ]);

    return [$user, $profile];
}

function createHomeworkParentFor(StudentProfile $student, string $prefix = 'par'): array
{
    $user = createHomeworkUser('parent', $prefix);

    $profile = ParentProfile::create([
        'user_id' => $user->id,
        'first_name' => ucfirst($prefix),
        'last_name' => 'Parent',
        'relation' => 'father',
        'is_active' => true,
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $profile->id,
        'student_profile_id' => $student->id,
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    return [$user, $profile];
}

test('homework module is registered in config and ModuleRegistry with staff permissions', function () {
    expect(ModuleRegistry::keys())->toContain('homework')
        ->and(ModuleRegistry::meta('homework')['label'])->toBe('Homework & Classwork')
        ->and(ModuleRegistry::modulesForStaffAbility('can_view_homework'))->toBe(['homework'])
        ->and(ModuleRegistry::modulesForStaffAbility('can_manage_homework'))->toBe(['homework'])
        ->and(StaffPermission::defaultsForRole('teacher')['can_view_homework'])->toBeTrue()
        ->and(StaffPermission::defaultsForRole('teacher')['can_manage_homework'])->toBeTrue()
        ->and(StaffPermission::defaultsForRole('accountant')['can_view_homework'])->toBeFalse()
        ->and(StaffPermission::defaultsForRole('accountant')['can_manage_homework'])->toBeFalse();
});

test('disabling homework module blocks admin, staff, student, and parent homework routes', function () {
    $tenant = createHomeworkTenant(['homework' => false]);
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 5', 'order' => 1, 'has_sections' => false]);

    $admin = createHomeworkUser('school_admin', 'admin');
    [$studentUser, $student] = createHomeworkStudent($year, $class);
    [$parentUser] = createHomeworkParentFor($student);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/homework")
        ->assertForbidden()
        ->assertSee('Homework &amp; Classwork is Not Enabled', false);

    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/homework")
        ->assertForbidden();

    $this->actingAs($parentUser, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/homework/{$student->id}")
        ->assertForbidden();
});

test('role permissions control homework management and read-only access', function () {
    $tenant = createHomeworkTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 5', 'order' => 1, 'has_sections' => false]);
    $subject = ClassSubject::create(['class_id' => $class->id, 'subject_name' => 'Mathematics', 'is_active' => true]);

    [$accountant] = createHomeworkStaffWithProfile('accountant', [], 'acc');
    [$readOnlyTeacher, $roProfile] = createHomeworkStaffWithProfile('teacher', [
        'can_view_homework' => true,
        'can_manage_homework' => false,
    ], 'ro');
    StaffSubjectAssignment::create([
        'staff_profile_id' => $roProfile->id,
        'class_id' => $class->id,
        'section_id' => null,
        'subject_name' => 'Mathematics',
    ]);

    [$studentUser, $student] = createHomeworkStudent($year, $class);
    [$parentUser] = createHomeworkParentFor($student);

    $hw = Homework::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'class_subject_id' => $subject->id,
        'subject_name' => 'Mathematics',
        'type' => Homework::TYPE_HOMEWORK,
        'title' => 'Fractions Practice',
        'work_date' => now()->toDateString(),
        'is_published' => true,
    ]);

    // Accountant without permission is blocked
    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/homework")
        ->assertForbidden();

    // Student & parent cannot open staff homework routes
    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/homework")
        ->assertForbidden();
    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/homework")
        ->assertForbidden();

    // Read-only teacher can view index and show, but cannot create/edit/delete/update submissions
    $this->actingAs($readOnlyTeacher, 'tenant')
        ->get("http://{$domain}/homework")
        ->assertOk()
        ->assertSee('Fractions Practice');

    $this->actingAs($readOnlyTeacher, 'tenant')
        ->get("http://{$domain}/homework/{$hw->id}")
        ->assertOk();

    $this->actingAs($readOnlyTeacher, 'tenant')
        ->get("http://{$domain}/homework/create")
        ->assertForbidden();

    $this->actingAs($readOnlyTeacher, 'tenant')
        ->post("http://{$domain}/homework", [
            'type' => 'homework',
            'class_id' => $class->id,
            'subject_name' => 'Mathematics',
            'title' => 'Blocked Post',
            'work_date' => now()->toDateString(),
        ])
        ->assertForbidden();

    $this->actingAs($readOnlyTeacher, 'tenant')
        ->post("http://{$domain}/homework/{$hw->id}/submissions", [
            'submissions' => [
                $student->id => ['status' => 'checked'],
            ],
        ])
        ->assertForbidden();
});

test('teachers are scoped to their assigned class, section, and subject unless granted school-wide access', function () {
    $tenant = createHomeworkTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class5 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 5', 'order' => 1, 'has_sections' => true]);
    $sec5A = Section::create(['class_id' => $class5->id, 'name' => 'A', 'order' => 1]);
    $sec5B = Section::create(['class_id' => $class5->id, 'name' => 'B', 'order' => 2]);

    $class6 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 6', 'order' => 2, 'has_sections' => false]);

    $math5 = ClassSubject::create(['class_id' => $class5->id, 'subject_name' => 'Mathematics', 'is_active' => true]);
    $sci5 = ClassSubject::create(['class_id' => $class5->id, 'subject_name' => 'Science', 'is_active' => true]);
    $eng6 = ClassSubject::create(['class_id' => $class6->id, 'subject_name' => 'English', 'is_active' => true]);

    [$teacherA, $profileA] = createHomeworkStaffWithProfile('teacher', [], 'teachera');
    SectionSubjectTeacher::create([
        'class_id' => $class5->id,
        'section_id' => $sec5A->id,
        'user_id' => $teacherA->id,
        'subject_name' => 'Mathematics',
    ]);
    StaffSubjectAssignment::create([
        'staff_profile_id' => $profileA->id,
        'class_id' => $class5->id,
        'section_id' => $sec5A->id,
        'subject_name' => 'Mathematics',
    ]);

    [$schoolWideTeacher] = createHomeworkStaffWithProfile('teacher', [
        'can_view_all_classes' => true,
    ], 'wide');

    $otherHw = Homework::create([
        'academic_year_id' => $year->id,
        'class_id' => $class5->id,
        'section_id' => $sec5B->id,
        'class_subject_id' => $math5->id,
        'subject_name' => 'Mathematics',
        'type' => Homework::TYPE_CLASSWORK,
        'title' => 'Section B Only Work',
        'work_date' => now()->toDateString(),
        'is_published' => true,
    ]);

    $scienceHw = Homework::create([
        'academic_year_id' => $year->id,
        'class_id' => $class5->id,
        'section_id' => $sec5A->id,
        'class_subject_id' => $sci5->id,
        'subject_name' => 'Science',
        'type' => Homework::TYPE_HOMEWORK,
        'title' => 'Science Lab Notes',
        'work_date' => now()->toDateString(),
        'is_published' => true,
    ]);

    // Teacher A can post for Class 5 - A Mathematics
    $this->actingAs($teacherA, 'tenant')
        ->post("http://{$domain}/homework", [
            'type' => 'homework',
            'class_id' => $class5->id,
            'section_id' => $sec5A->id,
            'class_subject_id' => $math5->id,
            'subject_name' => 'Mathematics',
            'title' => 'Algebra Worksheet',
            'work_date' => now()->toDateString(),
            'due_date' => now()->addDays(2)->toDateString(),
            'is_published' => '1',
        ])
        ->assertRedirect();

    expect(Homework::where('title', 'Algebra Worksheet')->exists())->toBeTrue();

    // Teacher A cannot post for Section B, all-sections (null), Science, or Class 6
    $this->actingAs($teacherA, 'tenant')
        ->post("http://{$domain}/homework", [
            'type' => 'homework',
            'class_id' => $class5->id,
            'section_id' => $sec5B->id,
            'subject_name' => 'Mathematics',
            'title' => 'Cross Section Post',
            'work_date' => now()->toDateString(),
        ])
        ->assertForbidden();

    $this->actingAs($teacherA, 'tenant')
        ->post("http://{$domain}/homework", [
            'type' => 'homework',
            'class_id' => $class5->id,
            'section_id' => '',
            'subject_name' => 'Mathematics',
            'title' => 'All Sections Post',
            'work_date' => now()->toDateString(),
        ])
        ->assertForbidden();

    $this->actingAs($teacherA, 'tenant')
        ->post("http://{$domain}/homework", [
            'type' => 'homework',
            'class_id' => $class5->id,
            'section_id' => $sec5A->id,
            'class_subject_id' => $sci5->id,
            'subject_name' => 'Science',
            'title' => 'Unassigned Subject Post',
            'work_date' => now()->toDateString(),
        ])
        ->assertForbidden();

    $this->actingAs($teacherA, 'tenant')
        ->post("http://{$domain}/homework", [
            'type' => 'homework',
            'class_id' => $class6->id,
            'class_subject_id' => $eng6->id,
            'subject_name' => 'English',
            'title' => 'Unassigned Class Post',
            'work_date' => now()->toDateString(),
        ])
        ->assertForbidden();

    // Teacher A does not see Section B or Science homework in index or show
    $this->actingAs($teacherA, 'tenant')
        ->get("http://{$domain}/homework")
        ->assertOk()
        ->assertSee('Algebra Worksheet')
        ->assertDontSee('Section B Only Work')
        ->assertDontSee('Science Lab Notes');

    $this->actingAs($teacherA, 'tenant')
        ->get("http://{$domain}/homework/{$otherHw->id}")
        ->assertForbidden();

    $this->actingAs($teacherA, 'tenant')
        ->get("http://{$domain}/homework/{$scienceHw->id}")
        ->assertForbidden();

    // School-wide teacher can view and post across all classes
    $this->actingAs($schoolWideTeacher, 'tenant')
        ->get("http://{$domain}/homework")
        ->assertOk()
        ->assertSee('Section B Only Work')
        ->assertSee('Science Lab Notes');
});

test('attachments, completion tracking, notifications, and student/parent portal visibility work end-to-end', function () {
    $tenant = createHomeworkTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class5 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 5', 'order' => 1, 'has_sections' => true]);
    $sec5A = Section::create(['class_id' => $class5->id, 'name' => 'A', 'order' => 1]);
    $sec5B = Section::create(['class_id' => $class5->id, 'name' => 'B', 'order' => 2]);

    $math5 = ClassSubject::create(['class_id' => $class5->id, 'subject_name' => 'Mathematics', 'is_active' => true]);
    $admin = createHomeworkUser('school_admin', 'admin');

    [$studentAUser, $studentA] = createHomeworkStudent($year, $class5, $sec5A, 'aarav');
    [$parentAUser] = createHomeworkParentFor($studentA, 'parenta');

    [$studentBUser, $studentB] = createHomeworkStudent($year, $class5, $sec5B, 'vivaan');
    [$parentBUser] = createHomeworkParentFor($studentB, 'parentb');

    $file = UploadedFile::fake()->create('chapter-4-worksheet.pdf', 120, 'application/pdf');

    // Admin posts homework for Class 5 Section A with attachment and notification
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/homework", [
            'type' => 'homework',
            'class_id' => $class5->id,
            'section_id' => $sec5A->id,
            'class_subject_id' => $math5->id,
            'subject_name' => 'Mathematics',
            'title' => 'Decimals Worksheet',
            'description' => 'Solve all 10 problems in your notebook.',
            'work_date' => now()->toDateString(),
            'due_date' => now()->addDays(3)->toDateString(),
            'is_published' => '1',
            'notify_students' => '1',
            'attachments' => [$file],
        ])
        ->assertRedirect();

    $hw = Homework::where('title', 'Decimals Worksheet')->with('attachments')->firstOrFail();
    $attachment = $hw->attachments->firstOrFail();

    expect($attachment->file_name)->toBe('chapter-4-worksheet.pdf');
    Storage::disk(HomeworkService::ATTACHMENT_DISK)->assertExists($attachment->file_path);

    // Notification delivered to Student A & Parent A, NOT Student B & Parent B
    expect($studentAUser->notifications()->where('type', HomeworkAssigned::class)->count())->toBe(1)
        ->and($parentAUser->notifications()->where('type', HomeworkAssigned::class)->count())->toBe(1)
        ->and($studentBUser->notifications()->where('type', HomeworkAssigned::class)->count())->toBe(0)
        ->and($parentBUser->notifications()->where('type', HomeworkAssigned::class)->count())->toBe(0);

    // Admin also posts a classwork item for all sections of Class 5
    $cw = Homework::create([
        'academic_year_id' => $year->id,
        'class_id' => $class5->id,
        'section_id' => null,
        'class_subject_id' => $math5->id,
        'subject_name' => 'Mathematics',
        'type' => Homework::TYPE_CLASSWORK,
        'title' => 'Board Examples',
        'work_date' => now()->toDateString(),
        'is_published' => true,
        'created_by' => $admin->id,
    ]);

    // Admin marks Student A's homework as checked with remarks
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/homework/{$hw->id}/submissions", [
            'submissions' => [
                $studentA->id => [
                    'status' => HomeworkSubmission::STATUS_CHECKED,
                    'remarks' => 'Neat work and all answers correct.',
                ],
            ],
        ])
        ->assertRedirect();

    expect(HomeworkSubmission::where('homework_id', $hw->id)->where('student_profile_id', $studentA->id)->first()?->status)
        ->toBe('checked');

    // Student A sees both items, teacher remarks, and can download attachment
    $this->actingAs($studentAUser, 'tenant')
        ->get("http://{$domain}/student-portal/homework?view=daily&date=".now()->toDateString())
        ->assertOk()
        ->assertSee('Decimals Worksheet')
        ->assertSee('Board Examples')
        ->assertSee('Neat work and all answers correct.');

    $this->actingAs($studentAUser, 'tenant')
        ->get("http://{$domain}/student-portal/homework/{$hw->id}/attachments/{$attachment->id}/download")
        ->assertOk();

    // Student B (Section B) does NOT see Section A homework and cannot download attachment
    $this->actingAs($studentBUser, 'tenant')
        ->get("http://{$domain}/student-portal/homework?view=weekly")
        ->assertOk()
        ->assertSee('Board Examples')
        ->assertDontSee('Decimals Worksheet');

    $this->actingAs($studentBUser, 'tenant')
        ->get("http://{$domain}/student-portal/homework/{$hw->id}/attachments/{$attachment->id}/download")
        ->assertForbidden();

    // Parent A sees Child A's homework & can download attachment; Parent B cannot view Child A
    $this->actingAs($parentAUser, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/homework/{$studentA->id}?view=weekly&status=checked")
        ->assertOk()
        ->assertSee('Decimals Worksheet')
        ->assertDontSee('Board Examples');

    $this->actingAs($parentAUser, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/homework/{$studentA->id}/{$hw->id}/attachments/{$attachment->id}/download")
        ->assertOk();

    $this->actingAs($parentBUser, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/homework/{$studentA->id}")
        ->assertForbidden();

    $this->actingAs($parentBUser, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/homework/{$studentB->id}/{$hw->id}/attachments/{$attachment->id}/download")
        ->assertForbidden();

    // Admin can remove attachment via edit update
    $this->actingAs($admin, 'tenant')
        ->put("http://{$domain}/homework/{$hw->id}", [
            'type' => 'homework',
            'class_id' => $class5->id,
            'section_id' => $sec5A->id,
            'class_subject_id' => $math5->id,
            'subject_name' => 'Mathematics',
            'title' => 'Decimals Worksheet Updated',
            'work_date' => now()->toDateString(),
            'is_published' => '1',
            'remove_attachment_ids' => [$attachment->id],
        ])
        ->assertRedirect();

    expect(HomeworkAttachment::find($attachment->id))->toBeNull();
    Storage::disk(HomeworkService::ATTACHMENT_DISK)->assertMissing($attachment->file_path);
});

test('homework views render flatpickr date pickers, responsive datatables, and localized en/hi/hinglish labels', function () {
    $tenant = createHomeworkTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class5 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 5', 'order' => 1, 'has_sections' => false]);
    ClassSubject::create(['class_id' => $class5->id, 'subject_name' => 'Hindi', 'is_active' => true]);
    $admin = createHomeworkUser('school_admin', 'admin');
    [$studentUser, $student] = createHomeworkStudent($year, $class5);

    $hw = Homework::create([
        'academic_year_id' => $year->id,
        'class_id' => $class5->id,
        'subject_name' => 'Hindi',
        'type' => Homework::TYPE_HOMEWORK,
        'title' => 'Dohe Yaad Karein',
        'description' => 'Kabir ke dohe yaad karein aur notebook mein likhein.',
        'work_date' => now()->toDateString(),
        'is_published' => true,
        'created_by' => $admin->id,
    ]);

    // Admin index uses Flatpickr, responsive DataTable, 2-line title clamp & 1-line desc clamp
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/homework")
        ->assertOk()
        ->assertSee('id="homeworkTable"', false)
        ->assertSee('hw-title-clamp', false)
        ->assertSee('hw-desc-clamp', false)
        ->assertSee('js-date-picker', false)
        ->assertDontSee('type="date"', false);

    // Create & show views render work-type selection styles/cards, Flatpickr & responsive DataTable
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/homework/create")
        ->assertOk()
        ->assertSee('hw-type-card', false)
        ->assertSee('hw-type-check', false)
        ->assertSee('is-selected', false)
        ->assertSee('js-date-picker', false)
        ->assertSee('hwDropzone', false)
        ->assertDontSee('type="date"', false);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/homework/{$hw->id}")
        ->assertOk()
        ->assertSee('id="hwSubmissionsTable"', false);

    // Hinglish locale renders Devanagari script labels
    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hinglish')
        ->get("http://{$domain}/homework")
        ->assertOk()
        ->assertSee('होमवर्क और क्लासवर्क');

    $this->actingAs($studentUser, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hi')
        ->get("http://{$domain}/student-portal/homework")
        ->assertOk()
        ->assertSee('गृहकार्य एवं कक्षाकार्य')
        ->assertSee('hw-desc-toggle', false)
        ->assertSee('js-date-picker', false)
        ->assertDontSee('type="date"', false);
});
