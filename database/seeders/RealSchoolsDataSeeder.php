<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\BookIssue;
use App\Models\ClassSubject;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\FeeCollection;
use App\Models\FeeCollectionItem;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\FeeStructure;
use App\Models\GradeScale;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\LibraryBook;
use App\Models\LibraryMember;
use App\Models\Notice;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\SectionSubjectTeacher;
use App\Models\StaffAddress;
use App\Models\StaffAttendance;
use App\Models\StaffPermission;
use App\Models\StaffProfile;
use App\Models\StudentAcademicHistory;
use App\Models\StudentAddress;
use App\Models\StudentAttendance;
use App\Models\StudentBankDetail;
use App\Models\StudentFamilyDetail;
use App\Models\StudentFeeOverride;
use App\Models\StudentMark;
use App\Models\StudentProfile;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Models\TimetableSlot;
use App\Models\TransferCertificate;
use App\Services\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RealSchoolsDataSeeder extends Seeder
{
    /**
     * Standard demo password across all seeded accounts.
     */
    public const DEFAULT_PASSWORD = 'Password@123';

    /**
     * Number of students per school (distributed across classes).
     */
    public int $studentsPerSchool = 75;

    /**
     * If true, resets existing demo school databases.
     */
    public bool $fresh = false;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $schools = $this->getSchoolsDefinitions();

        $this->command?->info('=====================================================');
        $this->command?->info('  Starting Real Schools Seeding (All Modules Ready)  ');
        $this->command?->info('=====================================================');

        foreach ($schools as $schoolDef) {
            $this->seedSingleSchool($schoolDef);
        }

        $this->command?->newLine();
        $this->command?->info('All 3 demo schools successfully provisioned and seeded!');
        $this->command?->info('Default login password for all seeded accounts: '.self::DEFAULT_PASSWORD);
        $this->command?->info('=====================================================');
    }

    /**
     * Definitions of the 3 realistic Indian schools.
     */
    public function getSchoolsDefinitions(): array
    {
        return [
            [
                'id' => 'dpa',
                'subdomain' => 'dpa',
                'school_name' => 'Delhi Public Academy',
                'school_name_hi' => 'दिल्ली पब्लिक एकेडमी',
                'tagline' => 'Service Before Self',
                'tagline_hi' => 'स्वार्थ से पहले सेवा',
                'board_affiliation' => 'CBSE',
                'school_code' => '20451',
                'affiliation_number' => 'CBSE/AFF/2130892',
                'udise_code' => '07010203401',
                'principal_name' => 'Dr. Arvind Swaminathan',
                'principal_name_hi' => 'डॉ. अरविंद स्वामीनाथन',
                'email' => 'admin@dpa.test',
                'phone' => '+91 11 2684 4567',
                'phone_alt' => '+91 98112 34567',
                'website' => 'https://dpa-delhi.edu.in',
                'address_line1' => 'Sector 4, R.K. Puram',
                'address_line1_hi' => 'सेक्टर 4, आर.के. पुरम',
                'address_line2' => 'Near Ring Road',
                'address_line2_hi' => 'रिंग रोड के पास',
                'city' => 'New Delhi',
                'city_hi' => 'नई दिल्ली',
                'state' => 'Delhi',
                'state_hi' => 'दिल्ली',
                'pincode' => '110022',
                'country' => 'India',
                'primary_color' => '#1e3a8a',
                'per_student_rate' => 30,
                'billing_cycle' => 'monthly',
                'locality' => [
                    'streets' => ['Shanti Path', 'Ring Road', 'Africa Avenue', 'Nelson Mandela Marg', 'Munirka Marg'],
                    'cities' => ['New Delhi'],
                    'states' => ['Delhi'],
                    'pincodes' => ['110022', '110016', '110067', '110070', '110029'],
                ],
            ],
            [
                'id' => 'stxaviers',
                'subdomain' => 'stxaviers',
                'school_name' => "St. Xavier's High School",
                'school_name_hi' => 'सेंट जेवियर्स हाई स्कूल',
                'tagline' => 'Semper Sursum - Always Upward',
                'tagline_hi' => 'सदैव उत्कर्ष की ओर',
                'board_affiliation' => 'ICSE',
                'school_code' => '11203',
                'affiliation_number' => 'ICSE/MAH/10452',
                'udise_code' => '27230104512',
                'principal_name' => "Fr. Francis D'Souza, S.J.",
                'principal_name_hi' => 'फादर फ्रांसिस डिसूजा',
                'email' => 'admin@stxaviers.test',
                'phone' => '+91 22 2262 1450',
                'phone_alt' => '+91 98201 98765',
                'website' => 'https://stxaviersmumbai.org',
                'address_line1' => '5, Mahapalika Marg, Dhobi Talao',
                'address_line1_hi' => '5, महापालिका मार्ग, धोबी तालाब',
                'address_line2' => 'Fort Area',
                'address_line2_hi' => 'फोर्ट क्षेत्र',
                'city' => 'Mumbai',
                'city_hi' => 'मुंबई',
                'state' => 'Maharashtra',
                'state_hi' => 'महाराष्ट्र',
                'pincode' => '400001',
                'country' => 'India',
                'primary_color' => '#0f766e',
                'per_student_rate' => 40,
                'billing_cycle' => 'quarterly',
                'locality' => [
                    'streets' => ['Mahapalika Marg', 'Marine Drive', 'Linking Road', 'SV Road', 'Colaba Causeway'],
                    'cities' => ['Mumbai'],
                    'states' => ['Maharashtra'],
                    'pincodes' => ['400001', '400020', '400050', '400052', '400005'],
                ],
            ],
            [
                'id' => 'greenwood',
                'subdomain' => 'greenwood',
                'school_name' => 'Greenwood International School',
                'school_name_hi' => 'ग्रीनवुड इंटरनेशनल स्कूल',
                'tagline' => 'Igniting Curiosity, Inspiring Leadership',
                'tagline_hi' => 'जिज्ञासा और नेतृत्व का संगम',
                'board_affiliation' => 'CBSE',
                'school_code' => '45621',
                'affiliation_number' => 'CBSE/KA/830419',
                'udise_code' => '29200405102',
                'principal_name' => 'Dr. Shailaja V. Rao',
                'principal_name_hi' => 'डॉ. शैलजा वी. राव',
                'email' => 'admin@greenwood.test',
                'phone' => '+91 80 2843 6000',
                'phone_alt' => '+91 99001 23456',
                'website' => 'https://greenwoodhigh.edu.in',
                'address_line1' => 'Chikkawadayarapura, Gunjur Post',
                'address_line1_hi' => 'चिक्कावडयारपुरा, गुंजुर पोस्ट',
                'address_line2' => 'Varthur Sarjapur Road',
                'address_line2_hi' => 'वरथुर सरजापुर रोड',
                'city' => 'Bengaluru',
                'city_hi' => 'बेंगलुरु',
                'state' => 'Karnataka',
                'state_hi' => 'कर्नाटक',
                'pincode' => '560087',
                'country' => 'India',
                'primary_color' => '#15803d',
                'per_student_rate' => 50,
                'billing_cycle' => 'monthly',
                'locality' => [
                    'streets' => ['Sarjapur Main Road', 'Whitefield Road', 'Indiranagar 100ft Road', 'Koramangala 80ft Road', 'HSR Layout Sector 2'],
                    'cities' => ['Bengaluru'],
                    'states' => ['Karnataka'],
                    'pincodes' => ['560087', '560066', '560038', '560034', '560102'],
                ],
            ],
        ];
    }

    /**
     * Provision and seed an individual school.
     */
    public function seedSingleSchool(array $def): void
    {
        $this->command?->info("--> Provisioning School: {$def['school_name']} ({$def['id']})...");

        $tenant = Tenant::find($def['id']);

        if ($this->fresh && $tenant) {
            $this->command?->warn("    Removing existing tenant {$def['id']} due to --fresh flag...");
            tenancy()->end();
            // Drop tenant DB if exists in MySQL
            $prefix = config('tenancy.database.prefix', 'school_');
            $dbName = $prefix.$def['id'];
            DB::statement("DROP DATABASE IF EXISTS `{$dbName}`");
            $tenant->delete();
            $tenant = null;
        }

        if (! $tenant) {
            // Create tenant record in Central DB
            $tenant = Tenant::create([
                'id' => $def['id'],
                'school_name' => $def['school_name'],
                'school_name_hi' => $def['school_name_hi'],
                'tagline' => $def['tagline'],
                'tagline_hi' => $def['tagline_hi'],
                'email' => $def['email'],
                'phone' => $def['phone'],
                'phone_alt' => $def['phone_alt'],
                'website' => $def['website'],
                'address_line1' => $def['address_line1'],
                'address_line1_hi' => $def['address_line1_hi'],
                'address_line2' => $def['address_line2'],
                'address_line2_hi' => $def['address_line2_hi'],
                'city' => $def['city'],
                'city_hi' => $def['city_hi'],
                'state' => $def['state'],
                'state_hi' => $def['state_hi'],
                'pincode' => $def['pincode'],
                'country' => $def['country'],
                'board_affiliation' => $def['board_affiliation'],
                'school_code' => $def['school_code'],
                'affiliation_number' => $def['affiliation_number'],
                'udise_code' => $def['udise_code'],
                'principal_name' => $def['principal_name'],
                'principal_name_hi' => $def['principal_name_hi'],
                'primary_color' => $def['primary_color'],
                'per_student_rate' => $def['per_student_rate'],
                'billing_cycle' => $def['billing_cycle'],
                'subscription_status' => 'active',
                'provisioned_at' => now()->subMonths(3)->toDateString(),
                'is_active' => true,
            ]);

            // Create domain
            $centralDomain = config('tenancy.central_domains')[0] ?? 'school-saas.test';
            $fullDomain = $def['subdomain'].'.'.$centralDomain;
            $tenant->domains()->create(['domain' => $fullDomain]);
        } else {
            // Ensure domain exists
            $centralDomain = config('tenancy.central_domains')[0] ?? 'school-saas.test';
            $fullDomain = $def['subdomain'].'.'.$centralDomain;
            if (! $tenant->domains()->where('domain', $fullDomain)->exists()) {
                $tenant->domains()->create(['domain' => $fullDomain]);
            }
        }

        // Initialize tenant context
        tenancy()->initialize($tenant);

        try {
            $this->seedTenantModules($tenant, $def);
        } finally {
            tenancy()->end();
        }

        // Create initial subscription after students exist so the snapshot matches live count
        if (! Subscription::where('tenant_id', $tenant->id)->exists()) {
            app(SubscriptionService::class)->createInitialSubscription($tenant);
        }

        $this->command?->info("    [✓] {$def['school_name']} seeded completely!");
    }

    /**
     * Seed all tenant modules inside the tenant database.
     */
    protected function seedTenantModules(Tenant $tenant, array $def): void
    {
        // 1. Academic Years
        $academicYear = $this->seedAcademicYears();

        // 2. Classes & Sections
        $classesData = $this->seedClassesAndSections($academicYear);

        // 3. Staff & Permissions
        $staffMembers = $this->seedStaff($tenant, $def);

        // 4. Assign Class Teachers & Curriculum Subjects
        $this->assignSubjectsAndClassTeachers($classesData, $staffMembers);

        // 5. Students & Parents (Families, Addresses, Bank, Academic History)
        $students = $this->seedStudentsAndParents($academicYear, $classesData, $def);

        // 6. Fee Heads, Structures, Demands & Collections
        $this->seedFeeManagement($academicYear, $classesData, $students, $staffMembers);

        // 7. Timetable Slots & Entries
        $this->seedTimetable($academicYear, $classesData, $staffMembers);

        // 8. Daily Attendance for Students & Staff
        $this->seedAttendance($academicYear, $classesData, $students, $staffMembers);

        // 9. Exams, Subjects, Grade Scales & Student Marks
        $this->seedExamsAndMarks($academicYear, $classesData, $students);

        // 10. Library Module (Catalog Books, Memberships, Issues & Fines)
        $this->seedLibrary($students, $staffMembers);

        // 11. Leave Management (Staff & Student Applications)
        $this->seedLeaves($students, $staffMembers);

        // 12. School Notices & Circulars
        $this->seedNotices($staffMembers);

        // 13. Transfer Certificates (Issued & Draft)
        $this->seedTransferCertificates($academicYear, $students, $staffMembers);

        // 14. Activity Logs
        $this->seedActivityLogs($staffMembers);
    }

    /**
     * 1. Seed Academic Years.
     */
    protected function seedAcademicYears(): AcademicYear
    {
        // Completed previous year
        AcademicYear::firstOrCreate(
            ['name' => '2025-2026'],
            [
                'start_date' => '2025-04-01',
                'end_date' => '2026-03-31',
                'is_active' => false,
            ]
        );

        // Active current year
        return AcademicYear::firstOrCreate(
            ['name' => '2026-2027'],
            [
                'start_date' => '2026-04-01',
                'end_date' => '2027-03-31',
                'is_active' => true,
            ]
        );
    }

    /**
     * 2. Seed Classes & Sections (Class 6 to Class 10 with sections A & B).
     */
    protected function seedClassesAndSections(AcademicYear $year): array
    {
        $classList = [
            ['name' => 'Class 6', 'order' => 6],
            ['name' => 'Class 7', 'order' => 7],
            ['name' => 'Class 8', 'order' => 8],
            ['name' => 'Class 9', 'order' => 9],
            ['name' => 'Class 10', 'order' => 10],
        ];

        $classes = [];

        foreach ($classList as $c) {
            $class = SchoolClass::firstOrCreate(
                ['academic_year_id' => $year->id, 'name' => $c['name']],
                [
                    'order' => $c['order'],
                    'has_sections' => true,
                    'capacity' => 80,
                    'description' => "Standard academic grade {$c['name']} under CBSE/ICSE curriculum.",
                ]
            );

            // Sections A and B
            $sectionA = Section::firstOrCreate(
                ['class_id' => $class->id, 'name' => 'A'],
                ['capacity' => 40, 'order' => 1]
            );

            $sectionB = Section::firstOrCreate(
                ['class_id' => $class->id, 'name' => 'B'],
                ['capacity' => 40, 'order' => 2]
            );

            $classes[] = [
                'model' => $class,
                'sections' => [$sectionA, $sectionB],
            ];
        }

        return $classes;
    }

    /**
     * 3. Seed Realistic Staff Profiles, Users, and Permissions.
     */
    protected function seedStaff(Tenant $tenant, array $def): array
    {
        $domain = $tenant->domains->first()?->domain ?? $def['subdomain'].'.test';
        $sub = $def['subdomain'];

        $staffRoster = [
            // Administration / Leadership
            [
                'email' => "admin@{$sub}.test",
                'role' => 'school_admin',
                'first_name' => explode(' ', $def['principal_name'])[0] === 'Dr.' || explode(' ', $def['principal_name'])[0] === 'Fr.'
                    ? explode(' ', $def['principal_name'])[1]
                    : explode(' ', $def['principal_name'])[0],
                'last_name' => explode(' ', $def['principal_name'], 3)[2] ?? (explode(' ', $def['principal_name'], 2)[1] ?? 'Principal'),
                'designation' => 'Principal & Director',
                'department' => 'Administration',
                'staff_type' => 'administrative',
                'qualification' => 'M.Sc., Ph.D., B.Ed.',
                'experience_years' => 22,
                'specialty' => 'Mathematics',
                'gender' => 'male',
                'is_admin' => true,
            ],
            [
                'email' => "vp.meenakshi@{$sub}.test",
                'role' => 'teacher',
                'first_name' => 'Meenakshi',
                'last_name' => 'Sundaram',
                'designation' => 'Vice Principal & PGT English',
                'department' => 'Academics',
                'staff_type' => 'teaching',
                'qualification' => 'M.A. English, M.Ed.',
                'experience_years' => 18,
                'specialty' => 'English',
                'gender' => 'female',
            ],
            // Senior Teaching Faculty
            [
                'email' => "rajesh.sharma@{$sub}.test",
                'role' => 'teacher',
                'first_name' => 'Rajesh',
                'last_name' => 'Sharma',
                'designation' => 'Senior TGT Mathematics',
                'department' => 'Academics',
                'staff_type' => 'teaching',
                'qualification' => 'M.Sc. Mathematics, B.Ed.',
                'experience_years' => 14,
                'specialty' => 'Mathematics',
                'gender' => 'male',
            ],
            [
                'email' => "priya.iyer@{$sub}.test",
                'role' => 'teacher',
                'first_name' => 'Priya',
                'last_name' => 'Iyer',
                'designation' => 'PGT Physics',
                'department' => 'Academics',
                'staff_type' => 'teaching',
                'qualification' => 'M.Sc. Physics, B.Ed.',
                'experience_years' => 11,
                'specialty' => 'Science',
                'gender' => 'female',
            ],
            [
                'email' => "amit.trivedi@{$sub}.test",
                'role' => 'teacher',
                'first_name' => 'Amit',
                'last_name' => 'Trivedi',
                'designation' => 'TGT Chemistry & General Science',
                'department' => 'Academics',
                'staff_type' => 'teaching',
                'qualification' => 'M.Sc. Chemistry, B.Ed.',
                'experience_years' => 9,
                'specialty' => 'Science',
                'gender' => 'male',
            ],
            [
                'email' => "sunita.verma@{$sub}.test",
                'role' => 'teacher',
                'first_name' => 'Sunita',
                'last_name' => 'Verma',
                'designation' => 'TGT Social Science',
                'department' => 'Academics',
                'staff_type' => 'teaching',
                'qualification' => 'M.A. History, B.Ed.',
                'experience_years' => 12,
                'specialty' => 'Social Science',
                'gender' => 'female',
            ],
            [
                'email' => "farooq.ahmed@{$sub}.test",
                'role' => 'teacher',
                'first_name' => 'Mohammed',
                'last_name' => 'Farooq',
                'designation' => 'PGT Computer Science & AI',
                'department' => 'Academics',
                'staff_type' => 'teaching',
                'qualification' => 'MCA, B.Ed.',
                'experience_years' => 8,
                'specialty' => 'Computer Science',
                'gender' => 'male',
            ],
            [
                'email' => "devendra.joshi@{$sub}.test",
                'role' => 'teacher',
                'first_name' => 'Devendra',
                'last_name' => 'Joshi',
                'designation' => 'TGT Hindi & Sanskrit',
                'department' => 'Academics',
                'staff_type' => 'teaching',
                'qualification' => 'M.A. Hindi & Sanskrit, B.Ed.',
                'experience_years' => 15,
                'specialty' => 'Hindi',
                'gender' => 'male',
            ],
            [
                'email' => "kavita.sen@{$sub}.test",
                'role' => 'teacher',
                'first_name' => 'Kavita',
                'last_name' => 'Sen',
                'designation' => 'TGT English Literature',
                'department' => 'Academics',
                'staff_type' => 'teaching',
                'qualification' => 'M.A. English, B.Ed.',
                'experience_years' => 7,
                'specialty' => 'English',
                'gender' => 'female',
            ],
            [
                'email' => "balwinder.singh@{$sub}.test",
                'role' => 'teacher',
                'first_name' => 'Balwinder',
                'last_name' => 'Singh',
                'designation' => 'Physical Education Director (PET)',
                'department' => 'Sports & Physical Education',
                'staff_type' => 'teaching',
                'qualification' => 'M.P.Ed.',
                'experience_years' => 13,
                'specialty' => 'Physical Education',
                'gender' => 'male',
            ],
            [
                'email' => "nandini.roy@{$sub}.test",
                'role' => 'teacher',
                'first_name' => 'Nandini',
                'last_name' => 'Roy',
                'designation' => 'Visual Arts & Cultural Head',
                'department' => 'Arts & Culture',
                'staff_type' => 'teaching',
                'qualification' => 'MFA (Master of Fine Arts)',
                'experience_years' => 10,
                'specialty' => 'Social Science',
                'gender' => 'female',
            ],
            [
                'email' => "ramesh.chandra@{$sub}.test",
                'role' => 'teacher',
                'first_name' => 'Ramesh',
                'last_name' => 'Chandra',
                'designation' => 'TGT Biology & Life Sciences',
                'department' => 'Academics',
                'staff_type' => 'teaching',
                'qualification' => 'M.Sc. Botany, B.Ed.',
                'experience_years' => 10,
                'specialty' => 'Science',
                'gender' => 'male',
            ],
            // Non-Teaching & Support Staff
            [
                'email' => "deepak.chawla@{$sub}.test",
                'role' => 'accountant',
                'first_name' => 'Deepak',
                'last_name' => 'Chawla',
                'designation' => 'Senior Accounts Manager',
                'department' => 'Accounts',
                'staff_type' => 'non_teaching',
                'qualification' => 'M.Com., Inter CA',
                'experience_years' => 11,
                'specialty' => 'Finance',
                'gender' => 'male',
                'is_accountant' => true,
            ],
            [
                'email' => "manoj.tiwari@{$sub}.test",
                'role' => 'librarian',
                'first_name' => 'Manoj',
                'last_name' => 'Tiwari',
                'designation' => 'Head Librarian',
                'department' => 'Library',
                'staff_type' => 'non_teaching',
                'qualification' => 'M.Lib.Sc.',
                'experience_years' => 14,
                'specialty' => 'Library',
                'gender' => 'male',
                'is_librarian' => true,
            ],
            [
                'email' => "santosh.yadav@{$sub}.test",
                'role' => 'teacher',
                'first_name' => 'Santosh',
                'last_name' => 'Yadav',
                'designation' => 'Senior Science Lab Technician',
                'department' => 'Academics',
                'staff_type' => 'non_teaching',
                'qualification' => 'B.Sc. Chemistry',
                'experience_years' => 6,
                'specialty' => 'Lab',
                'gender' => 'male',
            ],
            [
                'email' => "neha.kulkarni@{$sub}.test",
                'role' => 'school_admin',
                'first_name' => 'Neha',
                'last_name' => 'Kulkarni',
                'designation' => 'Office Superintendent',
                'department' => 'Administration',
                'staff_type' => 'administrative',
                'qualification' => 'MBA (Operations)',
                'experience_years' => 8,
                'specialty' => 'Administration',
                'gender' => 'female',
            ],
        ];

        $staffList = [];
        $codeCounter = 1001;
        $hashedPassword = Hash::make(self::DEFAULT_PASSWORD);

        foreach ($staffRoster as $s) {
            $user = TenantUser::updateOrCreate(
                ['email' => $s['email']],
                [
                    'name' => "{$s['first_name']} {$s['last_name']}",
                    'password' => $hashedPassword,
                    'role' => $s['role'],
                    'is_active' => true,
                ]
            );

            $profile = StaffProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'employee_code' => 'EMP-'.($codeCounter++),
                    'first_name' => $s['first_name'],
                    'last_name' => $s['last_name'],
                    'designation' => $s['designation'],
                    'department' => $s['department'],
                    'staff_type' => $s['staff_type'],
                    'employment_type' => 'full_time',
                    'status' => 'active',
                    'joining_date' => Carbon::now()->subYears(min($s['experience_years'], 5))->toDateString(),
                    'qualification' => $s['qualification'],
                    'experience_years' => $s['experience_years'],
                    'phone' => '+91 98'.rand(10000000, 99999999),
                    'whatsapp' => '+91 98'.rand(10000000, 99999999),
                    'email' => $s['email'],
                    'emergency_contact_name' => "Smt. {$s['last_name']}",
                    'emergency_contact_phone' => '+91 97'.rand(10000000, 99999999),
                    'aadhaar_number' => (string) rand(200000000000, 999999999999),
                    'pan_number' => strtoupper(Str::random(5)).rand(1000, 9999).strtoupper(Str::random(1)),
                ]
            );

            // Staff Address
            StaffAddress::updateOrCreate(
                ['staff_profile_id' => $profile->id],
                [
                    'perm_house_no' => 'Flat '.rand(101, 804),
                    'perm_street' => $def['locality']['streets'][array_rand($def['locality']['streets'])],
                    'perm_village_city' => $def['city'],
                    'perm_tehsil' => $def['city'],
                    'perm_district' => $def['city'],
                    'perm_state' => $def['state'],
                    'perm_pincode' => $def['locality']['pincodes'][array_rand($def['locality']['pincodes'])],
                    'same_as_permanent' => true,
                ]
            );

            // Staff Permissions
            $isAdmin = ! empty($s['is_admin']);
            $isAccountant = ! empty($s['is_accountant']);
            $isLibrarian = ! empty($s['is_librarian']);
            $isTeacher = ($s['role'] === 'teacher');

            StaffPermission::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'can_mark_student_attendance' => $isAdmin || $isTeacher,
                    'can_mark_staff_attendance' => $isAdmin,
                    'can_view_attendance_reports' => $isAdmin || $isTeacher,
                    'can_enter_marks' => $isAdmin || $isTeacher,
                    'can_view_exams' => $isAdmin || $isTeacher,
                    'can_view_report_cards' => $isAdmin || $isTeacher,
                    'can_manage_timetable' => $isAdmin,
                    'can_view_timetable' => true,
                    'can_post_notices' => $isAdmin,
                    'can_view_notices' => true,
                    'can_collect_fees' => $isAdmin || $isAccountant,
                    'can_view_fee_reports' => $isAdmin || $isAccountant,
                    'can_view_students' => true,
                    'can_view_staff' => $isAdmin || $isAccountant || $isLibrarian,
                    'can_view_parents' => $isAdmin || $isAccountant,
                    'can_manage_library' => $isAdmin || $isLibrarian,
                    'can_approve_student_leave' => $isAdmin || $isTeacher,
                ]
            );

            $staffList[] = [
                'user' => $user,
                'profile' => $profile,
                'info' => $s,
            ];
        }

        return $staffList;
    }

    /**
     * 4. Assign Class Teachers & Curriculum Subjects.
     */
    protected function assignSubjectsAndClassTeachers(array $classesData, array $staffMembers): void
    {
        // Teachers pool (exclude pure non-teaching)
        $teachers = array_values(array_filter($staffMembers, fn ($s) => $s['info']['staff_type'] === 'teaching'));

        // Assign Class Teachers to each section
        $teacherIndex = 0;
        foreach ($classesData as $item) {
            foreach ($item['sections'] as $section) {
                $teacher = $teachers[$teacherIndex % count($teachers)];
                $section->update(['class_teacher_id' => $teacher['user']->id]);
                $teacherIndex++;
            }
        }

        // Standard Curriculum Subjects
        $curriculum = [
            ['name' => 'Mathematics', 'name_hi' => 'गणित', 'periods' => 6, 'specialty' => 'Mathematics'],
            ['name' => 'Science', 'name_hi' => 'विज्ञान', 'periods' => 6, 'specialty' => 'Science'],
            ['name' => 'English', 'name_hi' => 'अंग्रेजी', 'periods' => 5, 'specialty' => 'English'],
            ['name' => 'Social Science', 'name_hi' => 'सामाजिक विज्ञान', 'periods' => 5, 'specialty' => 'Social Science'],
            ['name' => 'Hindi', 'name_hi' => 'हिन्दी', 'periods' => 4, 'specialty' => 'Hindi'],
            ['name' => 'Computer Science', 'name_hi' => 'कंप्यूटर विज्ञान', 'periods' => 4, 'specialty' => 'Computer Science'],
            ['name' => 'Physical Education', 'name_hi' => 'शारीरिक शिक्षा', 'periods' => 2, 'specialty' => 'Physical Education'],
        ];

        foreach ($classesData as $item) {
            $class = $item['model'];
            $sortOrder = 1;

            foreach ($curriculum as $subj) {
                // Find matching teacher
                $assignedTeacher = null;
                foreach ($teachers as $t) {
                    if ($t['info']['specialty'] === $subj['specialty']) {
                        $assignedTeacher = $t;
                        break;
                    }
                }
                $assignedTeacher = $assignedTeacher ?? $teachers[array_rand($teachers)];

                // ClassSubject
                ClassSubject::updateOrCreate(
                    ['class_id' => $class->id, 'subject_name' => $subj['name']],
                    [
                        'subject_name_hi' => $subj['name_hi'],
                        'teacher_id' => $assignedTeacher['profile']->id,
                        'periods_per_week' => $subj['periods'],
                        'sort_order' => $sortOrder++,
                        'is_active' => true,
                    ]
                );

                // SectionSubjectTeacher for each section
                foreach ($item['sections'] as $section) {
                    SectionSubjectTeacher::updateOrCreate(
                        [
                            'class_id' => $class->id,
                            'section_id' => $section->id,
                            'subject_name' => $subj['name'],
                        ],
                        [
                            'user_id' => $assignedTeacher['user']->id,
                        ]
                    );
                }
            }
        }
    }

    /**
     * 5. Seed Students, Parent Profiles, Links, Addresses, Family, Bank, and Academic History.
     */
    protected function seedStudentsAndParents(AcademicYear $year, array $classesData, array $def): array
    {
        $firstNamesBoys = [
            'Aarav', 'Vivaan', 'Aditya', 'Vihaan', 'Arjun', 'Reyansh', 'Sai', 'Arnav',
            'Aayush', 'Shaurya', 'Kabir', 'Atharva', 'Advik', 'Pranav', 'Ishaan', 'Dhruv',
            'Rohan', 'Samarth', 'Parth', 'Kunal', 'Devansh', 'Krish', 'Siddharth', 'Tejas',
            'Abhimanyu', 'Madhav', 'Aniruddh', 'Harsh', 'Varun', 'Nikhil', 'Tanmay', 'Chaitanya',
        ];

        $firstNamesGirls = [
            'Ananya', 'Diya', 'Saanvi', 'Aadhya', 'Kiara', 'Pari', 'Myra', 'Riya',
            'Avani', 'Sneha', 'Ishita', 'Meera', 'Tanvi', 'Pooja', 'Kritika', 'Anika',
            'Bhavya', 'Tanya', 'Shruti', 'Divya', 'Isha', 'Aditi', 'Prisha', 'Navya',
            'Kavya', 'Gauri', 'Siya', 'Nandini', 'Riddhi', 'Vidhi', 'Suhani', 'Priyanka',
        ];

        $lastNames = [
            'Sharma', 'Verma', 'Gupta', 'Iyer', 'Nair', 'Patel', 'Deshmukh', 'Kulkarni',
            'Joshi', 'Trivedi', 'Bhat', 'Roy', 'Sen', 'Choudhury', 'Rathore', 'Reddy',
            'Menon', 'Chauhan', 'Saxena', 'Pillai', 'Hegde', 'Mishra', 'Pandey', 'Malhotra',
            'Kapoor', 'Mehta', 'Shah', 'Aggarwal', 'Bansal', 'Singhania', 'Nambiar', 'Bose',
        ];

        $fatherProfessions = [
            'Senior Software Architect at TCS',
            'Branch Manager at State Bank of India',
            'Civil Engineer at L&T Infrastructure',
            'Chartered Accountant in Private Practice',
            'Associate Professor at City University',
            'Consultant Physician at Apollo Hospitals',
            'Business Owner - Auto Component Spares',
            'Deputy General Manager at Bharat Petroleum',
            'Advocate at High Court',
            'Director of Operations at Infosys',
            'Pharmacist & Medical Distributor',
            'Captain in Indian Merchant Navy',
        ];

        $motherProfessions = [
            'Senior HR Business Partner at Wipro',
            'Secondary School Teacher',
            'Pediatric Nurse at Max Healthcare',
            'Bank Officer at HDFC Bank',
            'Content Strategist & Author',
            'Fashion Designer & Boutique Owner',
            'Chartered Financial Analyst',
            'Homemaker & Educational Volunteer',
            'Associate Consultant at Deloitte',
            'Interior Architect',
        ];

        $bankNames = [
            ['name' => 'State Bank of India', 'ifsc' => 'SBIN0001423'],
            ['name' => 'HDFC Bank', 'ifsc' => 'HDFC0000456'],
            ['name' => 'ICICI Bank', 'ifsc' => 'ICIC0001089'],
            ['name' => 'Punjab National Bank', 'ifsc' => 'PUNB0023400'],
            ['name' => 'Bank of Baroda', 'ifsc' => 'BARB0CONNAU'],
        ];

        $students = [];
        $studentCounter = 101;
        $sub = $def['subdomain'];
        $hashedPassword = Hash::make(self::DEFAULT_PASSWORD);

        foreach ($classesData as $item) {
            $class = $item['model'];
            $classOrder = $class->order; // 6, 7, 8, 9, 10
            $birthYear = 2026 - ($classOrder + 5); // Class 6: ~11yo (2015), Class 10: ~15yo (2011)

            foreach ($item['sections'] as $section) {
                // Seed 7 to 8 students per section (~75 students per school)
                $studentsToCreate = 7 + ($section->name === 'A' ? 1 : 0);

                for ($i = 1; $i <= $studentsToCreate; $i++) {
                    $isBoy = ($i % 2 === 1);
                    $firstName = $isBoy
                        ? $firstNamesBoys[($studentCounter + $i) % count($firstNamesBoys)]
                        : $firstNamesGirls[($studentCounter + $i) % count($firstNamesGirls)];
                    $lastName = $lastNames[($studentCounter * 3 + $i) % count($lastNames)];

                    $admNumber = "ADM/{$year->name}/0".str_pad((string) $studentCounter, 3, '0', STR_PAD_LEFT);
                    $srNumber = 'SR-'.str_pad((string) $studentCounter, 4, '0', STR_PAD_LEFT);
                    $cleanAdm = str_replace(['/', '-'], '', strtolower($admNumber));

                    // 1. Student TenantUser
                    $studentEmail = "student.{$cleanAdm}@{$sub}.test";
                    $studentUser = TenantUser::updateOrCreate(
                        ['email' => $studentEmail],
                        [
                            'name' => "{$firstName} {$lastName}",
                            'password' => $hashedPassword,
                            'role' => 'student',
                            'is_active' => true,
                        ]
                    );

                    // 2. Parent TenantUser
                    $parentEmail = "parent.{$cleanAdm}@{$sub}.test";
                    $fatherFirstName = $firstNamesBoys[($studentCounter + 5) % count($firstNamesBoys)];
                    $parentUser = TenantUser::updateOrCreate(
                        ['email' => $parentEmail],
                        [
                            'name' => "{$fatherFirstName} {$lastName}",
                            'password' => $hashedPassword,
                            'role' => 'parent',
                            'is_active' => true,
                        ]
                    );

                    // 3. Parent Profile
                    $parentProfile = ParentProfile::updateOrCreate(
                        ['user_id' => $parentUser->id],
                        [
                            'first_name' => $fatherFirstName,
                            'last_name' => $lastName,
                            'relation' => 'father',
                            'phone' => '+91 98'.rand(10000000, 99999999),
                            'occupation' => $fatherProfessions[$studentCounter % count($fatherProfessions)],
                            'city' => $def['city'],
                            'state' => $def['state'],
                            'pincode' => $def['pincode'],
                            'id_proof_type' => 'Aadhaar Card',
                            'id_proof_number' => (string) rand(200000000000, 999999999999),
                        ]
                    );

                    // 4. Student Profile
                    $dob = Carbon::createFromDate($birthYear, rand(1, 12), rand(1, 28))->toDateString();
                    $studentProfile = StudentProfile::updateOrCreate(
                        ['admission_number' => $admNumber],
                        [
                            'user_id' => $studentUser->id,
                            'sr_number' => $srNumber,
                            'admission_date' => '2026-04-05',
                            'first_name' => $firstName,
                            'last_name' => $lastName,
                            'date_of_birth' => $dob,
                            'gender' => $isBoy ? 'male' : 'female',
                            'blood_group' => ['A+', 'B+', 'O+', 'AB+', 'O-'][$studentCounter % 5],
                            'category' => ['general', 'general', 'obc', 'sc', 'ews'][$studentCounter % 5],
                            'academic_year_id' => $year->id,
                            'class_id' => $class->id,
                            'section_id' => $section->id,
                            'admission_year' => 2026,
                            'status' => 'active',
                            'phone' => '+91 98'.rand(10000000, 99999999),
                            'email' => $studentEmail,
                            'aadhaar_number' => (string) rand(200000000000, 999999999999),
                            'parent_profile_id' => $parentProfile->id,
                            'city' => $def['city'],
                            'state' => $def['state'],
                            'pincode' => $def['pincode'],
                        ]
                    );

                    // 5. Parent-Student Link
                    ParentStudentLink::updateOrCreate(
                        [
                            'parent_profile_id' => $parentProfile->id,
                            'student_profile_id' => $studentProfile->id,
                        ],
                        [
                            'relationship' => 'father',
                            'is_primary' => true,
                        ]
                    );

                    // 6. Student Family Details
                    $motherFirstName = $firstNamesGirls[($studentCounter + 7) % count($firstNamesGirls)];
                    StudentFamilyDetail::updateOrCreate(
                        ['student_profile_id' => $studentProfile->id],
                        [
                            'father_name' => "{$fatherFirstName} {$lastName}",
                            'father_occupation' => $fatherProfessions[$studentCounter % count($fatherProfessions)],
                            'father_annual_income' => '₹ '.(800000 + ($studentCounter * 25000) % 1500000),
                            'father_mobile' => '+91 98'.rand(10000000, 99999999),
                            'mother_name' => "{$motherFirstName} {$lastName}",
                            'mother_occupation' => $motherProfessions[$studentCounter % count($motherProfessions)],
                            'mother_annual_income' => '₹ '.(500000 + ($studentCounter * 15000) % 900000),
                            'mother_mobile' => '+91 97'.rand(10000000, 99999999),
                        ]
                    );

                    // 7. Student Address
                    $street = $def['locality']['streets'][$studentCounter % count($def['locality']['streets'])];
                    StudentAddress::updateOrCreate(
                        ['student_profile_id' => $studentProfile->id],
                        [
                            'perm_house_no' => 'H.No. '.rand(12, 340).', Pocket '.chr(65 + ($studentCounter % 4)),
                            'perm_street' => $street,
                            'perm_village_city' => $def['city'],
                            'perm_tehsil' => $def['city'],
                            'perm_district' => $def['city'],
                            'perm_state' => $def['state'],
                            'perm_pincode' => $def['locality']['pincodes'][$studentCounter % count($def['locality']['pincodes'])],
                            'same_as_permanent' => true,
                        ]
                    );

                    // 8. Academic History
                    StudentAcademicHistory::updateOrCreate(
                        ['student_profile_id' => $studentProfile->id],
                        [
                            'previous_school_name' => 'Kendriya Vidyalaya No. '.rand(1, 3).', '.$def['city'],
                            'previous_school_type' => 'private',
                            'last_class_attended' => 'Class '.($classOrder - 1),
                            'last_result' => 'pass',
                            'percentage_grade' => rand(72, 95).'%',
                            'tc_number' => 'TC/PREV/'.rand(1000, 9999),
                            'tc_issue_date' => '2026-03-25',
                            'medium_of_instruction' => 'english',
                        ]
                    );

                    // 9. Bank Details
                    $bank = $bankNames[$studentCounter % count($bankNames)];
                    StudentBankDetail::updateOrCreate(
                        ['student_profile_id' => $studentProfile->id],
                        [
                            'bank_name' => $bank['name'],
                            'bank_branch' => $def['city'].' Main Branch',
                            'account_number' => (string) rand(10000000000, 99999999999),
                            'ifsc_code' => $bank['ifsc'],
                            'account_holder' => 'parent',
                            'account_holder_name' => "{$fatherFirstName} {$lastName}",
                        ]
                    );

                    $students[] = [
                        'user' => $studentUser,
                        'profile' => $studentProfile,
                        'parent_user' => $parentUser,
                        'parent_profile' => $parentProfile,
                        'class_id' => $class->id,
                        'section_id' => $section->id,
                    ];

                    $studentCounter++;
                }
            }
        }

        return $students;
    }

    /**
     * 6. Fee Management: Fee Structures, Demands, Overrides & Collections.
     */
    protected function seedFeeManagement(AcademicYear $year, array $classesData, array $students, array $staffMembers): void
    {
        $accountant = collect($staffMembers)->firstWhere('info.is_accountant', true) ?? $staffMembers[0];

        // Retrieve standard fee heads seeded by migration
        $tuitionHead = FeeHead::where('name', 'Tuition Fee')->first() ?? FeeHead::firstOrCreate(['name' => 'Tuition Fee', 'frequency' => 'monthly', 'type' => 'preset']);
        $computerHead = FeeHead::where('name', 'Computer Fee')->first() ?? FeeHead::firstOrCreate(['name' => 'Computer Fee', 'frequency' => 'monthly', 'type' => 'preset']);
        $sportsHead = FeeHead::where('name', 'Sports Fee')->first() ?? FeeHead::firstOrCreate(['name' => 'Sports Fee', 'frequency' => 'yearly', 'type' => 'preset']);
        $libraryHead = FeeHead::where('name', 'Library Fee')->first() ?? FeeHead::firstOrCreate(['name' => 'Library Fee', 'frequency' => 'yearly', 'type' => 'preset']);
        $examHead = FeeHead::where('name', 'Exam Fee')->first() ?? FeeHead::firstOrCreate(['name' => 'Exam Fee', 'frequency' => 'one_time', 'type' => 'preset']);

        // Create Fee Structures per Class
        foreach ($classesData as $item) {
            $class = $item['model'];
            $classOrder = $class->order;

            // Tuition fee scales slightly by grade
            $tuitionAmount = 3000 + ($classOrder * 200); // Class 6: 4200, Class 10: 5000

            FeeStructure::updateOrCreate(
                ['academic_year_id' => $year->id, 'class_id' => $class->id, 'fee_head_id' => $tuitionHead->id],
                ['amount' => $tuitionAmount, 'due_day' => 10, 'is_active' => true]
            );

            FeeStructure::updateOrCreate(
                ['academic_year_id' => $year->id, 'class_id' => $class->id, 'fee_head_id' => $computerHead->id],
                ['amount' => 500, 'due_day' => 10, 'is_active' => true]
            );

            FeeStructure::updateOrCreate(
                ['academic_year_id' => $year->id, 'class_id' => $class->id, 'fee_head_id' => $sportsHead->id],
                ['amount' => 1500, 'due_day' => 15, 'is_active' => true]
            );

            FeeStructure::updateOrCreate(
                ['academic_year_id' => $year->id, 'class_id' => $class->id, 'fee_head_id' => $libraryHead->id],
                ['amount' => 800, 'due_day' => 15, 'is_active' => true]
            );

            FeeStructure::updateOrCreate(
                ['academic_year_id' => $year->id, 'class_id' => $class->id, 'fee_head_id' => $examHead->id],
                ['amount' => 1200, 'due_day' => 20, 'is_active' => true]
            );
        }

        // Student Fee Overrides for a couple of students (Sibling / Merit discount)
        if (count($students) >= 4) {
            StudentFeeOverride::updateOrCreate(
                [
                    'student_profile_id' => $students[0]['profile']->id,
                    'fee_head_id' => $tuitionHead->id,
                    'academic_year_id' => $year->id,
                ],
                [
                    'amount' => 3200.00,
                    'reason' => 'Sibling Concession (Elder sibling in Class 10)',
                ]
            );

            StudentFeeOverride::updateOrCreate(
                [
                    'student_profile_id' => $students[1]['profile']->id,
                    'fee_head_id' => $tuitionHead->id,
                    'academic_year_id' => $year->id,
                ],
                [
                    'amount' => 2500.00,
                    'reason' => 'Merit Scholarship for Top 1% Academic Rank',
                ]
            );
        }

        // Generate Fee Demands across 4 periods (April, May, June, July 2026)
        $periods = [
            ['label' => 'April 2026', 'start' => '2026-04-01', 'end' => '2026-04-30', 'due' => '2026-04-10'],
            ['label' => 'May 2026', 'start' => '2026-05-01', 'end' => '2026-05-31', 'due' => '2026-05-10'],
            ['label' => 'June 2026', 'start' => '2026-06-01', 'end' => '2026-06-30', 'due' => '2026-06-10'],
            ['label' => 'July 2026', 'start' => '2026-07-01', 'end' => '2026-07-31', 'due' => '2026-07-10'],
        ];

        $receiptCounter = 1001;

        foreach ($students as $idx => $s) {
            $studentProfile = $s['profile'];
            $classOrder = SchoolClass::find($s['class_id'])?->order ?? 6;
            $monthlyTuition = 3000 + ($classOrder * 200);

            // Sibling override check
            if ($idx === 0) {
                $monthlyTuition = $monthlyTuition * 0.8;
            } elseif ($idx === 1) {
                $monthlyTuition = max(500, $monthlyTuition - 1000);
            }

            foreach ($periods as $pIdx => $period) {
                // Determine realistic payment behavior for this student
                // 70% always pay on time, 18% pay partially or late, 12% pending
                $isPunctual = ($idx % 10 < 7);
                $isPartial = ($idx % 10 === 7 || $idx % 10 === 8);

                $status = 'paid';
                $amountPaid = $monthlyTuition;
                $balance = 0;

                if ($pIdx === 3) { // July
                    if ($isPartial) {
                        $status = 'partial';
                        $amountPaid = round($monthlyTuition / 2);
                        $balance = $monthlyTuition - $amountPaid;
                    } elseif (! $isPunctual) {
                        $status = 'pending';
                        $amountPaid = 0;
                        $balance = $monthlyTuition;
                    }
                } elseif ($pIdx === 2 && ! $isPunctual && ! $isPartial) {
                    $status = 'overdue';
                    $amountPaid = 0;
                    $balance = $monthlyTuition;
                }

                $demand = FeeDemand::updateOrCreate(
                    [
                        'student_profile_id' => $studentProfile->id,
                        'fee_head_id' => $tuitionHead->id,
                        'period_label' => $period['label'],
                    ],
                    [
                        'academic_year_id' => $year->id,
                        'period_start' => $period['start'],
                        'period_end' => $period['end'],
                        'due_date' => $period['due'],
                        'amount_due' => $monthlyTuition,
                        'amount_paid' => $amountPaid,
                        'balance' => $balance,
                        'fine_amount' => ($status === 'overdue' ? 150 : 0),
                        'status' => $status,
                    ]
                );

                // If paid or partial, record receipt collection
                if ($amountPaid > 0) {
                    $receiptNo = 'REC-2026-'.($receiptCounter++);
                    $payModes = ['upi', 'online', 'cash', 'bank_transfer', 'cheque'];
                    $mode = $payModes[$idx % count($payModes)];

                    $collection = FeeCollection::updateOrCreate(
                        ['receipt_number' => $receiptNo],
                        [
                            'student_profile_id' => $studentProfile->id,
                            'collected_by' => $accountant['user']->id,
                            'payment_mode' => $mode,
                            'payment_reference' => $mode === 'upi' ? 'UPI/'.rand(10000000, 99999999).'@okhdfcbank' : ($mode === 'cheque' ? 'CHQ#'.rand(100000, 999999) : null),
                            'total_amount' => $amountPaid,
                            'collection_date' => Carbon::parse($period['due'])->subDays(rand(1, 5))->toDateString(),
                            'notes' => "Payment received for {$period['label']} tuition fee.",
                        ]
                    );

                    FeeCollectionItem::updateOrCreate(
                        [
                            'fee_collection_id' => $collection->id,
                            'fee_demand_id' => $demand->id,
                        ],
                        [
                            'amount_paid' => $amountPaid,
                        ]
                    );
                }
            }
        }
    }

    /**
     * 7. Timetable: Master Slots & Complete Weekly Class Schedule.
     */
    protected function seedTimetable(AcademicYear $year, array $classesData, array $staffMembers): void
    {
        $teachers = array_values(array_filter($staffMembers, fn ($s) => $s['info']['staff_type'] === 'teaching'));

        $slots = [
            ['num' => 1, 'name' => 'Period 1', 'start' => '08:30', 'end' => '09:15', 'break' => false],
            ['num' => 2, 'name' => 'Period 2', 'start' => '09:15', 'end' => '10:00', 'break' => false],
            ['num' => 3, 'name' => 'Period 3', 'start' => '10:00', 'end' => '10:45', 'break' => false],
            ['num' => 4, 'name' => 'Morning Recess', 'start' => '10:45', 'end' => '11:15', 'break' => true],
            ['num' => 5, 'name' => 'Period 4', 'start' => '11:15', 'end' => '12:00', 'break' => false],
            ['num' => 6, 'name' => 'Period 5', 'start' => '12:00', 'end' => '12:45', 'break' => false],
            ['num' => 7, 'name' => 'Lunch Break', 'start' => '12:45', 'end' => '01:30', 'break' => true],
            ['num' => 8, 'name' => 'Period 6', 'start' => '01:30', 'end' => '02:15', 'break' => false],
            ['num' => 9, 'name' => 'Period 7', 'start' => '02:15', 'end' => '03:00', 'break' => false],
        ];

        foreach ($classesData as $item) {
            $class = $item['model'];

            // Seed master slots per class
            foreach ($slots as $s) {
                TimetableSlot::updateOrCreate(
                    [
                        'academic_year_id' => $year->id,
                        'class_id' => $class->id,
                        'section_id' => null,
                        'period_number' => $s['num'],
                        'day_of_week' => null,
                    ],
                    [
                        'period_name' => $s['name'],
                        'start_time' => $s['start'],
                        'end_time' => $s['end'],
                        'is_break' => $s['break'],
                        'is_active' => true,
                    ]
                );
            }

            // Seed Monday to Friday timetable entries for each section
            $teachingPeriods = array_values(array_filter($slots, fn ($s) => ! $s['break']));
            $curriculumNames = ['Mathematics', 'Science', 'English', 'Social Science', 'Hindi', 'Computer Science', 'Physical Education'];

            foreach ($item['sections'] as $secIdx => $section) {
                $roomNo = 'Room '.($class->order * 10 + ($secIdx + 1));

                for ($day = 1; $day <= 5; $day++) { // 1=Mon, 5=Fri
                    foreach ($teachingPeriods as $pIdx => $tp) {
                        $subjName = $curriculumNames[($day + $pIdx + $secIdx) % count($curriculumNames)];

                        // Match teacher
                        $teacher = collect($teachers)->first(fn ($t) => $t['info']['specialty'] === $subjName) ?? $teachers[0];

                        TimetableEntry::updateOrCreate(
                            [
                                'academic_year_id' => $year->id,
                                'class_id' => $class->id,
                                'section_id' => $section->id,
                                'day_of_week' => $day,
                                'period_number' => $tp['num'],
                            ],
                            [
                                'subject_name' => $subjName,
                                'teacher_id' => $teacher['profile']->id,
                                'room_number' => $roomNo,
                            ]
                        );
                    }
                }
            }
        }
    }

    /**
     * 8. Attendance: Daily Logs for Students & Staff across past 20 school days.
     */
    protected function seedAttendance(AcademicYear $year, array $classesData, array $students, array $staffMembers): void
    {
        $dates = [];
        $cursor = Carbon::now()->subDays(28);

        while (count($dates) < 20) {
            if ($cursor->isMonday() || $cursor->isTuesday() || $cursor->isWednesday() || $cursor->isThursday() || $cursor->isFriday()) {
                $dates[] = $cursor->copy()->toDateString();
            }
            $cursor->addDay();
        }

        $admin = $staffMembers[0];

        // Staff Attendance
        foreach ($staffMembers as $sIdx => $staff) {
            foreach ($dates as $dIdx => $date) {
                $isAbsent = ($sIdx % 7 === 0 && $dIdx % 10 === 4);
                $isLate = ($sIdx % 5 === 0 && $dIdx % 6 === 2);

                $status = 'present';
                $inTime = '08:4'.rand(2, 9);
                $outTime = '16:1'.rand(0, 9);

                if ($isAbsent) {
                    $status = 'leave';
                    $inTime = null;
                    $outTime = null;
                } elseif ($isLate) {
                    $status = 'late';
                    $inTime = '09:1'.rand(2, 8);
                }

                StaffAttendance::updateOrCreate(
                    [
                        'staff_profile_id' => $staff['profile']->id,
                        'date' => $date,
                    ],
                    [
                        'status' => $status,
                        'in_time' => $inTime,
                        'out_time' => $outTime,
                        'marked_by' => $admin['user']->id,
                        'remarks' => $status === 'leave' ? 'Casual Leave Sanctioned' : null,
                    ]
                );
            }
        }

        // Student Attendance (Sample across all students)
        foreach ($students as $stuIdx => $student) {
            foreach ($dates as $dIdx => $date) {
                // 92% present, 4% absent, 2% late, 2% leave
                $randVal = ($stuIdx * 13 + $dIdx * 7) % 100;

                $status = 'present';
                if ($randVal < 4) {
                    $status = 'absent';
                } elseif ($randVal < 6) {
                    $status = 'late';
                } elseif ($randVal < 8) {
                    $status = 'leave';
                }

                StudentAttendance::updateOrCreate(
                    [
                        'student_profile_id' => $student['profile']->id,
                        'date' => $date,
                        'attendance_type' => 'class_wise',
                        'period_id' => null,
                    ],
                    [
                        'class_id' => $student['class_id'],
                        'section_id' => $student['section_id'],
                        'academic_year_id' => $year->id,
                        'status' => $status,
                        'marked_by' => $admin['user']->id,
                        'remarks' => $status === 'leave' ? 'Medical leave requested by parent' : null,
                    ]
                );
            }
        }
    }

    /**
     * 9. Examinations, Grade Scales & Student Marks.
     */
    protected function seedExamsAndMarks(AcademicYear $year, array $classesData, array $students): void
    {
        // CBSE Standard Grade Scales
        $grades = [
            ['grade' => 'A1', 'min' => 91, 'max' => 100, 'point' => 10.0, 'desc' => 'Outstanding', 'desc_hi' => 'अति उत्कृष्ट', 'color' => 'success'],
            ['grade' => 'A2', 'min' => 81, 'max' => 90, 'point' => 9.0, 'desc' => 'Excellent', 'desc_hi' => 'उत्कृष्ट', 'color' => 'success'],
            ['grade' => 'B1', 'min' => 71, 'max' => 80, 'point' => 8.0, 'desc' => 'Very Good', 'desc_hi' => 'बहुत अच्छा', 'color' => 'primary'],
            ['grade' => 'B2', 'min' => 61, 'max' => 70, 'point' => 7.0, 'desc' => 'Good', 'desc_hi' => 'अच्छा', 'color' => 'info'],
            ['grade' => 'C1', 'min' => 51, 'max' => 60, 'point' => 6.0, 'desc' => 'Average', 'desc_hi' => 'संतोषजनक', 'color' => 'warning'],
            ['grade' => 'C2', 'min' => 41, 'max' => 50, 'point' => 5.0, 'desc' => 'Fair', 'desc_hi' => 'साधारण', 'color' => 'warning'],
            ['grade' => 'D', 'min' => 33, 'max' => 40, 'point' => 4.0, 'desc' => 'Passing', 'desc_hi' => 'उत्तीर्ण', 'color' => 'secondary'],
            ['grade' => 'E', 'min' => 0, 'max' => 32, 'point' => 0.0, 'desc' => 'Needs Improvement', 'desc_hi' => 'सुधार आवश्यक', 'color' => 'danger'],
        ];

        foreach ($grades as $g) {
            GradeScale::updateOrCreate(
                ['academic_year_id' => $year->id, 'grade' => $g['grade']],
                [
                    'min_percentage' => $g['min'],
                    'max_percentage' => $g['max'],
                    'grade_point' => $g['point'],
                    'description' => $g['desc'],
                    'description_hi' => $g['desc_hi'],
                    'color' => $g['color'],
                ]
            );
        }

        // Two Real Exams
        $exams = [
            [
                'name' => 'Unit Test 1 (2026)',
                'name_hi' => 'इकाई परीक्षा 1 (2026)',
                'type' => 'unit_test',
                'start' => '2026-07-15',
                'end' => '2026-07-22',
                'desc' => 'First quarterly evaluation of Term 1 syllabus.',
            ],
            [
                'name' => 'Mid-Term Examination (2026)',
                'name_hi' => 'अर्धवार्षिक परीक्षा (2026)',
                'type' => 'half_yearly',
                'start' => '2026-09-18',
                'end' => '2026-09-28',
                'desc' => 'Comprehensive mid-term evaluation covering 50% syllabus.',
            ],
        ];

        $examSubjects = ['Mathematics', 'Science', 'English', 'Social Science', 'Hindi', 'Computer Science'];

        foreach ($exams as $eDef) {
            $exam = Exam::updateOrCreate(
                ['academic_year_id' => $year->id, 'name' => $eDef['name']],
                [
                    'name_hi' => $eDef['name_hi'],
                    'exam_type' => $eDef['type'],
                    'start_date' => $eDef['start'],
                    'end_date' => $eDef['end'],
                    'is_published' => true,
                    'description' => $eDef['desc'],
                ]
            );

            // Configure Exam Subjects per class
            foreach ($classesData as $item) {
                $class = $item['model'];
                $sort = 1;

                foreach ($examSubjects as $subjName) {
                    $examSubj = ExamSubject::updateOrCreate(
                        [
                            'exam_id' => $exam->id,
                            'class_id' => $class->id,
                            'section_id' => null,
                            'subject_name' => $subjName,
                        ],
                        [
                            'max_marks' => 100,
                            'pass_marks' => 33,
                            'sort_order' => $sort++,
                        ]
                    );

                    // Seed marks for students in this class
                    $classStudents = array_filter($students, fn ($s) => $s['class_id'] === $class->id);

                    foreach ($classStudents as $cIdx => $s) {
                        // Deterministic yet varied marks between 45 and 98
                        $baseScore = 65 + (($cIdx * 7 + $sort * 11) % 32);
                        $marks = min(98, max(45, $baseScore));

                        $remarks = match (true) {
                            $marks >= 90 => 'Outstanding conceptual clarity and neat work.',
                            $marks >= 80 => 'Very good performance, keep up the effort.',
                            $marks >= 65 => 'Good understanding; can improve with more practice.',
                            default => 'Fair effort. Recommend extra focus on fundamentals.',
                        };

                        StudentMark::updateOrCreate(
                            [
                                'exam_id' => $exam->id,
                                'student_profile_id' => $s['profile']->id,
                                'exam_subject_id' => $examSubj->id,
                            ],
                            [
                                'marks_obtained' => $marks,
                                'is_absent' => false,
                                'remarks' => $remarks,
                            ]
                        );
                    }
                }
            }
        }
    }

    /**
     * 10. Library: Catalog of Real Books, Memberships, Issues and Overdue Fines.
     */
    protected function seedLibrary(array $students, array $staffMembers): void
    {
        $librarian = collect($staffMembers)->firstWhere('info.is_librarian', true) ?? $staffMembers[0];

        $books = [
            ['title' => 'Concepts of Physics (Vol 1)', 'author' => 'Dr. H.C. Verma', 'publisher' => 'Bharati Bhawan', 'isbn' => '978-8177091878', 'category' => 'textbook', 'copies' => 10, 'rack' => 'Rack P-1', 'price' => 460],
            ['title' => 'Concepts of Physics (Vol 2)', 'author' => 'Dr. H.C. Verma', 'publisher' => 'Bharati Bhawan', 'isbn' => '978-8177092325', 'category' => 'textbook', 'copies' => 10, 'rack' => 'Rack P-2', 'price' => 480],
            ['title' => 'Mathematics for Class 10', 'author' => 'Dr. R.D. Sharma', 'publisher' => 'Dhanpat Rai Publications', 'isbn' => '978-9383182510', 'category' => 'textbook', 'copies' => 15, 'rack' => 'Rack M-1', 'price' => 625],
            ['title' => 'NCERT Exemplar Problems - Science Class 10', 'author' => 'NCERT Editorial Board', 'publisher' => 'NCERT', 'isbn' => '978-9350071984', 'category' => 'textbook', 'copies' => 12, 'rack' => 'Rack S-1', 'price' => 180],
            ['title' => 'Wings of Fire: An Autobiography', 'author' => 'Dr. A.P.J. Abdul Kalam & Arun Tiwari', 'publisher' => 'Universities Press', 'isbn' => '978-8173711466', 'category' => 'non-fiction', 'copies' => 8, 'rack' => 'Rack B-1', 'price' => 350],
            ['title' => 'Ignited Minds: Unleashing the Power Within India', 'author' => 'Dr. A.P.J. Abdul Kalam', 'publisher' => 'Penguin India', 'isbn' => '978-0143424123', 'category' => 'non-fiction', 'copies' => 6, 'rack' => 'Rack B-2', 'price' => 299],
            ['title' => 'Malgudi Days', 'author' => 'R.K. Narayan', 'publisher' => 'Indian Thought Publications', 'isbn' => '978-8185986173', 'category' => 'fiction', 'copies' => 8, 'rack' => 'Rack F-1', 'price' => 250],
            ['title' => 'The Blue Umbrella', 'author' => 'Ruskin Bond', 'publisher' => 'Rupa Publications', 'isbn' => '978-8171673407', 'category' => 'fiction', 'copies' => 6, 'rack' => 'Rack F-2', 'price' => 150],
            ['title' => 'A Brief History of Time', 'author' => 'Stephen Hawking', 'publisher' => 'Bantam Books', 'isbn' => '978-0553380163', 'category' => 'reference', 'copies' => 5, 'rack' => 'Rack R-1', 'price' => 499],
            ['title' => 'Oxford Advanced Learner\'s Dictionary (10th Edition)', 'author' => 'A.S. Hornby', 'publisher' => 'Oxford University Press', 'isbn' => '978-0194798488', 'category' => 'reference', 'copies' => 6, 'rack' => 'Rack R-2', 'price' => 895, 'ref' => true],
            ['title' => 'Panchatantra: Complete Illustrated Tales', 'author' => 'Pandit Vishnu Sharma', 'publisher' => 'Rupa Publications', 'isbn' => '978-8129118745', 'category' => 'fiction', 'copies' => 7, 'rack' => 'Rack F-3', 'price' => 295],
            ['title' => 'The Discovery of India', 'author' => 'Jawaharlal Nehru', 'publisher' => 'Penguin Classics', 'isbn' => '978-0143031031', 'category' => 'non-fiction', 'copies' => 5, 'rack' => 'Rack H-1', 'price' => 550],
            ['title' => 'Computer Science with Python for Class 11 & 12', 'author' => 'Sumita Arora', 'publisher' => 'Dhanpat Rai & Co.', 'isbn' => '978-8183189989', 'category' => 'textbook', 'copies' => 10, 'rack' => 'Rack CS-1', 'price' => 595],
            ['title' => 'Gitanjali (Song Offerings)', 'author' => 'Rabindranath Tagore', 'publisher' => 'Rupa Publications', 'isbn' => '978-8171677337', 'category' => 'fiction', 'copies' => 5, 'rack' => 'Rack LIT-1', 'price' => 195],
            ['title' => 'Godan (गोदान)', 'author' => 'Munshi Premchand', 'publisher' => 'Rajkamal Prakashan', 'isbn' => '978-8126700028', 'category' => 'fiction', 'copies' => 8, 'rack' => 'Rack HIN-1', 'price' => 250],
        ];

        $seededBooks = [];
        $accCounter = 1001;

        foreach ($books as $b) {
            $book = LibraryBook::updateOrCreate(
                ['isbn' => $b['isbn']],
                [
                    'accession_number' => 'ACC-2026-'.($accCounter++),
                    'title' => $b['title'],
                    'author' => $b['author'],
                    'publisher' => $b['publisher'],
                    'category' => $b['category'],
                    'publication_year' => 2021,
                    'language' => str_contains($b['title'], 'गोदान') ? 'hindi' : 'english',
                    'total_copies' => $b['copies'],
                    'available_copies' => $b['copies'] - 2,
                    'rack_location' => $b['rack'],
                    'price' => $b['price'],
                    'is_reference_only' => ! empty($b['ref']),
                    'is_active' => true,
                ]
            );
            $seededBooks[] = $book;
        }

        // Library Memberships for Teachers
        $staffMemberships = [];
        foreach ($staffMembers as $sIdx => $st) {
            $member = LibraryMember::updateOrCreate(
                ['member_number' => 'LIB-STA-'.str_pad((string) ($sIdx + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'member_type' => 'staff',
                    'user_id' => $st['user']->id,
                    'profile_id' => $st['profile']->id,
                    'membership_start' => '2026-04-01',
                    'membership_expiry' => '2027-03-31',
                    'max_books_allowed' => 5,
                    'is_active' => true,
                ]
            );
            $staffMemberships[] = $member;
        }

        // Library Memberships for First 30 Students
        $studentMemberships = [];
        $sampleStudents = array_slice($students, 0, 30);
        foreach ($sampleStudents as $sIdx => $st) {
            $member = LibraryMember::updateOrCreate(
                ['member_number' => 'LIB-STU-'.str_pad((string) ($sIdx + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'member_type' => 'student',
                    'user_id' => $st['user']->id,
                    'profile_id' => $st['profile']->id,
                    'membership_start' => '2026-04-01',
                    'membership_expiry' => '2027-03-31',
                    'max_books_allowed' => 3,
                    'is_active' => true,
                ]
            );
            $studentMemberships[] = $member;
        }

        // Seed Book Issues
        $allMembers = array_merge($staffMemberships, $studentMemberships);
        $issueNum = 1001;

        // 1. Returned Issues (Healthy circulation history)
        for ($i = 0; $i < 15; $i++) {
            $member = $allMembers[$i % count($allMembers)];
            $book = $seededBooks[$i % count($seededBooks)];

            BookIssue::updateOrCreate(
                ['issue_number' => 'ISS-2026-'.($issueNum++)],
                [
                    'book_id' => $book->id,
                    'member_id' => $member->id,
                    'issued_by' => $librarian['user']->id,
                    'issue_date' => Carbon::now()->subDays(45 - $i)->toDateString(),
                    'due_date' => Carbon::now()->subDays(31 - $i)->toDateString(),
                    'return_date' => Carbon::now()->subDays(33 - $i)->toDateString(),
                    'returned_to' => $librarian['user']->id,
                    'status' => 'returned',
                    'condition_on_issue' => 'good',
                    'condition_on_return' => 'good',
                ]
            );
        }

        // 2. Currently Issued Books
        for ($i = 0; $i < 10; $i++) {
            $member = $allMembers[($i + 15) % count($allMembers)];
            $book = $seededBooks[($i + 3) % count($seededBooks)];

            BookIssue::updateOrCreate(
                ['issue_number' => 'ISS-2026-'.($issueNum++)],
                [
                    'book_id' => $book->id,
                    'member_id' => $member->id,
                    'issued_by' => $librarian['user']->id,
                    'issue_date' => Carbon::now()->subDays(rand(2, 8))->toDateString(),
                    'due_date' => Carbon::now()->addDays(rand(6, 12))->toDateString(),
                    'status' => 'issued',
                    'condition_on_issue' => 'good',
                ]
            );
        }

        // 3. Overdue Books with Fine
        for ($i = 0; $i < 3; $i++) {
            $member = $studentMemberships[$i];
            $book = $seededBooks[($i + 8) % count($seededBooks)];

            BookIssue::updateOrCreate(
                ['issue_number' => 'ISS-2026-'.($issueNum++)],
                [
                    'book_id' => $book->id,
                    'member_id' => $member->id,
                    'issued_by' => $librarian['user']->id,
                    'issue_date' => Carbon::now()->subDays(25)->toDateString(),
                    'due_date' => Carbon::now()->subDays(11)->toDateString(),
                    'status' => 'overdue',
                    'fine_amount' => 22.00,
                    'fine_per_day' => 2,
                    'notes' => 'Overdue by 11 days. Automated reminder sent.',
                    'condition_on_issue' => 'good',
                ]
            );
        }
    }

    /**
     * 11. Leave Applications: Realistic Staff & Student Applications.
     */
    protected function seedLeaves(array $students, array $staffMembers): void
    {
        $admin = $staffMembers[0];
        $teachers = array_values(array_filter($staffMembers, fn ($s) => $s['info']['staff_type'] === 'teaching'));

        $sickType = LeaveType::where('name', 'Sick Leave')->first() ?? LeaveType::first();
        $casualType = LeaveType::where('name', 'Casual Leave')->first() ?? LeaveType::first();
        $medType = LeaveType::where('name', 'Medical Leave')->first() ?? LeaveType::first();
        $familyType = LeaveType::where('name', 'Family Emergency')->first() ?? LeaveType::first();

        // 1. Staff Leave Applications
        $staffLeaveData = [
            ['staff' => $teachers[0], 'type' => $sickType, 'days' => 2, 'reason' => 'Severe viral fever and physician recommended 2 days strict bed rest.', 'status' => 'approved'],
            ['staff' => $teachers[1], 'type' => $casualType, 'days' => 1, 'reason' => 'Attending family religious function in ancestral hometown.', 'status' => 'approved'],
            ['staff' => $teachers[2], 'type' => $familyType, 'days' => 3, 'reason' => "Elder sister's wedding ceremony in Jaipur.", 'status' => 'approved'],
            ['staff' => $teachers[3], 'type' => $casualType, 'days' => 1, 'reason' => 'Urgent personal banking and property documentation work.', 'status' => 'pending'],
            ['staff' => $teachers[4], 'type' => $medType, 'days' => 4, 'reason' => 'Recovery following acute gastroenteritis treatment.', 'status' => 'rejected', 'reject_reason' => 'Supporting medical certificate was not submitted.'],
        ];

        foreach ($staffLeaveData as $item) {
            LeaveApplication::create([
                'applicant_type' => 'staff',
                'applicant_id' => $item['staff']['profile']->id,
                'user_id' => $item['staff']['user']->id,
                'applied_by_parent' => false,
                'leave_type_id' => $item['type']->id,
                'from_date' => Carbon::now()->subDays(rand(5, 20))->toDateString(),
                'to_date' => Carbon::now()->subDays(rand(1, 4))->toDateString(),
                'total_days' => $item['days'],
                'reason' => $item['reason'],
                'status' => $item['status'],
                'reviewed_by' => $admin['user']->id,
                'reviewed_at' => $item['status'] !== 'pending' ? Carbon::now()->subDays(5) : null,
                'rejection_reason' => $item['reject_reason'] ?? null,
            ]);
        }

        // 2. Student Leave Applications (Submitted by Parents)
        $studentLeaveData = [
            ['student' => $students[0], 'type' => $sickType, 'days' => 3, 'reason' => 'Suffering from seasonal viral flu and throat infection. Doctor advised isolation.', 'status' => 'approved'],
            ['student' => $students[1], 'type' => $familyType, 'days' => 2, 'reason' => "Attending uncle's wedding ceremony with entire family.", 'status' => 'approved'],
            ['student' => $students[2], 'type' => $casualType, 'days' => 4, 'reason' => 'Representing state academy in National Under-14 Interschool Chess Championship.', 'status' => 'approved'],
            ['student' => $students[3], 'type' => $medType, 'days' => 5, 'reason' => 'Dental surgery and prescribed recovery period.', 'status' => 'pending'],
            ['student' => $students[4], 'type' => $casualType, 'days' => 1, 'reason' => 'Family travel to native village.', 'status' => 'approved'],
        ];

        foreach ($studentLeaveData as $item) {
            LeaveApplication::create([
                'applicant_type' => 'student',
                'applicant_id' => $item['student']['profile']->id,
                'user_id' => $item['student']['parent_user']->id,
                'applied_by_parent' => true,
                'leave_type_id' => $item['type']->id,
                'from_date' => Carbon::now()->subDays(rand(6, 18))->toDateString(),
                'to_date' => Carbon::now()->subDays(rand(1, 5))->toDateString(),
                'total_days' => $item['days'],
                'reason' => $item['reason'],
                'status' => $item['status'],
                'reviewed_by' => $admin['user']->id,
                'reviewed_at' => $item['status'] !== 'pending' ? Carbon::now()->subDays(4) : null,
            ]);
        }
    }

    /**
     * 12. School Notices & Circulars.
     */
    protected function seedNotices(array $staffMembers): void
    {
        $admin = $staffMembers[0];

        $notices = [
            [
                'title' => 'Schedule for Term 1 Parent-Teacher Meeting (PTM)',
                'title_hi' => 'प्रथम सत्र अभिभावक-शिक्षक बैठक (PTM) की समय सारणी',
                'content' => "Dear Parents & Guardians,\n\nThe first comprehensive Parent-Teacher Meeting (PTM) for Classes 6 to 10 will be held on Saturday, 10th October 2026 from 09:00 AM to 01:30 PM.\n\nKey discussion areas:\n1. Unit Test 1 and Mid-Term academic performance analysis\n2. Co-curricular participation and classroom attendance review\n3. One-on-one session with respective Class Teachers and Subject Faculty\n\nSlot schedules have been uploaded to the Parent Portal. Please ensure punctuality.",
                'content_hi' => "प्रिय अभिभावकगण,\n\nकक्षा 6 से 10 के लिए प्रथम व्यापक अभिभावक-शिक्षक बैठक शनिवार, 10 अक्टूबर 2026 को प्रातः 09:00 से दोपहर 01:30 बजे तक आयोजित की जाएगी। कृपया निर्धारित समय पर उपस्थित हों।",
                'visible_to' => 'all',
                'days_ago' => 5,
            ],
            [
                'title' => 'Annual Inter-School Sports Meet 2026 - Registrations Open',
                'title_hi' => 'वार्षिक अंतर-विद्यालय खेलकूद प्रतियोगिता 2026 - पंजीकरण प्रारंभ',
                'content' => "We are excited to announce our 18th Annual Inter-School Sports Meet scheduled from November 12 to 14, 2026.\n\nEvents open for registration:\n- Track: 100m, 200m, 400m, 4x100m Relay Sprint\n- Field: Long Jump, Shot Put, High Jump\n- Court: Badminton Singles/Doubles, Table Tennis\n- Team Sports: Football (Boys) and Basketball (Girls)\n\nInterested students must submit consent forms to Balwinder Singh (PET Director) by 25th October 2026.",
                'content_hi' => '18वीं वार्षिक अंतर-विद्यालय खेलकूद प्रतियोगिता 12 से 14 नवंबर 2026 को आयोजित होगी। इच्छुक छात्र खेल विभाग में अपना पंजीकरण कराएं।',
                'visible_to' => 'all',
                'days_ago' => 12,
            ],
            [
                'title' => 'Science & Innovation Exhibition 2026: "AI & Green Energy"',
                'title_hi' => 'विज्ञान एवं नवाचार प्रदर्शनी 2026: "एआई और हरित ऊर्जा"',
                'content' => "Calling all young scientists! The Annual Science & Robotics Fair will take place on November 28, 2026.\n\nThemes:\n1. Renewable Energy & Solar Storage Inventions\n2. AI and Robotics in Environmental Protection\n3. Water Conservation and Smart Agriculture\n\nWorking models and project abstracts must be vetted by Science faculty before November 5.",
                'content_hi' => "वार्षिक विज्ञान प्रदर्शनी 28 नवंबर 2026 को आयोजित की जाएगी। विषय: 'एआई और हरित ऊर्जा'। मॉडल 5 नवंबर से पूर्व जमा कराएं।",
                'visible_to' => 'students',
                'days_ago' => 18,
            ],
            [
                'title' => 'Circular: Second Quarter Fee Submission & Due Dates',
                'title_hi' => 'परिपत्र: द्वितीय त्रैमासिक शुल्क जमा करने की अंतिम तिथि',
                'content' => "Parents are kindly reminded that the second quarterly tuition and school conveyance fees are due for clearance by the 10th of every calendar month.\n\nPayments may be completed securely online through UPI, Net Banking, or Credit/Debit cards via the Parent Portal. The school accounts desk remains open Monday to Friday, 09:00 AM to 02:00 PM for offline payments.",
                'content_hi' => 'अभिभावकों से अनुरोध है कि द्वितीय त्रैमासिक शुल्क का भुगतान 10 तारीख तक पूर्ण कर लें। भुगतान पोर्टल पर ऑनलाइन उपलब्ध है।',
                'visible_to' => 'parents',
                'days_ago' => 25,
            ],
            [
                'title' => 'Independence Day Cultural Program and Celebration Guidelines',
                'title_hi' => 'स्वतंत्रता दिवस सांस्कृतिक कार्यक्रम एवं दिशा-निर्देश',
                'content' => "The school campus will celebrate our 80th Independence Day on August 15 with national fervor.\n\nProgram Details:\n- 08:00 AM: Flag Hoisting by Principal & Chief Guest\n- 08:30 AM: National Anthem & March Past by NCC Cadet Troop\n- 09:00 AM: Patriotic Medley & Classical Dance Performances\n- 10:00 AM: Address by Academic Director and Distribution of Sweets\n\nAttendance is mandatory for all students of Classes 6 through 10 in full ceremonial white uniform.",
                'content_hi' => '15 अगस्त को स्वतंत्रता दिवस समारोह प्रातः 8:00 बजे ध्वजारोहण के साथ प्रारंभ होगा। सभी विद्यार्थियों की उपस्थिति अनिवार्य है।',
                'visible_to' => 'all',
                'days_ago' => 60,
            ],
        ];

        foreach ($notices as $n) {
            Notice::updateOrCreate(
                ['title' => $n['title']],
                [
                    'title_hi' => $n['title_hi'],
                    'content' => $n['content'],
                    'content_hi' => $n['content_hi'],
                    'visible_to' => $n['visible_to'],
                    'published_by' => $admin['user']->id,
                    'published_at' => Carbon::now()->subDays($n['days_ago']),
                    'expires_at' => Carbon::now()->addDays(60),
                    'is_published' => true,
                ]
            );
        }
    }

    /**
     * 13. Transfer Certificates (Issued & Draft sample).
     */
    protected function seedTransferCertificates(AcademicYear $year, array $students, array $staffMembers): void
    {
        if (count($students) < 2) {
            return;
        }

        $admin = $staffMembers[0];

        // 1. Issued TC
        $stu1 = $students[count($students) - 1]['profile'];
        TransferCertificate::updateOrCreate(
            ['tc_number' => 'TC/2026/001'],
            [
                'student_profile_id' => $stu1->id,
                'academic_year_id' => $year->id,
                'admission_number' => $stu1->admission_number,
                'student_name' => "{$stu1->first_name} {$stu1->last_name}",
                'father_name' => 'Shri '.($stu1->familyDetail?->father_name ?? 'Father'),
                'mother_name' => 'Smt. '.($stu1->familyDetail?->mother_name ?? 'Mother'),
                'dob' => $stu1->date_of_birth,
                'dob_words' => Carbon::parse($stu1->date_of_birth)->format('jS F, Y'),
                'nationality' => 'Indian',
                'caste_category' => ucfirst($stu1->category ?? 'General'),
                'date_of_admission' => '2026-04-05',
                'class_admitted' => 'Class 6',
                'class_left' => 'Class 8',
                'exam_last_taken' => 'Term 1 Mid-Term Examination',
                'exam_result' => 'Passed',
                'whether_failed' => 'No',
                'subjects_studied' => 'English, Hindi, Mathematics, Science, Social Science, Computer Science',
                'promoted_to_class' => 'Promoted to Class 9',
                'fee_paid_up_to_month' => 'September 2026',
                'concessions_details' => 'Nil',
                'working_days_total' => 110,
                'working_days_present' => 104,
                'general_conduct' => 'Exemplary',
                'application_date' => '2026-09-20',
                'issue_date' => '2026-09-26',
                'reason_for_leaving' => "Father's job transfer to corporate headquarters in Bengaluru.",
                'remarks' => 'Good conduct. All library and sports dues successfully cleared.',
                'status' => 'issued',
                'issued_by' => $admin['user']->id,
            ]
        );

        // 2. Draft TC
        $stu2 = $students[count($students) - 2]['profile'];
        TransferCertificate::updateOrCreate(
            ['tc_number' => 'TC/2026/002'],
            [
                'student_profile_id' => $stu2->id,
                'academic_year_id' => $year->id,
                'admission_number' => $stu2->admission_number,
                'student_name' => "{$stu2->first_name} {$stu2->last_name}",
                'father_name' => 'Shri '.($stu2->familyDetail?->father_name ?? 'Father'),
                'mother_name' => 'Smt. '.($stu2->familyDetail?->mother_name ?? 'Mother'),
                'dob' => $stu2->date_of_birth,
                'dob_words' => Carbon::parse($stu2->date_of_birth)->format('jS F, Y'),
                'nationality' => 'Indian',
                'caste_category' => ucfirst($stu2->category ?? 'General'),
                'date_of_admission' => '2026-04-05',
                'class_admitted' => 'Class 7',
                'class_left' => 'Class 9',
                'exam_last_taken' => 'Annual Examination',
                'exam_result' => 'Passed',
                'whether_failed' => 'No',
                'subjects_studied' => 'English, Hindi, Mathematics, Science, Social Science',
                'promoted_to_class' => 'Promoted to Class 10',
                'fee_paid_up_to_month' => 'September 2026',
                'working_days_total' => 110,
                'working_days_present' => 101,
                'general_conduct' => 'Good',
                'application_date' => '2026-09-28',
                'issue_date' => '2026-10-02',
                'reason_for_leaving' => 'Relocation to family residence.',
                'status' => 'draft',
                'issued_by' => $admin['user']->id,
            ]
        );
    }

    /**
     * 14. Activity Logs for working audit trail.
     */
    protected function seedActivityLogs(array $staffMembers): void
    {
        $admin = $staffMembers[0];
        $accountant = collect($staffMembers)->firstWhere('info.is_accountant', true) ?? $staffMembers[0];

        $logs = [
            ['action' => 'school.provisioned', 'desc' => 'School institution provisioned with complete academic infrastructure.'],
            ['action' => 'academic_year.created', 'desc' => 'Academic session 2026-2027 marked active.'],
            ['action' => 'curriculum.configured', 'desc' => 'Curriculum subjects and faculty assignments established for Classes 6 through 10.'],
            ['action' => 'admissions.completed', 'desc' => 'Student enrollment and demographic profiles synchronized.'],
            ['action' => 'fee_demands.generated', 'desc' => 'Quarterly tuition fee demands successfully generated.'],
            ['action' => 'fee.collected', 'desc' => 'Fee collection receipt issued and ledger updated.'],
            ['action' => 'exam.published', 'desc' => 'Mid-Term Examination 2026 results verified and published.'],
            ['action' => 'notice.published', 'desc' => 'Circular published: Schedule for Term 1 Parent-Teacher Meeting.'],
            ['action' => 'library.book_issued', 'desc' => 'Library accession item issued to active library card holder.'],
            ['action' => 'attendance.marked', 'desc' => 'Daily student and faculty attendance recorded for session.'],
        ];

        foreach ($logs as $i => $l) {
            ActivityLog::create([
                'user_id' => ($i % 3 === 0 ? $accountant['user']->id : $admin['user']->id),
                'action' => $l['action'],
                'description' => $l['desc'],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
                'created_at' => Carbon::now()->subDays(20 - $i),
            ]);
        }
    }
}
