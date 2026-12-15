<?php

namespace App\Http\Requests\Tenant\DataImport;

use App\Models\ImportBatchRow;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateImportResolutionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bulk_action' => [
                'nullable',
                'string',
                Rule::in([
                    'skip_collisions',
                    'update_collisions',
                    'create_contact_collisions',
                    'exclude_collisions',
                    'exclude_errors',
                    'reset_defaults',
                ]),
            ],
            'resolutions' => ['nullable', 'array'],
            'resolutions.*' => [
                'required',
                'string',
                Rule::in([
                    ImportBatchRow::RESOLUTION_CREATE,
                    ImportBatchRow::RESOLUTION_SKIP,
                    ImportBatchRow::RESOLUTION_UPDATE,
                    ImportBatchRow::RESOLUTION_EXCLUDE,
                ]),
            ],
        ];
    }
}
