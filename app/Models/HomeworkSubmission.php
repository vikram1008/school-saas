<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeworkSubmission extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_CHECKED = 'checked';

    protected $connection = 'tenant';

    protected $table = 'homework_submissions';

    protected $fillable = [
        'homework_id',
        'student_profile_id',
        'status',
        'remarks',
        'submitted_at',
        'checked_by',
        'checked_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'checked_at' => 'datetime',
    ];

    /**
     * @return array<string, array{label: string, color: string, icon: string}>
     */
    public static function statusMeta(): array
    {
        return [
            self::STATUS_PENDING => [
                'label' => 'Pending',
                'color' => 'warning',
                'icon' => 'tabler-clock',
            ],
            self::STATUS_SUBMITTED => [
                'label' => 'Submitted',
                'color' => 'info',
                'icon' => 'tabler-upload',
            ],
            self::STATUS_CHECKED => [
                'label' => 'Checked',
                'color' => 'success',
                'icon' => 'tabler-circle-check',
            ],
        ];
    }

    public function homework(): BelongsTo
    {
        return $this->belongsTo(Homework::class, 'homework_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'checked_by');
    }
}
