<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Requests\UpdateGoogleDriveSettingsRequest;
use App\Models\Category;
use App\Services\GoogleDriveService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        protected SettingService $settings,
        protected GoogleDriveService $drive
    ) {}

    public function index(): View
    {
        $user = auth()->user();

        if ($this->settings->hasBuiltInCredentials()
            && $user->hasDriveFolder()
            && ! $user->isDriveConnected()) {
            $this->drive->resetClient();
            $this->drive->testUserFolderConnection($user);
            $user->refresh();
        }

        return view('settings.index', [
            'drive' => array_merge(
                $this->settings->getApiSettings(),
                $user->getDriveSettings()
            ),
            'categories' => Category::query()->forUser($user)->ordered()->get(),
            'setup' => [
                'drive_ready' => $user->isDriveConnected(),
                'categories_ready' => Category::query()->forUser($user)->exists(),
            ],
        ]);
    }

    public function updateGoogleDrive(UpdateGoogleDriveSettingsRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'drive_root_folder_id' => $request->validated('root_folder_id'),
            'drive_connection_status' => 'belum_diuji',
            'drive_connection_message' => 'ID folder disimpan. Menguji koneksi...',
            'drive_last_checked_at' => now(),
        ])->save();

        $this->drive->resetClient();
        $result = $this->drive->testUserFolderConnection($user->fresh());

        if ($result['success']) {
            return back()->with('success', 'ID folder Drive disimpan. '.$result['message']);
        }

        return back()->with(
            'error',
            'ID folder Drive disimpan, tetapi uji koneksi gagal: '.$result['message']
        );
    }

    public function testGoogleDrive(): RedirectResponse
    {
        $user = auth()->user();

        if (! $user->hasDriveFolder()) {
            return back()->with('error', 'Isi ID folder Google Drive terlebih dahulu.');
        }

        $this->drive->resetClient();
        $result = $this->drive->testUserFolderConnection($user);

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    public function storeCategory(StoreCategoryRequest $request): RedirectResponse
    {
        $user = $request->user();
        $maxOrder = (int) Category::query()->forUser($user)->max('sort_order');

        Category::query()->create([
            'user_id' => $user->id,
            'name' => $request->validated('name'),
            'color' => $request->validated('color'),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $maxOrder + 1,
        ]);

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function updateCategory(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->authorizeCategory($category);

        $category->update([
            'name' => $request->validated('name'),
            'color' => $request->validated('color'),
            'is_active' => $request->boolean('is_active', $category->is_active),
        ]);

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function toggleCategory(Category $category): RedirectResponse
    {
        $this->authorizeCategory($category);

        $category->update([
            'is_active' => ! $category->is_active,
        ]);

        $status = $category->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Kategori berhasil {$status}.");
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        $this->authorizeCategory($category);

        if ($category->activities()->exists()) {
            return back()->with(
                'error',
                'Kategori tidak dapat dihapus karena masih digunakan oleh kegiatan.'
            );
        }

        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    protected function authorizeCategory(Category $category): void
    {
        if ($category->user_id !== auth()->id()) {
            abort(403);
        }
    }
}
