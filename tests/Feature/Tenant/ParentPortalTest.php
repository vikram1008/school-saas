<?php

use App\Http\Controllers\Tenant\LeaveController;
use App\Http\Controllers\Tenant\ParentPortalController;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\FeeCollection;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentMark;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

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
