<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Core Platform Features (Always Enabled)
    |--------------------------------------------------------------------------
    |
    | Essential capabilities required for every school tenant to operate.
    | Displayed as locked/enabled in the Super Admin module manager.
    |
    */
    'core' => [
        'core_platform' => [
            'label' => 'Core Platform & Academic Setup',
            'description' => 'Authentication, dashboards, school settings, academic years, classes, sections, subjects, student/staff/parent directories, and staff permissions.',
            'icon' => 'tabler-shield-lock',
            'category' => 'Core',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Configurable School Modules
    |--------------------------------------------------------------------------
    |
    | Super Admin can enable or disable any of these modules per school.
    | Setting `default_enabled` controls behavior for new schools and existing
    | tenants whose `enabled_modules` column is null or omits a newly added key.
    |
    */
    'modules' => [
        'fees' => [
            'label' => 'Fee Management',
            'description' => 'Fee structures, fee heads, concessions, fee collection, receipts, and student/parent fee views.',
            'icon' => 'tabler-cash',
            'color' => 'warning',
            'category' => 'Finance',
            'default_enabled' => true,
        ],
        'payroll' => [
            'label' => 'Staff Payroll',
            'description' => 'Salary components, staff salary structures, attendance & leave LOP payroll runs, salary payments, and printable payslips.',
            'icon' => 'tabler-wallet',
            'color' => 'success',
            'category' => 'Finance',
            'default_enabled' => true,
        ],
        'student_attendance' => [
            'label' => 'Student Attendance',
            'description' => 'Daily student attendance marking, monthly student reports, and student/parent attendance tracking.',
            'icon' => 'tabler-user-check',
            'color' => 'primary',
            'category' => 'Attendance',
            'default_enabled' => true,
        ],
        'staff_attendance' => [
            'label' => 'Staff Attendance',
            'description' => 'Daily staff attendance marking, monthly staff reports, and staff self-attendance summaries.',
            'icon' => 'tabler-id-badge',
            'color' => 'info',
            'category' => 'Attendance',
            'default_enabled' => true,
        ],
        'exams_results' => [
            'label' => 'Exams, Marks & Report Cards',
            'description' => 'Exam schedules, marks entry, grade scales, printable report cards, and student/parent results.',
            'icon' => 'tabler-certificate',
            'color' => 'success',
            'category' => 'Academics',
            'default_enabled' => true,
        ],
        'timetable' => [
            'label' => 'Timetable Management',
            'description' => 'Class period slots, teacher timetables, printable schedules, and student/parent timetable views.',
            'icon' => 'tabler-calendar-time',
            'color' => 'primary',
            'category' => 'Academics',
            'default_enabled' => true,
        ],
        'homework' => [
            'label' => 'Homework & Classwork',
            'description' => 'Daily homework and classwork assignments, file attachments, completion tracking, and student/parent portal views.',
            'icon' => 'tabler-notebook',
            'color' => 'info',
            'category' => 'Academics',
            'default_enabled' => true,
        ],
        'library' => [
            'label' => 'Library Management',
            'description' => 'Book catalogue, library memberships, book issue/return circulation, fines, and student/parent issued book views.',
            'icon' => 'tabler-books',
            'color' => 'info',
            'category' => 'Operations',
            'default_enabled' => true,
        ],
        'inventory' => [
            'label' => 'Inventory & Asset Management',
            'description' => 'Multi-store stock tracking, vendors, purchase orders, goods receipts, consumable/returnable issues, fixed asset register, and visual stock analytics.',
            'icon' => 'tabler-packages',
            'color' => 'primary',
            'category' => 'Operations',
            'default_enabled' => true,
        ],
        'transport' => [
            'label' => 'Transport Management',
            'description' => 'Fleet & compliance registry, drivers/attendants, routes & stops, student/staff allocations, bus passes, fuel/maintenance logs, fee linkage, and analytics.',
            'icon' => 'tabler-bus',
            'color' => 'warning',
            'category' => 'Operations',
            'default_enabled' => true,
        ],
        'notices' => [
            'label' => 'Notices & Circulars',
            'description' => 'School announcements, audience-targeted circulars, and dashboard notice boards.',
            'icon' => 'tabler-speakerphone',
            'color' => 'warning',
            'category' => 'Communication',
            'default_enabled' => true,
        ],
        'school_calendar' => [
            'label' => 'School Calendar',
            'description' => 'Interactive school calendar with holidays, exams overlay, PTMs, vacations, activities, and printable wall calendars.',
            'icon' => 'tabler-calendar-event',
            'color' => 'primary',
            'category' => 'Communication',
            'default_enabled' => true,
        ],
        'portal_banners' => [
            'label' => 'Portal Banners & Greetings',
            'description' => 'Scheduled occasion, announcement, emergency, and permanent banners plus automated student & staff birthday greetings across portals.',
            'icon' => 'tabler-sparkles',
            'color' => 'primary',
            'category' => 'Communication',
            'default_enabled' => true,
        ],
        'leave' => [
            'label' => 'Leave Management',
            'description' => 'Leave applications and approval workflows for staff, students, and parents.',
            'icon' => 'tabler-calendar-off',
            'color' => 'secondary',
            'category' => 'Operations',
            'default_enabled' => true,
        ],
        'student_promotion' => [
            'label' => 'Student Promotion',
            'description' => 'Bulk promotion of students across classes and academic years.',
            'icon' => 'tabler-trending-up',
            'color' => 'success',
            'category' => 'Student Lifecycle',
            'default_enabled' => true,
        ],
        'transfer_certificates' => [
            'label' => 'Transfer Certificates (TC)',
            'description' => 'Issue, print, and manage official student transfer certificates.',
            'icon' => 'tabler-file-certificate',
            'color' => 'primary',
            'category' => 'Student Lifecycle',
            'default_enabled' => true,
        ],
        'id_cards' => [
            'label' => 'ID Card Generation',
            'description' => 'Generate and print barcode-enabled student and staff ID cards with customizable templates.',
            'icon' => 'tabler-id',
            'color' => 'primary',
            'category' => 'Operations',
            'default_enabled' => true,
        ],
        'activity_logs' => [
            'label' => 'Audit / Activity Logs',
            'description' => 'School-wide audit trail of user and administrative actions.',
            'icon' => 'tabler-history',
            'color' => 'dark',
            'category' => 'Administration',
            'default_enabled' => true,
        ],
        'parent_portal' => [
            'label' => 'Parent Portal',
            'description' => 'Dedicated portal login and child tracking views for parents.',
            'icon' => 'tabler-heart-handshake',
            'color' => 'primary',
            'category' => 'Portals',
            'default_enabled' => true,
        ],
        'student_portal' => [
            'label' => 'Student Portal',
            'description' => 'Dedicated portal login and self-service dashboard for students.',
            'icon' => 'tabler-school',
            'color' => 'info',
            'category' => 'Portals',
            'default_enabled' => true,
        ],
        'public_website' => [
            'label' => 'Public School Website',
            'description' => 'Public-facing school homepage and contact inquiry form (redirects to login when disabled).',
            'icon' => 'tabler-world',
            'color' => 'success',
            'category' => 'Website',
            'default_enabled' => true,
        ],
    ],

];
