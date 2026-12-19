<?php

use App\Http\Controllers\Tenant\AcademicYearController;
use App\Http\Controllers\Tenant\ActivityLogController;
use App\Http\Controllers\Tenant\AttendanceReportController;
use App\Http\Controllers\Tenant\AuthController;
use App\Http\Controllers\Tenant\ClassController;
use App\Http\Controllers\Tenant\ContactEnquiryController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\DataImportController;
use App\Http\Controllers\Tenant\ExamController;
use App\Http\Controllers\Tenant\FeeCollectionController;
use App\Http\Controllers\Tenant\FeeHeadController;
use App\Http\Controllers\Tenant\FeeOverrideController;
use App\Http\Controllers\Tenant\FeeReportController;
use App\Http\Controllers\Tenant\FeeStructureController;
use App\Http\Controllers\Tenant\ForgotPasswordController;
use App\Http\Controllers\Tenant\GradeScaleController;
use App\Http\Controllers\Tenant\HomeworkController;
use App\Http\Controllers\Tenant\IdCardController;
use App\Http\Controllers\Tenant\InventoryCatalogController;
use App\Http\Controllers\Tenant\InventoryDashboardController;
use App\Http\Controllers\Tenant\InventoryOperationsController;
use App\Http\Controllers\Tenant\InventoryProcurementController;
use App\Http\Controllers\Tenant\InventoryReportController;
use App\Http\Controllers\Tenant\LeaveController;
use App\Http\Controllers\Tenant\LibraryController;
use App\Http\Controllers\Tenant\MarksController;
use App\Http\Controllers\Tenant\NoticeController;
use App\Http\Controllers\Tenant\NotificationController;
use App\Http\Controllers\Tenant\ParentController;
use App\Http\Controllers\Tenant\ParentPortalController;
use App\Http\Controllers\Tenant\PasswordController;
use App\Http\Controllers\Tenant\PayrollController;
use App\Http\Controllers\Tenant\PortalBannerController;
use App\Http\Controllers\Tenant\PortalSwitchController;
use App\Http\Controllers\Tenant\ReportCardController;
use App\Http\Controllers\Tenant\SchoolCalendarController;
use App\Http\Controllers\Tenant\SchoolHomeController;
use App\Http\Controllers\Tenant\SchoolSettingsController;
use App\Http\Controllers\Tenant\StaffAttendanceController;
use App\Http\Controllers\Tenant\StaffController;
use App\Http\Controllers\Tenant\StaffDashboardController;
use App\Http\Controllers\Tenant\StaffPermissionsController;
use App\Http\Controllers\Tenant\StudentAttendanceController;
use App\Http\Controllers\Tenant\StudentController;
use App\Http\Controllers\Tenant\StudentDashboardController;
use App\Http\Controllers\Tenant\StudentPromotionController;
use App\Http\Controllers\Tenant\SubjectController;
use App\Http\Controllers\Tenant\TimetableController;
use App\Http\Controllers\Tenant\TransferCertificateController;
use App\Http\Controllers\Tenant\TranslateController;
use App\Http\Controllers\Tenant\TransportController;
use App\Http\Controllers\Tenant\TransportReportController;
use App\Http\Middleware\CheckSubscriptionStatus;
use App\Http\Middleware\TenantAdminOnly;
use App\Http\Middleware\TenantAssetUrl;
use App\Models\ClassSubject;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    TenantAssetUrl::class,
    CheckSubscriptionStatus::class,
])->group(function () {

    /*
    |-----------------------------------------------------------
    | PUBLIC — School website (no auth required)
    |-----------------------------------------------------------
    */
    Route::get('/', [SchoolHomeController::class, 'index'])
        ->name('tenant.home');

    Route::post('/contact', [SchoolHomeController::class, 'contact'])
        ->middleware('module:public_website')
        ->name('tenant.home.contact');

    // Auth routes — no auth required
    Route::get('/login', [AuthController::class, 'showLoginForm'])
        ->name('tenant.login');
    Route::post('/login', [AuthController::class, 'login'])
        ->name('tenant.login.submit');
    Route::get('/staff/login', [AuthController::class, 'showStaffLoginForm'])
        ->name('tenant.staff.login');
    Route::post('/staff/login', [AuthController::class, 'staffLogin'])
        ->name('tenant.staff.login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('tenant.logout');

    // Forgot password notice page (self-service reset disabled)
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])
        ->name('tenant.password.request');

    // Authenticated tenant routes
    Route::middleware(['auth:tenant'])->group(function () {

        // Dashboard — role-based routing
        Route::get('/dashboard', function () {
            $user = Auth::guard('tenant')->user();
            if (! $user) {
                return redirect()->route('tenant.login');
            }

            if ($user->isStudent()) {
                return redirect()->route('tenant.student.dashboard');
            }

            if ($user->isParent()) {
                return redirect()->route('tenant.parent-portal.dashboard');
            }

            if ($user->isStaff()) {
                return redirect()->route('tenant.staff.dashboard');
            }

            if ($user->isSchoolAdmin()) {
                return app(DashboardController::class)->index();
            }

            abort(403, 'Unauthorized role.');
        })->name('tenant.dashboard');

        // Staff Dashboard
        Route::get('/staff-dashboard', [StaffDashboardController::class, 'index'])
            ->middleware('not.parent')
            ->name('tenant.staff.dashboard');

        /*
        |-----------------------------------------------------------
        | SHARED — Admin + Staff (not parents)
        | Each controller method enforces its own fine-grained check
        |-----------------------------------------------------------
        */
        Route::middleware('not.parent')->group(function () {

            // ── Notices ─────────────────────────────────────────────
            Route::middleware('module:notices')->group(function () {
                Route::get('/notices', [NoticeController::class, 'index'])
                    ->name('tenant.notices.index');
                Route::post('/notices', [NoticeController::class, 'store'])
                    ->name('tenant.notices.store');
                Route::put('/notices/{notice}', [NoticeController::class, 'update'])
                    ->name('tenant.notices.update');
                Route::delete('/notices/{notice}', [NoticeController::class, 'destroy'])
                    ->name('tenant.notices.destroy');
            });

            // ── School Calendar ──────────────────────────────────────
            Route::prefix('calendar')->name('tenant.calendar.')->middleware('module:school_calendar')->group(function () {
                Route::get('/', [SchoolCalendarController::class, 'index'])
                    ->name('index');
                Route::get('/events', [SchoolCalendarController::class, 'events'])
                    ->name('events');
                Route::post('/events', [SchoolCalendarController::class, 'store'])
                    ->name('store');
                Route::put('/events/{schoolEvent}', [SchoolCalendarController::class, 'update'])
                    ->whereNumber('schoolEvent')
                    ->name('update');
                Route::patch('/events/{schoolEvent}/move', [SchoolCalendarController::class, 'move'])
                    ->whereNumber('schoolEvent')
                    ->name('move');
                Route::delete('/events/{schoolEvent}', [SchoolCalendarController::class, 'destroy'])
                    ->whereNumber('schoolEvent')
                    ->name('destroy');
                Route::get('/print', [SchoolCalendarController::class, 'print'])
                    ->name('print');
                Route::get('/year', [SchoolCalendarController::class, 'year'])
                    ->name('year');
                Route::get('/print-year', [SchoolCalendarController::class, 'printYear'])
                    ->name('print-year');
            });

            // ── Portal Banners & Greetings ─────────────────────────────
            Route::prefix('banners')->name('tenant.banners.')->middleware('module:portal_banners')->group(function () {
                Route::get('/', [PortalBannerController::class, 'index'])
                    ->name('index');
                Route::get('/create', [PortalBannerController::class, 'create'])
                    ->name('create');
                Route::post('/', [PortalBannerController::class, 'store'])
                    ->name('store');
                Route::get('/{portalBanner}/edit', [PortalBannerController::class, 'edit'])
                    ->whereNumber('portalBanner')
                    ->name('edit');
                Route::put('/{portalBanner}', [PortalBannerController::class, 'update'])
                    ->whereNumber('portalBanner')
                    ->name('update');
                Route::patch('/{portalBanner}/toggle-publish', [PortalBannerController::class, 'togglePublish'])
                    ->whereNumber('portalBanner')
                    ->name('toggle-publish');
                Route::delete('/{portalBanner}', [PortalBannerController::class, 'destroy'])
                    ->whereNumber('portalBanner')
                    ->name('destroy');
                Route::put('/birthday-settings', [PortalBannerController::class, 'updateBirthdaySettings'])
                    ->name('birthday-settings');
            });

            // ── Homework & Classwork ──────────────────────────────────
            Route::prefix('homework')->name('tenant.homework.')->middleware('module:homework')->group(function () {
                Route::get('/', [HomeworkController::class, 'index'])
                    ->name('index');
                Route::get('/metadata', [HomeworkController::class, 'metadata'])
                    ->name('metadata');
                Route::get('/create', [HomeworkController::class, 'create'])
                    ->name('create');
                Route::post('/', [HomeworkController::class, 'store'])
                    ->name('store');
                Route::get('/{homework}', [HomeworkController::class, 'show'])
                    ->whereNumber('homework')
                    ->name('show');
                Route::get('/{homework}/edit', [HomeworkController::class, 'edit'])
                    ->whereNumber('homework')
                    ->name('edit');
                Route::put('/{homework}', [HomeworkController::class, 'update'])
                    ->whereNumber('homework')
                    ->name('update');
                Route::delete('/{homework}', [HomeworkController::class, 'destroy'])
                    ->whereNumber('homework')
                    ->name('destroy');
                Route::post('/{homework}/submissions', [HomeworkController::class, 'updateSubmissions'])
                    ->whereNumber('homework')
                    ->name('submissions.update');
                Route::get('/{homework}/attachments/{attachment}/download', [HomeworkController::class, 'downloadAttachment'])
                    ->whereNumber(['homework', 'attachment'])
                    ->name('attachments.download');
                Route::delete('/{homework}/attachments/{attachment}', [HomeworkController::class, 'destroyAttachment'])
                    ->whereNumber(['homework', 'attachment'])
                    ->name('attachments.destroy');
            });

            // ── Student Attendance ───────────────────────────────────
            Route::middleware('module:student_attendance')->group(function () {
                Route::get('/attendance/students', [StudentAttendanceController::class, 'index'])
                    ->name('tenant.attendance.students.index');
                Route::post('/attendance/students', [StudentAttendanceController::class, 'store'])
                    ->name('tenant.attendance.students.store');
                Route::get('/attendance/students/unlock-requests', [StudentAttendanceController::class, 'unlockRequests'])
                    ->name('tenant.attendance.students.unlock-requests.index');
                Route::post('/attendance/students/unlock-requests', [StudentAttendanceController::class, 'requestUnlock'])
                    ->name('tenant.attendance.students.unlock-requests.store');
                Route::post('/attendance/students/unlock-requests/bulk-review', [StudentAttendanceController::class, 'bulkReviewUnlockRequests'])
                    ->name('tenant.attendance.students.unlock-requests.bulk-review');
                Route::post('/attendance/students/unlock-requests/{unlockRequest}/review', [StudentAttendanceController::class, 'reviewUnlockRequest'])
                    ->name('tenant.attendance.students.unlock-requests.review');
                Route::post('/attendance/students/date-unlocks', [StudentAttendanceController::class, 'unlockDate'])
                    ->name('tenant.attendance.students.date-unlocks.store');
                Route::post('/attendance/students/date-unlocks/{dateUnlock}/revoke', [StudentAttendanceController::class, 'revokeDateUnlock'])
                    ->name('tenant.attendance.students.date-unlocks.revoke');
            });

            // ── Staff Attendance ─────────────────────────────────────
            Route::middleware('module:staff_attendance')->group(function () {
                Route::get('/my-attendance', [StaffAttendanceController::class, 'myAttendance'])
                    ->name('tenant.attendance.my');
                Route::get('/attendance/staff', [StaffAttendanceController::class, 'index'])
                    ->name('tenant.attendance.staff.index');
                Route::post('/attendance/staff', [StaffAttendanceController::class, 'store'])
                    ->name('tenant.attendance.staff.store');
            });

            // ── Attendance Reports ───────────────────────────────────
            Route::get('/attendance/reports/daily', [AttendanceReportController::class, 'dailySummary'])
                ->middleware('module:student_attendance,staff_attendance')
                ->name('tenant.attendance.reports.daily');
            Route::middleware('module:student_attendance')->group(function () {
                Route::get('/attendance/reports/daily/export', [AttendanceReportController::class, 'exportDaily'])
                    ->name('tenant.attendance.reports.daily.export');
                Route::get('/attendance/reports/students/monthly', [AttendanceReportController::class, 'studentMonthly'])
                    ->name('tenant.attendance.reports.students.monthly');
                Route::get('/attendance/reports/students/monthly/print', [AttendanceReportController::class, 'studentMonthlyPrint'])
                    ->name('tenant.attendance.reports.students.monthly.print');
            });
            Route::get('/attendance/reports/staff/monthly', [AttendanceReportController::class, 'staffMonthly'])
                ->middleware('module:staff_attendance')
                ->name('tenant.attendance.reports.staff.monthly');

            // ── Students (view = staff, create/edit/delete = admin only, enforced in controller) ──
            Route::get('/students', [StudentController::class, 'index'])
                ->name('tenant.students.index');
            Route::get('/students/create', [StudentController::class, 'create'])
                ->name('tenant.students.create');
            Route::post('/students', [StudentController::class, 'store'])
                ->name('tenant.students.store');

            // ── Student Import / Export (must be before {student} wildcard) ──
            Route::get('/students/export', [StudentController::class, 'export'])
                ->name('tenant.students.export');
            Route::post('/students/import', [StudentController::class, 'import'])
                ->name('tenant.students.import');
            Route::get('/students/import/template', [StudentController::class, 'importTemplate'])
                ->name('tenant.students.import.template');
            Route::patch('/students/documents/{document}/verify', [StudentController::class, 'verifyDocument'])
                ->name('tenant.students.documents.verify');

            // ── Student Promotion (admin only) ───────────────────────────────
            Route::middleware('module:student_promotion')->group(function () {
                Route::get('/students/promotion', [StudentPromotionController::class, 'index'])
                    ->name('tenant.students.promotion');
                Route::post('/students/promotion', [StudentPromotionController::class, 'promote'])
                    ->name('tenant.students.promotion.promote');
            });

            // ── Transfer Certificates (TC) ───────────────────────────────────
            Route::middleware('module:transfer_certificates')->group(function () {
                Route::get('/students/tc', [TransferCertificateController::class, 'index'])
                    ->name('tenant.students.tc.index');
                Route::get('/students/tc/create', [TransferCertificateController::class, 'create'])
                    ->name('tenant.students.tc.create');
                Route::get('/students/tc/search-students', [TransferCertificateController::class, 'searchStudents'])
                    ->name('tenant.students.tc.search-students');
                Route::post('/students/tc', [TransferCertificateController::class, 'store'])
                    ->name('tenant.students.tc.store');
                Route::get('/students/tc/{tc}', [TransferCertificateController::class, 'show'])
                    ->name('tenant.students.tc.show');
                Route::get('/students/tc/{tc}/print', [TransferCertificateController::class, 'print'])
                    ->name('tenant.students.tc.print');
                Route::post('/students/tc/{tc}/cancel', [TransferCertificateController::class, 'cancel'])
                    ->name('tenant.students.tc.cancel');
            });

            // ── Student wildcard routes ──────────────────────────────────────
            Route::get('/students/{student}', [StudentController::class, 'show'])
                ->name('tenant.students.show');
            Route::get('/students/{student}/edit', [StudentController::class, 'edit'])
                ->name('tenant.students.edit');
            Route::put('/students/{student}', [StudentController::class, 'update'])
                ->name('tenant.students.update');
            Route::delete('/students/{student}', [StudentController::class, 'destroy'])
                ->name('tenant.students.destroy');
            Route::patch('/students/{student}/status', [StudentController::class, 'updateStatus'])
                ->name('tenant.students.status');
            Route::post('/students/{student}/reset-password', [StudentController::class, 'resetPassword'])
                ->name('tenant.students.reset-password');

            // Ajax: sections for a class
            Route::get('/classes/{class}/sections', [StudentController::class, 'getSections'])
                ->name('tenant.classes.get-sections');

            // Ajax: get subjects for a class (used by exam, timetable, marks)
            Route::get('/api/classes/{classId}/subjects', function ($classId) {
                return response()->json(
                    ClassSubject::where('class_id', $classId)
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->get(['id', 'subject_name', 'subject_name_hi', 'teacher_id'])
                );
            })->name('tenant.classes.subjects.list');

            // ── Parents (view = staff, edit/write = admin only, enforced in controller) ──
            Route::get('/parents', [ParentController::class, 'index'])
                ->name('tenant.parents.index');
            Route::get('/parents/{parent}', [ParentController::class, 'show'])
                ->name('tenant.parents.show');
            Route::get('/parents/{parent}/edit', [ParentController::class, 'edit'])
                ->name('tenant.parents.edit');
            Route::put('/parents/{parent}', [ParentController::class, 'update'])
                ->name('tenant.parents.update');
            Route::post('/parents/{parent}/reset-password', [ParentController::class, 'resetPassword'])
                ->name('tenant.parents.reset-password');
            Route::post('/parents/{parent}/link-student', [ParentController::class, 'linkStudent'])
                ->name('tenant.parents.link-student');
            Route::delete('/parents/{parent}/unlink/{student}', [ParentController::class, 'unlinkStudent'])
                ->name('tenant.parents.unlink-student');

            // ── Fee Collections (view-reports = staff with can_view_fee_reports, collect = can_collect_fees) ──
            Route::prefix('fees')->name('tenant.fees.')->middleware('module:fees')->group(function () {
                Route::get('/collections', [FeeCollectionController::class, 'index'])
                    ->name('collections.index');
                Route::get('/collections/export', [FeeCollectionController::class, 'export'])
                    ->name('collections.export');
                Route::get('/collections/create', [FeeCollectionController::class, 'create'])
                    ->name('collections.create');
                Route::post('/collections', [FeeCollectionController::class, 'store'])
                    ->name('collections.store');
                Route::get('/collections/ledger', [FeeCollectionController::class, 'studentLedger'])
                    ->name('collections.ledger');
                Route::get('/collections/receipt/{feeCollection}', [FeeCollectionController::class, 'receipt'])
                    ->name('receipt');
                Route::post('/collections/generate-demands', [FeeCollectionController::class, 'generateDemands'])
                    ->name('collections.generate-demands');
                Route::patch('/collections/demands/{demand}/waive', [FeeCollectionController::class, 'waiveDemand'])
                    ->name('collections.waive-demand');

                // Accounts & Reports (can_view_fee_reports)
                Route::get('/reports', [FeeReportController::class, 'index'])
                    ->name('reports.index');
                Route::get('/reports/print', [FeeReportController::class, 'print'])
                    ->name('reports.print');
                Route::get('/reports/export', [FeeReportController::class, 'export'])
                    ->name('reports.export');
                Route::get('/metrics', [FeeReportController::class, 'metrics'])
                    ->name('metrics.index');
                Route::get('/metrics/data', [FeeReportController::class, 'metricsData'])
                    ->name('metrics.data');

                // Ajax
                Route::get('/students/search', [FeeCollectionController::class, 'searchStudents'])
                    ->name('students.search');
            });

            // ── Marks Entry, Exams & Report Cards ────────────────────
            Route::middleware('module:exams_results')->group(function () {
                // ── Marks Entry ──────────────────────────────────────────
                Route::get('/results/marks', [MarksController::class, 'index'])
                    ->name('tenant.results.marks.index');
                Route::post('/results/marks', [MarksController::class, 'store'])
                    ->name('tenant.results.marks.store');

                // ── Exams (view = staff, create/edit/delete = admin only) ──
                Route::get('/results/exams', [ExamController::class, 'index'])
                    ->name('tenant.results.exams.index');
                Route::post('/results/exams', [ExamController::class, 'store'])
                    ->name('tenant.results.exams.store');
                Route::put('/results/exams/{exam}', [ExamController::class, 'update'])
                    ->name('tenant.results.exams.update');
                Route::delete('/results/exams/{exam}', [ExamController::class, 'destroy'])
                    ->name('tenant.results.exams.destroy');
                Route::post('/results/exams/{exam}/toggle-publish', [ExamController::class, 'togglePublish'])
                    ->name('tenant.results.exams.toggle-publish');
                Route::get('/results/exams/{exam}/subjects', [ExamController::class, 'subjects'])
                    ->name('tenant.results.exams.subjects');
                Route::get('/results/exams/{exam}/export-marks', [ExamController::class, 'exportMarks'])
                    ->name('tenant.results.exams.export-marks');
                Route::post('/results/exams/{exam}/subjects', [ExamController::class, 'storeSubject'])
                    ->name('tenant.results.exams.subjects.store');
                Route::delete('/results/exams/{exam}/subjects/{subject}', [ExamController::class, 'destroySubject'])
                    ->name('tenant.results.exams.subjects.destroy');

                // ── Report Cards ─────────────────────────────────────────
                Route::get('/results/report-cards', [ReportCardController::class, 'classResults'])
                    ->name('tenant.results.report-cards.index');
                Route::get('/results/report-cards/{student}/print', [ReportCardController::class, 'print'])
                    ->name('tenant.results.report-cards.print');
            });

            // ── Timetable ────────────────────────────────────────────
            Route::prefix('timetable')->name('tenant.timetable.')->middleware('module:timetable')->group(function () {
                Route::get('/', [TimetableController::class, 'index'])
                    ->name('index');
                Route::post('/entries', [TimetableController::class, 'saveEntry'])
                    ->name('entries.save');
                Route::delete('/entries/{entry}', [TimetableController::class, 'deleteEntry'])
                    ->name('entries.delete');
                Route::get('/slots', [TimetableController::class, 'slots'])
                    ->name('slots');
                Route::post('/slots', [TimetableController::class, 'storeSlot'])
                    ->name('slots.store');
                Route::post('/slots/apply-template', [TimetableController::class, 'applyTemplate'])
                    ->name('slots.apply-template');
                Route::post('/slots/copy', [TimetableController::class, 'copySlots'])
                    ->name('slots.copy');
                Route::delete('/slots/clear', [TimetableController::class, 'clearSlots'])
                    ->name('slots.clear');
                Route::put('/slots/{slot}', [TimetableController::class, 'updateSlot'])
                    ->whereNumber('slot')
                    ->name('slots.update');
                Route::delete('/slots/{slot}', [TimetableController::class, 'destroySlot'])
                    ->whereNumber('slot')
                    ->name('slots.destroy');
                Route::get('/teacher', [TimetableController::class, 'teacherView'])
                    ->name('teacher');
                Route::get('/print', [TimetableController::class, 'print'])
                    ->name('print');
                Route::get('/teacher-free-slots', [TimetableController::class, 'teacherFreeSlots'])
                    ->name('teacher-free-slots');
            });

            // ── Staff Directory (view = staff with can_view_staff) ───
            Route::get('/staff', [StaffController::class, 'index'])
                ->name('tenant.staff.index');
            Route::get('/staff/{staff}', [StaffController::class, 'show'])
                ->whereNumber('staff')
                ->name('tenant.staff.show');

            // ── Fee Setup & Concessions (can_manage_fee_setup) ──────
            Route::prefix('fees')->name('tenant.fees.')->middleware('module:fees')->group(function () {
                Route::get('/heads', [FeeHeadController::class, 'index'])->name('heads.index');
                Route::post('/heads', [FeeHeadController::class, 'store'])->name('heads.store');
                Route::put('/heads/{feeHead}', [FeeHeadController::class, 'update'])->name('heads.update');
                Route::delete('/heads/{feeHead}', [FeeHeadController::class, 'destroy'])->name('heads.destroy');
                Route::get('/structures', [FeeStructureController::class, 'index'])->name('structures.index');
                Route::post('/structures', [FeeStructureController::class, 'store'])->name('structures.store');
                Route::delete('/structures/{feeStructure}', [FeeStructureController::class, 'destroy'])->name('structures.destroy');
                Route::get('/overrides', [FeeOverrideController::class, 'index'])->name('overrides.index');
                Route::post('/overrides', [FeeOverrideController::class, 'store'])->name('overrides.store');
                Route::delete('/overrides/{override}', [FeeOverrideController::class, 'destroy'])->name('overrides.destroy');
                Route::get('/overrides/search-students', [FeeOverrideController::class, 'searchStudents'])->name('overrides.search-students');
            });

            // ── Staff Payroll (management + self-service My Payslips) ──
            Route::middleware('module:payroll')->group(function () {
                Route::get('/my-payslips', [PayrollController::class, 'myPayslips'])
                    ->name('tenant.payroll.my-payslips');
                Route::get('/my-payslips/{payrollItem}/print', [PayrollController::class, 'myPayslipPrint'])
                    ->whereNumber('payrollItem')
                    ->name('tenant.payroll.my-payslips.print');

                Route::prefix('payroll')->name('tenant.payroll.')->group(function () {
                    Route::get('/', [PayrollController::class, 'index'])->name('index');
                    Route::get('/components', [PayrollController::class, 'components'])->name('components');
                    Route::post('/components', [PayrollController::class, 'storeComponent'])->name('components.store');
                    Route::put('/components/{component}', [PayrollController::class, 'updateComponent'])
                        ->whereNumber('component')
                        ->name('components.update');
                    Route::delete('/components/{component}', [PayrollController::class, 'destroyComponent'])
                        ->whereNumber('component')
                        ->name('components.destroy');
                    Route::patch('/leave-types/{leaveType}/paid-status', [PayrollController::class, 'toggleLeaveTypePaid'])
                        ->whereNumber('leaveType')
                        ->name('leave-types.toggle-paid');

                    Route::get('/structures', [PayrollController::class, 'structures'])->name('structures.index');
                    Route::get('/structures/{staff}', [PayrollController::class, 'staffStructure'])
                        ->whereNumber('staff')
                        ->name('structures.staff');
                    Route::post('/structures', [PayrollController::class, 'storeStructure'])->name('structures.store');

                    Route::post('/runs/generate', [PayrollController::class, 'generateRun'])->name('runs.generate');
                    Route::get('/runs/{payrollRun}', [PayrollController::class, 'showRun'])
                        ->whereNumber('payrollRun')
                        ->name('runs.show');
                    Route::patch('/runs/{payrollRun}/items/{payrollItem}', [PayrollController::class, 'updateItem'])
                        ->whereNumber(['payrollRun', 'payrollItem'])
                        ->name('runs.items.update');
                    Route::post('/runs/{payrollRun}/lock', [PayrollController::class, 'lockRun'])
                        ->whereNumber('payrollRun')
                        ->name('runs.lock');
                    Route::delete('/runs/{payrollRun}', [PayrollController::class, 'destroyRun'])
                        ->whereNumber('payrollRun')
                        ->name('runs.destroy');
                    Route::post('/runs/{payrollRun}/items/{payrollItem}/pay', [PayrollController::class, 'markPaid'])
                        ->whereNumber(['payrollRun', 'payrollItem'])
                        ->name('runs.items.pay');
                    Route::post('/runs/{payrollRun}/bulk-pay', [PayrollController::class, 'bulkMarkPaid'])
                        ->whereNumber('payrollRun')
                        ->name('runs.bulk-pay');

                    Route::get('/payslips/{payrollItem}/print', [PayrollController::class, 'printPayslip'])
                        ->whereNumber('payrollItem')
                        ->name('payslips.print');
                });
            });

            // ── Grade Scales (can_manage_exams) ───────────────────────
            Route::middleware('module:exams_results')->group(function () {
                Route::get('/results/grade-scales', [GradeScaleController::class, 'index'])
                    ->name('tenant.results.grade-scales.index');
                Route::post('/results/grade-scales', [GradeScaleController::class, 'store'])
                    ->name('tenant.results.grade-scales.store');
                Route::delete('/results/grade-scales/{gradeScale}', [GradeScaleController::class, 'destroy'])
                    ->name('tenant.results.grade-scales.destroy');
                Route::post('/results/grade-scales/apply-default', [GradeScaleController::class, 'applyDefault'])
                    ->name('tenant.results.grade-scales.apply-default');
            });

            // ── ID Cards (Student & Staff) ───────────────────────────
            Route::prefix('id-cards')->name('tenant.id-cards.')->middleware('module:id_cards')->group(function () {
                Route::get('/', [IdCardController::class, 'index'])->name('index');
                Route::get('/students/bulk', [IdCardController::class, 'bulkStudents'])->name('students.bulk');
                Route::get('/students/{student}/print', [IdCardController::class, 'printStudent'])->name('students.print');
                Route::get('/staff/bulk', [IdCardController::class, 'bulkStaff'])->name('staff.bulk');
                Route::get('/staff/{staff}/print', [IdCardController::class, 'printStaff'])->name('staff.print');
                Route::get('/settings', [IdCardController::class, 'settings'])
                    ->middleware(TenantAdminOnly::class)
                    ->name('settings');
                Route::put('/settings', [IdCardController::class, 'updateSettings'])
                    ->middleware(TenantAdminOnly::class)
                    ->name('settings.update');
                Route::post('/settings/reset', [IdCardController::class, 'resetSettings'])
                    ->middleware(TenantAdminOnly::class)
                    ->name('settings.reset');
            });

            // ── Data Import Center (Admin + Authorized Staff) ────────
            Route::prefix('data-import')->name('tenant.data-import.')->group(function () {
                Route::get('/', [DataImportController::class, 'index'])->name('index');
                Route::get('/templates/{type}', [DataImportController::class, 'template'])->name('template');
                Route::post('/upload', [DataImportController::class, 'upload'])->name('upload');
                Route::get('/{batch}', [DataImportController::class, 'show'])->whereUuid('batch')->name('show');
                Route::patch('/{batch}/rows/{row}', [DataImportController::class, 'updateRow'])->whereUuid('batch')->name('rows.update');
                Route::patch('/{batch}/resolutions', [DataImportController::class, 'updateResolutions'])->whereUuid('batch')->name('resolutions.update');
                Route::post('/{batch}/commit', [DataImportController::class, 'commit'])->whereUuid('batch')->name('commit');
                Route::post('/{batch}/commit-chunk', [DataImportController::class, 'commitChunk'])->whereUuid('batch')->name('commit-chunk');
                Route::get('/{batch}/report', [DataImportController::class, 'downloadReport'])->whereUuid('batch')->name('report');
                Route::delete('/{batch}', [DataImportController::class, 'destroy'])->whereUuid('batch')->name('destroy');
            });
        });

        /*
        |-----------------------------------------------------------
        | LIBRARY — Admin + Staff with can_manage_library permission
        | Each controller method enforces its own permission check.
        |-----------------------------------------------------------
        */
        Route::prefix('library')->name('tenant.library.')->middleware(['not.parent', 'module:library'])->group(function () {
            Route::get('/', [LibraryController::class, 'dashboard'])
                ->name('dashboard');

            // Books
            Route::get('/books', [LibraryController::class, 'books'])
                ->name('books');
            Route::post('/books', [LibraryController::class, 'storeBook'])
                ->name('books.store');
            Route::put('/books/{book}', [LibraryController::class, 'updateBook'])
                ->name('books.update');
            Route::delete('/books/{book}', [LibraryController::class, 'destroyBook'])
                ->name('books.destroy');

            // Members
            Route::get('/members', [LibraryController::class, 'members'])
                ->name('members');
            Route::post('/members', [LibraryController::class, 'storeMember'])
                ->name('members.store');
            Route::put('/members/{member}', [LibraryController::class, 'updateMember'])
                ->name('members.update');

            // Issues / Returns
            Route::get('/issues', [LibraryController::class, 'issues'])
                ->name('issues');
            Route::post('/issues', [LibraryController::class, 'storeIssue'])
                ->name('issues.store');
            Route::patch('/issues/{issue}/return', [LibraryController::class, 'returnBook'])
                ->name('issues.return');
            Route::patch('/issues/{issue}/lost', [LibraryController::class, 'markLost'])
                ->name('issues.lost');

            // Ajax search endpoints
            Route::get('/search/books', [LibraryController::class, 'searchBooks'])
                ->name('search.books');
            Route::get('/search/members', [LibraryController::class, 'searchMembers'])
                ->name('search.members');
        });

        /*
        |-----------------------------------------------------------
        | INVENTORY & ASSET MANAGEMENT
        |-----------------------------------------------------------
        */
        Route::prefix('inventory')->name('tenant.inventory.')->middleware(['not.parent', 'module:inventory'])->group(function () {
            Route::get('/', [InventoryDashboardController::class, 'index'])->name('dashboard');
            Route::get('/metrics-data', [InventoryDashboardController::class, 'metricsData'])->name('metrics.data');
            Route::post('/seed-starter', [InventoryDashboardController::class, 'seedStarter'])->name('seed-starter');

            // Catalog: Items, Categories, Stores, Vendors
            Route::get('/items', [InventoryCatalogController::class, 'items'])->name('items.index');
            Route::post('/items', [InventoryCatalogController::class, 'storeItem'])->name('items.store');
            Route::put('/items/{item}', [InventoryCatalogController::class, 'updateItem'])->whereNumber('item')->name('items.update');
            Route::delete('/items/{item}', [InventoryCatalogController::class, 'destroyItem'])->whereNumber('item')->name('items.destroy');
            Route::get('/items/barcodes', [InventoryCatalogController::class, 'printBarcodes'])->name('items.barcodes');
            Route::get('/store-stock-lookup', [InventoryCatalogController::class, 'storeStockLookup'])->name('store-stock-lookup');

            Route::get('/categories', [InventoryCatalogController::class, 'categories'])->name('categories.index');
            Route::post('/categories', [InventoryCatalogController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [InventoryCatalogController::class, 'updateCategory'])->whereNumber('category')->name('categories.update');
            Route::delete('/categories/{category}', [InventoryCatalogController::class, 'destroyCategory'])->whereNumber('category')->name('categories.destroy');

            Route::get('/stores', [InventoryCatalogController::class, 'stores'])->name('stores.index');
            Route::post('/stores', [InventoryCatalogController::class, 'storeStore'])->name('stores.store');
            Route::put('/stores/{store}', [InventoryCatalogController::class, 'updateStore'])->whereNumber('store')->name('stores.update');
            Route::delete('/stores/{store}', [InventoryCatalogController::class, 'destroyStore'])->whereNumber('store')->name('stores.destroy');

            Route::get('/vendors', [InventoryCatalogController::class, 'vendors'])->name('vendors.index');
            Route::post('/vendors', [InventoryCatalogController::class, 'storeVendor'])->name('vendors.store');
            Route::put('/vendors/{vendor}', [InventoryCatalogController::class, 'updateVendor'])->whereNumber('vendor')->name('vendors.update');
            Route::delete('/vendors/{vendor}', [InventoryCatalogController::class, 'destroyVendor'])->whereNumber('vendor')->name('vendors.destroy');

            // Procurement: Purchase Orders & Goods Receipts (GRNs)
            Route::get('/purchase-orders', [InventoryProcurementController::class, 'purchaseOrders'])->name('purchase-orders.index');
            Route::post('/purchase-orders', [InventoryProcurementController::class, 'storePurchaseOrder'])->name('purchase-orders.store');
            Route::get('/purchase-orders/{purchaseOrder}', [InventoryProcurementController::class, 'showPurchaseOrder'])->whereNumber('purchaseOrder')->name('purchase-orders.show');
            Route::post('/purchase-orders/{purchaseOrder}/approve', [InventoryProcurementController::class, 'approvePurchaseOrder'])->whereNumber('purchaseOrder')->name('purchase-orders.approve');
            Route::post('/purchase-orders/{purchaseOrder}/cancel', [InventoryProcurementController::class, 'cancelPurchaseOrder'])->whereNumber('purchaseOrder')->name('purchase-orders.cancel');
            Route::get('/purchase-orders/{purchaseOrder}/print', [InventoryProcurementController::class, 'printPurchaseOrder'])->whereNumber('purchaseOrder')->name('purchase-orders.print');

            Route::get('/grns', [InventoryProcurementController::class, 'goodsReceipts'])->name('grns.index');
            Route::post('/grns', [InventoryProcurementController::class, 'storeGoodsReceipt'])->name('grns.store');
            Route::get('/grns/{goodsReceipt}/print', [InventoryProcurementController::class, 'printGoodsReceipt'])->whereNumber('goodsReceipt')->name('grns.print');

            // Operations: Issues/Returns, Transfers, Adjustments, Fixed Assets
            Route::get('/issues', [InventoryOperationsController::class, 'issues'])->name('issues.index');
            Route::post('/issues', [InventoryOperationsController::class, 'storeIssue'])->name('issues.store');
            Route::post('/issues/{issue}/return', [InventoryOperationsController::class, 'returnIssue'])->whereNumber('issue')->name('issues.return');
            Route::get('/issues/{issue}/print', [InventoryOperationsController::class, 'printIssue'])->whereNumber('issue')->name('issues.print');

            Route::get('/transfers', [InventoryOperationsController::class, 'transfers'])->name('transfers.index');
            Route::post('/transfers', [InventoryOperationsController::class, 'storeTransfer'])->name('transfers.store');

            Route::get('/adjustments', [InventoryOperationsController::class, 'adjustments'])->name('adjustments.index');
            Route::post('/adjustments', [InventoryOperationsController::class, 'storeAdjustment'])->name('adjustments.store');

            Route::get('/assets', [InventoryOperationsController::class, 'assets'])->name('assets.index');
            Route::post('/assets', [InventoryOperationsController::class, 'storeAsset'])->name('assets.store');
            Route::put('/assets/{asset}', [InventoryOperationsController::class, 'updateAsset'])->whereNumber('asset')->name('assets.update');
            Route::delete('/assets/{asset}', [InventoryOperationsController::class, 'destroyAsset'])->whereNumber('asset')->name('assets.destroy');
            Route::get('/assets/tags', [InventoryOperationsController::class, 'printAssetTags'])->name('assets.tags');

            // Advanced Reporting
            Route::get('/reports', [InventoryReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/print', [InventoryReportController::class, 'print'])->name('reports.print');
            Route::get('/reports/export', [InventoryReportController::class, 'export'])->name('reports.export');
        });

        /*
        | TRANSPORT — Admin + Staff with can_view_transport / can_manage_transport
        |-----------------------------------------------------------
        */
        Route::prefix('transport')->name('tenant.transport.')->middleware(['not.parent', 'module:transport'])->group(function () {
            Route::get('/', [TransportController::class, 'dashboard'])->name('dashboard');

            Route::get('/vehicles', [TransportController::class, 'vehicles'])->name('vehicles');
            Route::post('/vehicles', [TransportController::class, 'storeVehicle'])->name('vehicles.store');
            Route::put('/vehicles/{vehicle}', [TransportController::class, 'updateVehicle'])->whereNumber('vehicle')->name('vehicles.update');
            Route::delete('/vehicles/{vehicle}', [TransportController::class, 'destroyVehicle'])->whereNumber('vehicle')->name('vehicles.destroy');

            Route::get('/staff', [TransportController::class, 'staff'])->name('staff');
            Route::post('/staff', [TransportController::class, 'storeStaff'])->name('staff.store');
            Route::put('/staff/{staffMember}', [TransportController::class, 'updateStaff'])->whereNumber('staffMember')->name('staff.update');
            Route::delete('/staff/{staffMember}', [TransportController::class, 'destroyStaff'])->whereNumber('staffMember')->name('staff.destroy');

            Route::get('/routes', [TransportController::class, 'routes'])->name('routes');
            Route::post('/routes', [TransportController::class, 'storeRoute'])->name('routes.store');
            Route::get('/routes/{route}', [TransportController::class, 'showRoute'])->whereNumber('route')->name('routes.show');
            Route::put('/routes/{route}', [TransportController::class, 'updateRoute'])->whereNumber('route')->name('routes.update');
            Route::delete('/routes/{route}', [TransportController::class, 'destroyRoute'])->whereNumber('route')->name('routes.destroy');
            Route::get('/routes/{route}/stops', [TransportController::class, 'routeStops'])->whereNumber('route')->name('routes.stops');
            Route::post('/routes/{route}/stops', [TransportController::class, 'storeStop'])->whereNumber('route')->name('routes.stops.store');
            Route::get('/routes/{route}/manifest', [TransportController::class, 'printManifest'])->whereNumber('route')->name('routes.manifest');
            Route::put('/stops/{stop}', [TransportController::class, 'updateStop'])->whereNumber('stop')->name('stops.update');
            Route::delete('/stops/{stop}', [TransportController::class, 'destroyStop'])->whereNumber('stop')->name('stops.destroy');

            Route::get('/allocations', [TransportController::class, 'allocations'])->name('allocations');
            Route::get('/allocations/search-passengers', [TransportController::class, 'searchPassengers'])->name('allocations.search-passengers');
            Route::post('/allocations', [TransportController::class, 'storeAllocation'])->name('allocations.store');
            Route::put('/allocations/{allocation}', [TransportController::class, 'updateAllocation'])->whereNumber('allocation')->name('allocations.update');
            Route::delete('/allocations/{allocation}', [TransportController::class, 'destroyAllocation'])->whereNumber('allocation')->name('allocations.destroy');
            Route::get('/allocations/{allocation}/pass', [TransportController::class, 'printBusPass'])->whereNumber('allocation')->name('allocations.pass');
            Route::post('/fees/generate-demands', [TransportController::class, 'generateFeeDemands'])->name('fees.generate-demands');

            Route::get('/logs', [TransportController::class, 'logs'])->name('logs');
            Route::post('/logs/fuel', [TransportController::class, 'storeFuelLog'])->name('logs.fuel.store');
            Route::delete('/logs/fuel/{fuelLog}', [TransportController::class, 'destroyFuelLog'])->whereNumber('fuelLog')->name('logs.fuel.destroy');
            Route::post('/logs/maintenance', [TransportController::class, 'storeMaintenanceLog'])->name('logs.maintenance.store');
            Route::delete('/logs/maintenance/{maintenanceLog}', [TransportController::class, 'destroyMaintenanceLog'])->whereNumber('maintenanceLog')->name('logs.maintenance.destroy');

            Route::get('/reports', [TransportReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/data', [TransportReportController::class, 'data'])->name('reports.data');
            Route::get('/reports/print', [TransportReportController::class, 'print'])->name('reports.print');
            Route::get('/reports/export', [TransportReportController::class, 'export'])->name('reports.export');
        });

        /*
        |-----------------------------------------------------------
        | ADMIN ONLY
        |-----------------------------------------------------------
        */
        Route::middleware(TenantAdminOnly::class)->group(function () {

            // Staff Permissions Management
            Route::get('/staff-permissions', [StaffPermissionsController::class, 'index'])
                ->name('tenant.staff.permissions.index');
            Route::get('/staff-permissions/{userId}/edit', [StaffPermissionsController::class, 'edit'])
                ->name('tenant.staff.permissions.edit');
            Route::put('/staff-permissions/{userId}', [StaffPermissionsController::class, 'update'])
                ->name('tenant.staff.permissions.update');
            Route::put('/staff-permissions/{userId}/defaults', [StaffPermissionsController::class, 'applyDefaults'])
                ->name('tenant.staff.permissions.defaults');

            // Activity / Audit Logs
            Route::get('/activity-logs', [ActivityLogController::class, 'index'])
                ->middleware('module:activity_logs')
                ->name('tenant.activity-logs.index');

            // Admin-Only Fee Receipt / Collection Editing
            Route::prefix('fees')->name('tenant.fees.')->middleware('module:fees')->group(function () {
                Route::get('/collections/{feeCollection}/edit', [FeeCollectionController::class, 'edit'])
                    ->name('collections.edit');
                Route::put('/collections/{feeCollection}', [FeeCollectionController::class, 'update'])
                    ->name('collections.update');
            });

            Route::get('/enquiries', [ContactEnquiryController::class, 'index'])
                ->name('tenant.enquiries.index');
            Route::put('/enquiries/{enquiry}', [ContactEnquiryController::class, 'update'])
                ->name('tenant.enquiries.update');
            Route::delete('/enquiries/{enquiry}', [ContactEnquiryController::class, 'destroy'])
                ->name('tenant.enquiries.destroy');

            Route::get('/academic-years', [AcademicYearController::class, 'index'])
                ->name('tenant.academic-years.index');
            Route::post('/academic-years', [AcademicYearController::class, 'store'])
                ->name('tenant.academic-years.store');
            Route::post('/academic-years/{academicYear}/activate', [AcademicYearController::class, 'activate'])
                ->name('tenant.academic-years.activate');
            Route::delete('/academic-years/{academicYear}', [AcademicYearController::class, 'destroy'])
                ->name('tenant.academic-years.destroy');

            // Classes
            Route::get('/classes', [ClassController::class, 'index'])
                ->name('tenant.classes.index');
            Route::post('/classes', [ClassController::class, 'store'])
                ->name('tenant.classes.store');
            Route::put('/classes/{class}', [ClassController::class, 'update'])
                ->name('tenant.classes.update');
            Route::delete('/classes/{class}', [ClassController::class, 'destroy'])
                ->name('tenant.classes.destroy');
            Route::post('/classes/{class}/sections', [ClassController::class, 'storeSection'])
                ->name('tenant.classes.sections.store');
            Route::delete('/classes/{class}/sections/{section}', [ClassController::class, 'destroySection'])
                ->name('tenant.classes.sections.destroy');
            Route::post('/classes/reorder', [ClassController::class, 'reorder'])
                ->name('tenant.classes.reorder');

            // Class Subjects
            Route::post('/classes/{schoolClass}/subjects', [ClassController::class, 'storeSubject'])
                ->name('tenant.classes.subjects.store');
            Route::patch('/classes/subjects/{subject}/teacher', [ClassController::class, 'updateSubjectTeacher'])
                ->name('tenant.classes.subjects.update-teacher');
            Route::delete('/classes/subjects/{subject}', [ClassController::class, 'destroySubject'])
                ->name('tenant.classes.subjects.destroy');

            // Note: AJAX subjects-list endpoint moved to shared group (line ~163)
            // so staff with exam/timetable permissions can access it.

            Route::prefix('settings')->name('tenant.settings.')->group(function () {
                Route::get('/school', [SchoolSettingsController::class, 'edit'])
                    ->name('school.edit');
                Route::put('/school', [SchoolSettingsController::class, 'update'])
                    ->name('school.update');
            });

            // Staff CRUD (admin only)
            Route::get('/staff/create', [StaffController::class, 'create'])
                ->name('tenant.staff.create');
            Route::post('/staff', [StaffController::class, 'store'])
                ->name('tenant.staff.store');
            Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])
                ->name('tenant.staff.edit');
            Route::put('/staff/{staff}', [StaffController::class, 'update'])
                ->name('tenant.staff.update');
            Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])
                ->name('tenant.staff.destroy');
            Route::patch('/staff/{staff}/status', [StaffController::class, 'updateStatus'])
                ->name('tenant.staff.status');
            Route::patch('/staff/documents/{document}/verify', [StaffController::class, 'verifyDocument'])
                ->name('tenant.staff.documents.verify');
            Route::post('/staff/{staff}/reset-password', [StaffController::class, 'resetPassword'])
                ->name('tenant.staff.reset-password');

            Route::prefix('subjects')->name('tenant.subjects.')->group(function () {
                Route::get('/', [SubjectController::class, 'index'])->name('index');
                Route::post('/', [SubjectController::class, 'store'])->name('store');
                Route::put('/{subject}', [SubjectController::class, 'update'])->name('update');
                Route::delete('/{subject}', [SubjectController::class, 'destroy'])->name('destroy');
                Route::get('/assign', [SubjectController::class, 'assign'])->name('assign');
                Route::post('/assign', [SubjectController::class, 'saveAssign'])->name('assign.save');
                Route::delete('/assign/{subject}', [SubjectController::class, 'removeAssign'])->name('assign.remove');
            });
        });

        // Parent Portal (parents only)
        Route::prefix('parent-portal')->name('tenant.parent-portal.')->middleware(['parent.only', 'module:parent_portal'])->group(function () {
            Route::get('/dashboard', [ParentPortalController::class, 'dashboard'])
                ->name('dashboard');
            Route::get('/children/{studentId}', [ParentPortalController::class, 'childDetails'])
                ->name('child');
            Route::get('/attendance/{studentId}', [ParentPortalController::class, 'childAttendance'])
                ->middleware('module:student_attendance')
                ->name('attendance');
            Route::middleware('module:fees')->group(function () {
                Route::get('/fees/{studentId}', [ParentPortalController::class, 'childFees'])
                    ->name('fees');
                Route::get('/fees/{studentId}/receipt/{feeCollection}', [ParentPortalController::class, 'childFeeReceipt'])
                    ->name('fee-receipt');
            });
            Route::get('/notices', [ParentPortalController::class, 'notices'])
                ->middleware('module:notices')
                ->name('notices');
            Route::prefix('calendar')->name('calendar')->middleware('module:school_calendar')->group(function () {
                Route::get('/', [ParentPortalController::class, 'calendar']);
                Route::get('/events', [ParentPortalController::class, 'calendarEvents'])->name('.events');
                Route::get('/print', [ParentPortalController::class, 'calendarPrint'])->name('.print');
                Route::get('/year', [ParentPortalController::class, 'calendarYear'])->name('.year');
                Route::get('/print-year', [ParentPortalController::class, 'calendarPrintYear'])->name('.print-year');
            });
            Route::middleware('module:exams_results')->group(function () {
                Route::get('/results/{studentId}', [ParentPortalController::class, 'childResults'])
                    ->name('results');
                Route::get('/results/{studentId}/print', [ParentPortalController::class, 'printChildReportCard'])
                    ->name('print-report-card');
            });
            Route::middleware('module:timetable')->group(function () {
                Route::get('/timetable/{studentId}', [ParentPortalController::class, 'childTimetable'])
                    ->name('timetable');
                Route::get('/timetable/{studentId}/print', [ParentPortalController::class, 'printChildTimetable'])
                    ->name('print-timetable');
            });
            Route::middleware('module:homework')->group(function () {
                Route::get('/homework/{studentId}', [ParentPortalController::class, 'childHomework'])
                    ->whereNumber('studentId')
                    ->name('homework');
                Route::get('/homework/{studentId}/{homework}/attachments/{attachment}/download', [ParentPortalController::class, 'downloadChildHomeworkAttachment'])
                    ->whereNumber(['studentId', 'homework', 'attachment'])
                    ->name('homework.download');
            });
            Route::get('/library/{studentId}', [ParentPortalController::class, 'childLibrary'])
                ->middleware('module:library')
                ->name('library');
            Route::get('/transport/{studentId}', [ParentPortalController::class, 'childTransport'])
                ->middleware('module:transport')
                ->whereNumber('studentId')
                ->name('transport');
            Route::get('/id-card/{studentId}', [IdCardController::class, 'parentPortal'])
                ->middleware('module:id_cards')
                ->whereNumber('studentId')
                ->name('id-card');
            Route::get('/id-card/{studentId}/print', [IdCardController::class, 'printParentPortal'])
                ->middleware('module:id_cards')
                ->whereNumber('studentId')
                ->name('id-card.print');
        });

        // Student Portal (students only)
        Route::prefix('student-portal')->name('tenant.student.')->middleware(['student.only', 'module:student_portal'])->group(function () {
            Route::get('/dashboard', [StudentDashboardController::class, 'index'])
                ->name('dashboard');
            Route::get('/profile', [StudentDashboardController::class, 'profile'])
                ->name('profile');
            Route::get('/id-card', [IdCardController::class, 'studentPortal'])
                ->middleware('module:id_cards')
                ->name('id-card');
            Route::get('/id-card/print', [IdCardController::class, 'printStudentPortal'])
                ->middleware('module:id_cards')
                ->name('id-card.print');
            Route::get('/attendance', [StudentDashboardController::class, 'attendance'])
                ->middleware('module:student_attendance')
                ->name('attendance');
            Route::get('/fees', [StudentDashboardController::class, 'fees'])
                ->middleware('module:fees')
                ->name('fees');
            Route::get('/fees/receipt/{feeCollection}', [StudentDashboardController::class, 'feeReceipt'])
                ->middleware('module:fees')
                ->name('fee-receipt');
            Route::middleware('module:timetable')->group(function () {
                Route::get('/timetable', [StudentDashboardController::class, 'timetable'])
                    ->name('timetable');
                Route::get('/timetable/print', [StudentDashboardController::class, 'printTimetable'])
                    ->name('print-timetable');
            });
            Route::middleware('module:homework')->group(function () {
                Route::get('/homework', [StudentDashboardController::class, 'homework'])
                    ->name('homework');
                Route::get('/homework/{homework}/attachments/{attachment}/download', [StudentDashboardController::class, 'downloadHomeworkAttachment'])
                    ->whereNumber(['homework', 'attachment'])
                    ->name('homework.download');
            });
            Route::middleware('module:exams_results')->group(function () {
                Route::get('/results', [StudentDashboardController::class, 'results'])
                    ->name('results');
                Route::get('/results/print', [StudentDashboardController::class, 'printReportCard'])
                    ->name('print-report-card');
            });
            Route::get('/library', [StudentDashboardController::class, 'library'])
                ->middleware('module:library')
                ->name('library');
            Route::get('/transport', [StudentDashboardController::class, 'transport'])
                ->middleware('module:transport')
                ->name('transport');
            Route::get('/notices', [StudentDashboardController::class, 'notices'])
                ->middleware('module:notices')
                ->name('notices');
            Route::prefix('calendar')->name('calendar')->middleware('module:school_calendar')->group(function () {
                Route::get('/', [StudentDashboardController::class, 'calendar']);
                Route::get('/events', [StudentDashboardController::class, 'calendarEvents'])->name('.events');
                Route::get('/print', [StudentDashboardController::class, 'calendarPrint'])->name('.print');
                Route::get('/year', [StudentDashboardController::class, 'calendarYear'])->name('.year');
                Route::get('/print-year', [StudentDashboardController::class, 'calendarPrintYear'])->name('.print-year');
            });
        });

        // ── Leave Management (all authenticated users) ────────────
        Route::prefix('leave')->name('tenant.leave.')->middleware('module:leave')->group(function () {
            Route::get('/', [LeaveController::class, 'index'])->name('index');
            Route::get('/apply', [LeaveController::class, 'create'])->name('create');
            Route::post('/', [LeaveController::class, 'store'])->name('store');
            Route::get('/{leave}', [LeaveController::class, 'show'])->name('show');
            Route::post('/{leave}/approve', [LeaveController::class, 'approve'])->name('approve');
            Route::post('/{leave}/reject', [LeaveController::class, 'reject'])->name('reject');
            Route::post('/{leave}/cancel', [LeaveController::class, 'cancel'])->name('cancel');
        });

        // ── Notifications ─────────────────────────────────────────
        Route::prefix('notifications')->name('tenant.notifications.')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::get('/{id}/read', [NotificationController::class, 'markRead'])->name('read');
            Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('mark-all-read');
        });

        // ── In-App Portal Switching (Staff <-> Linked Parent) ────
        Route::post('/portal-switch/parent', [PortalSwitchController::class, 'switchToParent'])
            ->name('tenant.portal-switch.to-parent');
        Route::post('/portal-switch/staff', [PortalSwitchController::class, 'switchToStaff'])
            ->name('tenant.portal-switch.to-staff');

        // ── Account Security (all authenticated users) ───────────
        Route::prefix('account')->name('tenant.account.')->group(function () {
            Route::get('/password', [PasswordController::class, 'edit'])
                ->name('password.edit');
            Route::put('/password', [PasswordController::class, 'update'])
                ->name('password.update');
        });

    });

});

Route::get('/translate', TranslateController::class)
    ->name('tenant.translate')
    ->middleware([
        'web',
        InitializeTenancyByDomain::class,
        PreventAccessFromCentralDomains::class,
        'auth:tenant',
    ]);
