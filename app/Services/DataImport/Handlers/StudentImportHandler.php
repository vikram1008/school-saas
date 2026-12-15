<?php

namespace App\Services\DataImport\Handlers;

use App\Models\AcademicYear;
use App\Models\ImportBatch;
use App\Models\ImportBatchRow;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentAddress;
use App\Models\StudentFamilyDetail;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use App\Services\LoginCredentialService;
use App\Services\ParentService;
use Illuminate\Support\Carbon;

class StudentImportHandler extends AbstractImportHandler
{
    /** @var ?array<string, int> */
    private ?array $commitYearIdsByKey = null;

    private ?int $commitActiveYearId = null;

    /** @var ?array<string, int> */
    private ?array $commitClassIdsByYearAndKey = null;

    /** @var ?array<string, list<int>> */
    private ?array $commitClassIdsByKey = null;

    /** @var ?array<string, int> */
    private ?array $commitSectionIdsByClassAndKey = null;

    public function __construct(
        protected LoginCredentialService $credentialService,
        protected ParentService $parentService,
    ) {}

    public function type(): string
    {
        return ImportBatch::TYPE_STUDENTS;
    }

    public function label(): string
    {
        return __('data_import.types.students.label');
    }

    public function description(): string
    {
        return __('data_import.types.students.description');
    }

    public function icon(): string
    {
        return 'school';
    }

    public function color(): string
    {
        return 'primary';
    }

    public function userCanAccess(TenantUser $user): bool
    {
        return $user->isSchoolAdmin() || $user->hasPermission('can_manage_students');
    }

    public function requiredHeaderKeys(): array
    {
        return ['admission_number', 'first_name', 'last_name'];
    }

    public function columnSchema(): array
    {
        return [
            'admission_number' => ['label' => 'Admission Number', 'required' => true, 'aliases' => ['admission_no', 'adm_no', 'admission_id'], 'group' => 'Identity'],
            'sr_number' => ['label' => 'SR Number', 'aliases' => ['sr_no', 'scholar_register_no'], 'group' => 'Identity'],
            'first_name' => ['label' => 'First Name', 'required' => true, 'aliases' => ['student_first_name'], 'group' => 'Identity'],
            'last_name' => ['label' => 'Last Name', 'required' => true, 'aliases' => ['student_last_name'], 'group' => 'Identity'],
            'first_name_hindi' => ['label' => 'First Name (Hindi)', 'aliases' => ['first_name_hi'], 'group' => 'Identity'],
            'last_name_hindi' => ['label' => 'Last Name (Hindi)', 'aliases' => ['last_name_hi'], 'group' => 'Identity'],
            'gender' => [
                'label' => 'Gender',
                'required' => true,
                'input_type' => 'select',
                'options' => ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'],
                'group' => 'Identity',
            ],
            'date_of_birth' => ['label' => 'Date of Birth', 'aliases' => ['dob', 'birth_date'], 'placeholder' => 'DD/MM/YYYY or YYYY-MM-DD', 'group' => 'Identity'],
            'admission_date' => ['label' => 'Admission Date', 'placeholder' => 'DD/MM/YYYY or YYYY-MM-DD', 'group' => 'Academic'],
            'academic_year' => ['label' => 'Academic Year', 'aliases' => ['session', 'year'], 'placeholder' => 'e.g. 2026-2027', 'group' => 'Academic'],
            'class' => ['label' => 'Class', 'aliases' => ['class_name', 'grade', 'std'], 'group' => 'Academic'],
            'section' => ['label' => 'Section', 'aliases' => ['section_name', 'division'], 'group' => 'Academic'],
            'status' => [
                'label' => 'Status',
                'input_type' => 'select',
                'options' => [
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                    'graduated' => 'Graduated',
                    'transferred' => 'Transferred',
                    'dropped' => 'Dropped',
                ],
                'group' => 'Academic',
            ],
            'category' => [
                'label' => 'Category',
                'input_type' => 'select',
                'options' => [
                    'general' => 'General',
                    'obc' => 'OBC',
                    'sc' => 'SC',
                    'st' => 'ST',
                    'mbc' => 'MBC',
                    'ews' => 'EWS',
                ],
                'group' => 'Personal',
            ],
            'blood_group' => [
                'label' => 'Blood Group',
                'input_type' => 'select',
                'options' => [
                    'A+' => 'A+', 'A-' => 'A-', 'B+' => 'B+', 'B-' => 'B-',
                    'AB+' => 'AB+', 'AB-' => 'AB-', 'O+' => 'O+', 'O-' => 'O-',
                ],
                'group' => 'Personal',
            ],
            'aadhaar_number' => ['label' => 'Aadhaar Number', 'aliases' => ['aadhaar', 'aadhar_number'], 'group' => 'Personal'],
            'phone' => ['label' => 'Phone', 'aliases' => ['mobile', 'student_phone', 'contact_phone'], 'group' => 'Contact'],
            'whatsapp' => ['label' => 'WhatsApp', 'aliases' => ['whatsapp_number'], 'group' => 'Contact'],
            'contact_email' => ['label' => 'Contact Email', 'aliases' => ['email', 'student_email'], 'group' => 'Contact'],
            'father_name' => ['label' => 'Father Name', 'group' => 'Family'],
            'father_name_hindi' => ['label' => 'Father Name (Hindi)', 'aliases' => ['father_name_hi'], 'group' => 'Family'],
            'father_mobile' => ['label' => 'Father Mobile', 'aliases' => ['father_phone'], 'group' => 'Family'],
            'father_occupation' => ['label' => 'Father Occupation', 'group' => 'Family'],
            'mother_name' => ['label' => 'Mother Name', 'group' => 'Family'],
            'mother_name_hindi' => ['label' => 'Mother Name (Hindi)', 'aliases' => ['mother_name_hi'], 'group' => 'Family'],
            'mother_mobile' => ['label' => 'Mother Mobile', 'aliases' => ['mother_phone'], 'group' => 'Family'],
            'guardian_name' => ['label' => 'Guardian Name', 'group' => 'Family'],
            'guardian_relationship' => ['label' => 'Guardian Relationship', 'group' => 'Family'],
            'guardian_mobile' => ['label' => 'Guardian Mobile', 'aliases' => ['guardian_phone'], 'group' => 'Family'],
            'address' => ['label' => 'Address', 'aliases' => ['street', 'perm_street'], 'group' => 'Address'],
            'city' => ['label' => 'City / Village', 'aliases' => ['village_city', 'perm_village_city'], 'group' => 'Address'],
            'state' => ['label' => 'State', 'aliases' => ['perm_state'], 'group' => 'Address'],
            'pincode' => ['label' => 'Pincode', 'aliases' => ['pin_code', 'perm_pincode', 'zip'], 'group' => 'Address'],
        ];
    }

    public function referenceData(): array
    {
        $activeYear = AcademicYear::active();
        $years = AcademicYear::orderByDesc('start_date')->get(['id', 'name', 'is_active']);
        $classes = SchoolClass::with('sections:id,class_id,name')
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('order')
            ->get(['id', 'academic_year_id', 'name']);

        return [
            'active_year' => $activeYear?->name,
            'academic_years' => $years->pluck('name')->values()->all(),
            'classes' => $classes->map(fn (SchoolClass $c): array => [
                'name' => $c->name,
                'sections' => $c->sections->pluck('name')->values()->all(),
            ])->values()->all(),
        ];
    }

    public function buildLookupContext(array $options = []): array
    {
        $activeYear = AcademicYear::active();
        $years = AcademicYear::all(['id', 'name', 'is_active']);
        $yearsByName = [];
        foreach ($years as $year) {
            $yearsByName[$this->normalizeLookupKey($year->name)] = $year;
        }

        $classes = SchoolClass::all(['id', 'academic_year_id', 'name']);
        $classesByYearAndName = [];
        $classesByName = [];
        foreach ($classes as $class) {
            $key = $this->normalizeLookupKey($class->name);
            if ($key !== null) {
                $classesByYearAndName[$class->academic_year_id.'|'.$key] = $class;
                $classesByName[$key][] = $class;
            }
        }

        $sections = Section::all(['id', 'class_id', 'name']);
        $sectionsByClassAndName = [];
        foreach ($sections as $section) {
            $key = $this->normalizeLookupKey($section->name);
            if ($key !== null) {
                $sectionsByClassAndName[$section->class_id.'|'.$key] = $section;
            }
        }

        $students = StudentProfile::withTrashed()
            ->with(['class:id,name', 'section:id,name'])
            ->get(['id', 'user_id', 'admission_number', 'sr_number', 'first_name', 'last_name', 'phone', 'email', 'class_id', 'section_id', 'deleted_at']);

        $byAdmission = [];
        $bySr = [];
        $byPhone = [];
        $byEmail = [];

        foreach ($students as $student) {
            if ($admKey = $this->normalizeLookupKey($student->admission_number)) {
                $byAdmission[$admKey] = $student;
            }
            if ($srKey = $this->normalizeLookupKey($student->sr_number)) {
                $bySr[$srKey] = $student;
            }
            $phoneInfo = $this->normalizePhone($student->phone);
            if ($phoneInfo['digits_key'] !== null) {
                $byPhone[$phoneInfo['digits_key']][] = $student;
            }
            if ($emailKey = $this->normalizeLookupKey($student->email)) {
                $byEmail[$emailKey][] = $student;
            }
        }

        return compact(
            'activeYear',
            'yearsByName',
            'classesByYearAndName',
            'classesByName',
            'sectionsByClassAndName',
            'byAdmission',
            'bySr',
            'byPhone',
            'byEmail'
        );
    }

    public function evaluateBatch(array $rows, array $options = []): array
    {
        $ctx = $this->buildLookupContext($options);

        $seenAdmissions = [];
        $seenSrs = [];
        $seenPhones = [];
        $seenEmails = [];

        $evaluated = [];

        foreach ($rows as $entry) {
            $rowNumber = (int) $entry['row_number'];
            $rawData = $entry['data'];
            $normalized = $this->normalizeRowKeys($rawData);
            $errors = [];
            $collisions = [];

            // Required fields
            $admissionNumber = $normalized['admission_number'];
            $firstName = $normalized['first_name'];
            $lastName = $normalized['last_name'];

            if ($admissionNumber === null) {
                $errors[] = 'Admission number is required.';
            } elseif (mb_strlen($admissionNumber) > 100) {
                $errors[] = 'Admission number may not exceed 100 characters.';
            }

            if ($normalized['sr_number'] !== null && mb_strlen($normalized['sr_number']) > 100) {
                $errors[] = 'SR number may not exceed 100 characters.';
            }

            if ($firstName === null) {
                $errors[] = 'First name is required.';
            } elseif (mb_strlen($firstName) > 100) {
                $errors[] = 'First name may not exceed 100 characters.';
            }

            if ($lastName === null) {
                $errors[] = 'Last name is required.';
            } elseif (mb_strlen($lastName) > 100) {
                $errors[] = 'Last name may not exceed 100 characters.';
            }

            $genderToken = $this->normalizeEnumToken($normalized['gender']);
            if ($genderToken === null) {
                $errors[] = 'Gender is required (male, female, or other).';
            } elseif (! in_array($genderToken, ['male', 'female', 'other'], true)) {
                $errors[] = "Invalid gender \"{$normalized['gender']}\". Expected male, female, or other.";
            } else {
                $normalized['gender'] = $genderToken;
            }

            // Dates
            $dobResult = $this->parseDateStrict($normalized['date_of_birth']);
            if (! $dobResult['valid']) {
                $errors[] = "Invalid date of birth \"{$normalized['date_of_birth']}\". Use DD/MM/YYYY or YYYY-MM-DD.";
            } elseif ($dobResult['value'] !== null && ! $this->isValidDateBeforeToday($dobResult['value'])) {
                $errors[] = 'Date of birth must be before today.';
            } else {
                $normalized['date_of_birth'] = $dobResult['value'];
            }

            $admDateResult = $this->parseDateStrict($normalized['admission_date']);
            if (! $admDateResult['valid']) {
                $errors[] = "Invalid admission date \"{$normalized['admission_date']}\". Use DD/MM/YYYY or YYYY-MM-DD.";
            } else {
                $normalized['admission_date'] = $admDateResult['value'];
            }

            // Status / Category / Blood Group
            $statusToken = $this->normalizeEnumToken($normalized['status']) ?? 'active';
            if (! in_array($statusToken, ['active', 'inactive', 'graduated', 'transferred', 'dropped'], true)) {
                $errors[] = "Invalid status \"{$normalized['status']}\".";
            } else {
                $normalized['status'] = $statusToken;
            }

            if ($normalized['category'] !== null) {
                $catToken = $this->normalizeEnumToken($normalized['category']);
                if (! in_array($catToken, ['general', 'sc', 'st', 'obc', 'mbc', 'ews'], true)) {
                    $errors[] = "Invalid category \"{$normalized['category']}\". Allowed: general, sc, st, obc, mbc, ews.";
                } else {
                    $normalized['category'] = $catToken;
                }
            }

            if ($normalized['blood_group'] !== null) {
                $bg = strtoupper(str_replace(' ', '', $normalized['blood_group']));
                if (! in_array($bg, ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], true)) {
                    $errors[] = "Invalid blood group \"{$normalized['blood_group']}\".";
                } else {
                    $normalized['blood_group'] = $bg;
                }
            }

            // Aadhaar & Contacts
            if ($normalized['aadhaar_number'] !== null) {
                $aadhaarDigits = preg_replace('/\s+/', '', $normalized['aadhaar_number']) ?? '';
                if (! preg_match('/^\d{12}$/', $aadhaarDigits)) {
                    $errors[] = 'Aadhaar number must be exactly 12 digits.';
                } else {
                    $normalized['aadhaar_number'] = $aadhaarDigits;
                }
            }

            $phoneInfo = $this->normalizePhone($normalized['phone']);
            if (! $phoneInfo['valid']) {
                $errors[] = "Invalid phone number \"{$normalized['phone']}\".";
            }

            foreach (['whatsapp', 'father_mobile', 'mother_mobile', 'guardian_mobile'] as $phoneField) {
                $p = $this->normalizePhone($normalized[$phoneField]);
                if (! $p['valid']) {
                    $label = $this->columnSchema()[$phoneField]['label'];
                    $errors[] = "Invalid {$label} \"{$normalized[$phoneField]}\".";
                }
            }

            if ($normalized['contact_email'] !== null) {
                $email = strtolower(trim($normalized['contact_email']));
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Invalid contact email \"{$normalized['contact_email']}\".";
                } else {
                    $normalized['contact_email'] = $email;
                }
            }

            if ($normalized['pincode'] !== null && ! preg_match('/^[A-Za-z0-9\-\s]{4,10}$/', $normalized['pincode'])) {
                $errors[] = "Invalid pincode \"{$normalized['pincode']}\".";
            }

            // Academic Year + Class + Section resolution
            $resolvedYear = $ctx['activeYear'];
            if ($normalized['academic_year'] !== null) {
                $yearKey = $this->normalizeLookupKey($normalized['academic_year']);
                $resolvedYear = $yearKey ? ($ctx['yearsByName'][$yearKey] ?? null) : null;
                if (! $resolvedYear) {
                    $errors[] = "Academic year \"{$normalized['academic_year']}\" not found.";
                }
            }

            $resolvedClass = null;
            if ($normalized['class'] !== null) {
                $classKey = $this->normalizeLookupKey($normalized['class']);
                if ($resolvedYear && $classKey !== null) {
                    $resolvedClass = $ctx['classesByYearAndName'][$resolvedYear->id.'|'.$classKey] ?? null;
                } elseif ($classKey !== null) {
                    $candidates = $ctx['classesByName'][$classKey] ?? [];
                    $resolvedClass = count($candidates) === 1 ? $candidates[0] : null;
                }

                if (! $resolvedClass) {
                    $yearHint = $resolvedYear ? " in academic year {$resolvedYear->name}" : '';
                    $errors[] = "Class \"{$normalized['class']}\" not found{$yearHint}.";
                }
            }

            if ($normalized['section'] !== null) {
                if (! $resolvedClass) {
                    $errors[] = "Section \"{$normalized['section']}\" cannot be assigned without a valid Class.";
                } else {
                    $secKey = $this->normalizeLookupKey($normalized['section']);
                    $resolvedSection = $secKey ? ($ctx['sectionsByClassAndName'][$resolvedClass->id.'|'.$secKey] ?? null) : null;
                    if (! $resolvedSection) {
                        $errors[] = "Section \"{$normalized['section']}\" not found in Class \"{$resolvedClass->name}\".";
                    }
                }
            }

            // Collision & Duplicate Detection
            $admKey = $this->normalizeLookupKey($admissionNumber);
            $srKey = $this->normalizeLookupKey($normalized['sr_number']);
            $phoneKey = $phoneInfo['valid'] ? $phoneInfo['digits_key'] : null;
            $emailKey = $this->normalizeLookupKey($normalized['contact_email']);

            $matchedStudentByAdm = $admKey ? ($ctx['byAdmission'][$admKey] ?? null) : null;
            $matchedStudentBySr = $srKey ? ($ctx['bySr'][$srKey] ?? null) : null;
            $matchedByPhone = $phoneKey ? ($ctx['byPhone'][$phoneKey] ?? []) : [];
            $matchedByEmail = $emailKey ? ($ctx['byEmail'][$emailKey] ?? []) : [];

            $hasIntraUniqueDup = false;
            $hasTrashedCollision = false;
            $hasCrossRecordConflict = false;

            if ($admKey !== null) {
                if (isset($seenAdmissions[$admKey])) {
                    $hasIntraUniqueDup = true;
                    $collisions[] = $this->makeCollision(
                        'admission_number',
                        'Admission Number',
                        (string) $admissionNumber,
                        'file',
                        'duplicate_in_file',
                        null,
                        "Duplicate Admission No \"{$admissionNumber}\" inside uploaded file (first appeared at Row {$seenAdmissions[$admKey]})."
                    );
                } else {
                    $seenAdmissions[$admKey] = $rowNumber;
                }

                if ($matchedStudentByAdm) {
                    if ($matchedStudentByAdm->trashed()) {
                        $hasTrashedCollision = true;
                    }
                    $collisions[] = $this->makeCollision(
                        'admission_number',
                        'Admission Number',
                        (string) $admissionNumber,
                        'database',
                        $matchedStudentByAdm->trashed() ? 'archived' : 'unique',
                        $matchedStudentByAdm->id,
                        $this->formatStudentMatchSummary($matchedStudentByAdm, 'Admission Number')
                    );
                }
            }

            if ($srKey !== null) {
                if (isset($seenSrs[$srKey])) {
                    $hasIntraUniqueDup = true;
                    $collisions[] = $this->makeCollision(
                        'sr_number',
                        'SR Number',
                        (string) $normalized['sr_number'],
                        'file',
                        'duplicate_in_file',
                        null,
                        "Duplicate SR Number \"{$normalized['sr_number']}\" inside uploaded file (first appeared at Row {$seenSrs[$srKey]})."
                    );
                } else {
                    $seenSrs[$srKey] = $rowNumber;
                }

                if ($matchedStudentBySr) {
                    if ($matchedStudentBySr->trashed()) {
                        $hasTrashedCollision = true;
                    }
                    if (! $matchedStudentByAdm || $matchedStudentByAdm->id !== $matchedStudentBySr->id) {
                        $hasCrossRecordConflict = true;
                        $collisions[] = $this->makeCollision(
                            'sr_number',
                            'SR Number',
                            (string) $normalized['sr_number'],
                            'database',
                            $matchedStudentBySr->trashed() ? 'archived' : 'unique',
                            $matchedStudentBySr->id,
                            $this->formatStudentMatchSummary($matchedStudentBySr, 'SR Number')
                        );
                    }
                }
            }

            if ($phoneKey !== null) {
                if (isset($seenPhones[$phoneKey])) {
                    $collisions[] = $this->makeCollision(
                        'phone',
                        'Phone',
                        (string) $normalized['phone'],
                        'file',
                        'duplicate_in_file',
                        null,
                        "Phone \"{$normalized['phone']}\" also appears in uploaded Row {$seenPhones[$phoneKey]}."
                    );
                } else {
                    $seenPhones[$phoneKey] = $rowNumber;
                }

                foreach ($matchedByPhone as $match) {
                    if ($matchedStudentByAdm && $match->id === $matchedStudentByAdm->id) {
                        continue;
                    }
                    $collisions[] = $this->makeCollision(
                        'phone',
                        'Phone',
                        (string) $normalized['phone'],
                        'database',
                        'contact',
                        $match->id,
                        $this->formatStudentMatchSummary($match, 'Phone')
                    );
                }
            }

            if ($emailKey !== null) {
                if (isset($seenEmails[$emailKey])) {
                    $collisions[] = $this->makeCollision(
                        'contact_email',
                        'Contact Email',
                        (string) $normalized['contact_email'],
                        'file',
                        'duplicate_in_file',
                        null,
                        "Contact Email \"{$normalized['contact_email']}\" also appears in uploaded Row {$seenEmails[$emailKey]}."
                    );
                } else {
                    $seenEmails[$emailKey] = $rowNumber;
                }

                foreach ($matchedByEmail as $match) {
                    if ($matchedStudentByAdm && $match->id === $matchedStudentByAdm->id) {
                        continue;
                    }
                    $collisions[] = $this->makeCollision(
                        'contact_email',
                        'Contact Email',
                        (string) $normalized['contact_email'],
                        'database',
                        'contact',
                        $match->id,
                        $this->formatStudentMatchSummary($match, 'Contact Email')
                    );
                }
            }

            // Determine match & allowed resolution actions
            $matchedModelType = null;
            $matchedModelId = null;
            $canUpdate = false;
            $canCreateOnCollision = false;

            if ($matchedStudentByAdm && ! $hasTrashedCollision && ! $hasIntraUniqueDup && ! $hasCrossRecordConflict) {
                $matchedModelType = 'student_profile';
                $matchedModelId = $matchedStudentByAdm->id;
                $canUpdate = true;
            } elseif ($matchedStudentByAdm === null && $matchedStudentBySr === null && ! $hasIntraUniqueDup && ! $hasTrashedCollision) {
                // Only contact (phone / email) collided; DB does not enforce unique contact across siblings
                $canCreateOnCollision = true;
                if (count($matchedByPhone) === 1 && $matchedByEmail === []) {
                    $matchedModelType = 'student_profile';
                    $matchedModelId = $matchedByPhone[0]->id;
                } elseif (count($matchedByEmail) === 1 && $matchedByPhone === []) {
                    $matchedModelType = 'student_profile';
                    $matchedModelId = $matchedByEmail[0]->id;
                }
            }

            $evaluated[] = $this->finalizeEvaluatedRow(
                rowNumber: $rowNumber,
                rawData: $rawData,
                normalizedData: $normalized,
                errors: $errors,
                collisions: $collisions,
                matchedModelType: $matchedModelType,
                matchedModelId: $matchedModelId,
                canUpdate: $canUpdate,
                canCreateOnCollision: $canCreateOnCollision,
                currentResolution: $entry['current_resolution'] ?? null
            );
        }

        return $evaluated;
    }

    public function commitRow(ImportBatchRow $row, array $options = []): array
    {
        $data = $row->normalized_data;
        $academicYearId = $this->resolveAcademicYearId($data['academic_year'] ?? null);
        [$classId, $sectionId] = $this->resolveClassAndSection(
            $data['class'] ?? null,
            $data['section'] ?? null,
            $academicYearId
        );

        $admissionDate = $data['admission_date'] ?? null;
        $admissionYear = $admissionDate ? Carbon::parse($admissionDate)->year : (int) now()->year;

        if ($row->resolution === ImportBatchRow::RESOLUTION_UPDATE) {
            /** @var StudentProfile $student */
            $student = StudentProfile::findOrFail($row->matched_model_id);
            $hasExplicitYear = ! empty($data['academic_year']);

            $updates = array_filter([
                'sr_number' => $data['sr_number'] ?? null,
                'admission_date' => $admissionDate,
                'first_name' => $data['first_name'] ?? null,
                'first_name_hi' => $data['first_name_hindi'] ?? null,
                'last_name' => $data['last_name'] ?? null,
                'last_name_hi' => $data['last_name_hindi'] ?? null,
                'gender' => $data['gender'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'category' => $data['category'] ?? null,
                'blood_group' => $data['blood_group'] ?? null,
                'aadhaar_number' => $data['aadhaar_number'] ?? null,
                'phone' => $data['phone'] ?? null,
                'whatsapp' => $data['whatsapp'] ?? null,
                'email' => $data['contact_email'] ?? null,
                'academic_year_id' => ($hasExplicitYear || $classId !== null) ? $academicYearId : null,
                'class_id' => $classId,
                'section_id' => $sectionId,
                'status' => $data['status'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'pincode' => $data['pincode'] ?? null,
            ], static fn (mixed $v): bool => $v !== null && $v !== '');

            $student->update($updates);

            if ($student->user) {
                $userUpdates = [
                    'name' => trim($student->first_name.' '.$student->last_name),
                ];
                if (isset($updates['status'])) {
                    $userUpdates['is_active'] = $updates['status'] === 'active';
                }
                $student->user->update($userUpdates);
            }

            $this->syncFamilyAndAddress($student, $data);

            return [
                'execution_status' => ImportBatchRow::EXEC_UPDATED,
                'execution_message' => "Updated existing student {$student->full_name} ({$student->admission_number}).",
                'created_record_id' => $student->id,
                'created_credentials' => null,
            ];
        }

        $defaultPassword = $this->credentialService->defaultStudentPasswordFromDetails(
            firstName: $data['first_name'],
            dateOfBirth: $data['date_of_birth'] ?? null,
            admissionYear: $admissionYear,
            admissionNumber: $data['admission_number'],
        );

        $user = $this->credentialService->createUserWithUniqueLoginId(
            role: 'student',
            name: trim($data['first_name'].' '.$data['last_name']),
            firstName: $data['first_name'],
            lastName: $data['last_name'],
            plainPassword: $defaultPassword,
            year: $admissionYear,
            attributes: ['is_active' => ($data['status'] ?? 'active') === 'active'],
        );

        $student = StudentProfile::create([
            'user_id' => $user->id,
            'admission_number' => $data['admission_number'],
            'sr_number' => $data['sr_number'] ?? null,
            'admission_date' => $admissionDate,
            'first_name' => $data['first_name'],
            'first_name_hi' => $data['first_name_hindi'] ?? null,
            'last_name' => $data['last_name'],
            'last_name_hi' => $data['last_name_hindi'] ?? null,
            'gender' => $data['gender'],
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'category' => $data['category'] ?? null,
            'blood_group' => $data['blood_group'] ?? null,
            'aadhaar_number' => $data['aadhaar_number'] ?? null,
            'phone' => $data['phone'] ?? null,
            'whatsapp' => $data['whatsapp'] ?? null,
            'email' => $data['contact_email'] ?? null,
            'academic_year_id' => $academicYearId,
            'class_id' => $classId,
            'section_id' => $sectionId,
            'admission_year' => $admissionYear,
            'status' => $data['status'] ?? 'active',
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'state' => $data['state'] ?? null,
            'pincode' => $data['pincode'] ?? null,
        ]);

        $this->syncFamilyAndAddress($student, $data);

        return [
            'execution_status' => ImportBatchRow::EXEC_CREATED,
            'execution_message' => "Created student {$student->full_name} ({$student->admission_number}) — Login ID: {$user->login_id}.",
            'created_record_id' => $student->id,
            'created_credentials' => [
                'identifier_label' => 'Login ID',
                'identifier' => (string) $user->login_id,
                'default_password' => $defaultPassword,
            ],
        ];
    }

    public function rowPreviewSummary(ImportBatchRow $row): array
    {
        $d = $row->normalized_data;
        $name = trim(($d['first_name'] ?? '').' '.($d['last_name'] ?? '')) ?: '—';
        $adm = $d['admission_number'] ?? __('data_import.preview_helpers.no_adm_no');
        $classSection = collect([$d['class'] ?? null, $d['section'] ?? null])->filter()->implode(' - ');

        $badges = [
            ['label' => $adm, 'color' => 'primary'],
        ];
        if ($classSection !== '') {
            $badges[] = ['label' => $classSection, 'color' => 'info'];
        }
        if (! empty($d['phone'])) {
            $badges[] = ['label' => $d['phone'], 'color' => 'secondary'];
        }

        $father = ! empty($d['father_name']) ? __('data_import.preview_helpers.father_prefix', ['name' => $d['father_name']]) : '';

        return [
            'primary' => $name,
            'secondary' => $father !== '' ? $father : ($d['contact_email'] ?? '—'),
            'badges' => $badges,
        ];
    }

    private function formatStudentMatchSummary(StudentProfile $student, string $matchedField): string
    {
        $classText = $student->class?->name ? ' — '.$student->class->name.($student->section?->name ? ' '.$student->section->name : '') : '';
        $archivedNote = $student->trashed() ? ' [Archived/Deleted]' : '';

        return "{$matchedField} matches existing student: {$student->full_name} ({$student->admission_number}{$classText}){$archivedNote}.";
    }

    public function beginCommitSession(): void
    {
        $years = AcademicYear::all(['id', 'name', 'is_active']);
        $this->commitYearIdsByKey = [];
        $this->commitActiveYearId = null;

        foreach ($years as $year) {
            if ($year->is_active && $this->commitActiveYearId === null) {
                $this->commitActiveYearId = $year->id;
            }
            $key = $this->normalizeLookupKey($year->name);
            if ($key !== null) {
                $this->commitYearIdsByKey[$key] = $year->id;
            }
        }

        $this->commitClassIdsByYearAndKey = [];
        $this->commitClassIdsByKey = [];
        foreach (SchoolClass::all(['id', 'academic_year_id', 'name']) as $schoolClass) {
            $key = $this->normalizeLookupKey($schoolClass->name);
            if ($key !== null) {
                $this->commitClassIdsByYearAndKey[$schoolClass->academic_year_id.'|'.$key] = $schoolClass->id;
                $this->commitClassIdsByKey[$key][] = $schoolClass->id;
            }
        }

        $this->commitSectionIdsByClassAndKey = [];
        foreach (Section::all(['id', 'class_id', 'name']) as $section) {
            $key = $this->normalizeLookupKey($section->name);
            if ($key !== null) {
                $this->commitSectionIdsByClassAndKey[$section->class_id.'|'.$key] = $section->id;
            }
        }
    }

    public function endCommitSession(): void
    {
        $this->commitYearIdsByKey = null;
        $this->commitActiveYearId = null;
        $this->commitClassIdsByYearAndKey = null;
        $this->commitClassIdsByKey = null;
        $this->commitSectionIdsByClassAndKey = null;
    }

    private function resolveAcademicYearId(?string $yearName): ?int
    {
        if ($this->commitYearIdsByKey !== null) {
            if ($yearName !== null && trim($yearName) !== '') {
                $key = $this->normalizeLookupKey($yearName);

                return $key !== null ? ($this->commitYearIdsByKey[$key] ?? null) : null;
            }

            return $this->commitActiveYearId;
        }

        if ($yearName !== null && trim($yearName) !== '') {
            $key = $this->normalizeLookupKey($yearName);
            $year = AcademicYear::all(['id', 'name'])
                ->first(fn (AcademicYear $y): bool => $this->normalizeLookupKey($y->name) === $key);

            return $year?->id;
        }

        return AcademicYear::active()?->id;
    }

    /**
     * @return array{0: ?int, 1: ?int}
     */
    private function resolveClassAndSection(?string $className, ?string $sectionName, ?int $academicYearId): array
    {
        if ($className === null || trim($className) === '') {
            return [null, null];
        }

        $classKey = $this->normalizeLookupKey($className);
        if ($classKey === null) {
            return [null, null];
        }

        if ($this->commitClassIdsByYearAndKey !== null && $this->commitClassIdsByKey !== null) {
            $classId = $academicYearId !== null
                ? ($this->commitClassIdsByYearAndKey[$academicYearId.'|'.$classKey] ?? null)
                : ($this->commitClassIdsByKey[$classKey][0] ?? null);

            if ($classId === null) {
                return [null, null];
            }

            if ($sectionName === null || trim($sectionName) === '' || $this->commitSectionIdsByClassAndKey === null) {
                return [$classId, null];
            }

            $secKey = $this->normalizeLookupKey($sectionName);
            $sectionId = $secKey !== null ? ($this->commitSectionIdsByClassAndKey[$classId.'|'.$secKey] ?? null) : null;

            return [$classId, $sectionId];
        }

        $classQuery = SchoolClass::query();
        if ($academicYearId !== null) {
            $classQuery->where('academic_year_id', $academicYearId);
        }
        $schoolClass = $classQuery->get(['id', 'name'])
            ->first(fn (SchoolClass $c): bool => $this->normalizeLookupKey($c->name) === $classKey);

        if (! $schoolClass) {
            return [null, null];
        }

        if ($sectionName === null || trim($sectionName) === '') {
            return [$schoolClass->id, null];
        }

        $secKey = $this->normalizeLookupKey($sectionName);
        $section = Section::where('class_id', $schoolClass->id)
            ->get(['id', 'name'])
            ->first(fn (Section $s): bool => $this->normalizeLookupKey($s->name) === $secKey);

        return [$schoolClass->id, $section?->id];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncFamilyAndAddress(StudentProfile $student, array $data): void
    {
        $familyUpdates = array_filter([
            'father_name' => $data['father_name'] ?? null,
            'father_name_hi' => $data['father_name_hindi'] ?? null,
            'father_mobile' => $data['father_mobile'] ?? null,
            'father_occupation' => $data['father_occupation'] ?? null,
            'mother_name' => $data['mother_name'] ?? null,
            'mother_name_hi' => $data['mother_name_hindi'] ?? null,
            'mother_mobile' => $data['mother_mobile'] ?? null,
            'guardian_name' => $data['guardian_name'] ?? null,
            'guardian_relationship' => $data['guardian_relationship'] ?? null,
            'guardian_mobile' => $data['guardian_mobile'] ?? null,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        if ($familyUpdates !== []) {
            StudentFamilyDetail::updateOrCreate(
                ['student_profile_id' => $student->id],
                $familyUpdates
            );

            $student->load('familyDetail');
            $this->parentService->createFromStudent($student);
        }

        $addressUpdates = array_filter([
            'perm_street' => $data['address'] ?? null,
            'perm_village_city' => $data['city'] ?? null,
            'perm_state' => $data['state'] ?? null,
            'perm_pincode' => $data['pincode'] ?? null,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        if ($addressUpdates !== []) {
            StudentAddress::updateOrCreate(
                ['student_profile_id' => $student->id],
                $addressUpdates
            );
        }
    }
}
