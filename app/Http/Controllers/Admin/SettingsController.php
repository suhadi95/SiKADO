<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGoogleApiCredentialsRequest;
use App\Services\GoogleDriveService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class SettingsController extends Controller
{
    public function __construct(
        protected SettingService $settings,
        protected GoogleDriveService $drive
    ) {}

    public function index(): View
    {
        return view('admin.settings.index', [
            'drive' => $this->settings->getApiSettings(),
        ]);
    }

    public function updateCredentials(UpdateGoogleApiCredentialsRequest $request): RedirectResponse
    {
        try {
            $this->settings->updateApiCredentials([
                'service_account_json' => $request->validated('service_account_json'),
                'service_account_file' => $request->file('service_account_file'),
                'oauth_client_id' => $request->validated('oauth_client_id'),
                'oauth_client_secret' => $request->validated('oauth_client_secret'),
                'oauth_refresh_token' => $request->validated('oauth_refresh_token'),
            ]);

            $this->drive->resetClient();
            $result = $this->drive->testApiConnection();

            if ($result['success']) {
                return back()->with('success', 'Kredensial disimpan. '.$result['message']);
            }

            return back()->with(
                'error',
                'Kredensial disimpan, tetapi uji koneksi gagal: '.$result['message']
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            return back()->withInput()->with('error', 'Gagal menyimpan kredensial: '.$e->getMessage());
        }
    }

    public function testGoogleDrive(): RedirectResponse
    {
        $this->drive->resetClient();
        $result = $this->drive->testApiConnection();

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }
}
