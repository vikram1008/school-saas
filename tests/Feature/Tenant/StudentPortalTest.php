<?php

use App\Http\Controllers\Tenant\LeaveController;
use App\Http\Controllers\Tenant\StudentDashboardController;
use App\Models\AcademicYear;
use App\Models\BookIssue;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\FeeCollection;
use App\Models\FeeCollectionItem;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\LeaveType;
use App\Models\LibraryBook;
use App\Models\LibraryMember;
use App\Models\Notice;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffProfile;
use App\Models\StudentAcademicHistory;
use App\Models\StudentAddress;
use App\Models\StudentAttendance;
use App\Models\StudentBankDetail;
use App\Models\StudentDocument;
use App\Models\StudentFamilyDetail;
use App\Models\StudentMark;
use App\Models\StudentProfile;
use App\Models\StudentSubject;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Models\TimetableSlot;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    $this->tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-school-'.uniqid(),
        'school_name' => 'Springdale Public School',
        'email' => 'admin@springdale.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $this->tenant);

    $this->academicYear = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $this->class = SchoolClass::create([
        'name' => 'Class 8',
        'order' => 8,
        'academic_year_id' => $this->academicYear->id,
    ]);

    $this->section = Section::create([
        'name' => 'A',
        'class_id' => $this->class->id,
    ]);

    $this->studentUser = TenantUser::create([
        'name' => 'Aarav Gupta',
        'email' => 'aarav@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $this->studentProfile = StudentProfile::create([
        'user_id' => $this->studentUser->id,
        'first_name' => 'Aarav',
        'last_name' => 'Gupta',
        'admission_number' => 'ADM-2026-001',
        'sr_number' => 'SR-1001',
        'admission_date' => '2026-04-05',
        'date_of_birth' => '2012-05-15',
        'gender' => 'male',
        'class_id' => $this->class->id,
        'section_id' => $this->section->id,
        'academic_year_id' => $this->academicYear->id,
        'status' => 'active',
    ]);
});

test('student can access student dashboard with identity header, stats, and library books', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $member = LibraryMember::create([
        'member_type' => 'student',
        'profile_id' => $this->studentProfile->id,
        'user_id' => $this->studentUser->id,
        'member_number' => 'LIB-2026-001',
        'membership_start' => now()->toDateString(),
        'max_books_allowed' => 3,
        'is_active' => true,
    ]);

    $book = LibraryBook::create([
        'accession_number' => 'ACC-001',
        'title' => 'Wings of Fire',
        'author' => 'A.P.J. Abdul Kalam',
        'total_copies' => 5,
        'available_copies' => 4,
        'is_active' => true,
    ]);

    BookIssue::create([
        'issue_number' => 'ISS-2026-001',
        'book_id' => $book->id,
        'member_id' => $member->id,
        'issued_by' => $this->studentUser->id,
        'issue_date' => now()->toDateString(),
        'due_date' => now()->addDays(7)->toDateString(),
        'status' => 'issued',
    ]);

    $controller = app(StudentDashboardController::class);
    $response = $controller->index();

    expect($response->getName())->toBe('tenant.students.dashboard')
        ->and($response->getData()['student']->id)->toBe($this->studentProfile->id)
        ->and($response->getData()['activeBooks']->count())->toBe(1)
        ->and($response->getData()['activeBooks']->first()->book->title)->toBe('Wings of Fire');

    $html = $response->render();
    expect($html)->toContain('Aarav Gupta')
        ->and($html)->toContain('ADM-2026-001')
        ->and($html)->toContain('Class 8')
        ->and($html)->toContain('Overview')
        ->and($html)->toContain('Monthly Attendance')
        ->and($html)->toContain('Fee Balance Due')
        ->and($html)->toContain('Wings of Fire');
});

test('student without linked profile sees friendly no-profile message', function () {
    $unlinkedUser = TenantUser::create([
        'name' => 'Unlinked Student',
        'email' => 'unlinked@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    Auth::guard('tenant')->login($unlinkedUser);

    $controller = app(StudentDashboardController::class);
    $response = $controller->index();

    expect($response->getName())->toBe('tenant.students.no-profile');

    $html = $response->render();
    expect($html)->toContain('Student Profile Not Linked')
        ->and($html)->toContain('What should I do?');
});

test('student can view attendance page with calendar and summary', function () {
    Auth::guard('tenant')->login($this->studentUser);

    StudentAttendance::create([
        'student_profile_id' => $this->studentProfile->id,
        'academic_year_id' => $this->academicYear->id,
        'class_id' => $this->class->id,
        'section_id' => $this->section->id,
        'attendance_type' => 'class_wise',
        'date' => now()->toDateString(),
        'status' => 'present',
        'remarks' => 'On time',
        'marked_by' => $this->studentUser->id,
    ]);

    $controller = app(StudentDashboardController::class);
    $request = Request::create('/student-portal/attendance', 'GET');
    $response = $controller->attendance($request);

    expect($response->getName())->toBe('tenant.students.attendance')
        ->and($response->getData()['totalDays'])->toBe(1)
        ->and($response->getData()['presentDays'])->toBe(1);

    $html = $response->render();
    expect($html)->toContain('Attendance')
        ->and($html)->toContain('Present Days')
        ->and($html)->toContain('Visual Calendar')
        ->and($html)->toContain('Detailed Log');
});

test('student can view fees and invoices page', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $controller = app(StudentDashboardController::class);
    $response = $controller->fees();

    expect($response->getName())->toBe('tenant.students.fees')
        ->and($response->getData()['totalDue'])->toBe(0)
        ->and($response->getData()['totalBalance'])->toBe(0);

    $html = $response->render();
    expect($html)->toContain('Fees &amp; Dues')
        ->and($html)->toContain('Total Invoiced')
        ->and($html)->toContain('Payment Receipts');
});

test('student can view timetable page', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $slot = TimetableSlot::create([
        'academic_year_id' => $this->academicYear->id,
        'class_id' => $this->class->id,
        'period_number' => 1,
        'period_name' => 'Period 1',
        'start_time' => '08:30:00',
        'end_time' => '09:15:00',
    ]);

    TimetableEntry::create([
        'academic_year_id' => $this->academicYear->id,
        'class_id' => $this->class->id,
        'section_id' => $this->section->id,
        'period_number' => 1,
        'subject_name' => 'Mathematics',
        'day_of_week' => 'monday',
        'room_number' => 'Room 101',
    ]);

    $controller = app(StudentDashboardController::class);
    $response = $controller->timetable();

    expect($response->getName())->toBe('tenant.students.timetable');

    $html = $response->render();
    expect($html)->toContain('Class Timetable & Schedule')
        ->and($html)->toContain('Monday')
        ->and($html)->toContain('Period 1');
});

test('student can view results page', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $controller = app(StudentDashboardController::class);
    $response = $controller->results();

    expect($response->getName())->toBe('tenant.students.results');

    $html = $response->render();
    expect($html)->toContain('Exam Results');
});

test('student results page displays subject names and hindi names for published exams', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $exam = Exam::create([
        'academic_year_id' => $this->academicYear->id,
        'name' => 'Annual Examination',
        'exam_type' => 'annual',
        'start_date' => '2027-02-10',
        'end_date' => '2027-02-20',
        'is_published' => true,
    ]);

    $science = ExamSubject::create([
        'exam_id' => $exam->id,
        'class_id' => $this->class->id,
        'section_id' => $this->section->id,
        'subject_name' => 'Science',
        'subject_name_hi' => 'विज्ञान',
        'max_marks' => 100,
        'pass_marks' => 33,
        'sort_order' => 1,
    ]);

    $social = ExamSubject::create([
        'exam_id' => $exam->id,
        'class_id' => $this->class->id,
        'section_id' => null,
        'subject_name' => 'Social Studies',
        'subject_name_hi' => null,
        'max_marks' => 100,
        'pass_marks' => 33,
        'sort_order' => 2,
    ]);

    StudentMark::create([
        'exam_id' => $exam->id,
        'student_profile_id' => $this->studentProfile->id,
        'exam_subject_id' => $science->id,
        'marks_obtained' => 91,
        'is_absent' => false,
    ]);

    StudentMark::create([
        'exam_id' => $exam->id,
        'student_profile_id' => $this->studentProfile->id,
        'exam_subject_id' => $social->id,
        'marks_obtained' => 84,
        'is_absent' => false,
    ]);

    $controller = app(StudentDashboardController::class);
    $response = $controller->results();
    $html = $response->render();

    expect($response->getName())->toBe('tenant.students.results')
        ->and($html)->toContain('Annual Examination')
        ->and($html)->toContain('Science')
        ->and($html)->toContain('विज्ञान')
        ->and($html)->toContain('Social Studies')
        ->and($html)->toContain('91')
        ->and($html)->toContain('84');
});

test('student dashboard displays recent marks with subject names for published exams', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $exam = Exam::create([
        'academic_year_id' => $this->academicYear->id,
        'name' => 'Unit Test 1',
        'exam_type' => 'unit_test',
        'start_date' => '2026-07-10',
        'end_date' => '2026-07-12',
        'is_published' => true,
    ]);

    $science = ExamSubject::create([
        'exam_id' => $exam->id,
        'class_id' => $this->class->id,
        'section_id' => $this->section->id,
        'subject_name' => 'Science',
        'max_marks' => 50,
        'pass_marks' => 17,
        'sort_order' => 1,
    ]);

    StudentMark::create([
        'exam_id' => $exam->id,
        'student_profile_id' => $this->studentProfile->id,
        'exam_subject_id' => $science->id,
        'marks_obtained' => 45,
        'is_absent' => false,
    ]);

    $controller = app(StudentDashboardController::class);
    $response = $controller->index();
    $html = $response->render();

    expect($response->getName())->toBe('tenant.students.dashboard')
        ->and($html)->toContain('Science')
        ->and($html)->toContain('Unit Test 1')
        ->and($html)->toContain('45');
});

test('sidebar does not show duplicate dashboard items for students', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $controller = app(StudentDashboardController::class);
    $response = $controller->index();
    $html = $response->render();

    // Student should see "My Dashboard" under Student Portal
    expect($html)->toContain('My Dashboard')
        ->and($html)->toContain(route('tenant.student.dashboard'))
        // Student should NOT see the school admin "Dashboard" link
        ->and($html)->not->toContain('href="'.route('tenant.dashboard').'"');
});

test('sidebar shows admin dashboard link for school admin', function () {
    $adminUser = TenantUser::create([
        'name' => 'Principal Sharma',
        'email' => 'principal@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    Auth::guard('tenant')->login($adminUser);

    $view = view('layouts.tenant', ['pageConfigs' => []])->render();

    expect($view)->toContain('href="'.route('tenant.dashboard').'"')
        ->and($view)->not->toContain('Student Portal')
        ->and($view)->not->toContain('Parent Portal');
});

test('student dashboard resolves section timetable breaks and notice detail modals', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $todayDayNum = now()->dayOfWeekIso;
    if ($todayDayNum <= 6) {
        TimetableSlot::create([
            'academic_year_id' => $this->academicYear->id,
            'class_id' => $this->class->id,
            'section_id' => null,
            'period_number' => 1,
            'period_name' => 'Period 1',
            'start_time' => '08:30',
            'end_time' => '09:15',
            'is_break' => false,
            'is_active' => true,
        ]);

        TimetableSlot::create([
            'academic_year_id' => $this->academicYear->id,
            'class_id' => $this->class->id,
            'section_id' => null,
            'period_number' => 2,
            'period_name' => 'Lunch Break',
            'start_time' => '09:15',
            'end_time' => '09:45',
            'is_break' => true,
            'is_active' => true,
        ]);

        TimetableEntry::create([
            'academic_year_id' => $this->academicYear->id,
            'class_id' => $this->class->id,
            'section_id' => null,
            'day_of_week' => $todayDayNum,
            'period_number' => 1,
            'subject_name' => 'General Science',
        ]);

        TimetableEntry::create([
            'academic_year_id' => $this->academicYear->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'day_of_week' => $todayDayNum,
            'period_number' => 1,
            'subject_name' => 'Physics Honors',
            'subject_name_hi' => 'भौतिक विज्ञान',
            'room_number' => 'Lab 2',
        ]);
    }

    $notice = Notice::create([
        'title' => 'Science Fair Registration',
        'title_hi' => 'विज्ञान मेला पंजीकरण',
        'content' => 'Submit your project proposal before Friday.',
        'content_hi' => 'शुक्रवार से पहले अपना प्रोजेक्ट जमा करें।',
        'visible_to' => 'students',
        'published_by' => $this->studentUser->id,
        'published_at' => now(),
        'is_published' => true,
    ]);

    $expiredNotice = Notice::create([
        'title' => 'Expired Circular',
        'content' => 'This should not appear.',
        'visible_to' => 'all',
        'published_by' => $this->studentUser->id,
        'published_at' => now()->subDays(10),
        'expires_at' => now()->subDay(),
        'is_published' => true,
    ]);

    $html = app(StudentDashboardController::class)->index()->render();

    expect($html)
        ->toContain('Science Fair Registration')
        ->toContain('id="studentNoticeModal'.$notice->id.'"')
        ->toContain('Submit your project proposal before Friday.')
        ->toContain('शुक्रवार से पहले अपना प्रोजेक्ट जमा करें।')
        ->toContain(route('tenant.student.notices'))
        ->not->toContain('Expired Circular');

    if ($todayDayNum <= 6) {
        expect($html)
            ->toContain('Physics Honors')
            ->toContain('Lunch Break')
            ->toContain('30 min break')
            ->not->toContain('General Science');
    }
});

test('student timetable renders daily view, weekly grid, breaks, and printable route', function () {
    config(['tenancy.bootstrappers' => []]);
    view()->share('errors', new ViewErrorBag);
    $this->tenant->update([
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]);
    $domain = $this->tenant->id.'.school-saas.test';
    $this->tenant->domains()->create(['domain' => $domain]);

    $teacherUser = TenantUser::create([
        'name' => 'Priya Nair',
        'email' => 'priya@teacher.test',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $teacher = StaffProfile::create([
        'user_id' => $teacherUser->id,
        'employee_code' => 'EMP-ST-01',
        'first_name' => 'Priya',
        'last_name' => 'Nair',
        'designation' => 'Senior Teacher',
        'status' => 'active',
    ]);

    TimetableSlot::create([
        'academic_year_id' => $this->academicYear->id,
        'class_id' => $this->class->id,
        'section_id' => null,
        'period_number' => 1,
        'period_name' => 'Period 1',
        'start_time' => '09:00',
        'end_time' => '09:45',
        'is_break' => false,
        'is_active' => true,
    ]);

    TimetableSlot::create([
        'academic_year_id' => $this->academicYear->id,
        'class_id' => $this->class->id,
        'section_id' => null,
        'period_number' => 2,
        'period_name' => 'Lunch Break',
        'start_time' => '09:45',
        'end_time' => '10:15',
        'is_break' => true,
        'is_active' => true,
    ]);

    TimetableEntry::create([
        'academic_year_id' => $this->academicYear->id,
        'class_id' => $this->class->id,
        'section_id' => $this->section->id,
        'day_of_week' => 1,
        'period_number' => 1,
        'subject_name' => 'Mathematics',
        'subject_name_hi' => 'गणित',
        'teacher_id' => $teacher->id,
        'room_number' => 'Room 204',
    ]);

    $this->actingAs($this->studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/timetable")
        ->assertSuccessful()
        ->assertSee('Class Timetable & Schedule', false)
        ->assertSee('Daily View')
        ->assertSee('Full Week Grid')
        ->assertSee('Mathematics')
        ->assertSee('गणित')
        ->assertSee('Priya Nair')
        ->assertSee('Room 204')
        ->assertSee('45 min')
        ->assertSee('Lunch Break')
        ->assertSee('30 min break')
        ->assertSee('Print Timetable');

    $this->actingAs($this->studentUser, 'tenant')
        ->get("/school/{$this->tenant->id}/student-portal/timetable/print")
        ->assertSuccessful()
        ->assertSee('TIME TABLE')
        ->assertSee('Mathematics')
        ->assertSee('Priya Nair')
        ->assertSee('Back to Timetable');
});

test('student fees page displays payment reference and itemized fee heads', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $feeHead = FeeHead::create([
        'name' => 'Tuition Fee',
        'name_hi' => 'शिक्षण शुल्क',
        'fee_type' => 'tuition',
        'frequency' => 'monthly',
        'is_active' => true,
    ]);

    $demand = FeeDemand::create([
        'student_profile_id' => $this->studentProfile->id,
        'fee_head_id' => $feeHead->id,
        'academic_year_id' => $this->academicYear->id,
        'period_label' => 'May 2026',
        'period_start' => '2026-05-01',
        'period_end' => '2026-05-31',
        'due_date' => '2026-05-10',
        'amount_due' => 2500.00,
        'amount_paid' => 2500.00,
        'balance' => 0.00,
        'status' => 'paid',
    ]);

    $collection = FeeCollection::create([
        'receipt_number' => 'RCP-STU-001',
        'student_profile_id' => $this->studentProfile->id,
        'collected_by' => $this->studentUser->id,
        'payment_mode' => 'upi',
        'payment_reference' => 'UPI-REF-778899',
        'total_amount' => 2500.00,
        'collection_date' => '2026-05-05',
    ]);

    FeeCollectionItem::create([
        'fee_collection_id' => $collection->id,
        'fee_demand_id' => $demand->id,
        'amount_paid' => 2500.00,
    ]);

    $html = app(StudentDashboardController::class)->fees()->render();

    expect($html)
        ->toContain('Tuition Fee')
        ->toContain('शिक्षण शुल्क')
        ->toContain('RCP-STU-001')
        ->toContain('UPI-REF-778899')
        ->toContain('View Receipt');
});

test('student can view library books and notices pages across domain and path routes', function () {
    config(['tenancy.bootstrappers' => []]);
    view()->share('errors', new ViewErrorBag);
    $this->tenant->update([
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]);
    $domain = $this->tenant->id.'.school-saas.test';
    $this->tenant->domains()->create(['domain' => $domain]);

    $member = LibraryMember::create([
        'member_type' => 'student',
        'profile_id' => $this->studentProfile->id,
        'user_id' => $this->studentUser->id,
        'member_number' => 'LIB-STU-101',
        'membership_start' => now()->subMonth()->toDateString(),
        'max_books_allowed' => 3,
        'is_active' => true,
    ]);

    $book = LibraryBook::create([
        'accession_number' => 'ACC-999',
        'title' => 'Brief History of Time',
        'author' => 'Stephen Hawking',
        'total_copies' => 2,
        'available_copies' => 1,
        'is_active' => true,
    ]);

    BookIssue::create([
        'issue_number' => 'ISS-STU-001',
        'book_id' => $book->id,
        'member_id' => $member->id,
        'issued_by' => $this->studentUser->id,
        'issue_date' => now()->subDays(12)->toDateString(),
        'due_date' => now()->subDays(2)->toDateString(),
        'status' => 'issued',
        'fine_per_day' => 5,
        'fine_paid' => 0,
    ]);

    $studentNotice = Notice::create([
        'title' => 'Annual Exam Schedule',
        'content' => 'Datesheet is now released.',
        'visible_to' => 'students',
        'published_by' => $this->studentUser->id,
        'published_at' => now(),
        'is_published' => true,
    ]);

    $parentOnlyNotice = Notice::create([
        'title' => 'PTA Closed Door Meeting',
        'content' => 'Parents only circular.',
        'visible_to' => 'parents',
        'published_by' => $this->studentUser->id,
        'published_at' => now(),
        'is_published' => true,
    ]);

    $this->actingAs($this->studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/library")
        ->assertSuccessful()
        ->assertSee('LIB-STU-101')
        ->assertSee('Brief History of Time')
        ->assertSee('Stephen Hawking')
        ->assertSee('Overdue (2d)');

    $this->actingAs($this->studentUser, 'tenant')
        ->get("/school/{$this->tenant->id}/student-portal/notices")
        ->assertSuccessful()
        ->assertSee('Annual Exam Schedule')
        ->assertSee("notice-{$studentNotice->id}")
        ->assertDontSee($parentOnlyNotice->title);
});

test('student results print route renders report card for published exams and blocks unpublished exams', function () {
    config(['tenancy.bootstrappers' => []]);
    view()->share('errors', new ViewErrorBag);
    $this->tenant->update([
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]);
    $domain = $this->tenant->id.'.school-saas.test';
    $this->tenant->domains()->create(['domain' => $domain]);

    $publishedExam = Exam::create([
        'academic_year_id' => $this->academicYear->id,
        'name' => 'Half Yearly Exam',
        'exam_type' => 'half_yearly',
        'start_date' => '2026-09-10',
        'end_date' => '2026-09-20',
        'is_published' => true,
    ]);

    $subject = ExamSubject::create([
        'exam_id' => $publishedExam->id,
        'class_id' => $this->class->id,
        'section_id' => $this->section->id,
        'subject_name' => 'English',
        'max_marks' => 100,
        'pass_marks' => 33,
        'sort_order' => 1,
    ]);

    StudentMark::create([
        'exam_id' => $publishedExam->id,
        'student_profile_id' => $this->studentProfile->id,
        'exam_subject_id' => $subject->id,
        'marks_obtained' => 86,
        'is_absent' => false,
    ]);

    $draftExam = Exam::create([
        'academic_year_id' => $this->academicYear->id,
        'name' => 'Unpublished Draft',
        'exam_type' => 'unit_test',
        'is_published' => false,
    ]);

    $this->actingAs($this->studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/results/print?exam_id={$publishedExam->id}")
        ->assertSuccessful()
        ->assertSee('REPORT CARD')
        ->assertSee('Half Yearly Exam')
        ->assertSee('English')
        ->assertSee('Back to Results');

    $this->actingAs($this->studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/results/print?exam_id={$draftExam->id}")
        ->assertNotFound();
});

test('student leave portal pages render shared student portal header', function () {
    view()->share('errors', new ViewErrorBag);
    Auth::guard('tenant')->login($this->studentUser);

    LeaveType::create([
        'name' => 'Sick Leave',
        'max_days_per_year' => 10,
        'applicable_to_students' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $controller = app(LeaveController::class);
    $indexHtml = $controller->index(Request::create('/leave', 'GET'))->render();
    $createHtml = $controller->create()->render();

    expect($indexHtml)
        ->toContain('Aarav Gupta')
        ->toContain('Leave Portal')
        ->toContain('My Leave Applications')
        ->and($createHtml)
        ->toContain('Aarav Gupta')
        ->toContain('Apply for Leave');
});

test('student navbar user dropdown renders student photo when present and falls back to initial when absent', function () {
    config(['tenancy.bootstrappers' => []]);
    view()->share('errors', new ViewErrorBag);
    $this->tenant->update([
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]);
    $domain = $this->tenant->id.'.school-saas.test';
    $this->tenant->domains()->create(['domain' => $domain]);

    $this->studentProfile->update([
        'photo' => 'students/photos/aarav-avatar.jpg',
    ]);

    $responseWithPhoto = $this->actingAs($this->studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/dashboard")
        ->assertSuccessful();

    $htmlWithPhoto = $responseWithPhoto->getContent();
    $dropdownPos = strpos($htmlWithPhoto, 'dropdown-user');
    $navEndPos = strpos($htmlWithPhoto, '</nav>', $dropdownPos ?: 0);
    expect($dropdownPos)->not->toBeFalse()
        ->and($navEndPos)->not->toBeFalse();
    $dropdownHtml = substr($htmlWithPhoto, $dropdownPos, $navEndPos - $dropdownPos);
    $expectedPhotoUrl = Storage::url('students/photos/aarav-avatar.jpg');

    expect(substr_count($dropdownHtml, $expectedPhotoUrl))->toBe(2)
        ->and($dropdownHtml)->toContain('object-fit: cover;')
        ->and($dropdownHtml)->toContain('d-none')
        ->and($dropdownHtml)->toContain('Logout');

    $this->studentProfile->update(['photo' => null]);

    $responseWithoutPhoto = $this->actingAs($this->studentUser->fresh(), 'tenant')
        ->get("http://{$domain}/student-portal/dashboard")
        ->assertSuccessful();

    $htmlWithoutPhoto = $responseWithoutPhoto->getContent();
    $dropdownPosNoPhoto = strpos($htmlWithoutPhoto, 'dropdown-user');
    $navEndPosNoPhoto = strpos($htmlWithoutPhoto, '</nav>', $dropdownPosNoPhoto ?: 0);
    expect($dropdownPosNoPhoto)->not->toBeFalse()
        ->and($navEndPosNoPhoto)->not->toBeFalse();
    $dropdownHtmlNoPhoto = substr($htmlWithoutPhoto, $dropdownPosNoPhoto, $navEndPosNoPhoto - $dropdownPosNoPhoto);

    expect($dropdownHtmlNoPhoto)->not->toContain('<img')
        ->and($dropdownHtmlNoPhoto)->toContain('avatar-initial')
        ->and($dropdownHtmlNoPhoto)->toContain('A')
        ->and($dropdownHtmlNoPhoto)->toContain('Logout');
});

test('tenant user profile_photo_url resolves role-specific profile photos', function () {
    $this->studentProfile->update(['photo' => 'students/photos/student.png']);

    $staffUser = TenantUser::create([
        'name' => 'Priya Mehta',
        'email' => 'priya@school.test',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'is_active' => true,
    ]);
    StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-101',
        'first_name' => 'Priya',
        'last_name' => 'Mehta',
        'gender' => 'female',
        'photo' => 'staff/photos/priya.png',
        'status' => 'active',
    ]);

    $parentUser = TenantUser::create([
        'name' => 'Rajesh Gupta',
        'email' => 'rajesh@parent.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);
    ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Rajesh',
        'last_name' => 'Gupta',
        'relation' => 'father',
        'mobile' => '9876543210',
        'photo' => 'https://cdn.example.test/parent.jpg',
        'is_active' => true,
    ]);

    $adminWithoutProfile = TenantUser::create([
        'name' => 'Admin User',
        'email' => 'admin-no-profile@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    expect($this->studentUser->fresh()->profile_photo_url)->toBe(Storage::url('students/photos/student.png'))
        ->and($staffUser->fresh()->profile_photo_url)->toBe(Storage::url('staff/photos/priya.png'))
        ->and($parentUser->fresh()->profile_photo_url)->toBe('https://cdn.example.test/parent.jpg')
        ->and($adminWithoutProfile->fresh()->profile_photo_url)->toBeNull();
});

test('student can view dedicated profile page with personal, family, documents, address, subjects, and bank details across domain and path routes', function () {
    config(['tenancy.bootstrappers' => []]);
    view()->share('errors', new ViewErrorBag);
    $this->tenant->update([
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]);
    $domain = $this->tenant->id.'.school-saas.test';
    $this->tenant->domains()->create(['domain' => $domain]);

    $this->studentProfile->update([
        'first_name_hi' => 'आरव',
        'last_name_hi' => 'गुप्ता',
        'blood_group' => 'O+',
        'category' => 'general',
        'aadhaar_number' => '123456789012',
        'jan_aadhaar_number' => 'JANAADHAAR123',
        'identification_mark' => 'Mole on right cheek',
        'phone' => '9876500001',
        'whatsapp' => '9876500002',
        'email' => 'aarav.personal@example.test',
        'admission_year' => 2026,
    ]);

    StudentFamilyDetail::create([
        'student_profile_id' => $this->studentProfile->id,
        'father_name' => 'Rajesh Gupta',
        'father_name_hi' => 'राजेश गुप्ता',
        'father_occupation' => 'Civil Engineer',
        'father_annual_income' => 650000,
        'father_mobile' => '9876511111',
        'father_aadhaar' => '111122223333',
        'mother_name' => 'Sunita Gupta',
        'mother_occupation' => 'Educator',
        'mother_annual_income' => 420000,
        'mother_mobile' => '9876522222',
        'guardian_name' => 'Mahesh Gupta',
        'guardian_relationship' => 'Uncle',
        'guardian_mobile' => '9876533333',
    ]);

    StudentAddress::create([
        'student_profile_id' => $this->studentProfile->id,
        'perm_house_no' => '42B',
        'perm_street' => 'Civil Lines',
        'perm_village_city' => 'Jaipur',
        'perm_tehsil' => 'Jaipur',
        'perm_district' => 'Jaipur',
        'perm_state' => 'Rajasthan',
        'perm_pincode' => '302006',
        'same_as_permanent' => true,
    ]);

    StudentAcademicHistory::create([
        'student_profile_id' => $this->studentProfile->id,
        'previous_school_name' => 'Sunrise Convent School',
        'previous_school_type' => 'private',
        'last_class_attended' => 'Class 7',
        'last_result' => 'pass',
        'percentage_grade' => '92%',
        'tc_number' => 'TC-2026-88',
        'medium_of_instruction' => 'english',
    ]);

    StudentBankDetail::create([
        'student_profile_id' => $this->studentProfile->id,
        'bank_name' => 'State Bank of India',
        'bank_branch' => 'MI Road',
        'account_number' => '12345678901234',
        'ifsc_code' => 'SBIN0001234',
        'account_holder' => 'student',
        'account_holder_name' => 'Aarav Gupta',
    ]);

    StudentSubject::create([
        'student_profile_id' => $this->studentProfile->id,
        'stream' => 'science',
        'subject_1' => 'Mathematics',
        'subject_1_hi' => 'गणित',
        'subject_2' => 'Physics',
        'additional_subject' => 'Computer Science',
    ]);

    StudentDocument::create([
        'student_profile_id' => $this->studentProfile->id,
        'document_type' => 'birth_certificate',
        'file_path' => 'students/documents/birth-cert.pdf',
        'original_name' => 'aarav-birth-certificate.pdf',
        'is_verified' => true,
        'notes' => 'Verified by admission desk',
    ]);

    StudentDocument::create([
        'student_profile_id' => $this->studentProfile->id,
        'document_type' => 'aadhaar_card',
        'file_path' => 'students/documents/aadhaar.jpg',
        'original_name' => 'aarav-aadhaar.jpg',
        'is_verified' => false,
    ]);

    $parentUser = TenantUser::create([
        'name' => 'Rajesh Gupta',
        'email' => 'rajesh.parent@test.local',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parentProfile = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Rajesh',
        'last_name' => 'Gupta',
        'relation' => 'father',
        'mobile' => '9876511111',
        'is_active' => true,
    ]);

    $parentProfile->students()->attach($this->studentProfile->id, [
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    $response = $this->actingAs($this->studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/profile")
        ->assertSuccessful()
        ->assertSee('Aarav Gupta')
        ->assertSee('ADM-2026-001')
        ->assertSee('SR-1001')
        ->assertSee('XXXX XXXX 9012')
        ->assertDontSee('123456789012')
        ->assertSee('JANAADHAAR123')
        ->assertSee('Mole on right cheek')
        ->assertSee('42B Civil Lines')
        ->assertSee('302006')
        ->assertSee('Rajesh Gupta')
        ->assertSee('Civil Engineer')
        ->assertSee('Sunita Gupta')
        ->assertSee('Mahesh Gupta')
        ->assertSee('aarav-birth-certificate.pdf')
        ->assertSee('Verified by admission desk')
        ->assertSee('aarav-aadhaar.jpg')
        ->assertSee('Pending Verification')
        ->assertSee('Sunrise Convent School')
        ->assertSee('TC-2026-88')
        ->assertSee('State Bank of India')
        ->assertSee('SBIN0001234')
        ->assertSee('1234')
        ->assertDontSee('12345678901234')
        ->assertSee('Mathematics')
        ->assertSee('Computer Science');

    $this->actingAs($this->studentUser, 'tenant')
        ->get("/school/{$this->tenant->id}/student-portal/profile")
        ->assertSuccessful()
        ->assertSee('Aarav Gupta')
        ->assertSee('Rajesh Gupta')
        ->assertSee('aarav-birth-certificate.pdf');
});

test('student profile page shows no-profile view when student has no linked profile and blocks non-students', function () {
    config(['tenancy.bootstrappers' => []]);
    view()->share('errors', new ViewErrorBag);
    $this->tenant->update([
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]);
    $domain = $this->tenant->id.'.school-saas.test';
    $this->tenant->domains()->create(['domain' => $domain]);

    $unlinkedStudent = TenantUser::create([
        'name' => 'Unlinked Student',
        'email' => 'unlinked-profile@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $this->actingAs($unlinkedStudent, 'tenant')
        ->get("http://{$domain}/student-portal/profile")
        ->assertSuccessful()
        ->assertSee('Student Profile Not Linked');

    $staffUser = TenantUser::create([
        'name' => 'Teacher User',
        'email' => 'teacher-block@school.test',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $this->actingAs($staffUser, 'tenant')
        ->get("http://{$domain}/student-portal/profile")
        ->assertForbidden();
});

test('user dropdown menu shows Profile link for students and hides it for non-students', function () {
    config(['tenancy.bootstrappers' => []]);
    view()->share('errors', new ViewErrorBag);
    $this->tenant->update([
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]);
    $domain = $this->tenant->id.'.school-saas.test';
    $this->tenant->domains()->create(['domain' => $domain]);

    $studentResponse = $this->actingAs($this->studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/dashboard")
        ->assertSuccessful();

    $studentHtml = $studentResponse->getContent();
    $dropdownPos = strpos($studentHtml, 'dropdown-user');
    $navEndPos = strpos($studentHtml, '</nav>', $dropdownPos ?: 0);
    $dropdownHtml = substr($studentHtml, $dropdownPos, $navEndPos - $dropdownPos);

    expect($dropdownHtml)
        ->toContain('Profile')
        ->toContain("http://{$domain}/student-portal/profile")
        ->toContain('Change Password')
        ->toContain('Logout');

    $adminUser = TenantUser::create([
        'name' => 'Admin User',
        'email' => 'admin-menu@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    Auth::guard('tenant')->login($adminUser);
    $adminLayout = view('layouts.tenant', ['pageConfigs' => []])->render();
    $adminDropdownPos = strpos($adminLayout, 'dropdown-user');
    $adminNavEndPos = strpos($adminLayout, '</nav>', $adminDropdownPos ?: 0);
    $adminDropdownHtml = substr($adminLayout, $adminDropdownPos, $adminNavEndPos - $adminDropdownPos);

    expect($adminDropdownHtml)
        ->not->toContain('/student-portal/profile')
        ->toContain('Change Password')
        ->toContain('Logout');
});
