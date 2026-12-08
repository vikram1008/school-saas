<?php

use App\Http\Controllers\Tenant\LeaveController;
use App\Http\Controllers\Tenant\ParentPortalController;
use App\Models\AcademicYear;
use App\Models\BookIssue;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\FeeCollection;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\LibraryBook;
use App\Models\LibraryMember;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffProfile;
use App\Models\StudentMark;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Models\TimetableSlot;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    view()->share('errors', new ViewErrorBag);
});

function createParentPortalTenant(array $moduleOverrides = []): Tenant
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'pp-'.uniqid(),
        'school_name' => 'Sunrise Public School',
        'email' => 'pp-'.uniqid().'@school.test',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => array_merge(ModuleRegistry::defaults(), $moduleOverrides),
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

test('parent can view fee receipt for their own child', function () {
    $parentUser = TenantUser::create([
        'name' => 'Parent User',
        'email' => 'parent@school.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Rajesh',
        'last_name' => 'Sharma',
        'relation' => 'father',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Aarav Sharma',
        'email' => 'aarav@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-PP-001',
        'first_name' => 'Aarav',
        'last_name' => 'Sharma',
        'status' => 'active',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parent->id,
        'student_profile_id' => $student->id,
        'relation' => 'father',
        'is_primary' => true,
    ]);

    $collection = FeeCollection::create([
        'receipt_number' => FeeCollection::generateReceiptNumber(),
        'student_profile_id' => $student->id,
        'collected_by' => $parentUser->id,
        'payment_mode' => 'cash',
        'total_amount' => 1500.00,
        'collection_date' => now()->toDateString(),
    ]);

    Auth::guard('tenant')->login($parentUser);

    $controller = app(ParentPortalController::class);
    $view = $controller->childFeeReceipt($student->id, $collection);
    $html = $view->render();

    expect($view->name())->toBe('tenant.fees.collections.receipt')
        ->and($view->getData()['feeCollection']->id)->toBe($collection->id)
        ->and($html)->toContain($collection->receipt_number)
        ->and($html)->toContain('Rupees One Thousand Five Hundred Only')
        ->and($html)->toContain('Back to Fees')
        ->and($html)->not->toContain('Collect More');
});

test('parent cannot view fee receipt belonging to another student', function () {
    $parentUser = TenantUser::create([
        'name' => 'Parent User',
        'email' => 'parent2@school.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Suresh',
        'last_name' => 'Verma',
        'relation' => 'father',
        'is_active' => true,
    ]);

    $ownStudentUser = TenantUser::create([
        'name' => 'Own Student',
        'email' => 'own@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $ownStudent = StudentProfile::create([
        'user_id' => $ownStudentUser->id,
        'admission_number' => 'ADM-PP-002',
        'first_name' => 'Own',
        'last_name' => 'Student',
        'status' => 'active',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parent->id,
        'student_profile_id' => $ownStudent->id,
        'relation' => 'father',
        'is_primary' => true,
    ]);

    $otherStudentUser = TenantUser::create([
        'name' => 'Other Student',
        'email' => 'other@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $otherStudent = StudentProfile::create([
        'user_id' => $otherStudentUser->id,
        'admission_number' => 'ADM-PP-003',
        'first_name' => 'Other',
        'last_name' => 'Student',
        'status' => 'active',
    ]);

    $otherCollection = FeeCollection::create([
        'receipt_number' => FeeCollection::generateReceiptNumber(),
        'student_profile_id' => $otherStudent->id,
        'collected_by' => $parentUser->id,
        'payment_mode' => 'upi',
        'total_amount' => 2000.00,
        'collection_date' => now()->toDateString(),
    ]);

    Auth::guard('tenant')->login($parentUser);

    $controller = app(ParentPortalController::class);

    expect(fn () => $controller->childFeeReceipt($ownStudent->id, $otherCollection))
        ->toThrow(HttpException::class);

    expect(fn () => $controller->childFeeReceipt($otherStudent->id, $otherCollection))
        ->toThrow(HttpException::class);
});

test('parent can apply for child leave and applicantName resolves correctly', function () {
    $parentUser = TenantUser::create([
        'name' => 'Parent Leave User',
        'email' => 'parent-leave@school.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Anita',
        'last_name' => 'Gupta',
        'relation' => 'mother',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Rohan Gupta',
        'email' => 'rohan@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-LV-001',
        'first_name' => 'Rohan',
        'last_name' => 'Gupta',
        'status' => 'active',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parent->id,
        'student_profile_id' => $student->id,
        'relation' => 'mother',
        'is_primary' => true,
    ]);

    $leaveType = LeaveType::create([
        'name' => 'Sick Leave',
        'max_days_per_year' => 10,
        'requires_document' => false,
        'applicable_to_students' => true,
        'applicable_to_staff' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    Auth::guard('tenant')->login($parentUser);

    $request = Request::create('/leave', 'POST', [
        'applicant_id' => $student->id,
        'leave_type_id' => $leaveType->id,
        'from_date' => '2026-12-01',
        'to_date' => '2026-12-02',
        'reason' => 'Fever and rest advised',
    ]);

    $controller = app(LeaveController::class);
    $response = $controller->store($request);

    $leave = LeaveApplication::first();

    expect($response->isRedirect())->toBeTrue()
        ->and($leave)->not->toBeNull()
        ->and($leave->applied_by_parent)->toBeTrue()
        ->and($leave->total_days)->toBe(2)
        ->and($leave->applicantName())->toBe('Rohan Gupta');

    $showView = $controller->show($leave);
    expect($showView->name())->toBe('tenant.leave.show');
});

test('parent results page displays subject names and hindi names for published exams', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'school-'.uniqid(),
        'school_name' => 'Delhi Public Academy',
        'email' => 'admin@dpa.test',
        'per_student_rate' => 100.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'name' => 'Class 6',
        'order' => 6,
        'academic_year_id' => $year->id,
    ]);

    $section = Section::create([
        'name' => 'A',
        'class_id' => $class->id,
    ]);

    $parentUser = TenantUser::create([
        'name' => 'Parent Result User',
        'email' => 'parent-results@school.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Manoj',
        'last_name' => 'Tiwari',
        'relation' => 'father',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Kavya Tiwari',
        'email' => 'kavya@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-RES-001',
        'first_name' => 'Kavya',
        'last_name' => 'Tiwari',
        'class_id' => $class->id,
        'section_id' => $section->id,
        'academic_year_id' => $year->id,
        'status' => 'active',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parent->id,
        'student_profile_id' => $student->id,
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    $exam = Exam::create([
        'academic_year_id' => $year->id,
        'name' => 'Half Yearly Examination',
        'exam_type' => 'half_yearly',
        'start_date' => '2026-09-10',
        'end_date' => '2026-09-20',
        'is_published' => true,
    ]);

    $math = ExamSubject::create([
        'exam_id' => $exam->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'subject_name' => 'Mathematics',
        'subject_name_hi' => 'गणित',
        'max_marks' => 100,
        'pass_marks' => 33,
        'sort_order' => 1,
    ]);

    $english = ExamSubject::create([
        'exam_id' => $exam->id,
        'class_id' => $class->id,
        'section_id' => null,
        'subject_name' => 'English',
        'subject_name_hi' => null,
        'max_marks' => 100,
        'pass_marks' => 33,
        'sort_order' => 2,
    ]);

    StudentMark::create([
        'exam_id' => $exam->id,
        'student_profile_id' => $student->id,
        'exam_subject_id' => $math->id,
        'marks_obtained' => 88,
        'is_absent' => false,
    ]);

    StudentMark::create([
        'exam_id' => $exam->id,
        'student_profile_id' => $student->id,
        'exam_subject_id' => $english->id,
        'marks_obtained' => 76,
        'is_absent' => false,
    ]);

    Auth::guard('tenant')->login($parentUser);

    $controller = app(ParentPortalController::class);
    $view = $controller->childResults($student->id);
    $html = $view->render();

    expect($view->name())->toBe('tenant.parent-portal.results')
        ->and($html)->toContain('Half Yearly Examination')
        ->and($html)->toContain('Mathematics')
        ->and($html)->toContain('गणित')
        ->and($html)->toContain('English')
        ->and($html)->toContain('88')
        ->and($html)->toContain('76');
});

test('parent can view and print linked child timetable across domain and path routes', function () {
    $tenant = createParentPortalTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'name' => 'Class 8',
        'order' => 8,
        'academic_year_id' => $year->id,
    ]);

    $section = Section::create([
        'name' => 'A',
        'class_id' => $class->id,
    ]);

    $teacherUser = TenantUser::create([
        'name' => 'Priya Nair',
        'email' => 'priya.nair@school.test',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $teacher = StaffProfile::create([
        'user_id' => $teacherUser->id,
        'employee_code' => 'EMP-TT-01',
        'first_name' => 'Priya',
        'last_name' => 'Nair',
        'staff_type' => 'teaching',
        'designation' => 'Senior Teacher',
        'status' => 'active',
    ]);

    $parentUser = TenantUser::create([
        'name' => 'Meera Kapoor',
        'email' => 'meera.kapoor@school.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Meera',
        'last_name' => 'Kapoor',
        'relation' => 'mother',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Diya Kapoor',
        'email' => 'diya@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-TT-001',
        'first_name' => 'Diya',
        'last_name' => 'Kapoor',
        'class_id' => $class->id,
        'section_id' => $section->id,
        'academic_year_id' => $year->id,
        'status' => 'active',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parent->id,
        'student_profile_id' => $student->id,
        'relationship' => 'mother',
        'is_primary' => true,
    ]);

    // Class-wide slots + break slot
    TimetableSlot::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => null,
        'period_number' => 1,
        'period_name' => 'Period 1',
        'start_time' => '09:00',
        'end_time' => '09:45',
        'is_break' => false,
        'is_active' => true,
    ]);

    TimetableSlot::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => null,
        'period_number' => 2,
        'period_name' => 'Lunch Break',
        'start_time' => '09:45',
        'end_time' => '10:15',
        'is_break' => true,
        'is_active' => true,
    ]);

    // Class-wide entry overridden by section-specific entry
    TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => null,
        'day_of_week' => 1,
        'period_number' => 1,
        'subject_name' => 'General Science',
        'room_number' => 'Room 100',
    ]);

    TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'day_of_week' => 1,
        'period_number' => 1,
        'subject_name' => 'Mathematics',
        'subject_name_hi' => 'गणित',
        'teacher_id' => $teacher->id,
        'room_number' => 'Room 204',
    ]);

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/timetable/{$student->id}")
        ->assertSuccessful()
        ->assertSee('Class Timetable & Weekly Schedule', false)
        ->assertSee('Daily View')
        ->assertSee('Full Week Grid')
        ->assertSee('Mathematics')
        ->assertSee('गणित')
        ->assertSee('Priya Nair')
        ->assertSee('Room 204')
        ->assertSee('45 min')
        ->assertSee('Lunch Break')
        ->assertSee('30 min break')
        ->assertSee('Print Timetable')
        ->assertDontSee('General Science')
        ->assertDontSee('——— Lunch Break ———');

    $this->actingAs($parentUser, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/timetable/{$student->id}")
        ->assertSuccessful()
        ->assertSee('Mathematics');

    // Printable A4 landscape view uses parent Back link (never staff timetable index)
    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/timetable/{$student->id}/print")
        ->assertSuccessful()
        ->assertSee('TIME TABLE')
        ->assertSee('Mathematics')
        ->assertSee('Priya Nair')
        ->assertSee("parent-portal/timetable/{$student->id}")
        ->assertDontSee("http://{$domain}/timetable?");
});

test('parent cannot access other student timetable/library or staff timetable/library routes', function () {
    $tenant = createParentPortalTenant();
    $domain = $tenant->domains()->first()->domain;

    $parentUser = TenantUser::create([
        'name' => 'Auth Parent',
        'email' => 'auth-parent@school.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Auth',
        'last_name' => 'Parent',
        'relation' => 'father',
        'is_active' => true,
    ]);

    $ownStudentUser = TenantUser::create([
        'name' => 'Own Child',
        'email' => 'own-child@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $ownStudent = StudentProfile::create([
        'user_id' => $ownStudentUser->id,
        'admission_number' => 'ADM-SEC-01',
        'first_name' => 'Own',
        'last_name' => 'Child',
        'status' => 'active',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parent->id,
        'student_profile_id' => $ownStudent->id,
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    $otherStudentUser = TenantUser::create([
        'name' => 'Other Child',
        'email' => 'other-child@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $otherStudent = StudentProfile::create([
        'user_id' => $otherStudentUser->id,
        'admission_number' => 'ADM-SEC-02',
        'first_name' => 'Other',
        'last_name' => 'Child',
        'status' => 'active',
    ]);

    // Unlinked student routes must return 403
    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/timetable/{$otherStudent->id}")
        ->assertForbidden();

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/timetable/{$otherStudent->id}/print")
        ->assertForbidden();

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/library/{$otherStudent->id}")
        ->assertForbidden();

    // Staff/admin timetable and library routes remain blocked by not.parent
    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/timetable")
        ->assertForbidden();

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/timetable/slots")
        ->assertForbidden();

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/timetable/teacher")
        ->assertForbidden();

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/library")
        ->assertForbidden();

    // Students cannot access parent-only routes
    $this->actingAs($ownStudentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/timetable/{$ownStudent->id}")
        ->assertForbidden();

    $this->actingAs($ownStudentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/library/{$ownStudent->id}")
        ->assertForbidden();
});

test('parent can view read-only library membership, active/overdue issues, and borrowing history for linked child', function () {
    $tenant = createParentPortalTenant();
    $domain = $tenant->domains()->first()->domain;

    $librarian = TenantUser::create([
        'name' => 'Librarian',
        'email' => 'librarian@school.test',
        'password' => Hash::make('password'),
        'role' => 'librarian',
        'is_active' => true,
    ]);

    $parentUser = TenantUser::create([
        'name' => 'Parent Library',
        'email' => 'parent-lib@school.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Vikram',
        'last_name' => 'Joshi',
        'relation' => 'father',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Ananya Joshi',
        'email' => 'ananya@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-LIB-001',
        'first_name' => 'Ananya',
        'last_name' => 'Joshi',
        'status' => 'active',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parent->id,
        'student_profile_id' => $student->id,
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    // Empty membership renders cleanly
    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/library/{$student->id}")
        ->assertSuccessful()
        ->assertSee('No Library Membership Found');

    $member = LibraryMember::create([
        'member_type' => 'student',
        'user_id' => $studentUser->id,
        'profile_id' => $student->id,
        'member_number' => 'LIB-2026-042',
        'membership_start' => now()->subMonths(2)->toDateString(),
        'max_books_allowed' => 3,
        'is_active' => true,
    ]);

    $overdueBook = LibraryBook::create([
        'accession_number' => 'ACC-2026-0001',
        'title' => 'NCERT Physics Part 1',
        'author' => 'NCERT',
        'total_copies' => 5,
        'available_copies' => 4,
        'is_active' => true,
    ]);

    $returnedBook = LibraryBook::create([
        'accession_number' => 'ACC-2026-0002',
        'title' => 'Wings of Fire',
        'author' => 'A.P.J. Abdul Kalam',
        'total_copies' => 3,
        'available_copies' => 3,
        'is_active' => true,
    ]);

    BookIssue::create([
        'issue_number' => 'ISS-2026-00001',
        'book_id' => $overdueBook->id,
        'member_id' => $member->id,
        'issued_by' => $librarian->id,
        'issue_date' => today()->subDays(20),
        'due_date' => today()->subDays(5),
        'status' => 'overdue',
        'fine_per_day' => 2,
    ]);

    BookIssue::create([
        'issue_number' => 'ISS-2026-00002',
        'book_id' => $returnedBook->id,
        'member_id' => $member->id,
        'issued_by' => $librarian->id,
        'issue_date' => today()->subDays(40),
        'due_date' => today()->subDays(26),
        'return_date' => today()->subDays(27),
        'returned_to' => $librarian->id,
        'status' => 'returned',
        'fine_amount' => 0,
    ]);

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/library/{$student->id}")
        ->assertSuccessful()
        ->assertSee('LIB-2026-042')
        ->assertSee('NCERT Physics Part 1')
        ->assertSee('Overdue (5d)')
        ->assertSee('Wings of Fire')
        ->assertSee('Borrowing History')
        ->assertDontSee('Issue Book');

    $this->actingAs($parentUser, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/library/{$student->id}")
        ->assertSuccessful()
        ->assertSee('NCERT Physics Part 1');

    // Dashboard also surfaces timetable and library quick cards
    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/dashboard")
        ->assertSuccessful()
        ->assertSee('View Weekly Timetable')
        ->assertSee('View Issued Books & History', false)
        ->assertSee('1 Overdue');
});
