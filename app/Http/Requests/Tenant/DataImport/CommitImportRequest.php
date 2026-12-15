<?php

namespace App\Http\Requests\Tenant\DataImport;

use App\Models\ImportBatchRow;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommitImportRequest extends FormRequest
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
