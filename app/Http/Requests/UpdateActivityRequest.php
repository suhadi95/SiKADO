<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $this->user()?->isDosen() === true
            && $activity
            && $activity->user_id === $this->user()->id;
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
            'category_id.exists' => 'Kategori tidak valid.',
        ];
    }
}
