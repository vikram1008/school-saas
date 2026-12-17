<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalBannerTarget extends Model
{
    public const TYPE_CLASS = 'class';

    public const TYPE_SECTION = 'section';

    public const TYPE_STUDENT = 'student';

    public const TYPE_STAFF = 'staff';

    protected $connection = 'tenant';

    protected $table = 'portal_banner_targets';

    protected $fillable = [
        'portal_banner_id',
        'target_type',
        'target_id',
    ];

    protected $casts = [
        'portal_banner_id' => 'integer',
        'target_id' => 'integer',
    ];

    public function banner(): BelongsTo
    {
        return $this->belongsTo(PortalBanner::class, 'portal_banner_id');
    }
}
