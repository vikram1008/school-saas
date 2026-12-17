<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;

class PortalBannerSetting extends Model
{
    use HasLocalizedAttributes;

    protected $connection = 'tenant';

    protected $table = 'portal_banner_settings';

    protected $fillable = [
        'student_birthday_enabled',
        'parent_child_birthday_enabled',
        'staff_birthday_enabled',
        'student_birthday_title',
        'student_birthday_title_hi',
        'student_birthday_message',
        'student_birthday_message_hi',
        'staff_birthday_title',
        'staff_birthday_title_hi',
        'staff_birthday_message',
        'staff_birthday_message_hi',
        'birthday_theme',
        'updated_by',
    ];

    protected $casts = [
        'student_birthday_enabled' => 'boolean',
        'parent_child_birthday_enabled' => 'boolean',
        'staff_birthday_enabled' => 'boolean',
    ];

    /**
     * Return the single settings record for the current tenant, creating defaults if absent.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'student_birthday_enabled' => true,
            'parent_child_birthday_enabled' => true,
            'staff_birthday_enabled' => true,
            'birthday_theme' => 'soft_warning',
        ]);
    }
}
