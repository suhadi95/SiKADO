<?php

namespace App\Http\Middleware;

use App\Services\GoogleDriveService;
use App\Services\SettingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGoogleDriveConnected
{
    public function __construct(
        protected SettingService $settings,
        protected GoogleDriveService $drive
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isDosen()) {
            return $next($request);
        }

        if ($user->isDriveConnected()) {
            return $next($request);
        }

        if ($request->routeIs('settings.*')) {
            return $next($request);
        }

        if (! $this->settings->hasBuiltInCredentials()) {
            return redirect()
                ->route('settings.index')
                ->with(
                    'error',
                    'Kredensial Google Drive belum dikonfigurasi. Hubungi administrator.'
                );
        }

        if ($user->hasDriveFolder()) {
            $this->drive->resetClient();
            $result = $this->drive->testUserFolderConnection($user);

            if ($result['success']) {
                return $next($request);
            }

            return redirect()
                ->route('settings.index')
                ->with(
                    'error',
                    'Google Drive belum terhubung: '.$result['message']
                );
        }

        return redirect()
            ->route('settings.index')
            ->with(
                'error',
                'Google Drive belum terhubung. Isi ID folder Drive Anda di Pengaturan, lalu uji koneksi.'
            );
    }
}
