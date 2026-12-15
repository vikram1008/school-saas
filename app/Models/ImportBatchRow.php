<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatchRow extends Model
{
    public const VALIDATION_VALID = 'valid';

    public const VALIDATION_COLLISION = 'collision';

    public const VALIDATION_ERROR = 'error';

    public const RESOLUTION_CREATE = 'create';

    public const RESOLUTION_SKIP = 'skip';

    public const RESOLUTION_UPDATE = 'update';

    public const RESOLUTION_EXCLUDE = 'exclude';

    public const EXEC_PENDING = 'pending';

    public const EXEC_CREATED = 'created';

    public const EXEC_UPDATED = 'updated';

    public const EXEC_SKIPPED = 'skipped';

    public const EXEC_EXCLUDED = 'excluded';

    public const EXEC_FAILED = 'failed';

    protected $connection = 'tenant';

    protected $table = 'import_batch_rows';

    protected $fillable = [
        'import_batch_id',
        'row_number',
        'raw_data',
        'normalized_data',
        'validation_status',
        'errors',
        'collisions',
        'matched_model_type',
        'matched_model_id',
        'can_update',
        'can_create_on_collision',
        'resolution',
        'execution_status',
        'execution_message',
        'created_record_id',
        'created_credentials',
    ];

    protected $casts = [
        'row_number' => 'integer',
        'raw_data' => 'array',
        'normalized_data' => 'array',
        'errors' => 'array',
        'collisions' => 'array',
        'matched_model_id' => 'integer',
        'can_update' => 'boolean',
        'can_create_on_collision' => 'boolean',
        'created_record_id' => 'integer',
        'created_credentials' => 'array',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }

    /**
     * Allowed resolution keys for this row based on its validation and collision state.
     *
     * @return list<string>
     */
    public function allowedResolutions(): array
    {
        if ($this->validation_status === self::VALIDATION_ERROR) {
            return [self::RESOLUTION_EXCLUDE];
        }

        if ($this->validation_status === self::VALIDATION_VALID) {
            return [self::RESOLUTION_CREATE, self::RESOLUTION_EXCLUDE];
        }

        $allowed = [self::RESOLUTION_SKIP];

        if ($this->can_update) {
            $allowed[] = self::RESOLUTION_UPDATE;
        }

        if ($this->can_create_on_collision) {
            $allowed[] = self::RESOLUTION_CREATE;
        }

        $allowed[] = self::RESOLUTION_EXCLUDE;

        return $allowed;
    }

    /**
     * Human-readable labels for the allowed resolutions.
     *
     * @return array<string, string>
     */
    public function resolutionOptions(): array
    {
        $labels = [
            self::RESOLUTION_CREATE => $this->validation_status === self::VALIDATION_COLLISION
                ? __('data_import.resolutions.create_anyway')
                : __('data_import.resolutions.create'),
            self::RESOLUTION_UPDATE => __('data_import.resolutions.update'),
            self::RESOLUTION_SKIP => __('data_import.resolutions.skip'),
            self::RESOLUTION_EXCLUDE => __('data_import.resolutions.exclude'),
        ];

        $options = [];
        foreach ($this->allowedResolutions() as $resolution) {
            $options[$resolution] = $labels[$resolution] ?? ucfirst($resolution);
        }

        return $options;
    }

    public function isValid(): bool
    {
        return $this->validation_status === self::VALIDATION_VALID;
    }

    public function isCollision(): bool
    {
        return $this->validation_status === self::VALIDATION_COLLISION;
    }

    public function isError(): bool
    {
        return $this->validation_status === self::VALIDATION_ERROR;
    }
}
