<?php

use App\Models\AcademicYear;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffAddress;
use App\Models\StaffProfile;
use App\Models\StudentAddress;
use App\Models\StudentFamilyDetail;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\BarcodeGenerator;
use App\Support\LocaleManager;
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

function createIdCardTenant(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'idcard-'.uniqid(),
        'school_name' => 'Vidya Niketan Senior Secondary School',
        'school_name_hi' => 'विद्या निकेतन विद्यालय',
        'address_line1' => '15 Civil Lines',
        'city' => 'Jaipur',
        'state' => 'Rajasthan',
        'pincode' => '302006',
        'phone' => '9829012345',
        'email' => 'office-'.uniqid().'@vidyaniketan.test',
        'board_affiliation' => 'CBSE',
        'affiliation_number' => '1730999',
        'school_code' => '10999',
        'principal_name' => 'Dr. Sunita Verma',
        'primary_color' => '#1d4ed8',
        'per_student_rate' => 20,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createIdCardUser(string $role, string $prefix = 'user'): TenantUser
{
    return TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' '.$prefix,
        'email' => $prefix.'-'.uniqid().'@vidyaniketan.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function assertValidIdPrintSheet(string $html, string $sheetOrientation = 'landscape'): void
{
    $expectedWidth = $sheetOrientation === 'landscape' ? '1060px' : '794px';

    expect($html)
        ->toContain('class="print-sheet"')
        ->toContain('id="printScaleBox"')
        ->toContain("--sheet-width: {$expectedWidth};")
        ->toContain("size: A4 {$sheetOrientation};")
        ->toContain('fitPrintSheet()')
        ->not->toContain('col-sm-')
        ->not->toContain('col-md-')
        ->not->toContain('col-12')
        ->not->toContain('d-sm-')
        ->not->toContain('table-responsive')
        ->not->toContain('@media (max-width:');
}

test('barcode generator encodes valid Code 128 symbols with mod-103 checksum and crisp SVG', function () {
    $generator = new BarcodeGenerator;

    $codes = $generator->encodeCode128('ADM-2026-0042');
    expect($codes)->not->toBeEmpty()
        ->and($codes[0])->toBe(104) // Start B
        ->and(end($codes))->toBe(106); // Stop

    $checksumIndex = count($codes) - 2;
    $sum = $codes[0];
    for ($i = 1; $i < $checksumIndex; $i++) {
        $sum += $codes[$i] * $i;
    }
    expect($codes[$checksumIndex])->toBe($sum % 103);

    $numericCodes = $generator->encodeCode128('20260042');
    expect($numericCodes[0])->toBe(105); // Start C for 4+ leading digits

    $svg = $generator->code128Svg('EMP-108', 32, '#0f172a', false);
    expect($svg)
        ->toContain('<svg')
        ->toContain('<rect ')
        ->toContain('aria-label="Barcode EMP-108"');
});

test('id cards module gate and permissions block unauthorized users and scope staff access', function () {
    $disabledTenant = createIdCardTenant(['id_cards' => false]);
    $admin = createIdCardUser('school_admin', 'admin');

    $this->actingAs($admin, 'tenant')
        ->get("/school/{$disabledTenant->id}/id-cards")
        ->assertForbidden()
        ->assertSee('ID Card Generation is Not Enabled');

    $tenant = createIdCardTenant(['id_cards' => true]);
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $teacherUser = createIdCardUser('teacher', 't1');
    $classA = SchoolClass::create(['name' => 'Class 8', 'order' => 1, 'academic_year_id' => $year->id, 'class_teacher_id' => $teacherUser->id]);
    $classB = SchoolClass::create(['name' => 'Class 9', 'order' => 2, 'academic_year_id' => $year->id]);
    $secA = Section::create(['class_id' => $classA->id, 'name' => 'A', 'order' => 1]);
    $secB = Section::create(['class_id' => $classB->id, 'name' => 'B', 'order' => 1]);

    $studentA = StudentProfile::create([
        'user_id' => createIdCardUser('student', 'stuA')->id,
        'admission_number' => 'ADM-801',
        'first_name' => 'Rohan',
        'last_name' => 'Mehta',
        'academic_year_id' => $year->id,
        'class_id' => $classA->id,
        'section_id' => $secA->id,
        'status' => 'active',
    ]);

    $studentB = StudentProfile::create([
        'user_id' => createIdCardUser('student', 'stuB')->id,
        'admission_number' => 'ADM-901',
        'first_name' => 'Ananya',
        'last_name' => 'Kapoor',
        'academic_year_id' => $year->id,
        'class_id' => $classB->id,
        'section_id' => $secB->id,
        'status' => 'active',
    ]);

    $staffTarget = StaffProfile::create([
        'user_id' => createIdCardUser('teacher', 't2')->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-501',
        'first_name' => 'Vikram',
        'last_name' => 'Rathore',
        'designation' => 'PGT Physics',
        'department' => 'Science',
        'status' => 'active',
    ]);

    // Parent user blocked by not.parent middleware
    $parentUser = createIdCardUser('parent', 'par');
    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/id-cards")
        ->assertForbidden();

    // Teacher without can_generate_id_cards gets 403
    $this->actingAs($teacherUser, 'tenant')
        ->get("http://{$domain}/id-cards")
        ->assertForbidden();
    $this->actingAs($teacherUser, 'tenant')
        ->get("http://{$domain}/id-cards/students/{$studentA->id}/print")
        ->assertForbidden();

    // Grant can_generate_id_cards (without can_view_all_classes or can_view_staff)
    $teacherUser->resolvedPermissions()->update([
        'can_generate_id_cards' => true,
        'can_view_all_classes' => false,
        'can_view_staff' => false,
    ]);
    $teacherUser->unsetRelation('staffPermission');

    // Allowed for assigned class student
    $this->actingAs($teacherUser, 'tenant')
        ->get("http://{$domain}/id-cards/students/{$studentA->id}/print")
        ->assertOk()
        ->assertSee('Rohan Mehta')
        ->assertSee('ADM-801');

    // Forbidden for unassigned class student
    $this->actingAs($teacherUser, 'tenant')
        ->get("http://{$domain}/id-cards/students/{$studentB->id}/print")
        ->assertForbidden();

    // Bulk ignores unassigned student IDs via scope
    $this->actingAs($teacherUser, 'tenant')
        ->get("http://{$domain}/id-cards/students/bulk?student_ids[]={$studentA->id}&student_ids[]={$studentB->id}")
        ->assertOk()
        ->assertSee('Rohan Mehta')
        ->assertDontSee('Ananya Kapoor');

    // Forbidden for staff ID cards without can_view_staff & forbidden for admin-only settings
    $this->actingAs($teacherUser, 'tenant')
        ->get("http://{$domain}/id-cards/staff/{$staffTarget->id}/print")
        ->assertForbidden();
    $this->actingAs($teacherUser, 'tenant')
        ->get("http://{$domain}/id-cards/settings")
        ->assertForbidden();
    $this->actingAs($teacherUser, 'tenant')
        ->post("http://{$domain}/id-cards/settings/reset")
        ->assertForbidden();
});

test('admin can generate single and bulk student ID cards with barcode and CR80 print layout', function () {
    $tenant = createIdCardTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createIdCardUser('school_admin', 'admin');

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class10 = SchoolClass::create(['name' => 'Class 10', 'order' => 1, 'academic_year_id' => $year->id]);
    $class9 = SchoolClass::create(['name' => 'Class 9', 'order' => 2, 'academic_year_id' => $year->id]);
    $secA = Section::create(['class_id' => $class10->id, 'name' => 'A', 'order' => 1]);
    $secB = Section::create(['class_id' => $class9->id, 'name' => 'B', 'order' => 1]);

    $stu1 = StudentProfile::create([
        'user_id' => createIdCardUser('student', 's1')->id,
        'admission_number' => 'ADM-2026-101',
        'sr_number' => 'SR-7001',
        'first_name' => 'Aarav',
        'last_name' => 'Sharma',
        'date_of_birth' => '2011-08-14',
        'blood_group' => 'O+',
        'phone' => '9811112222',
        'academic_year_id' => $year->id,
        'class_id' => $class10->id,
        'section_id' => $secA->id,
        'status' => 'active',
        'address' => '42 Civil Lines',
        'city' => 'Jaipur',
        'state' => 'Rajasthan',
        'pincode' => '302006',
    ]);
    StudentFamilyDetail::create([
        'student_profile_id' => $stu1->id,
        'father_name' => 'Rajesh Sharma',
        'father_mobile' => '9829098290',
    ]);

    $stu2 = StudentProfile::create([
        'user_id' => createIdCardUser('student', 's2')->id,
        'admission_number' => 'ADM-2026-102',
        'first_name' => 'Diya',
        'last_name' => 'Patel',
        'date_of_birth' => '2012-03-22',
        'blood_group' => 'B+',
        'academic_year_id' => $year->id,
        'class_id' => $class9->id,
        'section_id' => $secB->id,
        'status' => 'active',
    ]);
    StudentAddress::create([
        'student_profile_id' => $stu2->id,
        'perm_house_no' => '18',
        'perm_street' => 'MG Road',
        'perm_village_city' => 'Udaipur',
        'perm_state' => 'Rajasthan',
        'perm_pincode' => '313001',
        'same_as_permanent' => true,
    ]);

    // Single student print (domain route)
    $singleRes = $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/id-cards/students/{$stu1->id}/print")
        ->assertOk()
        ->assertSee('Vidya Niketan Senior Secondary School')
        ->assertSee('Aarav Sharma')
        ->assertSee('Class 10 - A')
        ->assertSee('ADM-2026-101')
        ->assertSee('SR-7001')
        ->assertSee('O+')
        ->assertSee('14 Aug 2011')
        ->assertSee('Rajesh Sharma')
        ->assertSee('9829098290')
        ->assertSee('42 Civil Lines, Jaipur, Rajasthan, 302006')
        ->assertSee('Barcode ADM-2026-101');

    assertValidIdPrintSheet($singleRes->getContent(), 'landscape');

    // Bulk print filtered by class (path route)
    $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/id-cards/students/bulk?class_id={$class10->id}&section_id={$secA->id}")
        ->assertOk()
        ->assertSee('Aarav Sharma')
        ->assertDontSee('Diya Patel');

    // Bulk print with landscape + front-only override (A4 portrait grid)
    $bulkLandscape = $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/id-cards/students/bulk?orientation=landscape&show_back_side=0")
        ->assertOk()
        ->assertSee('Aarav Sharma')
        ->assertSee('Diya Patel')
        ->assertSee('is-landscape')
        ->assertSee('ADM-2026-101')
        ->assertDontSee('id-landscape-id-chip')
        ->assertDontSee('Card Information');

    assertValidIdPrintSheet($bulkLandscape->getContent(), 'portrait');

    // Generator index renders DataTable & white-background count badges
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/id-cards?tab=students")
        ->assertOk()
        ->assertSee('idCardStudentsTable')
        ->assertSee('badge rounded-pill bg-white text-primary');
});

test('admin can generate single and bulk staff ID cards filtered by department', function () {
    $tenant = createIdCardTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createIdCardUser('school_admin', 'admin');

    AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $scienceStaff = StaffProfile::create([
        'user_id' => createIdCardUser('teacher', 'sci')->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-201',
        'first_name' => 'Kavita',
        'last_name' => 'Nair',
        'date_of_birth' => '1988-05-10',
        'blood_group' => 'A+',
        'designation' => 'Senior Biology Teacher',
        'department' => 'Science',
        'emergency_contact_name' => 'Arjun Nair',
        'emergency_contact_phone' => '9810011223',
        'status' => 'active',
    ]);
    StaffAddress::create([
        'staff_profile_id' => $scienceStaff->id,
        'perm_house_no' => 'B-22',
        'perm_street' => 'Vaishali Nagar',
        'perm_village_city' => 'Jaipur',
        'perm_state' => 'Rajasthan',
        'perm_pincode' => '302021',
        'same_as_permanent' => true,
    ]);

    $accountsStaff = StaffProfile::create([
        'user_id' => createIdCardUser('accountant', 'acc')->id,
        'staff_type' => 'non_teaching',
        'employee_code' => 'EMP-305',
        'first_name' => 'Mahesh',
        'last_name' => 'Gupta',
        'designation' => 'Senior Accountant',
        'department' => 'Accounts',
        'phone' => '9822233445',
        'status' => 'active',
    ]);

    // Single staff print
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/id-cards/staff/{$scienceStaff->id}/print")
        ->assertOk()
        ->assertSee('Kavita Nair')
        ->assertSee('EMP-201')
        ->assertSee('Senior Biology Teacher')
        ->assertSee('Science')
        ->assertSee('A+')
        ->assertSee('9810011223')
        ->assertSee('B-22, Vaishali Nagar, Jaipur, Rajasthan, 302021')
        ->assertSee('Barcode EMP-201');

    // Bulk staff print filtered by department
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/id-cards/staff/bulk?department=Science")
        ->assertOk()
        ->assertSee('Kavita Nair')
        ->assertDontSee('Mahesh Gupta');

    // Generator index Staff tab lists departments
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/id-cards?tab=staff")
        ->assertOk()
        ->assertSee('Kavita Nair')
        ->assertSee('Mahesh Gupta')
        ->assertSee('Science')
        ->assertSee('Accounts');
});

test('school admin can configure ID card template settings and visibility toggles apply to printed cards', function () {
    $tenant = createIdCardTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createIdCardUser('school_admin', 'admin');

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['name' => 'Class 7', 'order' => 1, 'academic_year_id' => $year->id]);
    $section = Section::create(['class_id' => $class->id, 'name' => 'C', 'order' => 1]);

    $student = StudentProfile::create([
        'user_id' => createIdCardUser('student', 'cfg')->id,
        'admission_number' => 'ADM-777',
        'sr_number' => 'SR-777',
        'first_name' => 'Ishaan',
        'last_name' => 'Verma',
        'blood_group' => 'AB+',
        'date_of_birth' => '2014-01-09',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'status' => 'active',
    ]);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/id-cards/settings")
        ->assertOk()
        ->assertSee('ID Card Template Settings')
        ->assertSee('data-preview-variant="student-portrait"', false)
        ->assertSee('data-preview-variant="student-landscape"', false)
        ->assertSee('data-preview-variant="staff-portrait"', false)
        ->assertSee('data-preview-variant="staff-landscape"', false)
        ->assertSee('Reset to Defaults');

    $this->actingAs($admin, 'tenant')
        ->put("http://{$domain}/id-cards/settings", [
            'accent_color' => '#0f766e',
            'orientation' => 'landscape',
            'card_title_student' => 'SCHOLAR PASS',
            'card_title_staff' => 'FACULTY PASS',
            'valid_thru' => 'March 2027',
            'back_instructions' => 'Return to Principal Office if found.',
            'show_back_side' => '1',
            'show_logo' => '1',
            'show_school_address' => '1',
            'show_affiliation' => '1',
            'show_academic_year' => '1',
            'show_photo' => '1',
            'show_id_number' => '1',
            'show_sr_number' => '0',
            'show_class_or_designation' => '1',
            'show_blood_group' => '0',
            'show_dob' => '1',
            'show_parent_name' => '1',
            'show_emergency_contact' => '1',
            'show_address' => '1',
            'show_principal_signature' => '1',
            'show_barcode' => '1',
        ])
        ->assertRedirect();

    $tenant->refresh();
    $saved = $tenant->resolvedIdCardSettings();
    expect($saved['accent_color'])->toBe('#0f766e')
        ->and($saved['orientation'])->toBe('landscape')
        ->and($saved['show_blood_group'])->toBeFalse()
        ->and($saved['show_sr_number'])->toBeFalse();

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/id-cards/students/{$student->id}/print")
        ->assertOk()
        ->assertSee('--id-accent: #0f766e')
        ->assertSee('is-landscape')
        ->assertSee('Valid:')
        ->assertSee('March 2027')
        ->assertSee('Return to Principal Office if found.')
        ->assertDontSee('AB+')
        ->assertDontSee('SR-777');

    // Reset settings back to defaults
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/id-cards/settings/reset")
        ->assertRedirect("http://{$domain}/id-cards/settings");

    $tenant->refresh();
    $reset = $tenant->resolvedIdCardSettings();
    expect($reset['orientation'])->toBe('portrait')
        ->and($reset['show_blood_group'])->toBeTrue()
        ->and($reset['show_sr_number'])->toBeTrue()
        ->and($reset['accent_color'])->toBe('#1d4ed8');
});

test('id cards module renders Hindi localization when locale cookie is hi', function () {
    $tenant = createIdCardTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createIdCardUser('school_admin', 'admin');

    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hi')
        ->get("http://{$domain}/id-cards")
        ->assertOk()
        ->assertSee(__('id_cards.hero.title', [], 'hi'))
        ->assertSee(__('id_cards.tabs.students', [], 'hi'));

    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hi')
        ->get("http://{$domain}/id-cards/settings")
        ->assertOk()
        ->assertSee(__('id_cards.settings.reset_defaults', [], 'hi'))
        ->assertSee(__('id_cards.settings.preview_title', [], 'hi'));
});

test('student and linked parent can view their student ID cards', function () {
    $tenant = createIdCardTenant(['id_cards' => true]);
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create([
        'name' => 'Class 8',
        'order' => 1,
        'academic_year_id' => $year->id,
    ]);
    $section = Section::create([
        'class_id' => $class->id,
        'name' => 'A',
        'order' => 1,
    ]);

    $studentUser = createIdCardUser('student', 'portal-student');
    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-PORTAL-1',
        'first_name' => 'Portal',
        'last_name' => 'Student',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'status' => 'active',
    ]);

    $parentUser = createIdCardUser('parent', 'portal-parent');
    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Portal',
        'last_name' => 'Parent',
        'mobile' => '9876543210',
        'is_active' => true,
    ]);
    $parent->students()->attach($student->id, ['relationship' => 'father', 'is_primary' => true]);

    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/id-card")
        ->assertOk()
        ->assertSee('Identity Card Preview')
        ->assertSee('Print ID Card')
        ->assertSee('Portal Student')
        ->assertSee('ADM-PORTAL-1');

    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/id-card/print")
        ->assertOk()
        ->assertSee('Portal Student')
        ->assertSee('ADM-PORTAL-1');

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/id-card/{$student->id}")
        ->assertOk()
        ->assertSee('Identity Card Preview')
        ->assertSee('Print ID Card')
        ->assertSee('Portal Student')
        ->assertSee('ADM-PORTAL-1');

    $otherStudent = StudentProfile::create([
        'user_id' => createIdCardUser('student', 'portal-other')->id,
        'admission_number' => 'ADM-OTHER',
        'first_name' => 'Other',
        'last_name' => 'Student',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'status' => 'active',
    ]);

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/id-card/{$otherStudent->id}")
        ->assertForbidden();
});
