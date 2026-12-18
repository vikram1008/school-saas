<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffProfile extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'staff_profiles';

    protected $fillable = [
        'user_id',
        'staff_type',
        'employee_code',
        'first_name', 'first_name_hi',
        'last_name', 'last_name_hi',
        'date_of_birth',
        'gender',
        'blood_group',
        'photo',
        'phone',
        'whatsapp',
        'email',
        'aadhaar_number',
        'pan_number',
        'id_proof_type',
        'id_proof_number',
        'designation', 'designation_hi',
        'department', 'department_hi',
        'qualification', 'qualification_hi',
        'experience_years',
        'joining_date',
        'employment_type',
        'status',
        'salary',
        'bank_name',
        'bank_account_number',
        'ifsc_code',
        'uan_number',
        'emergency_contact_name',
        'emergency_contact_phone',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'joining_date' => 'date',
        'salary' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'user_id');
    }

    public function address(): HasOne
    {
        return $this->hasOne(StaffAddress::class, 'staff_profile_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StaffDocument::class, 'staff_profile_id');
    }

    public function subjectAssignments(): HasMany
    {
        return $this->hasMany(StaffSubjectAssignment::class, 'staff_profile_id');
    }

    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'teacher_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(StaffAttendance::class, 'staff_profile_id');
    }

    public function timetableEntries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class, 'teacher_id');
    }

    public function leaveApplications(): HasMany
    {
        return $this->hasMany(LeaveApplication::class, 'applicant_id')
            ->where('applicant_type', 'staff');
    }

    public function salaryStructures(): HasMany
    {
        return $this->hasMany(StaffSalaryStructure::class, 'staff_profile_id')
            ->orderByDesc('effective_from')
            ->orderByDesc('id');
    }

    public function activeSalaryStructure(): HasOne
    {
        return $this->hasOne(StaffSalaryStructure::class, 'staff_profile_id')
            ->where('is_active', true)
            ->orderByDesc('effective_from')
            ->orderByDesc('id');
    }

    public function payrollItems(): HasMany
    {
        return $this->hasMany(PayrollItem::class, 'staff_profile_id')
            ->orderByDesc('id');
    }

    public function libraryMember(): HasOne
    {
        return $this->hasOne(LibraryMember::class, 'profile_id')
            ->where('member_type', 'staff');
    }

    public function transportAllocations(): HasMany
    {
        return $this->hasMany(TransportAllocation::class, 'staff_profile_id')
            ->where('passenger_type', TransportAllocation::PASSENGER_STAFF)
            ->orderByDesc('effective_from')
            ->orderByDesc('id');
    }

    public function activeTransportAllocation(): HasOne
    {
        return $this->hasOne(TransportAllocation::class, 'staff_profile_id')
            ->where('passenger_type', TransportAllocation::PASSENGER_STAFF)
            ->where('status', TransportAllocation::STATUS_ACTIVE)
            ->orderByDesc('effective_from')
            ->orderByDesc('id');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function getFullNameHiAttribute(): string
    {
        return trim(($this->first_name_hi ?? $this->first_name)
             .' '
             .($this->last_name_hi ?? $this->last_name));
    }

    public function getInitialsAttribute(): string
    {
        $first = mb_strtoupper(mb_substr((string) $this->first_name, 0, 1));
        $last = mb_strtoupper(mb_substr((string) $this->last_name, 0, 1));

        return ($first.$last) ?: 'S';
    }

    public function getTenureLabelAttribute(): ?string
    {
        if (! $this->joining_date) {
            return null;
        }

        if ($this->joining_date->isFuture()) {
            return 'Starts '.$this->joining_date->format('d M Y');
        }

        $diff = $this->joining_date->diff(now());
        $parts = [];

        if ($diff->y > 0) {
            $parts[] = $diff->y.' '.($diff->y === 1 ? 'yr' : 'yrs');
        }
        if ($diff->m > 0) {
            $parts[] = $diff->m.' '.($diff->m === 1 ? 'mo' : 'mos');
        }

        if ($parts !== []) {
            return implode(' ', $parts);
        }

        return $diff->d > 0 ? $diff->d.' '.($diff->d === 1 ? 'day' : 'days') : 'Joined today';
    }

    public function isTeacher(): bool
    {
        return $this->staff_type === 'teaching';
    }

    /**
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            'teaching' => 'Teaching / शिक्षण',
            'non_teaching' => 'Non-Teaching / गैर-शिक्षण',
            'administrative' => 'Administrative / प्रशासनिक',
        ];
    }

    /**
     * @return array<string, array{label: string, color: string, icon: string}>
     */
    public static function statusMeta(): array
    {
        return [
            'active' => ['label' => 'Active', 'color' => 'success', 'icon' => 'circle-check'],
            'inactive' => ['label' => 'Inactive', 'color' => 'secondary', 'icon' => 'circle-minus'],
            'on_leave' => ['label' => 'On Leave', 'color' => 'warning', 'icon' => 'calendar-pause'],
            'resigned' => ['label' => 'Resigned', 'color' => 'danger', 'icon' => 'logout'],
            'terminated' => ['label' => 'Terminated', 'color' => 'dark', 'icon' => 'ban'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function employmentTypeLabels(): array
    {
        return [
            'full_time' => 'Full Time',
            'part_time' => 'Part Time',
            'contract' => 'Contract',
            'substitute' => 'Substitute',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function idProofLabels(): array
    {
        return [
            'aadhaar' => 'Aadhaar',
            'pan' => 'PAN Card',
            'voter_id' => 'Voter ID',
            'passport' => 'Passport',
            'driving_license' => 'Driving License',
        ];
    }

    public static function designations(): array
    {
        return [
            'teaching' => [
                'PRT' => 'Primary Teacher (PRT)',
                'TGT' => 'Trained Graduate Teacher (TGT)',
                'PGT' => 'Post Graduate Teacher (PGT)',
                'head_teacher' => 'Head Teacher',
                'teacher' => 'Teacher',
            ],
            'non_teaching' => [
                'accountant' => 'Accountant',
                'librarian' => 'Librarian',
                'clerk' => 'Clerk',
                'peon' => 'Peon',
                'guard' => 'Guard',
                'lab_assistant' => 'Lab Assistant',
                'computer_operator' => 'Computer Operator',
            ],
            'administrative' => [
                'principal' => 'Principal',
                'vice_principal' => 'Vice Principal',
                'school_admin' => 'School Administrator',
                'coordinator' => 'Coordinator',
            ],
        ];
    }
}
