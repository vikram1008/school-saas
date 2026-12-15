<?php

namespace App\Services\DataImport\Handlers;

use App\Models\ImportBatch;
use App\Models\ImportBatchRow;
use App\Models\StaffAddress;
use App\Models\StaffPermission;
use App\Models\StaffProfile;
use App\Models\TenantUser;
use App\Services\ParentService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StaffImportHandler extends AbstractImportHandler
{
    public function __construct(protected ParentService $parentService) {}

    public function type(): string
    {
        return ImportBatch::TYPE_STAFF;
    }

    public function label(): string
    {
        return __('data_import.types.staff.label');
    }

    public function description(): string
    {
        return __('data_import.types.staff.description');
    }

    public function icon(): string
    {
        return 'chalkboard';
    }

    public function color(): string
    {
        return 'info';
    }

    public function userCanAccess(TenantUser $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function requiredHeaderKeys(): array
    {
        return ['employee_code', 'first_name', 'last_name'];
    }

    public function columnSchema(): array
    {
        return [
            'employee_code' => ['label' => 'Employee Code / ID', 'required' => true, 'aliases' => ['employee_id', 'emp_code', 'emp_id', 'staff_code'], 'group' => 'Identity'],
            'first_name' => ['label' => 'First Name', 'required' => true, 'group' => 'Identity'],
            'last_name' => ['label' => 'Last Name', 'required' => true, 'group' => 'Identity'],
            'first_name_hindi' => ['label' => 'First Name (Hindi)', 'aliases' => ['first_name_hi'], 'group' => 'Identity'],
            'last_name_hindi' => ['label' => 'Last Name (Hindi)', 'aliases' => ['last_name_hi'], 'group' => 'Identity'],
            'staff_type' => [
                'label' => 'Staff Type',
                'required' => true,
                'input_type' => 'select',
                'options' => [
                    'teaching' => 'Teaching',
                    'non_teaching' => 'Non-Teaching',
                    'administrative' => 'Administrative',
                ],
                'group' => 'Role & Designation',
            ],
            'role' => [
                'label' => 'Portal Role',
                'input_type' => 'select',
                'aliases' => ['portal_role', 'user_role'],
                'options' => [
                    'teacher' => 'Teacher',
                    'accountant' => 'Accountant',
                    'librarian' => 'Librarian',
                    'receptionist' => 'Receptionist',
                    'school_admin' => 'School Admin',
                ],
                'group' => 'Role & Designation',
            ],
            'designation' => ['label' => 'Designation', 'group' => 'Role & Designation'],
            'designation_hindi' => ['label' => 'Designation (Hindi)', 'aliases' => ['designation_hi'], 'group' => 'Role & Designation'],
            'department' => ['label' => 'Department', 'group' => 'Role & Designation'],
            'gender' => [
                'label' => 'Gender',
                'required' => true,
                'input_type' => 'select',
                'options' => ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'],
                'group' => 'Personal',
            ],
            'date_of_birth' => ['label' => 'Date of Birth', 'aliases' => ['dob'], 'placeholder' => 'DD/MM/YYYY or YYYY-MM-DD', 'group' => 'Personal'],
            'joining_date' => ['label' => 'Joining Date', 'placeholder' => 'DD/MM/YYYY or YYYY-MM-DD', 'group' => 'Employment'],
            'employment_type' => [
                'label' => 'Employment Type',
                'input_type' => 'select',
                'options' => [
                    'full_time' => 'Full Time',
                    'part_time' => 'Part Time',
                    'contract' => 'Contract',
                    'substitute' => 'Substitute',
                ],
                'group' => 'Employment',
            ],
            'status' => [
                'label' => 'Status',
                'input_type' => 'select',
                'options' => [
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                    'on_leave' => 'On Leave',
                    'resigned' => 'Resigned',
                    'terminated' => 'Terminated',
                ],
                'group' => 'Employment',
            ],
            'phone' => ['label' => 'Phone', 'aliases' => ['mobile', 'contact_phone'], 'group' => 'Contact & Login'],
            'whatsapp' => ['label' => 'WhatsApp', 'group' => 'Contact & Login'],
            'email' => ['label' => 'Email (Login Username)', 'aliases' => ['login_email', 'staff_email'], 'group' => 'Contact & Login'],
            'login_id' => ['label' => 'Login ID', 'aliases' => ['staff_login_id', 'username'], 'group' => 'Contact & Login'],
            'password' => ['label' => 'Password (Default = Employee Code)', 'aliases' => ['default_password'], 'group' => 'Contact & Login'],
            'qualification' => ['label' => 'Qualification', 'group' => 'HR & Compensation'],
            'experience_years' => ['label' => 'Experience (Years)', 'aliases' => ['experience'], 'group' => 'HR & Compensation'],
            'salary' => ['label' => 'Monthly Salary', 'group' => 'HR & Compensation'],
            'blood_group' => [
                'label' => 'Blood Group',
                'input_type' => 'select',
                'options' => [
                    'A+' => 'A+', 'A-' => 'A-', 'B+' => 'B+', 'B-' => 'B-',
                    'AB+' => 'AB+', 'AB-' => 'AB-', 'O+' => 'O+', 'O-' => 'O-',
                ],
                'group' => 'Personal',
            ],
            'aadhaar_number' => ['label' => 'Aadhaar Number', 'aliases' => ['aadhaar'], 'group' => 'HR & Compensation'],
            'pan_number' => ['label' => 'PAN Number', 'aliases' => ['pan'], 'group' => 'HR & Compensation'],
            'emergency_contact_name' => ['label' => 'Emergency Contact Name', 'group' => 'Contact & Login'],
            'emergency_contact_phone' => ['label' => 'Emergency Contact Phone', 'group' => 'Contact & Login'],
            'city' => ['label' => 'City / Village', 'aliases' => ['perm_village_city'], 'group' => 'Address'],
            'state' => ['label' => 'State', 'aliases' => ['perm_state'], 'group' => 'Address'],
            'pincode' => ['label' => 'Pincode', 'aliases' => ['pin_code', 'perm_pincode'], 'group' => 'Address'],
        ];
    }

    public function referenceData(): array
    {
        return [
            'staff_types' => StaffProfile::typeLabels(),
            'designations' => StaffProfile::designations(),
            'employment_types' => StaffProfile::employmentTypeLabels(),
            'roles' => ['teacher', 'accountant', 'librarian', 'receptionist', 'school_admin'],
        ];
    }

    public function buildLookupContext(array $options = []): array
    {
        $staffProfiles = StaffProfile::withTrashed()
            ->with('user:id,email,login_id,role')
            ->get(['id', 'user_id', 'employee_code', 'first_name', 'last_name', 'staff_type', 'designation', 'phone', 'email', 'deleted_at']);

        $byCode = [];
        $byPhone = [];
        $byProfileEmail = [];

        foreach ($staffProfiles as $staff) {
            if ($codeKey = $this->normalizeLookupKey($staff->employee_code)) {
                $byCode[$codeKey] = $staff;
            }
            $phoneInfo = $this->normalizePhone($staff->phone);
            if ($phoneInfo['digits_key'] !== null) {
                $byPhone[$phoneInfo['digits_key']][] = $staff;
            }
            if ($emailKey = $this->normalizeLookupKey($staff->email)) {
                $byProfileEmail[$emailKey] = $staff;
            }
        }

        $users = TenantUser::with('staffProfile:id,user_id,employee_code,first_name,last_name,deleted_at')
            ->get(['id', 'name', 'email', 'login_id', 'role']);

        $usersByEmail = [];
        $usersByLoginId = [];
        foreach ($users as $user) {
            if ($emailKey = $this->normalizeLookupKey($user->email)) {
                $usersByEmail[$emailKey] = $user;
            }
            if ($loginKey = $this->normalizeLookupKey($user->login_id)) {
                $usersByLoginId[$loginKey] = $user;
            }
        }

        return compact('byCode', 'byPhone', 'byProfileEmail', 'usersByEmail', 'usersByLoginId');
    }

    public function evaluateBatch(array $rows, array $options = []): array
    {
        $ctx = $this->buildLookupContext($options);

        $seenCodes = [];
        $seenEmails = [];
        $seenPhones = [];
        $seenLoginIds = [];

        $evaluated = [];

        foreach ($rows as $entry) {
            $rowNumber = (int) $entry['row_number'];
            $rawData = $entry['data'];
            $normalized = $this->normalizeRowKeys($rawData);
            $errors = [];
            $collisions = [];

            $employeeCode = $normalized['employee_code'];
            $firstName = $normalized['first_name'];
            $lastName = $normalized['last_name'];

            if ($employeeCode === null) {
                $errors[] = 'Employee code is required.';
            } elseif (mb_strlen($employeeCode) > 100) {
                $errors[] = 'Employee code may not exceed 100 characters.';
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

            $staffTypeToken = $this->normalizeEnumToken($normalized['staff_type']);
            if ($staffTypeToken === null) {
                $errors[] = 'Staff type is required (teaching, non_teaching, or administrative).';
            } elseif (! in_array($staffTypeToken, ['teaching', 'non_teaching', 'administrative'], true)) {
                $errors[] = "Invalid staff type \"{$normalized['staff_type']}\". Allowed: teaching, non_teaching, administrative.";
            } else {
                $normalized['staff_type'] = $staffTypeToken;
            }

            if ($normalized['role'] !== null) {
                $roleToken = $this->normalizeEnumToken($normalized['role']);
                if ($roleToken === 'admin') {
                    $roleToken = 'school_admin';
                }
                if (! in_array($roleToken, ['teacher', 'accountant', 'librarian', 'receptionist', 'school_admin'], true)) {
                    $errors[] = "Invalid portal role \"{$normalized['role']}\". Allowed: teacher, accountant, librarian, receptionist, school_admin.";
                } else {
                    $normalized['role'] = $roleToken;
                }
            } elseif ($staffTypeToken !== null && in_array($staffTypeToken, ['teaching', 'non_teaching', 'administrative'], true)) {
                $normalized['role'] = $this->mapRole($staffTypeToken, $normalized['designation']);
            }

            $genderToken = $this->normalizeEnumToken($normalized['gender']);
            if ($genderToken === null) {
                $errors[] = 'Gender is required (male, female, or other).';
            } elseif (! in_array($genderToken, ['male', 'female', 'other'], true)) {
                $errors[] = "Invalid gender \"{$normalized['gender']}\". Expected male, female, or other.";
            } else {
                $normalized['gender'] = $genderToken;
            }

            $dobResult = $this->parseDateStrict($normalized['date_of_birth']);
            if (! $dobResult['valid']) {
                $errors[] = "Invalid date of birth \"{$normalized['date_of_birth']}\".";
            } elseif ($dobResult['value'] !== null && ! $this->isValidDateBeforeToday($dobResult['value'])) {
                $errors[] = 'Date of birth must be before today.';
            } else {
                $normalized['date_of_birth'] = $dobResult['value'];
            }

            $joiningResult = $this->parseDateStrict($normalized['joining_date']);
            if (! $joiningResult['valid']) {
                $errors[] = "Invalid joining date \"{$normalized['joining_date']}\".";
            } else {
                $normalized['joining_date'] = $joiningResult['value'];
            }

            $empTypeToken = $this->normalizeEnumToken($normalized['employment_type']) ?? 'full_time';
            if (! in_array($empTypeToken, ['full_time', 'part_time', 'contract', 'substitute'], true)) {
                $errors[] = "Invalid employment type \"{$normalized['employment_type']}\".";
            } else {
                $normalized['employment_type'] = $empTypeToken;
            }

            $statusToken = $this->normalizeEnumToken($normalized['status']) ?? 'active';
            if (! in_array($statusToken, ['active', 'inactive', 'on_leave', 'resigned', 'terminated'], true)) {
                $errors[] = "Invalid status \"{$normalized['status']}\".";
            } else {
                $normalized['status'] = $statusToken;
            }

            if ($normalized['blood_group'] !== null) {
                $bg = strtoupper(str_replace(' ', '', $normalized['blood_group']));
                if (! in_array($bg, ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], true)) {
                    $errors[] = "Invalid blood group \"{$normalized['blood_group']}\".";
                } else {
                    $normalized['blood_group'] = $bg;
                }
            }

            $phoneInfo = $this->normalizePhone($normalized['phone']);
            if (! $phoneInfo['valid']) {
                $errors[] = "Invalid phone number \"{$normalized['phone']}\".";
            }
            foreach (['whatsapp', 'emergency_contact_phone'] as $pField) {
                $p = $this->normalizePhone($normalized[$pField]);
                if (! $p['valid']) {
                    $label = $this->columnSchema()[$pField]['label'];
                    $errors[] = "Invalid {$label} \"{$normalized[$pField]}\".";
                }
            }

            if ($normalized['email'] !== null) {
                $email = strtolower(trim($normalized['email']));
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Invalid email \"{$normalized['email']}\".";
                } else {
                    $normalized['email'] = $email;
                }
            }

            if ($normalized['login_id'] !== null) {
                $loginId = strtoupper(trim($normalized['login_id']));
                if (mb_strlen($loginId) > 32 || ! preg_match('/^[A-Z0-9_-]+$/', $loginId)) {
                    $errors[] = 'Login ID must be 1-32 alphanumeric characters, dashes, or underscores.';
                } else {
                    $normalized['login_id'] = $loginId;
                }
            }

            if ($normalized['password'] !== null && mb_strlen($normalized['password']) < 6) {
                $errors[] = 'Password must be at least 6 characters when provided.';
            }

            if ($normalized['aadhaar_number'] !== null) {
                $aadhaar = preg_replace('/\s+/', '', $normalized['aadhaar_number']) ?? '';
                if (! preg_match('/^\d{12}$/', $aadhaar)) {
                    $errors[] = 'Aadhaar number must be exactly 12 digits.';
                } else {
                    $normalized['aadhaar_number'] = $aadhaar;
                }
            }

            if ($normalized['pan_number'] !== null) {
                $pan = strtoupper(trim($normalized['pan_number']));
                if (! preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $pan)) {
                    $errors[] = 'PAN number must match format ABCDE1234F.';
                } else {
                    $normalized['pan_number'] = $pan;
                }
            }

            if ($normalized['experience_years'] !== null) {
                if (! is_numeric($normalized['experience_years']) || (int) $normalized['experience_years'] < 0) {
                    $errors[] = 'Experience years must be a non-negative number.';
                } else {
                    $normalized['experience_years'] = (string) ((int) $normalized['experience_years']);
                }
            }

            if ($normalized['salary'] !== null) {
                $salaryClean = str_replace([',', '₹', ' '], '', $normalized['salary']);
                if (! is_numeric($salaryClean) || (float) $salaryClean < 0) {
                    $errors[] = 'Salary must be a non-negative amount.';
                } else {
                    $normalized['salary'] = number_format((float) $salaryClean, 2, '.', '');
                }
            }

            if ($normalized['pincode'] !== null && ! preg_match('/^[A-Za-z0-9\-\s]{4,10}$/', $normalized['pincode'])) {
                $errors[] = "Invalid pincode \"{$normalized['pincode']}\".";
            }

            // Collision & Duplicate Detection
            $codeKey = $this->normalizeLookupKey($employeeCode);
            $emailKey = $this->normalizeLookupKey($normalized['email']);
            $phoneKey = $phoneInfo['valid'] ? $phoneInfo['digits_key'] : null;
            $loginKey = $this->normalizeLookupKey($normalized['login_id']);

            /** @var ?StaffProfile $matchedStaffByCode */
            $matchedStaffByCode = $codeKey ? ($ctx['byCode'][$codeKey] ?? null) : null;
            /** @var ?TenantUser $matchedUserByEmail */
            $matchedUserByEmail = $emailKey ? ($ctx['usersByEmail'][$emailKey] ?? null) : null;
            /** @var ?StaffProfile $matchedProfileByEmail */
            $matchedProfileByEmail = $emailKey ? ($ctx['byProfileEmail'][$emailKey] ?? null) : null;
            /** @var ?TenantUser $matchedUserByLogin */
            $matchedUserByLogin = $loginKey ? ($ctx['usersByLoginId'][$loginKey] ?? null) : null;
            $matchedByPhone = $phoneKey ? ($ctx['byPhone'][$phoneKey] ?? []) : [];

            $hasIntraUniqueDup = false;
            $hasTrashedCollision = false;
            $hasCrossConflict = false;

            if ($codeKey !== null) {
                if (isset($seenCodes[$codeKey])) {
                    $hasIntraUniqueDup = true;
                    $collisions[] = $this->makeCollision(
                        'employee_code',
                        'Employee Code',
                        (string) $employeeCode,
                        'file',
                        'duplicate_in_file',
                        null,
                        "Duplicate Employee Code \"{$employeeCode}\" inside uploaded file (first appeared at Row {$seenCodes[$codeKey]})."
                    );
                } else {
                    $seenCodes[$codeKey] = $rowNumber;
                }

                if ($matchedStaffByCode) {
                    if ($matchedStaffByCode->trashed()) {
                        $hasTrashedCollision = true;
                    }
                    $collisions[] = $this->makeCollision(
                        'employee_code',
                        'Employee Code',
                        (string) $employeeCode,
                        'database',
                        $matchedStaffByCode->trashed() ? 'archived' : 'unique',
                        $matchedStaffByCode->id,
                        $this->formatStaffMatchSummary($matchedStaffByCode, 'Employee Code')
                    );
                }
            }

            if ($emailKey !== null) {
                if (isset($seenEmails[$emailKey])) {
                    $hasIntraUniqueDup = true;
                    $collisions[] = $this->makeCollision(
                        'email',
                        'Email',
                        (string) $normalized['email'],
                        'file',
                        'duplicate_in_file',
                        null,
                        "Duplicate Email \"{$normalized['email']}\" inside uploaded file (first appeared at Row {$seenEmails[$emailKey]})."
                    );
                } else {
                    $seenEmails[$emailKey] = $rowNumber;
                }

                $sameUserAsMatched = $matchedStaffByCode && $matchedUserByEmail && $matchedStaffByCode->user_id === $matchedUserByEmail->id;
                $sameProfileAsMatched = $matchedStaffByCode && $matchedProfileByEmail && $matchedStaffByCode->id === $matchedProfileByEmail->id;

                if ($matchedUserByEmail && ! $sameUserAsMatched) {
                    $hasCrossConflict = true;
                    $emailOwnerSummary = $matchedUserByEmail->staffProfile
                        ? $this->formatStaffMatchSummary($matchedUserByEmail->staffProfile, 'Email')
                        : "Email \"{$normalized['email']}\" is already used by user account \"{$matchedUserByEmail->name}\" ({$matchedUserByEmail->role}).";
                    $collisions[] = $this->makeCollision(
                        'email',
                        'Email',
                        (string) $normalized['email'],
                        'database',
                        'unique',
                        $matchedUserByEmail->staffProfile?->id ?? $matchedUserByEmail->id,
                        $emailOwnerSummary
                    );
                } elseif ($matchedProfileByEmail && ! $sameProfileAsMatched) {
                    $hasCrossConflict = true;
                    $collisions[] = $this->makeCollision(
                        'email',
                        'Email',
                        (string) $normalized['email'],
                        'database',
                        'unique',
                        $matchedProfileByEmail->id,
                        $this->formatStaffMatchSummary($matchedProfileByEmail, 'Email')
                    );
                }
            }

            if ($loginKey !== null) {
                if (isset($seenLoginIds[$loginKey])) {
                    $hasIntraUniqueDup = true;
                    $collisions[] = $this->makeCollision(
                        'login_id',
                        'Login ID',
                        (string) $normalized['login_id'],
                        'file',
                        'duplicate_in_file',
                        null,
                        "Duplicate Login ID \"{$normalized['login_id']}\" inside uploaded file (first appeared at Row {$seenLoginIds[$loginKey]})."
                    );
                } else {
                    $seenLoginIds[$loginKey] = $rowNumber;
                }

                if ($matchedUserByLogin && (! $matchedStaffByCode || $matchedStaffByCode->user_id !== $matchedUserByLogin->id)) {
                    $hasCrossConflict = true;
                    $collisions[] = $this->makeCollision(
                        'login_id',
                        'Login ID',
                        (string) $normalized['login_id'],
                        'database',
                        'unique',
                        $matchedUserByLogin->id,
                        "Login ID \"{$normalized['login_id']}\" already belongs to user \"{$matchedUserByLogin->name}\" ({$matchedUserByLogin->role})."
                    );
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
                    if ($matchedStaffByCode && $match->id === $matchedStaffByCode->id) {
                        continue;
                    }
                    $collisions[] = $this->makeCollision(
                        'phone',
                        'Phone',
                        (string) $normalized['phone'],
                        'database',
                        'contact',
                        $match->id,
                        $this->formatStaffMatchSummary($match, 'Phone')
                    );
                }
            }

            $matchedModelType = null;
            $matchedModelId = null;
            $canUpdate = false;
            $canCreateOnCollision = false;

            if ($matchedStaffByCode && ! $hasTrashedCollision && ! $hasIntraUniqueDup && ! $hasCrossConflict) {
                $matchedModelType = 'staff_profile';
                $matchedModelId = $matchedStaffByCode->id;
                $canUpdate = true;
            } elseif (! $matchedStaffByCode && ! $matchedUserByEmail && ! $matchedProfileByEmail && ! $matchedUserByLogin && ! $hasIntraUniqueDup && ! $hasTrashedCollision) {
                // Only phone collided (optional shared phone)
                $canCreateOnCollision = true;
                if (count($matchedByPhone) === 1) {
                    $matchedModelType = 'staff_profile';
                    $matchedModelId = $matchedByPhone[0]->id;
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
        $role = $data['role'] ?? $this->mapRole($data['staff_type'], $data['designation'] ?? null);

        if ($row->resolution === ImportBatchRow::RESOLUTION_UPDATE) {
            /** @var StaffProfile $staff */
            $staff = StaffProfile::with('user')->findOrFail($row->matched_model_id);

            $updates = array_filter([
                'staff_type' => $data['staff_type'] ?? null,
                'first_name' => $data['first_name'] ?? null,
                'first_name_hi' => $data['first_name_hindi'] ?? null,
                'last_name' => $data['last_name'] ?? null,
                'last_name_hi' => $data['last_name_hindi'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'blood_group' => $data['blood_group'] ?? null,
                'phone' => $data['phone'] ?? null,
                'whatsapp' => $data['whatsapp'] ?? null,
                'email' => $data['email'] ?? null,
                'aadhaar_number' => $data['aadhaar_number'] ?? null,
                'pan_number' => $data['pan_number'] ?? null,
                'designation' => $data['designation'] ?? null,
                'designation_hi' => $data['designation_hindi'] ?? null,
                'department' => $data['department'] ?? null,
                'qualification' => $data['qualification'] ?? null,
                'experience_years' => $data['experience_years'] ?? null,
                'joining_date' => $data['joining_date'] ?? null,
                'employment_type' => $data['employment_type'] ?? null,
                'status' => $data['status'] ?? null,
                'salary' => $data['salary'] ?? null,
                'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
            ], static fn (mixed $v): bool => $v !== null && $v !== '');

            $staff->update($updates);

            if ($staff->user) {
                $userUpdates = [
                    'name' => trim($staff->first_name.' '.$staff->last_name),
                    'role' => $role,
                ];
                if (! empty($data['email'])) {
                    $userUpdates['email'] = $data['email'];
                }
                if (! empty($data['login_id'])) {
                    $userUpdates['login_id'] = $data['login_id'];
                }
                if (! empty($data['password'])) {
                    $userUpdates['password'] = Hash::make($data['password']);
                }
                if (isset($updates['status'])) {
                    $userUpdates['is_active'] = $updates['status'] === 'active';
                }
                $staff->user->update($userUpdates);

                if ($staff->user->isStaff()) {
                    StaffPermission::firstOrCreate(
                        ['user_id' => $staff->user->id],
                        StaffPermission::defaultsForRole($role)
                    );
                }
            }

            $this->syncAddress($staff, $data);
            $this->parentService->syncMatchingParentLinksForStaff($staff->fresh());

            return [
                'execution_status' => ImportBatchRow::EXEC_UPDATED,
                'execution_message' => "Updated staff {$staff->full_name} ({$staff->employee_code}).",
                'created_record_id' => $staff->id,
                'created_credentials' => null,
            ];
        }

        $email = $this->resolveStaffEmail($data['email'] ?? null, $data['first_name'], $data['last_name'], $data['employee_code']);
        $plainPassword = ! empty($data['password']) ? (string) $data['password'] : (string) $data['employee_code'];

        $user = TenantUser::create([
            'name' => trim($data['first_name'].' '.$data['last_name']),
            'email' => $email,
            'login_id' => $data['login_id'] ?? null,
            'password' => Hash::make($plainPassword),
            'role' => $role,
            'is_active' => ($data['status'] ?? 'active') === 'active',
        ]);

        if ($user->isStaff()) {
            StaffPermission::firstOrCreate(
                ['user_id' => $user->id],
                StaffPermission::defaultsForRole($role)
            );
        }

        $staff = StaffProfile::create([
            'user_id' => $user->id,
            'staff_type' => $data['staff_type'],
            'employee_code' => $data['employee_code'],
            'first_name' => $data['first_name'],
            'first_name_hi' => $data['first_name_hindi'] ?? null,
            'last_name' => $data['last_name'],
            'last_name_hi' => $data['last_name_hindi'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'gender' => $data['gender'],
            'blood_group' => $data['blood_group'] ?? null,
            'phone' => $data['phone'] ?? null,
            'whatsapp' => $data['whatsapp'] ?? null,
            'email' => $data['email'] ?? null,
            'aadhaar_number' => $data['aadhaar_number'] ?? null,
            'pan_number' => $data['pan_number'] ?? null,
            'designation' => $data['designation'] ?? null,
            'designation_hi' => $data['designation_hindi'] ?? null,
            'department' => $data['department'] ?? null,
            'qualification' => $data['qualification'] ?? null,
            'experience_years' => isset($data['experience_years']) ? (int) $data['experience_years'] : 0,
            'joining_date' => $data['joining_date'] ?? null,
            'employment_type' => $data['employment_type'] ?? 'full_time',
            'status' => $data['status'] ?? 'active',
            'salary' => $data['salary'] ?? null,
            'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
        ]);

        $this->syncAddress($staff, $data);
        $this->parentService->syncMatchingParentLinksForStaff($staff);

        return [
            'execution_status' => ImportBatchRow::EXEC_CREATED,
            'execution_message' => "Created staff {$staff->full_name} ({$staff->employee_code}) — Role: {$role}, Username: {$user->email}.",
            'created_record_id' => $staff->id,
            'created_credentials' => [
                'identifier_label' => 'Username / Emp Code',
                'identifier' => $user->email.($user->login_id ? " ({$user->login_id})" : " ({$staff->employee_code})"),
                'default_password' => $plainPassword,
            ],
        ];
    }

    public function rowPreviewSummary(ImportBatchRow $row): array
    {
        $d = $row->normalized_data;
        $name = trim(($d['first_name'] ?? '').' '.($d['last_name'] ?? '')) ?: '—';
        $code = $d['employee_code'] ?? __('data_import.preview_helpers.no_emp_code');
        $role = $d['role'] ?? $d['staff_type'] ?? '';

        $badges = [
            ['label' => $code, 'color' => 'primary'],
        ];
        if ($role !== '') {
            $badges[] = ['label' => ucfirst(str_replace('_', ' ', $role)), 'color' => 'info'];
        }
        if (! empty($d['designation'])) {
            $badges[] = ['label' => $d['designation'], 'color' => 'secondary'];
        }

        return [
            'primary' => $name,
            'secondary' => $d['email'] ?? ($d['phone'] ?? '—'),
            'badges' => $badges,
        ];
    }

    private function formatStaffMatchSummary(StaffProfile $staff, string $matchedField): string
    {
        $roleInfo = $staff->designation ?: ucfirst(str_replace('_', ' ', $staff->staff_type));
        $archivedNote = $staff->trashed() ? ' [Archived/Deleted]' : '';

        return "{$matchedField} matches existing staff: {$staff->full_name} ({$staff->employee_code} — {$roleInfo}){$archivedNote}.";
    }

    private function mapRole(string $staffType, ?string $designation): string
    {
        $normalizedDesignation = strtolower(trim((string) $designation));

        if ($staffType === 'administrative') {
            return match ($normalizedDesignation) {
                'principal', 'vice_principal', 'vice principal' => 'school_admin',
                'receptionist' => 'receptionist',
                'librarian' => 'librarian',
                'accountant' => 'accountant',
                default => 'teacher',
            };
        }

        return match ($staffType) {
            'teaching' => 'teacher',
            'non_teaching' => match ($normalizedDesignation) {
                'librarian' => 'librarian',
                'receptionist' => 'receptionist',
                default => 'accountant',
            },
            default => 'teacher',
        };
    }

    private function resolveStaffEmail(?string $providedEmail, string $firstName, string $lastName, string $employeeCode): string
    {
        if ($providedEmail !== null && trim($providedEmail) !== '') {
            return strtolower(trim($providedEmail));
        }

        $tenantSlug = (string) (tenant('id') ?? 'school');
        $baseSlug = Str::slug($firstName.$lastName) ?: 'staff';
        $candidate = $baseSlug.'@'.$tenantSlug.'.staff';

        if (! TenantUser::where('email', $candidate)->exists()) {
            return $candidate;
        }

        $empSlug = Str::slug($employeeCode) ?: Str::lower(Str::random(4));
        $candidateWithCode = $baseSlug.'-'.$empSlug.'@'.$tenantSlug.'.staff';

        if (! TenantUser::where('email', $candidateWithCode)->exists()) {
            return $candidateWithCode;
        }

        return $baseSlug.'-'.$empSlug.'-'.Str::lower(Str::random(4)).'@'.$tenantSlug.'.staff';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncAddress(StaffProfile $staff, array $data): void
    {
        $addressUpdates = array_filter([
            'perm_village_city' => $data['city'] ?? null,
            'perm_state' => $data['state'] ?? null,
            'perm_pincode' => $data['pincode'] ?? null,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        if ($addressUpdates !== []) {
            StaffAddress::updateOrCreate(
                ['staff_profile_id' => $staff->id],
                $addressUpdates
            );
        }
    }
}
