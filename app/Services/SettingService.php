<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class SettingService
{
    public const KEY_API_CONNECTION_STATUS = 'google_drive_api_connection_status';

    public const KEY_API_LAST_CHECKED_AT = 'google_drive_api_last_checked_at';

    public const KEY_API_CONNECTION_MESSAGE = 'google_drive_api_connection_message';

    public const KEY_API_ACCOUNT_EMAIL = 'google_drive_api_account_email';

    public const KEY_SERVICE_ACCOUNT_JSON = 'google_drive_service_account_json';

    public const KEY_OAUTH_CLIENT_ID = 'google_drive_oauth_client_id';

    public const KEY_OAUTH_CLIENT_SECRET = 'google_drive_oauth_client_secret';

    public const KEY_OAUTH_REFRESH_TOKEN = 'google_drive_oauth_refresh_token';

    /** @deprecated Diganti folder per user. */
    public const KEY_ROOT_FOLDER_ID = 'google_drive_root_folder_id';

    /** @deprecated */
    public const KEY_CONNECTION_STATUS = 'google_drive_connection_status';

    /** @deprecated */
    public const KEY_LAST_CHECKED_AT = 'google_drive_last_checked_at';

    /** @deprecated */
    public const KEY_CONNECTION_MESSAGE = 'google_drive_connection_message';

    public function getServiceAccountPath(): string
    {
        $path = config('google-drive.service_account_path');

        if (! str_starts_with($path, DIRECTORY_SEPARATOR) && ! preg_match('/^[A-Za-z]:\\\\/', $path)) {
            return base_path($path);
        }

        return $path;
    }

    public function getCredentialsJson(): ?string
    {
        $fromDb = Setting::getEncrypted(self::KEY_SERVICE_ACCOUNT_JSON);

        if (filled($fromDb)) {
            return (string) $fromDb;
        }

        $path = $this->getServiceAccountPath();

        if (! is_readable($path)) {
            return null;
        }

        $json = file_get_contents($path);

        return $json !== false ? $json : null;
    }

    public function getCredentialsArray(): ?array
    {
        $json = $this->getCredentialsJson();

        if (! $json) {
            return null;
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : null;
    }

    public function hasServiceAccount(): bool
    {
        $credentials = $this->getCredentialsArray();

        return is_array($credentials)
            && filled($credentials['client_email'] ?? null)
            && filled($credentials['private_key'] ?? null);
    }

    public function getServiceAccountEmail(): ?string
    {
        $credentials = $this->getCredentialsArray();

        return filled($credentials['client_email'] ?? null)
            ? (string) $credentials['client_email']
            : null;
    }

    public function getOAuthClientId(): ?string
    {
        $fromDb = Setting::getEncrypted(self::KEY_OAUTH_CLIENT_ID);

        if (filled($fromDb)) {
            return (string) $fromDb;
        }

        $value = config('google-drive.oauth_client_id');

        return filled($value) ? (string) $value : null;
    }

    public function getOAuthClientSecret(): ?string
    {
        $fromDb = Setting::getEncrypted(self::KEY_OAUTH_CLIENT_SECRET);

        if (filled($fromDb)) {
            return (string) $fromDb;
        }

        $value = config('google-drive.oauth_client_secret');

        return filled($value) ? (string) $value : null;
    }

    public function getOAuthRefreshToken(): ?string
    {
        $fromDb = Setting::getEncrypted(self::KEY_OAUTH_REFRESH_TOKEN);

        if (filled($fromDb)) {
            return (string) $fromDb;
        }

        $value = config('google-drive.oauth_refresh_token');

        return filled($value) ? (string) $value : null;
    }

    public function hasOAuthClientCredentials(): bool
    {
        return filled($this->getOAuthClientId()) && filled($this->getOAuthClientSecret());
    }

    public function hasOAuthCredentials(): bool
    {
        return $this->hasOAuthClientCredentials() && filled($this->getOAuthRefreshToken());
    }

    public function hasBuiltInCredentials(): bool
    {
        // Drive pribadi membutuhkan OAuth + refresh token (punya kuota unggah).
        if ($this->hasOAuthCredentials()) {
            return true;
        }

        // Fallback: Service Account saja (mis. Shared Drive / Google Workspace).
        return $this->hasServiceAccount();
    }

    public function hasApiCredentials(): bool
    {
        return $this->hasBuiltInCredentials();
    }

    /**
     * Simpan kredensial dari form admin.
     *
     * @param  array{service_account_json?: string|null, service_account_file?: UploadedFile|null, oauth_client_id?: string|null, oauth_client_secret?: string|null, oauth_refresh_token?: string|null}  $data
     */
    public function updateApiCredentials(array $data): void
    {
        $json = $this->resolveServiceAccountJson(
            $data['service_account_json'] ?? null,
            $data['service_account_file'] ?? null
        );

        if ($json !== null) {
            $this->assertValidServiceAccountJson($json);
            Setting::setEncrypted(self::KEY_SERVICE_ACCOUNT_JSON, $json);
        }

        if (array_key_exists('oauth_client_id', $data) && filled($data['oauth_client_id'])) {
            Setting::setEncrypted(self::KEY_OAUTH_CLIENT_ID, trim((string) $data['oauth_client_id']));
        }

        if (array_key_exists('oauth_client_secret', $data) && filled($data['oauth_client_secret'])) {
            Setting::setEncrypted(self::KEY_OAUTH_CLIENT_SECRET, trim((string) $data['oauth_client_secret']));
        }

        if (array_key_exists('oauth_refresh_token', $data) && filled($data['oauth_refresh_token'])) {
            Setting::setEncrypted(self::KEY_OAUTH_REFRESH_TOKEN, trim((string) $data['oauth_refresh_token']));
        }

        $this->markApiConnection('belum_diuji', 'Kredensial disimpan. Silakan uji koneksi API.');
    }

    protected function resolveServiceAccountJson(?string $pasted, ?UploadedFile $file): ?string
    {
        if ($file instanceof UploadedFile) {
            $contents = file_get_contents($file->getRealPath() ?: $file->getPathname());

            if ($contents === false || ! filled(trim($contents))) {
                throw new InvalidArgumentException('Gagal membaca file JSON Service Account.');
            }

            return trim($contents);
        }

        if (filled($pasted)) {
            return trim($pasted);
        }

        return null;
    }

    protected function assertValidServiceAccountJson(string $json): void
    {
        $decoded = json_decode($json, true);

        if (! is_array($decoded)) {
            throw new InvalidArgumentException('JSON Service Account tidak valid.');
        }

        if (! filled($decoded['client_email'] ?? null) || ! filled($decoded['private_key'] ?? null)) {
            throw new InvalidArgumentException(
                'JSON Service Account harus berisi client_email dan private_key.'
            );
        }
    }

    public function getApiConnectionStatus(): string
    {
        return (string) (
            Setting::getValue(self::KEY_API_CONNECTION_STATUS)
            ?? Setting::getValue(self::KEY_CONNECTION_STATUS)
            ?? 'belum_dikonfigurasi'
        );
    }

    public function getApiConnectionMessage(): ?string
    {
        return Setting::getValue(self::KEY_API_CONNECTION_MESSAGE)
            ?? Setting::getValue(self::KEY_CONNECTION_MESSAGE);
    }

    public function getApiLastCheckedAt(): ?Carbon
    {
        $value = Setting::getValue(self::KEY_API_LAST_CHECKED_AT)
            ?? Setting::getValue(self::KEY_LAST_CHECKED_AT);

        return $value ? Carbon::parse($value) : null;
    }

    public function markApiConnection(string $status, ?string $message = null, ?string $accountEmail = null): void
    {
        Setting::setValue(self::KEY_API_CONNECTION_STATUS, $status);
        Setting::setValue(self::KEY_API_CONNECTION_MESSAGE, $message);
        Setting::setValue(self::KEY_API_LAST_CHECKED_AT, now()->toIso8601String());

        if (filled($accountEmail)) {
            Setting::setValue(self::KEY_API_ACCOUNT_EMAIL, $accountEmail);
        }
    }

    public function getApiAccountEmail(): ?string
    {
        $stored = Setting::getValue(self::KEY_API_ACCOUNT_EMAIL);

        if (filled($stored)) {
            return (string) $stored;
        }

        // Fallback: email Service Account jika OAuth belum pernah diuji.
        return $this->getServiceAccountEmail();
    }

    public function isApiConnected(): bool
    {
        return $this->getApiConnectionStatus() === 'terhubung';
    }

    public function isConfiguredForUser(?User $user = null): bool
    {
        if (! $this->hasBuiltInCredentials()) {
            return false;
        }

        $user ??= auth()->user();

        return $user instanceof User && $user->hasDriveFolder();
    }

    public function isConfigured(): bool
    {
        return $this->isConfiguredForUser();
    }

    public function isConnected(): bool
    {
        $user = auth()->user();

        if ($user instanceof User && $user->isDosen()) {
            return $user->isDriveConnected();
        }

        return $this->isApiConnected();
    }

    public function usesOAuth(): bool
    {
        return $this->hasOAuthCredentials();
    }

    public function getApiSettings(): array
    {
        $credentials = $this->getCredentialsArray();
        $clientId = $this->getOAuthClientId();

        return [
            'has_credentials' => $this->hasBuiltInCredentials(),
            'has_service_account' => $this->hasServiceAccount(),
            'has_oauth_client' => $this->hasOAuthClientCredentials(),
            'has_oauth_refresh_token' => filled($this->getOAuthRefreshToken()),
            'client_email' => $credentials['client_email'] ?? null,
            'has_oauth' => $this->hasOAuthCredentials(),
            'auth_mode' => $this->usesOAuth()
                ? 'oauth'
                : ($this->hasServiceAccount() ? 'service_account' : 'belum'),
            'oauth_client_id' => $clientId,
            'oauth_client_id_masked' => $clientId
                ? $this->maskSecret($clientId)
                : null,
            'has_oauth_client_secret' => filled($this->getOAuthClientSecret()),
            'api_account_email' => $this->getApiAccountEmail(),
            'connection_status' => $this->getApiConnectionStatus(),
            'connection_message' => $this->getApiConnectionMessage(),
            'last_checked_at' => $this->getApiLastCheckedAt(),
        ];
    }

    public function getDriveSettings(): array
    {
        $user = auth()->user();
        $userDrive = $user instanceof User ? $user->getDriveSettings() : [];

        return array_merge($this->getApiSettings(), [
            'root_folder_id' => $userDrive['root_folder_id'] ?? null,
            'root_folder_url' => $userDrive['root_folder_url'] ?? null,
            'connection_status' => $userDrive['connection_status'] ?? $this->getApiConnectionStatus(),
            'connection_message' => $userDrive['connection_message'] ?? $this->getApiConnectionMessage(),
            'last_checked_at' => $userDrive['last_checked_at'] ?? $this->getApiLastCheckedAt(),
        ]);
    }

    protected function maskSecret(string $value, int $keepStart = 8, int $keepEnd = 4): string
    {
        $length = strlen($value);

        if ($length <= $keepStart + $keepEnd) {
            return str_repeat('*', max($length, 4));
        }

        return substr($value, 0, $keepStart).'…'.substr($value, -$keepEnd);
    }
}
