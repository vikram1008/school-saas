<?php

use App\Http\Controllers\Tenant\FeeCollectionController;
use App\Http\Controllers\Tenant\ParentController;
use App\Http\Controllers\Tenant\StudentController;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\FeeCollection;
use App\Models\FeeCollectionItem;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffPermission;
use App\Models\StudentAttendance;
use App\Models\StudentMark;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

function createLinkingTestTenant(): Tenant
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'linktest-'.uniqid(),
        'school_name' => 'Harmony Public School',
        'email' => 'harmony@school.test',
        'per_student_rate' => 20,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    return $tenant;
}

test('student details page links modules and renders fees, attendance, results, and parent links for admin', function () {
    createLinkingTestTenant();

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@harmony.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 7',
        'order' => 7,
    ]);

    $section = Section::create([
        'class_id' => $class->id,
        'name' => 'A',
        'order' => 1,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Devansh Mehta',
        'email' => 'devansh@harmony.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-701',
        'first_name' => 'Devansh',
        'last_name' => 'Mehta',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'status' => 'active',
    ]);

    $parentUser = TenantUser::create([
        'name' => 'Suresh Mehta',
        'email' => 'suresh.parent@harmony.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Suresh',
        'last_name' => 'Mehta',
        'relation' => 'father',
        'is_active' => true,
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parent->id,
        'student_profile_id' => $student->id,
        'relation' => 'father',
        'is_primary' => true,
    ]);

    $tuitionHead = FeeHead::where('name', 'Tuition Fee')->firstOrFail();
    FeeDemand::create([
        'student_profile_id' => $student->id,
        'fee_head_id' => $tuitionHead->id,
        'academic_year_id' => $year->id,
        'period_label' => 'May 2026',
        'period_start' => '2026-05-01',
        'period_end' => '2026-05-31',
        'due_date' => '2026-05-10',
        'amount_due' => 1500,
        'amount_paid' => 0,
        'balance' => 1500,
        'status' => 'pending',
    ]);

    $collection = FeeCollection::create([
        'receipt_number' => 'RCP-202604-0007',
        'student_profile_id' => $student->id,
        'collected_by' => $admin->id,
        'payment_mode' => 'cash',
        'total_amount' => 500,
        'collection_date' => '2026-04-05',
    ]);

    FeeCollectionItem::create([
        'fee_collection_id' => $collection->id,
        'fee_head_id' => $tuitionHead->id,
        'item_name' => 'Admission Fee',
        'period_label' => 'One Time',
        'amount_paid' => 500,
    ]);

    StudentAttendance::create([
        'student_profile_id' => $student->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'academic_year_id' => $year->id,
        'date' => '2026-04-06',
        'attendance_type' => 'class_wise',
        'status' => 'present',
        'marked_by' => $admin->id,
    ]);

    $exam = Exam::create([
        'academic_year_id' => $year->id,
        'name' => 'Unit Test 1',
        'exam_type' => 'unit_test',
        'start_date' => '2026-05-01',
        'end_date' => '2026-05-05',
        'is_published' => true,
    ]);

    $subject = ExamSubject::create([
        'exam_id' => $exam->id,
        'class_id' => $class->id,
        'subject_name' => 'English',
        'max_marks' => 100,
        'pass_marks' => 33,
        'sort_order' => 1,
    ]);

    StudentMark::create([
        'exam_id' => $exam->id,
        'student_profile_id' => $student->id,
        'exam_subject_id' => $subject->id,
        'marks_obtained' => 91,
        'is_absent' => false,
    ]);

    Auth::guard('tenant')->login($admin);

    $html = app(StudentController::class)->show($student)->render();

    expect($html)
        ->toContain('Module Links')
        ->toContain(route('tenant.fees.collections.create', ['student_id' => $student->id]))
        ->toContain(route('tenant.fees.collections.ledger', ['student_id' => $student->id]))
        ->toContain(e(route('tenant.attendance.reports.students.monthly', ['class_id' => $class->id, 'section_id' => $section->id])))
        ->toContain(e(route('tenant.attendance.students.index', ['class_id' => $class->id, 'section_id' => $section->id])))
        ->toContain(e(route('tenant.results.report-cards.index', ['class_id' => $class->id, 'section_id' => $section->id])))
        ->toContain(e(route('tenant.timetable.print', ['class_id' => $class->id, 'section_id' => $section->id])))
        ->toContain(route('tenant.parents.show', $parent))
        ->toContain('pane-fees')
        ->toContain('May 2026')
        ->toContain('RCP-202604-0007')
        ->toContain(route('tenant.fees.receipt', $collection))
        ->toContain('pane-attendance')
        ->toContain('100%')
        ->toContain('pane-results')
        ->toContain('Unit Test 1')
        ->toContain(route('tenant.results.report-cards.print', $student).'?exam_id='.$exam->id);

    // Bidirectional links: Parent show -> Student show & Fee ledger; Fee ledger -> Student show
    $parentHtml = app(ParentController::class)->show($parent)->render();
    expect($parentHtml)
        ->toContain(route('tenant.students.show', $student))
        ->toContain(route('tenant.fees.collections.ledger', ['student_id' => $student->id]));

    $ledgerHtml = app(FeeCollectionController::class)->studentLedger(
        Request::create('/fees/collections/ledger', 'GET', ['student_id' => $student->id])
    )->render();
    expect($ledgerHtml)->toContain(route('tenant.students.show', $student));

    $indexHtml = app(StudentController::class)->index(Request::create('/students', 'GET'))->render();
    expect($indexHtml)
        ->toContain(route('tenant.fees.collections.create', ['student_id' => $student->id]))
        ->toContain(route('tenant.fees.collections.ledger', ['student_id' => $student->id]));
});

test('student details page hides module links and overview tabs when staff lacks permissions', function () {
    createLinkingTestTenant();

    $librarian = TenantUser::create([
        'name' => 'View Only Staff',
        'email' => 'viewonly@harmony.test',
        'password' => Hash::make('password'),
        'role' => 'librarian',
        'is_active' => true,
    ]);

    StaffPermission::create([
        'user_id' => $librarian->id,
        'can_view_students' => true,
        'can_view_all_classes' => true,
        'can_manage_students' => false,
        'can_collect_fees' => false,
        'can_view_fee_reports' => false,
        'can_mark_student_attendance' => false,
        'can_view_attendance_reports' => false,
        'can_view_report_cards' => false,
        'can_view_timetable' => false,
        'can_manage_timetable' => false,
        'can_manage_library' => false,
        'can_manage_transfer_certificates' => false,
        'can_view_parents' => false,
        'can_manage_parents' => false,
        'can_approve_student_leave' => false,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Neha Verma',
        'email' => 'neha@harmony.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-702',
        'first_name' => 'Neha',
        'last_name' => 'Verma',
        'status' => 'active',
    ]);

    Auth::guard('tenant')->login($librarian);

    $html = app(StudentController::class)->show($student)->render();

    expect($html)
        ->toContain('Neha Verma')
        ->not->toContain('pane-fees')
        ->not->toContain('pane-attendance')
        ->not->toContain('pane-results')
        ->not->toContain('Collect Fee')
        ->not->toContain('Fee Ledger')
        ->not->toContain('Issue TC');
});
