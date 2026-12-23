<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGitHubSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'github_repo' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/'],
            'github_branch' => ['required', 'string', 'max:80', 'regex:/^\S+$/'],
            'github_token' => ['nullable', 'string', 'max:255'],
            'clear_github_token' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'github_repo.required' => 'Repository GitHub wajib diisi.',
            'github_repo.regex' => 'Format repository harus owner/repo (contoh: suhadi95/SiKADO).',
            'github_branch.required' => 'Nama branch wajib diisi.',
            'github_branch.regex' => 'Nama branch tidak boleh mengandung spasi.',
        ];
    }
}
