<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreActivityRequest;
use App\Http\Requests\UpdateActivityRequest;
use App\Models\Activity;
use App\Models\Category;
use App\Services\ActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

class ActivityController extends Controller
{
    public function __construct(
        protected ActivityService $activities
    ) {}

    public function create(): View
    {
        return view('activities.create', [
            'categories' => Category::query()
                ->forUser(auth()->user())
                ->active()
                ->ordered()
                ->get(),
        ]);
    }

    public function store(StoreActivityRequest $request): RedirectResponse
    {
        try {
            $activity = $this->activities->create(
                $request->validated(),
                $request->file('files', []) ?: [],
                $request->user()
            );

            if ($activity->drive_sync_failed) {
                $detail = $activity->getAttribute('drive_sync_error');

                return redirect()
                    ->route('dashboard')
                    ->with(
                        'error',
                        'Kegiatan disimpan, tetapi folder Google Drive gagal dibuat'
                        .($detail ? ': '.$detail : '. Periksa pengaturan folder Drive Anda.')
                    );
            }

            return redirect()
                ->route('dashboard')
                ->with('success', 'Kegiatan berhasil ditambahkan.');
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Gagal menyimpan kegiatan: '.$e->getMessage());
        }
    }

    public function edit(Activity $activity): View
    {
        $this->authorizeActivity($activity);
        $activity->load(['category', 'files']);

        return view('activities.edit', [
            'activity' => $activity,
            'categories' => Category::query()
                ->forUser(auth()->user())
                ->active()
                ->ordered()
                ->get(),
        ]);
    }

    public function update(UpdateActivityRequest $request, Activity $activity): RedirectResponse
    {
        $this->authorizeActivity($activity);

        try {
            $updated = $this->activities->update($activity, $request->validated());

            if ($updated->drive_sync_failed) {
                $detail = $updated->getAttribute('drive_sync_error');

                return redirect()
                    ->route('dashboard')
                    ->with(
                        'error',
                        'Kegiatan diperbarui, tetapi sinkronisasi folder Google Drive bermasalah'
                        .($detail ? ': '.$detail : '.')
                    );
            }

            return redirect()
                ->route('dashboard')
                ->with('success', 'Kegiatan berhasil diperbarui.');
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Gagal memperbarui kegiatan: '.$e->getMessage());
        }
    }

    public function destroy(Activity $activity): RedirectResponse
    {
        $this->authorizeActivity($activity);

        try {
            $this->activities->delete($activity);

            return back()->with('success', 'Kegiatan berhasil dihapus.');
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal menghapus kegiatan: '.$e->getMessage());
        }
    }

    protected function authorizeActivity(Activity $activity): void
    {
        if ($activity->user_id !== auth()->id()) {
            abort(403);
        }
    }
}
