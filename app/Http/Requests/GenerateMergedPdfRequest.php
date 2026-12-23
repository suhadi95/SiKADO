<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateMergedPdfRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isDosen();
    }

    public function rules(): array
    {
        return [
            'file_ids' => ['required', 'array', 'min:1'],
            'file_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'file_ids.required' => 'Pilih minimal satu berkas untuk digabungkan.',
            'file_ids.min' => 'Pilih minimal satu berkas untuk digabungkan.',
        ];
    }
}
