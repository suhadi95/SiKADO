<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ActivityFileController;
use App\Http\Controllers\Admin\DosenController;
use App\Http\Controllers\Admin\IncompleteActivityController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::put('/password', [\App\Http\Controllers\PasswordController::class, 'update'])->name('password.update');

    Route::get('/', function () {
        if (auth()->user()->isAdmin() && ! auth()->user()->isDosen()) {
            return redirect()->route('admin.incomplete.index');
        }

        return redirect()->route('dashboard');
    })->name('home');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/pantauan', [IncompleteActivityController::class, 'index'])->name('incomplete.index');

        Route::get('/dosen', [DosenController::class, 'index'])->name('dosen.index');
        Route::get('/dosen/tambah', [DosenController::class, 'create'])->name('dosen.create');
        Route::post('/dosen', [DosenController::class, 'store'])->name('dosen.store');
        Route::get('/dosen/{dosen}/edit', [DosenController::class, 'edit'])->name('dosen.edit');
        Route::put('/dosen/{dosen}', [DosenController::class, 'update'])->name('dosen.update');
        Route::patch('/dosen/{dosen}/toggle', [DosenController::class, 'toggle'])->name('dosen.toggle');
        Route::delete('/dosen/{dosen}', [DosenController::class, 'destroy'])->name('dosen.destroy');

        Route::get('/pengaturan', [AdminSettingsController::class, 'index'])->name('settings.index');
        Route::put('/pengaturan/google-drive', [AdminSettingsController::class, 'updateCredentials'])
            ->name('settings.google-drive.credentials');
        Route::post('/pengaturan/google-drive/uji', [AdminSettingsController::class, 'testGoogleDrive'])
            ->name('settings.google-drive.test');
        Route::put('/pengaturan/github', [AdminSettingsController::class, 'updateGitHubConfig'])
            ->name('settings.github.update');
        Route::post('/pengaturan/pembaruan/cek', [AdminSettingsController::class, 'checkUpdates'])
            ->name('settings.updates.check');
        Route::post('/pengaturan/pembaruan/deploy', [AdminSettingsController::class, 'deployUpdate'])
            ->name('settings.updates.deploy');
    });

    Route::middleware('role:dosen')->group(function () {
        Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/pengaturan/google-drive', [SettingsController::class, 'updateGoogleDrive'])
            ->name('settings.google-drive.update');
        Route::post('/pengaturan/google-drive/uji', [SettingsController::class, 'testGoogleDrive'])
            ->name('settings.google-drive.test');

        Route::post('/pengaturan/kategori', [SettingsController::class, 'storeCategory'])
            ->name('settings.categories.store');
        Route::put('/pengaturan/kategori/{category}', [SettingsController::class, 'updateCategory'])
            ->name('settings.categories.update');
        Route::patch('/pengaturan/kategori/{category}/toggle', [SettingsController::class, 'toggleCategory'])
            ->name('settings.categories.toggle');
        Route::delete('/pengaturan/kategori/{category}', [SettingsController::class, 'destroyCategory'])
            ->name('settings.categories.destroy');

        Route::middleware('drive.connected')->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
            Route::get('/riwayat', [HistoryController::class, 'index'])->name('history');

            Route::get('/kegiatan/tambah', [ActivityController::class, 'create'])->name('activities.create');
            Route::post('/kegiatan', [ActivityController::class, 'store'])->name('activities.store');
            Route::post('/kegiatan/sync-all', [ActivityFileController::class, 'syncAll'])
                ->name('activities.sync-all');
            Route::get('/kegiatan/{activity}/edit', [ActivityController::class, 'edit'])->name('activities.edit');
            Route::put('/kegiatan/{activity}', [ActivityController::class, 'update'])->name('activities.update');
            Route::delete('/kegiatan/{activity}', [ActivityController::class, 'destroy'])->name('activities.destroy');

            Route::post('/kegiatan/{activity}/sync', [ActivityFileController::class, 'sync'])
                ->name('activities.sync');
            Route::post('/kegiatan/{activity}/generate-pdf', [ActivityFileController::class, 'generatePdf'])
                ->name('activities.generate-pdf');
        });
    });
});
