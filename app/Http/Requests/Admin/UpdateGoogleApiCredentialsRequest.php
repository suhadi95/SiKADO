<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGoogleApiCredentialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        $settings = app(\App\Services\SettingService::class);
        $hasExistingSa = $settings->hasServiceAccount();
        $hasExistingClient = $settings->hasOAuthClientCredentials();
        $hasExistingRefresh = filled($settings->getOAuthRefreshToken());

        return [
            'service_account_json' => ['nullable', 'string'],
            'service_account_file' => [
                'nullable',
                'file',
                'max:512',
                'mimetypes:application/json,text/plain,application/octet-stream',
            ],
            'oauth_client_id' => [
                $hasExistingClient ? 'nullable' : 'required',
                'nullable',
                'string',
                'max:500',
            ],
            'oauth_client_secret' => [
                $hasExistingClient ? 'nullable' : 'required',
                'nullable',
                'string',
                'max:500',
            ],
            'oauth_refresh_token' => [
                $hasExistingRefresh ? 'nullable' : 'required',
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $settings = app(\App\Services\SettingService::class);
            $hasSaInput = filled($this->input('service_account_json')) || $this->file('service_account_file');

            if (! $settings->hasServiceAccount() && ! $hasSaInput) {
                // SA opsional jika OAuth lengkap, tetapi tetap disarankan.
            }
        });
    }

    public function messages(): array
    {
        return [
            'oauth_client_id.required' => 'Client ID wajib diisi.',
            'oauth_client_secret.required' => 'Client Secret wajib diisi.',
            'oauth_refresh_token.required' => 'Refresh Token wajib diisi agar unggah ke Drive pribadi berhasil.',
        ];
    }
}
