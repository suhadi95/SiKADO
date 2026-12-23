<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateMergedPdfRequest;
use App\Models\Activity;
use App\Models\User;
use App\Services\ActivityFileService;
use App\Services\PdfMergeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class ActivityFileController extends Controller
{
    public function __construct(
        protected ActivityFileService $files,
        protected PdfMergeService $pdfMerger
    ) {}

    public function sync(Request $request, Activity $activity): RedirectResponse
    {
        if ($activity->user_id !== $request->user()->id) {
            abort(403);
        }

        try {
            $counts = $this->files->syncFiles($activity);
            $total = $counts['basic'] + $counts['evidence'];

            return back()->with(
                'success',
                "Daftar berkas disinkronkan ({$total} file: {$counts['basic']} dasar, {$counts['evidence']} bukti)."
            );
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function syncAll(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isDosen()) {
            abort(403);
        }

        try {
            $result = $this->files->syncAllForUser($user);

            if ($result['synced'] === 0 && $result['failed'] === 0) {
                return back()->with('error', 'Tidak ada kegiatan dengan folder Drive untuk disinkronkan.');
            }

            $message = "Sinkronisasi selesai: {$result['synced']} kegiatan berhasil"
                ." ({$result['basic']} dasar, {$result['evidence']} bukti).";

            if ($result['failed'] > 0) {
                $detail = $result['errors'] !== []
                    ? ' '.implode(' ', $result['errors'])
                    : '';

                return back()->with(
                    'error',
                    $message." {$result['failed']} kegiatan gagal.{$detail}"
                );
            }

            return back()->with('success', $message);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function generatePdf(GenerateMergedPdfRequest $request, Activity $activity): RedirectResponse
    {
        if ($activity->user_id !== $request->user()->id) {
            abort(403);
        }

        try {
            $result = $this->pdfMerger->generateAndUpload(
                $activity,
                $request->validated('file_ids')
            );

            return back()->with(
                'success',
                "PDF gabungan berhasil dibuat ({$result['pages']} halaman) dan disimpan ke folder kegiatan: {$result['name']}."
            );
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal membuat PDF gabungan: '.$e->getMessage());
        }
    }
}
