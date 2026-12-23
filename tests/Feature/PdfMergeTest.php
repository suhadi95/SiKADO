<?php

namespace Tests\Feature;

use App\Enums\ActivityFileType;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\ActivityFile;
use App\Models\Category;
use App\Models\User;
use App\Services\GoogleDriveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use FPDF;
use Tests\TestCase;

class PdfMergeTest extends TestCase
{
    use RefreshDatabase;

    protected function createConnectedDosen(): User
    {
        return User::factory()->create([
            'role' => UserRole::Dosen,
            'is_active' => true,
            'drive_root_folder_id' => 'root-folder-123',
            'drive_connection_status' => 'terhubung',
        ]);
    }

    protected function createActivityWithFiles(User $user): array
    {
        $category = Category::query()->create([
            'user_id' => $user->id,
            'name' => 'Penelitian',
            'color' => '#7C3AED',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $activity = Activity::query()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'activity_date' => '2026-12-23',
            'name' => 'Seminar Nasional',
            'requires_evidence' => true,
            'drive_folder_id' => 'act-folder-1',
            'drive_folder_url' => 'https://drive.google.com/drive/folders/act-folder-1',
            'drive_dasar_folder_id' => 'dasar-folder-1',
            'drive_dasar_folder_url' => 'https://drive.google.com/drive/folders/dasar-folder-1',
            'drive_bukti_folder_id' => 'bukti-folder-1',
            'drive_bukti_folder_url' => 'https://drive.google.com/drive/folders/bukti-folder-1',
            'drive_sync_failed' => false,
        ]);

        $dasar = ActivityFile::query()->create([
            'activity_id' => $activity->id,
            'type' => ActivityFileType::Basic,
            'original_name' => 'Surat_Tugas.pdf',
            'stored_name' => 'Surat_Tugas.pdf',
            'drive_file_id' => 'drive-dasar-1',
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ]);

        $bukti = ActivityFile::query()->create([
            'activity_id' => $activity->id,
            'type' => ActivityFileType::Evidence,
            'original_name' => 'Sertifikat.pdf',
            'stored_name' => 'Sertifikat.pdf',
            'drive_file_id' => 'drive-bukti-1',
            'mime_type' => 'application/pdf',
            'size' => 2048,
        ]);

        return [$activity, $dasar, $bukti];
    }

    protected function makeSamplePdfBytes(string $text): string
    {
        $pdf = new FPDF;
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', 'B', 14);
        $pdf->Cell(0, 10, $text);

        return $pdf->Output('S');
    }

    public function test_dosen_can_generate_merged_pdf_in_custom_order_and_upload_to_activity_folder(): void
    {
        $dosen = $this->createConnectedDosen();
        [$activity, $dasar, $bukti] = $this->createActivityWithFiles($dosen);

        $downloadOrder = [];

        $driveMock = Mockery::mock(GoogleDriveService::class);
        $driveMock->shouldReceive('isConfigured')->andReturn(true);
        $driveMock->shouldReceive('downloadFileContent')
            ->twice()
            ->andReturnUsing(function (string $fileId) use (&$downloadOrder) {
                $downloadOrder[] = $fileId;

                return $this->makeSamplePdfBytes('Content '.$fileId);
            });

        $driveMock->shouldReceive('uploadPdfContent')
            ->once()
            ->withArgs(function (string $folderId, string $fileName, string $bytes) {
                return $folderId === 'act-folder-1'
                    && str_starts_with($fileName, 'Laporan_')
                    && str_ends_with($fileName, '.pdf')
                    && str_starts_with($bytes, '%PDF-');
            })
            ->andReturn([
                'id' => 'merged-pdf-999',
                'name' => 'Laporan_2026-12-23_Seminar_Nasional.pdf',
                'mime_type' => 'application/pdf',
                'size' => 4096,
                'url' => 'https://drive.google.com/file/d/merged-pdf-999/view',
            ]);

        $this->app->instance(GoogleDriveService::class, $driveMock);

        // Urutan kustom: Bukti dulu, baru Dasar
        $response = $this->actingAs($dosen)
            ->post(route('activities.generate-pdf', $activity), [
                'file_ids' => [$bukti->id, $dasar->id],
            ]);

        $response->assertRedirect();
        $this->assertNull(session('error'), (string) session('error'));
        $response->assertSessionHas('success');

        $this->assertSame(['drive-bukti-1', 'drive-dasar-1'], $downloadOrder);

        $activity->refresh();
        $this->assertTrue($activity->hasMergedPdf());
        $this->assertSame('merged-pdf-999', $activity->merged_pdf_file_id);
        $this->assertSame('https://drive.google.com/file/d/merged-pdf-999/view', $activity->merged_pdf_file_url);

        // Mencoba generate ulang saat PDF sudah ada harus ditolak
        $this->actingAs($dosen)
            ->post(route('activities.generate-pdf', $activity), [
                'file_ids' => [$dasar->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // Halaman riwayat menampilkan tombol nonaktif & tautan Lihat PDF
        $this->actingAs($dosen)
            ->get(route('history'))
            ->assertOk()
            ->assertSee('PDF Tersedia')
            ->assertSee('Lihat PDF');
    }

    public function test_sync_clears_merged_pdf_status_if_deleted_from_drive(): void
    {
        $dosen = $this->createConnectedDosen();
        [$activity] = $this->createActivityWithFiles($dosen);

        $activity->update([
            'merged_pdf_file_id' => 'merged-pdf-deleted',
            'merged_pdf_file_url' => 'https://drive.google.com/file/d/merged-pdf-deleted/view',
            'merged_pdf_file_name' => 'Laporan_Seminar.pdf',
            'merged_pdf_generated_at' => now(),
        ]);

        $driveMock = Mockery::mock(GoogleDriveService::class);
        $driveMock->shouldReceive('isConfigured')->andReturn(true);
        $driveMock->shouldReceive('listFilesInFolder')->with('dasar-folder-1')->andReturn([]);
        $driveMock->shouldReceive('listFilesInFolder')->with('bukti-folder-1')->andReturn([]);
        $driveMock->shouldReceive('listFilesInFolder')->with('act-folder-1')->andReturn([]);
        $this->app->instance(GoogleDriveService::class, $driveMock);

        $this->actingAs($dosen)
            ->post(route('activities.sync', $activity))
            ->assertRedirect()
            ->assertSessionHas('success');

        $activity->refresh();
        $this->assertFalse($activity->hasMergedPdf());
        $this->assertNull($activity->merged_pdf_file_id);
    }

    public function test_other_dosen_cannot_generate_pdf_for_another_users_activity(): void
    {
        $owner = $this->createConnectedDosen();
        $other = $this->createConnectedDosen();
        [$activity, $dasar] = $this->createActivityWithFiles($owner);

        $this->actingAs($other)
            ->post(route('activities.generate-pdf', $activity), [
                'file_ids' => [$dasar->id],
            ])
            ->assertForbidden();
    }
}
