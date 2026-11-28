<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableSlot extends Model
{
    protected $connection = 'tenant';

    protected $table = 'timetable_slots';

    protected $fillable = [
        'academic_year_id', 'class_id', 'section_id',
        'period_number', 'period_name',
        'start_time', 'end_time',
        'day_of_week', 'is_break', 'is_active',
    ];

    protected $casts = [
        'is_break' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public static function dayLabels(): array
    {
        return [
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
        ];
    }

    public static function dayShort(): array
    {
        return [
            1 => 'Mon',
            2 => 'Tue',
            3 => 'Wed',
            4 => 'Thu',
            5 => 'Fri',
            6 => 'Sat',
        ];
    }

    /**
     * Predefined bell schedule templates available for quick setup.
     *
     * @return array<string, array{
     *     label: string,
     *     subtitle: string,
     *     badge: string,
     *     span: string,
     *     slots: array<int, array{number: int, name: string, start: string, end: string, is_break: bool}>
     * }>
     */
    public static function templates(): array
    {
        return [
            'standard' => [
                'label' => 'Standard 8-Period Day',
                'subtitle' => '8 periods · Short break + Lunch break',
                'badge' => '9:00 AM – 3:45 PM',
                'span' => '10 slots',
                'slots' => [
                    ['number' => 1, 'name' => 'Period 1', 'start' => '09:00', 'end' => '09:45', 'is_break' => false],
                    ['number' => 2, 'name' => 'Period 2', 'start' => '09:45', 'end' => '10:30', 'is_break' => false],
                    ['number' => 3, 'name' => 'Period 3', 'start' => '10:30', 'end' => '11:15', 'is_break' => false],
                    ['number' => 4, 'name' => 'Break', 'start' => '11:15', 'end' => '11:30', 'is_break' => true],
                    ['number' => 5, 'name' => 'Period 4', 'start' => '11:30', 'end' => '12:15', 'is_break' => false],
                    ['number' => 6, 'name' => 'Period 5', 'start' => '12:15', 'end' => '13:00', 'is_break' => false],
                    ['number' => 7, 'name' => 'Lunch Break', 'start' => '13:00', 'end' => '13:30', 'is_break' => true],
                    ['number' => 8, 'name' => 'Period 6', 'start' => '13:30', 'end' => '14:15', 'is_break' => false],
                    ['number' => 9, 'name' => 'Period 7', 'start' => '14:15', 'end' => '15:00', 'is_break' => false],
                    ['number' => 10, 'name' => 'Period 8', 'start' => '15:00', 'end' => '15:45', 'is_break' => false],
                ],
            ],
            'primary' => [
                'label' => 'Primary 6-Period Day',
                'subtitle' => '6 periods · Morning recess',
                'badge' => '9:00 AM – 1:45 PM',
                'span' => '7 slots',
                'slots' => [
                    ['number' => 1, 'name' => 'Period 1', 'start' => '09:00', 'end' => '09:45', 'is_break' => false],
                    ['number' => 2, 'name' => 'Period 2', 'start' => '09:45', 'end' => '10:30', 'is_break' => false],
                    ['number' => 3, 'name' => 'Period 3', 'start' => '10:30', 'end' => '11:15', 'is_break' => false],
                    ['number' => 4, 'name' => 'Break', 'start' => '11:15', 'end' => '11:30', 'is_break' => true],
                    ['number' => 5, 'name' => 'Period 4', 'start' => '11:30', 'end' => '12:15', 'is_break' => false],
                    ['number' => 6, 'name' => 'Period 5', 'start' => '12:15', 'end' => '13:00', 'is_break' => false],
                    ['number' => 7, 'name' => 'Period 6', 'start' => '13:00', 'end' => '13:45', 'is_break' => false],
                ],
            ],
            'morning' => [
                'label' => 'Morning Assembly + 7 Periods',
                'subtitle' => 'Assembly + 7 periods · Lunch break',
                'badge' => '8:00 AM – 1:30 PM',
                'span' => '9 slots',
                'slots' => [
                    ['number' => 1, 'name' => 'Morning Assembly', 'start' => '08:00', 'end' => '08:20', 'is_break' => true],
                    ['number' => 2, 'name' => 'Period 1', 'start' => '08:20', 'end' => '09:00', 'is_break' => false],
                    ['number' => 3, 'name' => 'Period 2', 'start' => '09:00', 'end' => '09:40', 'is_break' => false],
                    ['number' => 4, 'name' => 'Period 3', 'start' => '09:40', 'end' => '10:20', 'is_break' => false],
                    ['number' => 5, 'name' => 'Period 4', 'start' => '10:20', 'end' => '11:00', 'is_break' => false],
                    ['number' => 6, 'name' => 'Lunch Break', 'start' => '11:00', 'end' => '11:30', 'is_break' => true],
                    ['number' => 7, 'name' => 'Period 5', 'start' => '11:30', 'end' => '12:10', 'is_break' => false],
                    ['number' => 8, 'name' => 'Period 6', 'start' => '12:10', 'end' => '12:50', 'is_break' => false],
                    ['number' => 9, 'name' => 'Period 7', 'start' => '12:50', 'end' => '13:30', 'is_break' => false],
                ],
            ],
        ];
    }

    public function getNameAttribute(): string
    {
        return $this->period_name ?: ('Period '.$this->period_number);
    }

    public function durationMinutes(): int
    {
        $startMinutes = self::toMinutes($this->start_time);
        $endMinutes = self::toMinutes($this->end_time);

        if ($startMinutes === null || $endMinutes === null || $endMinutes <= $startMinutes) {
            return 0;
        }

        return $endMinutes - $startMinutes;
    }

    public function formattedRange(): string
    {
        return self::formatDisplayTime($this->start_time).' – '.self::formatDisplayTime($this->end_time);
    }

    public static function formatDisplayTime(?string $time): string
    {
        if (! $time) {
            return '—';
        }

        try {
            return Carbon::createFromFormat('H:i', substr($time, 0, 5))->format('h:i A');
        } catch (\Throwable) {
            return $time;
        }
    }

    public static function toMinutes(?string $time): ?int
    {
        if (! $time || ! preg_match('/^(\d{1,2}):(\d{2})/', trim($time), $matches)) {
            return null;
        }

        $hours = (int) $matches[1];
        $minutes = (int) $matches[2];

        if ($hours < 0 || $hours > 23 || $minutes < 0 || $minutes > 59) {
            return null;
        }

        return ($hours * 60) + $minutes;
    }
}
