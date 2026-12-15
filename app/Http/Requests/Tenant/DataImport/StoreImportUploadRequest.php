<?php

namespace App\Http\Requests\Tenant\DataImport;

use App\Models\ImportBatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreImportUploadRequest extends FormRequest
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
            'type' => [
                'required',
                'string',
                Rule::in([
                    ImportBatch::TYPE_STUDENTS,
                    ImportBatch::TYPE_STAFF,
                    ImportBatch::TYPE_FEE_BALANCES,
                ]),
            ],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => __('data_import.messages.file_required'),
            'file.mimes' => __('data_import.messages.file_mimes'),
            'file.max' => __('data_import.messages.file_max'),
        ];
    }
}
