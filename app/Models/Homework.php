<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Homework extends Model
{
    use HasLocalizedAttributes, SoftDeletes;

    public const TYPE_HOMEWORK = 'homework';

    public const TYPE_CLASSWORK = 'classwork';

    protected $connection = 'tenant';

    protected $table = 'homeworks';

    protected $fillable = [
        'academic_year_id',
        'class_id',
        'section_id',
        'class_subject_id',
        'subject_name',
        'subject_name_hi',
        'type',
        'title',
        'title_hi',
        'description',
        'work_date',
        'due_date',
        'created_by',
        'updated_by',
        'is_published',
    ];

    protected $casts = [
        'work_date' => 'date',
        'due_date' => 'date',
        'is_published' => 'boolean',
    ];

    /**
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_HOMEWORK => 'Homework',
            self::TYPE_CLASSWORK => 'Classwork',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class, 'class_subject_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'updated_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(HomeworkAttachment::class, 'homework_id')->orderBy('id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(HomeworkSubmission::class, 'homework_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeForStudent(Builder $query, StudentProfile $student): Builder
    {
        if (! $student->class_id) {
            return $query->whereRaw('0 = 1');
        }

        return $query
            ->where('class_id', $student->class_id)
            ->where(function (Builder $sub) use ($student): void {
                $sub->whereNull('section_id');
                if ($student->section_id) {
                    $sub->orWhere('section_id', $student->section_id);
                }
            });
    }

    public function isDueSoonOrOverdue(): bool
    {
        if ($this->type !== self::TYPE_HOMEWORK || ! $this->due_date) {
            return false;
        }

        return $this->due_date->isPast();
    }
}
