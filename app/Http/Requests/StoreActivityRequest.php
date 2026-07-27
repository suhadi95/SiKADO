<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDosen() === true;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'activity_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where(fn ($q) => $q->where('user_id', $userId)->whereNull('deleted_at')),
            ],
            'requires_evidence' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'files' => ['nullable', 'array'],
            'files.*' => [
                File::default()
                    ->extensions(UploadActivityFileRequest::ALLOWED_EXTENSIONS)
                    ->max(51200),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'requires_evidence' => $this->boolean('requires_evidence'),
        ]);
    }

    public function messages(): array
    {
        return [
            'files.*.uploaded' => 'File gagal diunggah. Pastikan ukuran maksimal 50 MB dan batas upload PHP di server mencukupi (upload_max_filesize / post_max_size).',
            'files.*.max' => 'Setiap file tidak boleh lebih dari 50 MB.',
            'files.*.extensions' => 'Format file harus PDF, JPG, JPEG, PNG, DOC, DOCX, XLS, XLSX, PPT, atau PPTX.',
            'category_id.exists' => 'Kategori tidak valid.',
        ];
    }
}
