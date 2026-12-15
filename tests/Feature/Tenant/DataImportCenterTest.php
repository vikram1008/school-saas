<?php

use App\Models\AcademicYear;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\ImportBatch;
use App\Models\ImportBatchRow;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffPermission;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\DataImport\DataImportManager;
use App\Services\DataImport\Handlers\FeeBalanceImportHandler;
use App\Support\LocaleManager;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    view()->share('errors', new ViewErrorBag);
});

function createImportTestTenant(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'imp-'.uniqid(),
        'school_name' => 'Vidya Niketan Academy',
        'email' => 'import-'.uniqid().'@school.test',
        'per_student_rate' => 50,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createImportTestUser(string $role, string $prefix = 'user'): TenantUser
{
    return TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' '.$prefix,
        'email' => $prefix.'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

/**
 * Build a real .xlsx UploadedFile from header + row arrays.
 *
 * @param  list<string>  $headings
 * @param  list<list<mixed>>  $rows
 */
function makeSpreadsheetUpload(array $headings, array $rows, string $filename = 'import.xlsx'): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray($headings, null, 'A1');
    if ($rows !== []) {
        $sheet->fromArray($rows, null, 'A2');
    }

    $tmpPath = tempnam(sys_get_temp_dir(), 'imp_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmpPath);
    $content = (string) file_get_contents($tmpPath);
    @unlink($tmpPath);

    return UploadedFile::fake()->createWithContent($filename, $content);
}

test('authorization restricts Data Import Center by role, staff permissions, batch ownership, and fees module', function () {
    $tenant = createImportTestTenant(['fees' => true]);
    $domain = $tenant->domains()->first()->domain;

    $admin = createImportTestUser('school_admin', 'admin');
    $teacher = createImportTestUser('teacher', 'tch');
    $accountant = createImportTestUser('accountant', 'acc');
    $student = createImportTestUser('student', 'stu');
    $parent = createImportTestUser('parent', 'par');

    // Parents and students are blocked
    foreach ([$student, $parent] as $nonStaff) {
        $this->actingAs($nonStaff, 'tenant')->get("http://{$domain}/data-import")->assertForbidden();
        $this->actingAs($nonStaff, 'tenant')->get("http://{$domain}/data-import/templates/students")->assertForbidden();
    }

    // Default teacher & accountant without import-related permissions are blocked
    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/data-import")->assertForbidden();
    $this->actingAs($accountant, 'tenant')->get("http://{$domain}/data-import")->assertForbidden();

    // Grant can_manage_students to teacher -> can access students import only
    $teacher->resolvedPermissions()->update(['can_manage_students' => true]);
    $teacher->unsetRelation('staffPermission');

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/data-import")
        ->assertSuccessful()
        ->assertSee('Students &amp; Family', false)
        ->assertDontSee('Staff Details');

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/data-import?type=staff")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/data-import/templates/staff")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/data-import/templates/fee_balances")
        ->assertForbidden();

    // Grant can_manage_fee_setup to accountant -> can access fee_balances only
    $accountant->resolvedPermissions()->update(['can_manage_fee_setup' => true]);
    $accountant->unsetRelation('staffPermission');

    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/data-import")
        ->assertSuccessful()
        ->assertSee('Opening Fee Balances')
        ->assertDontSee('Staff Details');

    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/data-import?type=students")
        ->assertForbidden();

    // Admin uploads a student batch -> teacher with can_manage_students cannot view/commit admin's batch
    $adminFile = makeSpreadsheetUpload(
        ['admission_number', 'first_name', 'last_name', 'gender'],
        [['ADM-900', 'Rohan', 'Das', 'male']]
    );

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/data-import/upload", [
            'type' => 'students',
            'file' => $adminFile,
        ])
        ->assertRedirect();

    $batch = ImportBatch::firstOrFail();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/data-import/{$batch->uuid}")
        ->assertForbidden();

    // Path-based tenancy works too for school_admin
    $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/data-import/{$batch->uuid}")
        ->assertSuccessful()
        ->assertSee('Rohan Das');

    // Disabling fees module hides & blocks fee_balances even for admin and accountant
    $disabledFeesTenant = createImportTestTenant(['fees' => false]);
    $this->actingAs($admin, 'tenant')
        ->get("/school/{$disabledFeesTenant->id}/data-import")
        ->assertSuccessful()
        ->assertDontSee('Opening Fee Balances');

    $this->actingAs($admin, 'tenant')
        ->get("/school/{$disabledFeesTenant->id}/data-import/templates/fee_balances")
        ->assertForbidden();

    $this->actingAs($accountant, 'tenant')
        ->get("/school/{$disabledFeesTenant->id}/data-import")
        ->assertForbidden();
});

test('downloadable Excel templates exist for all three import types with instructions sheet', function () {
    $tenant = createImportTestTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createImportTestUser('school_admin', 'admin');

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 5', 'order' => 5]);
    Section::create(['class_id' => $class->id, 'name' => 'A', 'order' => 1]);

    foreach (['students', 'staff', 'fee_balances'] as $type) {
        $response = $this->actingAs($admin, 'tenant')
            ->get("http://{$domain}/data-import/templates/{$type}");

        $response->assertSuccessful();
        $filePath = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($filePath);

        expect($spreadsheet->getSheetCount())->toBe(2)
            ->and($spreadsheet->getSheet(1)->getTitle())->toBe('Instructions & Values');
    }
});

test('students 3-step import stages preview, detects collisions and errors, supports fix/skip/update, and commits atomically', function () {
    $tenant = createImportTestTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createImportTestUser('school_admin', 'admin');

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class5 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 5', 'order' => 5]);
    $secA = Section::create(['class_id' => $class5->id, 'name' => 'A', 'order' => 1]);
    $secB = Section::create(['class_id' => $class5->id, 'name' => 'B', 'order' => 2]);

    // Pre-existing student ADM-100
    $existingUser = TenantUser::create([
        'name' => 'Old Name',
        'login_id' => 'ST-ON26-ABCD',
        'email' => null,
        'password' => Hash::make('secret'),
        'role' => 'student',
        'is_active' => true,
    ]);
    $existingStudent = StudentProfile::create([
        'user_id' => $existingUser->id,
        'admission_number' => 'ADM-100',
        'first_name' => 'Old',
        'last_name' => 'Student',
        'gender' => 'male',
        'phone' => '9876500001',
        'email' => 'family.shared@example.com',
        'academic_year_id' => $year->id,
        'class_id' => $class5->id,
        'section_id' => $secA->id,
        'status' => 'active',
    ]);

    $headings = [
        'admission_number', 'first_name', 'last_name', 'gender', 'date_of_birth',
        'class', 'section', 'phone', 'contact_email', 'father_name', 'father_mobile',
    ];

    $uploadFile = makeSpreadsheetUpload($headings, [
        // Row 2: Valid new student
        ['ADM-201', 'Aarav', 'Mehta', 'male', '10/05/2015', 'Class 5', 'A', '9811111111', 'aarav@example.com', 'Ramesh Mehta', '9811111110'],
        // Row 3: Collision matching ADM-100 (admission_number)
        ['ADM-100', 'Updated', 'Student', 'male', '15/06/2015', 'Class 5', 'B', '9876500001', 'family.shared@example.com', 'Mahesh Student', '9876500099'],
        // Row 4: Contact collision only (new admission_number, shares contact_email with ADM-100)
        ['ADM-202', 'Sibling', 'Student', 'female', '12/09/2017', 'Class 5', 'A', '9822222222', 'family.shared@example.com', 'Mahesh Student', '9876500099'],
        // Row 5: Intra-file duplicate admission_number (ADM-201)
        ['ADM-201', 'Duplicate', 'InFile', 'male', '01/01/2015', 'Class 5', 'A', '9833333333', 'dup@example.com', 'Dev Father', '9833333330'],
        // Row 6: Validation error (missing first_name, invalid gender, unknown class)
        ['ADM-203', '', 'Broken', 'unknown', '20/02/2015', 'Class 99', 'A', '9844444444', 'broken@example.com', '', ''],
    ], 'students-batch.xlsx');

    // Step 1: Upload & Stage (must NOT insert students yet)
    $uploadResponse = $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/data-import/upload", [
            'type' => 'students',
            'file' => $uploadFile,
        ]);

    $batch = ImportBatch::firstOrFail();
    $uploadResponse->assertRedirect("http://{$domain}/data-import/{$batch->uuid}");

    expect(StudentProfile::count())->toBe(1)
        ->and($batch->status)->toBe(ImportBatch::STATUS_STAGED)
        ->and($batch->total_rows)->toBe(5)
        ->and($batch->valid_rows)->toBe(1)
        ->and($batch->collision_rows)->toBe(3)
        ->and($batch->error_rows)->toBe(1);

    // Preview page displays statuses, details, and scrollable Fix modal with all fields
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/data-import/{$batch->uuid}")
        ->assertSuccessful()
        ->assertSee('Aarav Mehta')
        ->assertSee('Old Student (ADM-100')
        ->assertSee('Duplicate Admission No')
        ->assertSee('First name is required.')
        ->assertSee('id="fixRowForm" action="#" class="modal-content"', false)
        ->assertSee('overflow-y: auto', false)
        ->assertSee('id="fix_field_father_name"', false)
        ->assertSee('id="fix_field_pincode"', false);

    $row2 = $batch->rows()->where('row_number', 2)->firstOrFail();
    $row3 = $batch->rows()->where('row_number', 3)->firstOrFail();
    $row4 = $batch->rows()->where('row_number', 4)->firstOrFail();
    $row5 = $batch->rows()->where('row_number', 5)->firstOrFail();
    $row6 = $batch->rows()->where('row_number', 6)->firstOrFail();

    expect($row2->validation_status)->toBe(ImportBatchRow::VALIDATION_VALID)
        ->and($row3->validation_status)->toBe(ImportBatchRow::VALIDATION_COLLISION)
        ->and($row3->can_update)->toBeTrue()
        ->and($row4->validation_status)->toBe(ImportBatchRow::VALIDATION_COLLISION)
        ->and($row4->can_create_on_collision)->toBeTrue()
        ->and($row5->validation_status)->toBe(ImportBatchRow::VALIDATION_COLLISION)
        ->and($row5->can_update)->toBeFalse()
        ->and($row6->validation_status)->toBe(ImportBatchRow::VALIDATION_ERROR);

    // Inline Fix: repair Row 5's duplicate admission number so it becomes valid, while leaving Row 6 as an excluded error for error report verification
    $this->actingAs($admin, 'tenant')
        ->patch("http://{$domain}/data-import/{$batch->uuid}/rows/{$row5->id}", [
            'fields' => array_merge($row5->normalized_data, [
                'admission_number' => 'ADM-205',
            ]),
        ])
        ->assertRedirect();

    $row5->refresh();
    $batch->refresh();

    expect($row5->validation_status)->toBe(ImportBatchRow::VALIDATION_VALID)
        ->and($row5->resolution)->toBe(ImportBatchRow::RESOLUTION_CREATE)
        ->and($batch->valid_rows)->toBe(2)
        ->and($batch->collision_rows)->toBe(2)
        ->and($batch->error_rows)->toBe(1);

    // Resolution handling: update Row 3 (existing ADM-100), allow create for Row 4 (sibling sharing contact), keep Row 6 excluded
    $this->actingAs($admin, 'tenant')
        ->patch("http://{$domain}/data-import/{$batch->uuid}/resolutions", [
            'resolutions' => [
                $row3->id => ImportBatchRow::RESOLUTION_UPDATE,
                $row4->id => ImportBatchRow::RESOLUTION_CREATE,
            ],
        ])
        ->assertRedirect();

    // Commit inside DB transaction
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/data-import/{$batch->uuid}/commit")
        ->assertRedirect("http://{$domain}/data-import/{$batch->uuid}");

    $batch->refresh();
    expect($batch->status)->toBe(ImportBatch::STATUS_COMPLETED)
        ->and($batch->created_count)->toBe(3) // Row 2, Row 4, Row 5
        ->and($batch->updated_count)->toBe(1) // Row 3
        ->and($batch->skipped_count)->toBe(0)
        ->and($batch->excluded_count)->toBe(1); // Row 6

    // Verify DB records
    $existingStudent->refresh();
    expect($existingStudent->first_name)->toBe('Updated')
        ->and($existingStudent->section_id)->toBe($secB->id)
        ->and($existingStudent->user->login_id)->toBe('ST-ON26-ABCD');

    $newStudent = StudentProfile::with(['user', 'familyDetail', 'parents'])->where('admission_number', 'ADM-201')->firstOrFail();
    expect($newStudent->user->login_id)->toStartWith('ST-AM')
        ->and($newStudent->user->email)->toBeNull()
        ->and($newStudent->class_id)->toBe($class5->id)
        ->and($newStudent->familyDetail?->father_name)->toBe('Ramesh Mehta')
        ->and($newStudent->parents)->toHaveCount(1);

    // Summary page + downloadable issue report
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/data-import/{$batch->uuid}")
        ->assertSuccessful()
        ->assertSee('Generated Portal Credentials')
        ->assertSee($newStudent->user->login_id)
        ->assertSee('Download Error / Skipped Report');

    $reportResponse = $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/data-import/{$batch->uuid}/report?scope=issues");
    $reportResponse->assertSuccessful();

    $reportSheet = IOFactory::load($reportResponse->baseResponse->getFile()->getPathname())->getSheet(0);
    $reportRows = $reportSheet->toArray();
    // Header + Row 3 (collision updated) / Row 4 (collision created) / Row 6 (excluded error) -> at least Row 6 is present
    $flatReport = json_encode($reportRows);
    expect($flatReport)->toContain('ADM-203')
        ->and($flatReport)->toContain('First name is required.');
});

test('students import skip resolution leaves colliding existing student untouched', function () {
    $tenant = createImportTestTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createImportTestUser('school_admin', 'admin');

    $user = TenantUser::create([
        'name' => 'Keep Me',
        'login_id' => 'ST-KM26-2345',
        'password' => Hash::make('secret'),
        'role' => 'student',
        'is_active' => true,
    ]);
    $existing = StudentProfile::create([
        'user_id' => $user->id,
        'admission_number' => 'ADM-KEEP',
        'first_name' => 'Keep',
        'last_name' => 'Original',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $file = makeSpreadsheetUpload(
        ['admission_number', 'first_name', 'last_name', 'gender'],
        [
            ['ADM-KEEP', 'Overwrite', 'Attempt', 'female'],
            ['ADM-NEW1', 'Fresh', 'Student', 'male'],
        ]
    );

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/data-import/upload", ['type' => 'students', 'file' => $file])
        ->assertRedirect();

    $batch = ImportBatch::firstOrFail();

    // Bulk skip all collisions, then commit
    $this->actingAs($admin, 'tenant')
        ->patch("http://{$domain}/data-import/{$batch->uuid}/resolutions", ['bulk_action' => 'skip_collisions'])
        ->assertRedirect();

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/data-import/{$batch->uuid}/commit")
        ->assertRedirect();

    $batch->refresh();
    $existing->refresh();

    expect($batch->created_count)->toBe(1)
        ->and($batch->skipped_count)->toBe(1)
        ->and($existing->first_name)->toBe('Keep')
        ->and($existing->last_name)->toBe('Original')
        ->and(StudentProfile::where('admission_number', 'ADM-NEW1')->exists())->toBeTrue();
});

test('staff import detects employee_code and email collisions, handles skip vs update, and creates login credentials', function () {
    $tenant = createImportTestTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createImportTestUser('school_admin', 'admin');

    $existingUser = TenantUser::create([
        'name' => 'Anita Verma',
        'email' => 'anita@school.test',
        'password' => Hash::make('EMP-001'),
        'role' => 'teacher',
        'is_active' => true,
    ]);
    $existingStaff = StaffProfile::create([
        'user_id' => $existingUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-001',
        'first_name' => 'Anita',
        'last_name' => 'Verma',
        'gender' => 'female',
        'designation' => 'PRT',
        'phone' => '9876543210',
        'email' => 'anita@school.test',
        'status' => 'active',
    ]);

    $otherUser = TenantUser::create([
        'name' => 'Existing Other',
        'email' => 'taken@school.test',
        'password' => Hash::make('secret'),
        'role' => 'accountant',
        'is_active' => true,
    ]);

    $file = makeSpreadsheetUpload(
        ['employee_code', 'first_name', 'last_name', 'staff_type', 'role', 'designation', 'gender', 'email', 'login_id', 'password', 'pan_number'],
        [
            // Row 2: New valid staff with explicit login_id & password
            ['EMP-002', 'Vikram', 'Singh', 'non_teaching', 'accountant', 'Senior Accountant', 'male', 'vikram.acc@school.test', 'STF_VIKRAM', 'Secret99', 'ABCDE1234F'],
            // Row 3: Collision on EMP-001 (updatable)
            ['EMP-001', 'Anita', 'Verma', 'teaching', 'teacher', 'PGT Physics', 'female', 'anita@school.test', '', '', ''],
            // Row 4: Cross-record email conflict (new employee_code EMP-003, email already belongs to $otherUser)
            ['EMP-003', 'Conflict', 'Email', 'teaching', 'teacher', 'TGT', 'male', 'taken@school.test', '', '', ''],
            // Row 5: Invalid PAN & short password
            ['EMP-004', 'Bad', 'Data', 'teaching', 'teacher', 'PRT', 'male', 'bad@school.test', '', '123', 'INVALIDPAN'],
        ],
        'staff.xlsx'
    );

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/data-import/upload", ['type' => 'staff', 'file' => $file])
        ->assertRedirect();

    $batch = ImportBatch::firstOrFail();

    expect($batch->valid_rows)->toBe(1)
        ->and($batch->collision_rows)->toBe(2)
        ->and($batch->error_rows)->toBe(1);

    $row3 = $batch->rows()->where('row_number', 3)->firstOrFail();
    $row4 = $batch->rows()->where('row_number', 4)->firstOrFail();
    expect($row3->can_update)->toBeTrue()
        ->and($row4->can_update)->toBeFalse();

    // Choose Update Existing on Row 3, keep Row 4 skipped and Row 5 excluded
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/data-import/{$batch->uuid}/commit", [
            'resolutions' => [
                $row3->id => ImportBatchRow::RESOLUTION_UPDATE,
            ],
        ])
        ->assertRedirect();

    $batch->refresh();
    $existingStaff->refresh();

    expect($batch->created_count)->toBe(1)
        ->and($batch->updated_count)->toBe(1)
        ->and($batch->skipped_count)->toBe(1)
        ->and($batch->excluded_count)->toBe(1)
        ->and($existingStaff->designation)->toBe('PGT Physics');

    $createdStaff = StaffProfile::with('user')->where('employee_code', 'EMP-002')->firstOrFail();
    expect($createdStaff->user->role)->toBe('accountant')
        ->and($createdStaff->user->login_id)->toBe('STF_VIKRAM')
        ->and(Hash::check('Secret99', $createdStaff->user->password))->toBeTrue()
        ->and(StaffPermission::where('user_id', $createdStaff->user_id)->exists())->toBeTrue();

    // Verify new staff can log in via employee_code
    $this->post("http://{$domain}/staff/login", [
        'login' => 'EMP-002',
        'password' => 'Secret99',
    ])->assertRedirect("http://{$domain}/staff-dashboard");
});

test('fee balances import matches student by admission_number + academic year + fee head and handles skip vs update', function () {
    $tenant = createImportTestTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createImportTestUser('school_admin', 'admin');

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $tuitionHead = FeeHead::where('name', 'Tuition Fee')->firstOrFail();
    $transportHead = FeeHead::where('name', 'Transport Fee')->firstOrFail();

    $u1 = createImportTestUser('student', 's1');
    $s1 = StudentProfile::create([
        'user_id' => $u1->id,
        'admission_number' => 'ADM-F1',
        'first_name' => 'Kabir',
        'last_name' => 'Jain',
        'gender' => 'male',
        'academic_year_id' => $year->id,
        'status' => 'active',
    ]);

    $u2 = createImportTestUser('student', 's2');
    $s2 = StudentProfile::create([
        'user_id' => $u2->id,
        'admission_number' => 'ADM-F2',
        'first_name' => 'Neha',
        'last_name' => 'Rao',
        'gender' => 'female',
        'academic_year_id' => $year->id,
        'status' => 'active',
    ]);

    // Existing fee demand for s2 in 2026-2027 + Tuition Fee
    $existingDemand = FeeDemand::create([
        'student_profile_id' => $s2->id,
        'fee_head_id' => $tuitionHead->id,
        'academic_year_id' => $year->id,
        'period_label' => 'Opening Balance (2026-2027)',
        'period_start' => '2026-04-01',
        'period_end' => '2027-03-31',
        'due_date' => '2026-04-10',
        'amount_due' => 8000,
        'amount_paid' => 1000,
        'balance' => 7000,
        'fine_amount' => 0,
        'status' => 'partial',
    ]);

    $file = makeSpreadsheetUpload(
        ['admission_number', 'academic_year', 'fee_head', 'amount_due', 'amount_paid', 'due_date'],
        [
            // Row 2: New valid opening balance
            ['ADM-F1', '2026-2027', 'Transport Fee', '6000', '1500', now()->addDays(15)->format('d/m/Y')],
            // Row 3: Collides with $existingDemand for ADM-F2 + 2026-2027 + Tuition Fee
            ['ADM-F2', '2026-2027', 'Tuition Fee', '10000', '2500', now()->addDays(15)->format('d/m/Y')],
            // Row 4: Validation error (missing student + unknown fee head)
            ['ADM-MISSING', '2026-2027', 'Unknown Head', '3000', '0', now()->addDays(15)->format('d/m/Y')],
        ],
        'fee-balances.xlsx'
    );

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/data-import/upload", ['type' => 'fee_balances', 'file' => $file])
        ->assertRedirect();

    $batch = ImportBatch::firstOrFail();
    expect($batch->valid_rows)->toBe(1)
        ->and($batch->collision_rows)->toBe(1)
        ->and($batch->error_rows)->toBe(1);

    $row3 = $batch->rows()->where('row_number', 3)->firstOrFail();
    expect($row3->can_update)->toBeTrue()
        ->and($row3->matched_model_id)->toBe($existingDemand->id);

    // Update existing demand on Row 3
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/data-import/{$batch->uuid}/commit", [
            'resolutions' => [
                $row3->id => ImportBatchRow::RESOLUTION_UPDATE,
            ],
        ])
        ->assertRedirect();

    $batch->refresh();
    $existingDemand->refresh();

    expect($batch->created_count)->toBe(1)
        ->and($batch->updated_count)->toBe(1)
        ->and($batch->excluded_count)->toBe(1)
        ->and((float) $existingDemand->amount_due)->toBe(10000.0)
        ->and((float) $existingDemand->amount_paid)->toBe(2500.0)
        ->and((float) $existingDemand->balance)->toBe(7500.0)
        ->and($existingDemand->status)->toBe('partial');

    $newDemand = FeeDemand::where('student_profile_id', $s1->id)
        ->where('fee_head_id', $transportHead->id)
        ->firstOrFail();
    expect((float) $newDemand->amount_due)->toBe(6000.0)
        ->and((float) $newDemand->amount_paid)->toBe(1500.0)
        ->and((float) $newDemand->balance)->toBe(4500.0);

    // Also verify skip resolution on colliding fee balance preserves existing demand untouched
    $skipFile = makeSpreadsheetUpload(
        ['admission_number', 'academic_year', 'fee_head', 'amount_due', 'amount_paid'],
        [
            ['ADM-F2', '2026-2027', 'Tuition Fee', '99999', '0'],
        ],
        'fee-skip.xlsx'
    );
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/data-import/upload", ['type' => 'fee_balances', 'file' => $skipFile])
        ->assertRedirect();

    $skipBatch = ImportBatch::latest('id')->firstOrFail();
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/data-import/{$skipBatch->uuid}/commit")
        ->assertRedirect();

    $skipBatch->refresh();
    $existingDemand->refresh();
    expect($skipBatch->skipped_count)->toBe(1)
        ->and((float) $existingDemand->amount_due)->toBe(10000.0)
        ->and((float) $existingDemand->balance)->toBe(7500.0);
});

test('uploading a mismatched template or invalid file returns clean validation errors without staging', function () {
    $tenant = createImportTestTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createImportTestUser('school_admin', 'admin');

    // Upload a Staff spreadsheet into Students import
    $wrongFile = makeSpreadsheetUpload(
        ['employee_code', 'staff_type', 'designation'],
        [['EMP-999', 'teaching', 'PRT']],
        'wrong-template.xlsx'
    );

    $this->actingAs($admin, 'tenant')
        ->from("http://{$domain}/data-import?type=students")
        ->post("http://{$domain}/data-import/upload", [
            'type' => 'students',
            'file' => $wrongFile,
        ])
        ->assertRedirect("http://{$domain}/data-import?type=students")
        ->assertSessionHasErrors('file');

    expect(ImportBatch::count())->toBe(0);
});

test('commit rolls back all writes inside the DB transaction if an unexpected error occurs mid-batch', function () {
    $tenant = createImportTestTenant();
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    $admin = createImportTestUser('school_admin', 'admin');

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $u1 = createImportTestUser('student', 's1');
    StudentProfile::create([
        'user_id' => $u1->id,
        'admission_number' => 'ADM-TX1',
        'first_name' => 'Tx',
        'last_name' => 'One',
        'gender' => 'male',
        'academic_year_id' => $year->id,
        'status' => 'active',
    ]);
    $u2 = createImportTestUser('student', 's2');
    StudentProfile::create([
        'user_id' => $u2->id,
        'admission_number' => 'ADM-TX2',
        'first_name' => 'Tx',
        'last_name' => 'Two',
        'gender' => 'female',
        'academic_year_id' => $year->id,
        'status' => 'active',
    ]);

    $file = makeSpreadsheetUpload(
        ['admission_number', 'academic_year', 'fee_head', 'amount_due'],
        [
            ['ADM-TX1', '2026-2027', 'Tuition Fee', '5000'],
            ['ADM-TX2', '2026-2027', 'Exam Fee', '1500'],
        ]
    );

    $manager = app(DataImportManager::class);
    $batch = $manager->stageUpload($admin, ImportBatch::TYPE_FEE_BALANCES, $file);

    // Force an exception on the second row during commit
    $partialMock = Mockery::mock(FeeBalanceImportHandler::class)->makePartial();
    $callCount = 0;
    $partialMock->shouldReceive('commitRow')
        ->twice()
        ->andReturnUsing(function (ImportBatchRow $row, array $options) use (&$callCount) {
            $callCount++;
            if ($callCount === 2) {
                throw new RuntimeException('Simulated DB failure on row 2');
            }

            return app(FeeBalanceImportHandler::class)->commitRow($row, $options);
        });
    app()->instance(FeeBalanceImportHandler::class, $partialMock);

    $freshManager = app(DataImportManager::class);

    expect(fn () => $freshManager->commitBatch($batch))
        ->toThrow(RuntimeException::class, 'Simulated DB failure on row 2');

    // First row write must be completely rolled back and batch must remain staged
    expect(FeeDemand::count())->toBe(0)
        ->and($batch->fresh()->status)->toBe(ImportBatch::STATUS_STAGED);
});

test('Data Import Center renders cleanly in English, Hindi, and Devanagari Hinglish', function (string $locale, string $expectedTitle) {
    $tenant = createImportTestTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createImportTestUser('school_admin', 'admin');

    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, $locale)
        ->get("http://{$domain}/data-import")
        ->assertSuccessful()
        ->assertSee($expectedTitle);
})->with([
    'english' => ['en', 'Data Import Center'],
    'hindi' => ['hi', 'डेटा आयात केंद्र'],
    'hinglish' => ['hinglish', 'डेटा इम्पोर्ट सेंटर'],
]);

test('ImportBatch aggregate and count queries omit order by clauses for MySQL/MariaDB strict mode compatibility', function () {
    $tenant = createImportTestTenant();
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    $admin = createImportTestUser('school_admin', 'admin');
    $domain = $tenant->domains()->first()->domain;

    $file = makeSpreadsheetUpload(
        ['admission_number', 'academic_year', 'fee_head', 'amount_due'],
        [
            ['ADM-MISSING', '2026-2027', 'Tuition Fee', '5000'],
        ]
    );

    $batch = app(DataImportManager::class)->stageUpload($admin, ImportBatch::TYPE_FEE_BALANCES, $file);
    $conn = DB::connection('tenant');
    $conn->flushQueryLog();
    $conn->enableQueryLog();

    $batch->recalculateCounts();
    $batch->resolutionBreakdown();
    $batch->hasIssueReportRows();

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/data-import/{$batch->uuid}")
        ->assertSuccessful();

    $aggregateQueries = collect($conn->getQueryLog())
        ->pluck('query')
        ->filter(fn (string $sql): bool => str_contains($sql, 'import_batch_rows')
            && (str_contains($sql, 'count(') || str_contains($sql, 'sum(') || str_contains($sql, 'group by') || str_contains($sql, 'exists (')))
        ->values();

    expect($aggregateQueries)->not->toBeEmpty();
    foreach ($aggregateQueries as $sql) {
        expect(strtolower($sql))->not->toContain('order by');
    }
});

test('preview and summary support server-side DataTables pagination, filtering, search, and JSON Fix revalidation', function () {
    $tenant = createImportTestTenant();
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    $domain = $tenant->domains()->first()->domain;
    $admin = createImportTestUser('school_admin', 'admin');

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 4',
        'order' => 4,
    ]);
    Section::create(['class_id' => $class->id, 'name' => 'A']);

    $rows = [];
    for ($i = 1; $i <= 12; $i++) {
        $rows[] = ["ADM-DT-{$i}", 'Student', "User{$i}", 'male', 'Class 4', 'A'];
    }
    // Row 14 (excel #14): invalid empty first_name
    $rows[] = ['ADM-DT-ERR', '', 'Broken', 'male', 'Class 4', 'A'];

    $file = makeSpreadsheetUpload(
        ['admission_number', 'first_name', 'last_name', 'gender', 'class', 'section'],
        $rows
    );

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/data-import/upload", ['type' => 'students', 'file' => $file])
        ->assertRedirect();

    $batch = ImportBatch::firstOrFail();

    // Server-side DataTable request capped at page length 10, sorted & filtered
    $dtRes = $this->actingAs($admin, 'tenant')
        ->getJson("http://{$domain}/data-import/{$batch->uuid}?draw=2&start=0&length=10&status=valid");

    $dtRes->assertSuccessful()
        ->assertJsonPath('draw', 2)
        ->assertJsonPath('recordsTotal', 13)
        ->assertJsonPath('recordsFiltered', 12)
        ->assertJsonPath('meta.error_rows', 1)
        ->assertJsonCount(10, 'data');

    // Oversized length request is safely capped server-side at 100
    $this->actingAs($admin, 'tenant')
        ->getJson("http://{$domain}/data-import/{$batch->uuid}?draw=3&start=0&length=5000")
        ->assertSuccessful()
        ->assertJsonCount(13, 'data');

    // DataTable search isolates exact error row
    $errRow = $batch->rows()->where('validation_status', ImportBatchRow::VALIDATION_ERROR)->firstOrFail();
    $this->actingAs($admin, 'tenant')
        ->getJson("http://{$domain}/data-import/{$batch->uuid}?draw=4&status=error&search[value]=ADM-DT-ERR")
        ->assertSuccessful()
        ->assertJsonPath('recordsFiltered', 1)
        ->assertJsonPath('data.0.id', $errRow->id);

    // Fix via JSON endpoint preserves SPA workflow without page reload
    $fixJson = $this->actingAs($admin, 'tenant')
        ->patchJson("http://{$domain}/data-import/{$batch->uuid}/rows/{$errRow->id}", [
            'fields' => [
                'admission_number' => 'ADM-DT-ERR',
                'first_name' => 'Fixed',
                'last_name' => 'Broken',
                'gender' => 'male',
                'class' => 'Class 4',
                'section' => 'A',
            ],
        ]);

    $fixJson->assertSuccessful()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('row.validation_status', ImportBatchRow::VALIDATION_VALID)
        ->assertJsonPath('batch.valid_rows', 13)
        ->assertJsonPath('batch.error_rows', 0);

    // Non-AJAX initial view renders only first page (25 max), with DataTables scripts mounted
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/data-import/{$batch->uuid}")
        ->assertSuccessful()
        ->assertSee('id="importPreviewTable"', false);
});

test('heavy batches execute safely across progressive atomic DB chunks and stay idempotent', function () {
    $tenant = createImportTestTenant();
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    $domain = $tenant->domains()->first()->domain;
    $admin = createImportTestUser('school_admin', 'admin');

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 6',
        'order' => 6,
    ]);
    Section::create(['class_id' => $class->id, 'name' => 'A']);

    // Pre-existing student triggers collision skip
    $existingUser = createImportTestUser('student', 'old6');
    StudentProfile::create([
        'user_id' => $existingUser->id,
        'admission_number' => 'ADM-CHK-EXIST',
        'first_name' => 'Existing',
        'last_name' => 'Student',
        'gender' => 'male',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'status' => 'active',
    ]);

    $rows = [];
    for ($i = 1; $i <= 10; $i++) {
        $rows[] = ["ADM-CHK-{$i}", "Chunked{$i}", 'Student', 'male', 'Class 6', 'A'];
    }
    $rows[] = ['ADM-CHK-EXIST', 'Dup', 'Student', 'male', 'Class 6', 'A'];
    $rows[] = ['ADM-CHK-BAD', '', 'NoName', 'male', 'Class 6', 'A'];

    $file = makeSpreadsheetUpload(
        ['admission_number', 'first_name', 'last_name', 'gender', 'class', 'section'],
        $rows
    );

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/data-import/upload", ['type' => 'students', 'file' => $file])
        ->assertRedirect();

    $batch = ImportBatch::firstOrFail();

    // Chunk 1 (size 5): prepares skipped/excluded once, creates first 5 students
    $c1 = $this->actingAs($admin, 'tenant')
        ->postJson("http://{$domain}/data-import/{$batch->uuid}/commit-chunk", ['chunk_size' => 5]);

    $c1->assertSuccessful()
        ->assertJsonPath('done', false)
        ->assertJsonPath('processed_in_chunk', 5)
        ->assertJsonPath('total_committable', 10)
        ->assertJsonPath('processed_committable', 5)
        ->assertJsonPath('remaining_committable', 5)
        ->assertJsonPath('created_count', 5)
        ->assertJsonPath('skipped_count', 1)
        ->assertJsonPath('excluded_count', 1)
        ->assertJsonPath('progress_percent', 50);

    expect(StudentProfile::count())->toBe(6); // 1 existing + 5 committed

    // Once chunked commit starts, editing or discarding the in-progress batch is blocked safely
    $firstRow = $batch->rows()->firstOrFail();
    $this->actingAs($admin, 'tenant')
        ->patchJson("http://{$domain}/data-import/{$batch->uuid}/rows/{$firstRow->id}", [
            'fields' => ['first_name' => 'Tampered'],
        ])
        ->assertStatus(422);

    $this->actingAs($admin, 'tenant')
        ->delete("http://{$domain}/data-import/{$batch->uuid}")
        ->assertSessionHasErrors('batch');

    // Chunk 2 (size 5): commits remaining 5 students and finalizes batch
    $c2 = $this->actingAs($admin, 'tenant')
        ->postJson("http://{$domain}/data-import/{$batch->uuid}/commit-chunk", ['chunk_size' => 5]);

    $c2->assertSuccessful()
        ->assertJsonPath('done', true)
        ->assertJsonPath('processed_in_chunk', 5)
        ->assertJsonPath('processed_committable', 10)
        ->assertJsonPath('remaining_committable', 0)
        ->assertJsonPath('created_count', 10)
        ->assertJsonPath('progress_percent', 100);

    $batch->refresh();
    expect($batch->status)->toBe(ImportBatch::STATUS_COMPLETED)
        ->and($batch->created_count)->toBe(10)
        ->and($batch->skipped_count)->toBe(1)
        ->and($batch->excluded_count)->toBe(1)
        ->and(StudentProfile::count())->toBe(11)
        ->and(count($batch->summary['created_credentials'] ?? []))->toBe(10);

    // Re-calling commit-chunk on an already completed batch stays idempotent
    $this->actingAs($admin, 'tenant')
        ->postJson("http://{$domain}/data-import/{$batch->uuid}/commit-chunk", ['chunk_size' => 5])
        ->assertSuccessful()
        ->assertJsonPath('done', true)
        ->assertJsonPath('processed_in_chunk', 0);

    expect(StudentProfile::count())->toBe(11);

    // Summary server-side DataTable endpoint works for executed outcomes
    $this->actingAs($admin, 'tenant')
        ->getJson("http://{$domain}/data-import/{$batch->uuid}?draw=1&status=created&length=5")
        ->assertSuccessful()
        ->assertJsonPath('recordsTotal', 12)
        ->assertJsonPath('recordsFiltered', 10)
        ->assertJsonCount(5, 'data');

    // Full Excel report includes generated credentials columns
    $fullReport = $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/data-import/{$batch->uuid}/report?scope=all");
    $fullReport->assertSuccessful();
    $sheetRows = IOFactory::load($fullReport->baseResponse->getFile()->getPathname())->getSheet(0)->toArray();
    expect($sheetRows[0])->toContain('generated_login_id', 'initial_password');
});
