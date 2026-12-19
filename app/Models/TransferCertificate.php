<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TransferCertificate extends Model
{
    use HasLocalizedAttributes;

    protected $connection = 'tenant';

    protected $table = 'transfer_certificates';

    protected $fillable = [
        'tc_number',
        'student_profile_id',
        'academic_year_id',
        'admission_number',
        'student_name',
        'student_name_hi',
        'father_name',
        'mother_name',
        'dob',
        'dob_words',
        'nationality',
        'caste_category',
        'date_of_admission',
        'class_admitted',
        'class_left',
        'exam_last_taken',
        'exam_result',
        'whether_failed',
        'subjects_studied',
        'promoted_to_class',
        'fee_paid_up_to_month',
        'concessions_details',
        'working_days_total',
        'working_days_present',
        'general_conduct',
        'application_date',
        'issue_date',
        'reason_for_leaving',
        'remarks',
        'status',
        'issued_by',
        'cancelled_reason',
        'cancelled_at',
    ];

    protected $casts = [
        'dob' => 'date',
        'date_of_admission' => 'date',
        'application_date' => 'date',
        'issue_date' => 'date',
        'cancelled_at' => 'datetime',
        'working_days_total' => 'integer',
        'working_days_present' => 'integer',
    ];

    public function studentProfile()
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function issuer()
    {
        return $this->belongsTo(TenantUser::class, 'issued_by');
    }

    /**
     * Generate thread-safe sequential TC number.
     * Format: TC/{Year}/{0001}
     */
    public static function generateTcNumber(?AcademicYear $year = null): string
    {
        $yearCode = $year ? str_replace(' ', '', $year->name) : date('Y');
        $prefix = "TC/{$yearCode}/";

        return DB::connection('tenant')->transaction(function () use ($prefix) {
            $latest = self::where('tc_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            $nextSeq = 1;
            if ($latest && preg_match('/(\d+)$/', $latest->tc_number, $matches)) {
                $nextSeq = (int) $matches[1] + 1;
            }

            return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        });
    }
}
