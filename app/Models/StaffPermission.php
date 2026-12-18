<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffPermission extends Model
{
    protected $connection = 'tenant';

    protected $table = 'staff_permissions';

    protected $fillable = [
        'user_id',
        'can_mark_student_attendance',
        'can_mark_staff_attendance',
        'can_view_attendance_reports',
        'can_view_staff_attendance_reports',
        'can_enter_marks',
        'can_view_exams',
        'can_manage_exams',
        'can_view_report_cards',
        'can_manage_timetable',
        'can_view_timetable',
        'can_view_homework',
        'can_manage_homework',
        'can_post_notices',
        'can_view_notices',
        'can_view_calendar',
        'can_manage_calendar',
        'can_manage_banners',
        'can_collect_fees',
        'can_waive_fees',
        'can_view_fee_reports',
        'can_manage_fee_setup',
        'can_view_payroll',
        'can_manage_payroll',
        'can_view_students',
        'can_view_student_contact_info',
        'can_view_all_classes',
        'allowed_class_ids',
        'can_manage_students',
        'can_promote_students',
        'can_manage_transfer_certificates',
        'can_generate_id_cards',
        'can_view_staff',
        'can_view_staff_sensitive_info',
        'can_view_parents',
        'can_manage_parents',
        'can_manage_library',
        'can_view_inventory',
        'can_manage_inventory',
        'can_view_transport',
        'can_manage_transport',
        'can_approve_student_leave',
    ];

    protected $casts = [
        'can_mark_student_attendance' => 'boolean',
        'can_mark_staff_attendance' => 'boolean',
        'can_view_attendance_reports' => 'boolean',
        'can_view_staff_attendance_reports' => 'boolean',
        'can_enter_marks' => 'boolean',
        'can_view_exams' => 'boolean',
        'can_manage_exams' => 'boolean',
        'can_view_report_cards' => 'boolean',
        'can_manage_timetable' => 'boolean',
        'can_view_timetable' => 'boolean',
        'can_view_homework' => 'boolean',
        'can_manage_homework' => 'boolean',
        'can_post_notices' => 'boolean',
        'can_view_notices' => 'boolean',
        'can_view_calendar' => 'boolean',
        'can_manage_calendar' => 'boolean',
        'can_manage_banners' => 'boolean',
        'can_collect_fees' => 'boolean',
        'can_waive_fees' => 'boolean',
        'can_view_fee_reports' => 'boolean',
        'can_manage_fee_setup' => 'boolean',
        'can_view_payroll' => 'boolean',
        'can_manage_payroll' => 'boolean',
        'can_view_students' => 'boolean',
        'can_view_student_contact_info' => 'boolean',
        'can_view_all_classes' => 'boolean',
        'allowed_class_ids' => 'array',
        'can_manage_students' => 'boolean',
        'can_promote_students' => 'boolean',
        'can_manage_transfer_certificates' => 'boolean',
        'can_generate_id_cards' => 'boolean',
        'can_view_staff' => 'boolean',
        'can_view_staff_sensitive_info' => 'boolean',
        'can_view_parents' => 'boolean',
        'can_manage_parents' => 'boolean',
        'can_manage_library' => 'boolean',
        'can_view_inventory' => 'boolean',
        'can_manage_inventory' => 'boolean',
        'can_view_transport' => 'boolean',
        'can_manage_transport' => 'boolean',
        'can_approve_student_leave' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'user_id');
    }

    /**
     * Default permission set for a given role.
     *
     * @return array<string, bool>
     */
    public static function defaultsForRole(string $role): array
    {
        $base = [
            'can_mark_student_attendance' => false,
            'can_mark_staff_attendance' => false,
            'can_view_attendance_reports' => false,
            'can_view_staff_attendance_reports' => false,
            'can_enter_marks' => false,
            'can_view_exams' => false,
            'can_manage_exams' => false,
            'can_view_report_cards' => false,
            'can_manage_timetable' => false,
            'can_view_timetable' => false,
            'can_view_homework' => false,
            'can_manage_homework' => false,
            'can_post_notices' => false,
            'can_view_notices' => true,
            'can_view_calendar' => true,
            'can_manage_calendar' => false,
            'can_manage_banners' => false,
            'can_collect_fees' => false,
            'can_waive_fees' => false,
            'can_view_fee_reports' => false,
            'can_manage_fee_setup' => false,
            'can_view_payroll' => false,
            'can_manage_payroll' => false,
            'can_view_students' => false,
            'can_view_student_contact_info' => false,
            'can_view_all_classes' => false,
            'can_manage_students' => false,
            'can_promote_students' => false,
            'can_manage_transfer_certificates' => false,
            'can_generate_id_cards' => false,
            'can_view_staff' => false,
            'can_view_staff_sensitive_info' => false,
            'can_view_parents' => false,
            'can_manage_parents' => false,
            'can_manage_library' => false,
            'can_view_inventory' => false,
            'can_manage_inventory' => false,
            'can_view_transport' => false,
            'can_manage_transport' => false,
            'can_approve_student_leave' => false,
        ];

        $overrides = match ($role) {
            'teacher' => [
                'can_mark_student_attendance' => true,
                'can_enter_marks' => true,
                'can_view_exams' => true,
                'can_view_report_cards' => true,
                'can_view_timetable' => true,
                'can_view_homework' => true,
                'can_manage_homework' => true,
                'can_view_students' => true,
                'can_approve_student_leave' => true,
            ],
            'accountant' => [
                'can_view_staff_attendance_reports' => true,
                'can_collect_fees' => true,
                'can_view_fee_reports' => true,
            ],
            'librarian' => [
                'can_view_timetable' => true,
                'can_view_homework' => true,
                'can_manage_homework' => true,
                'can_manage_library' => true,
            ],
            'receptionist' => [
                'can_view_timetable' => true,
                'can_view_homework' => true,
                'can_manage_homework' => true,
                'can_post_notices' => true,
                'can_collect_fees' => true,
                'can_view_fee_reports' => true,
                'can_view_students' => true,
                'can_view_staff' => true,
                'can_view_parents' => true,
            ],
            default => [],
        };

        return array_merge($base, $overrides);
    }

    /**
     * Human-readable labels for permission keys.
     *
     * @return array<string, array{label: string, description: string, icon: string, group: string, modules: list<string>}>
     */
    public static function permissionMeta(): array
    {
        return [
            'can_mark_student_attendance' => ['label' => 'Mark Student Attendance', 'description' => 'Take daily student attendance for assigned classes', 'icon' => 'tabler-user-check', 'group' => 'Attendance', 'modules' => ['student_attendance']],
            'can_mark_staff_attendance' => ['label' => 'Mark Staff Attendance', 'description' => 'Take daily staff attendance (excluding self & admin)', 'icon' => 'tabler-id-badge', 'group' => 'Attendance', 'modules' => ['staff_attendance']],
            'can_view_attendance_reports' => ['label' => 'View Student Attendance Reports', 'description' => 'Access student attendance analytics & exports', 'icon' => 'tabler-chart-bar', 'group' => 'Attendance', 'modules' => ['student_attendance']],
            'can_view_staff_attendance_reports' => ['label' => 'View Staff Attendance Reports', 'description' => 'Access monthly & daily staff attendance reports (HR/Payroll)', 'icon' => 'tabler-report-analytics', 'group' => 'Attendance', 'modules' => ['staff_attendance']],
            'can_enter_marks' => ['label' => 'Enter Marks', 'description' => 'Enter exam marks for assigned subjects & classes', 'icon' => 'tabler-pencil', 'group' => 'Academics', 'modules' => ['exams_results']],
            'can_view_exams' => ['label' => 'View Exams', 'description' => 'View exam schedule & export marks', 'icon' => 'tabler-clipboard-list', 'group' => 'Academics', 'modules' => ['exams_results']],
            'can_manage_exams' => ['label' => 'Manage Exams & Grade Scales', 'description' => 'Create/edit exams, publish results, and configure grade scales', 'icon' => 'tabler-award', 'group' => 'Academics', 'modules' => ['exams_results']],
            'can_view_report_cards' => ['label' => 'View Report Cards', 'description' => 'Access student result cards', 'icon' => 'tabler-certificate', 'group' => 'Academics', 'modules' => ['exams_results']],
            'can_manage_timetable' => ['label' => 'Manage Timetable', 'description' => 'Create/edit class timetables and period slots', 'icon' => 'tabler-calendar-time', 'group' => 'Timetable', 'modules' => ['timetable']],
            'can_view_timetable' => ['label' => 'View Timetable', 'description' => 'View teacher/class timetable', 'icon' => 'tabler-calendar', 'group' => 'Timetable', 'modules' => ['timetable']],
            'can_view_homework' => ['label' => 'View Homework & Classwork', 'description' => 'View homework and classwork assignments for assigned classes', 'icon' => 'tabler-notebook', 'group' => 'Academics', 'modules' => ['homework']],
            'can_manage_homework' => ['label' => 'Manage Homework & Classwork', 'description' => 'Create, edit, upload attachments, and review completion for assigned classes/subjects', 'icon' => 'tabler-books', 'group' => 'Academics', 'modules' => ['homework']],
            'can_post_notices' => ['label' => 'Post Notices', 'description' => 'Publish school notices', 'icon' => 'tabler-speakerphone', 'group' => 'Communication', 'modules' => ['notices']],
            'can_view_notices' => ['label' => 'View Notices', 'description' => 'Read published notices', 'icon' => 'tabler-bell', 'group' => 'Communication', 'modules' => ['notices']],
            'can_view_calendar' => ['label' => 'View School Calendar', 'description' => 'View school events, holidays, vacations, and exam schedules', 'icon' => 'tabler-calendar-event', 'group' => 'Communication', 'modules' => ['school_calendar']],
            'can_manage_calendar' => ['label' => 'Manage School Calendar', 'description' => 'Create, edit, reschedule, and delete school calendar events', 'icon' => 'tabler-calendar-plus', 'group' => 'Communication', 'modules' => ['school_calendar']],
            'can_manage_banners' => ['label' => 'Manage Portal Banners & Greetings', 'description' => 'Create, schedule, target, and manage occasion banners and automated birthday greetings', 'icon' => 'tabler-sparkles', 'group' => 'Communication', 'modules' => ['portal_banners']],
            'can_collect_fees' => ['label' => 'Collect Fees', 'description' => 'Record fee payments and generate demands', 'icon' => 'tabler-cash', 'group' => 'Finance', 'modules' => ['fees']],
            'can_waive_fees' => ['label' => 'Waive Fee Demands', 'description' => 'Approve/apply fee waivers & write-offs on student demands', 'icon' => 'tabler-discount-off', 'group' => 'Finance', 'modules' => ['fees']],
            'can_view_fee_reports' => ['label' => 'View Fee Reports', 'description' => 'Access fee collection reports & receipts', 'icon' => 'tabler-report-money', 'group' => 'Finance', 'modules' => ['fees']],
            'can_manage_fee_setup' => ['label' => 'Manage Fee Setup & Concessions', 'description' => 'Configure fee heads, class structures, and concessions', 'icon' => 'tabler-file-invoice', 'group' => 'Finance', 'modules' => ['fees']],
            'can_view_payroll' => ['label' => 'View Staff Payroll', 'description' => 'View salary structures, monthly payroll runs, and staff payslips', 'icon' => 'tabler-wallet', 'group' => 'Finance', 'modules' => ['payroll']],
            'can_manage_payroll' => ['label' => 'Manage Staff Payroll', 'description' => 'Configure pay heads, assign salary structures, generate/lock payroll, and mark payments', 'icon' => 'tabler-cash-register', 'group' => 'Finance', 'modules' => ['payroll']],
            'can_view_students' => ['label' => 'View Students', 'description' => 'Access assigned class student directory (turn off School-Wide Academic Access to limit by class)', 'icon' => 'tabler-users', 'group' => 'People', 'modules' => []],
            'can_view_student_contact_info' => ['label' => 'View Student & Parent Contact Info', 'description' => 'View full student/parent mobile numbers, WhatsApp, email & address (otherwise masked to last 4 digits)', 'icon' => 'tabler-phone-check', 'group' => 'People', 'modules' => []],
            'can_view_all_classes' => ['label' => 'School-Wide Academic Access', 'description' => 'Access all classes/sections across students, parents, attendance, marks & results (off = limited class access)', 'icon' => 'tabler-building-community', 'group' => 'Academics', 'modules' => []],
            'can_manage_students' => ['label' => 'Manage Students', 'description' => 'Admit, edit, import, verify docs & reset passwords (school-wide)', 'icon' => 'tabler-user-plus', 'group' => 'People', 'modules' => []],
            'can_promote_students' => ['label' => 'Promote Students', 'description' => 'Promote students across classes and sessions', 'icon' => 'tabler-trending-up', 'group' => 'People', 'modules' => ['student_promotion']],
            'can_manage_transfer_certificates' => ['label' => 'Manage Transfer Certificates', 'description' => 'Issue, print, and cancel student TCs', 'icon' => 'tabler-file-certificate', 'group' => 'People', 'modules' => ['transfer_certificates']],
            'can_generate_id_cards' => ['label' => 'Generate ID Cards', 'description' => 'Generate and print barcode-enabled student and staff ID cards', 'icon' => 'tabler-id', 'group' => 'People', 'modules' => ['id_cards']],
            'can_view_staff' => ['label' => 'View Staff', 'description' => 'Access staff directory (work profile)', 'icon' => 'tabler-chalkboard', 'group' => 'People', 'modules' => []],
            'can_view_staff_sensitive_info' => ['label' => 'View Staff HR & Payroll PII', 'description' => 'View colleagues’ salary, Aadhaar/PAN, address, attendance & HR documents', 'icon' => 'tabler-shield-lock', 'group' => 'People', 'modules' => []],
            'can_view_parents' => ['label' => 'View Parents', 'description' => 'Access parent directory', 'icon' => 'tabler-users-group', 'group' => 'People', 'modules' => []],
            'can_manage_parents' => ['label' => 'Manage Parents', 'description' => 'Edit parents, link students & reset passwords', 'icon' => 'tabler-user-cog', 'group' => 'People', 'modules' => []],
            'can_manage_library' => ['label' => 'Manage Library', 'description' => 'Issue, return, and manage library books', 'icon' => 'tabler-books', 'group' => 'Library', 'modules' => ['library']],
            'can_view_inventory' => ['label' => 'View Inventory & Reports', 'description' => 'View inventory analytics, stock levels, purchase orders, issues, and stock reports', 'icon' => 'tabler-packages', 'group' => 'Inventory', 'modules' => ['inventory']],
            'can_manage_inventory' => ['label' => 'Manage Inventory & Assets', 'description' => 'Manage items, stores, vendors, POs, GRNs, issues, transfers, stock adjustments, and fixed assets', 'icon' => 'tabler-building-warehouse', 'group' => 'Inventory', 'modules' => ['inventory']],
            'can_view_transport' => ['label' => 'View Transport & Analytics', 'description' => 'View fleet, routes, stops, commuter allocations, manifests, and transport reports', 'icon' => 'tabler-bus', 'group' => 'Transport', 'modules' => ['transport']],
            'can_manage_transport' => ['label' => 'Manage Transport & Fleet', 'description' => 'Manage vehicles, crew, routes, stops, student/staff allocations, fuel, maintenance, and transport fees', 'icon' => 'tabler-steering-wheel', 'group' => 'Transport', 'modules' => ['transport']],
            'can_approve_student_leave' => ['label' => 'Approve Student Leave', 'description' => 'Review and approve/reject student leave applications', 'icon' => 'tabler-calendar-check', 'group' => 'Leave', 'modules' => ['leave']],
        ];
    }
}
