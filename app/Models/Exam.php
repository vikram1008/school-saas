<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exam extends Model
{
    use HasLocalizedAttributes, SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'exams';

    protected $fillable = [
        'academic_year_id', 'name', 'name_hi',
        'exam_type', 'start_date', 'end_date',
        'is_published', 'description',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_published' => 'boolean',
    ];

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function subjects()
    {
        return $this->hasMany(ExamSubject::class);
    }

    public function marks()
    {
        return $this->hasMany(StudentMark::class);
    }

    public static function typeLabels(): array
    {
        return [
            'unit_test' => __('student.exam_types.unit_test'),
            'half_yearly' => __('student.exam_types.half_yearly'),
            'annual' => __('student.exam_types.annual'),
            'quarterly' => __('student.exam_types.quarterly'),
            'pre_board' => __('student.exam_types.pre_board'),
            'other' => __('student.exam_types.other'),
        ];
    }

    public static function typeColors(): array
    {
        return [
            'unit_test' => 'info',
            'half_yearly' => 'warning',
            'annual' => 'primary',
            'quarterly' => 'success',
            'pre_board' => 'danger',
            'other' => 'secondary',
        ];
    }
}
