<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivityFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use setasign\Fpdi\Fpdi;
use Throwable;

class PdfMergeService
{
    public function __construct(
        protected GoogleDriveService $drive
    ) {}

    /**
     * Gabungkan file Dasar & Bukti terpilih sesuai urutan, lalu unggah ke folder kegiatan di Drive.
     *
     * @param  array<int, int|string>  $orderedFileIds
     * @return array{id: string, name: string, url: string, pages: int}
     */
    public function generateAndUpload(Activity $activity, array $orderedFileIds): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        if ($activity->hasDriveFolderIssue() || blank($activity->drive_folder_id)) {
            throw new RuntimeException('Folder Google Drive kegiatan belum siap. Sinkronkan atau perbaiki folder terlebih dahulu.');
        }

        if ($activity->hasMergedPdf()) {
            throw new RuntimeException('File PDF gabungan sudah tersedia untuk kegiatan ini. Hapus file di Google Drive lalu sinkronkan jika ingin membuat ulang.');
        }

        $ids = collect($orderedFileIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            throw new RuntimeException('Pilih minimal satu berkas untuk digabungkan.');
        }

        $filesById = $activity->files()
            ->whereIn('id', $ids->all())
            ->get()
            ->keyBy('id');

        $selectedFiles = $ids
            ->map(fn (int $id) => $filesById->get($id))
            ->filter(fn ($file) => $file instanceof ActivityFile)
            ->values();

        if ($selectedFiles->isEmpty()) {
            throw new RuntimeException('Berkas yang dipilih tidak ditemukan pada kegiatan ini.');
        }

        $workDir = storage_path('app/temp/pdf_merge_'.$activity->id.'_'.Str::random(8));
        File::ensureDirectoryExists($workDir);

        try {
            $fpdi = new Fpdi;
            $fpdi->SetAutoPageBreak(false);
            $mergedPages = 0;

            foreach ($selectedFiles as $index => $file) {
                $content = $this->drive->downloadFileContent($file->drive_file_id, $file->mime_type);
                $tempBase = $workDir.'/file_'.$index;

                if ($this->isPdfFile($file)) {
                    $tempPdf = $tempBase.'.pdf';
                    File::put($tempPdf, $content);

                    try {
                        $mergedPages += $this->appendPdf($fpdi, $tempPdf);
                    } catch (Throwable $e) {
                        $this->appendNoticePage(
                            $fpdi,
                            $file,
                            'Berkas PDF tidak dapat digabungkan otomatis (kemungkinan terproteksi atau format kompresi tidak didukung): '.$e->getMessage()
                        );
                        $mergedPages++;
                    }
                } elseif ($this->isImageFile($file)) {
                    try {
                        $mergedPages += $this->appendImage($fpdi, $content, $tempBase, $file->stored_name);
                    } catch (Throwable $e) {
                        $this->appendNoticePage(
                            $fpdi,
                            $file,
                            'Gambar tidak dapat diproses ke PDF: '.$e->getMessage()
                        );
                        $mergedPages++;
                    }
                } else {
                    $this->appendNoticePage(
                        $fpdi,
                        $file,
                        'Format berkas ('.($file->mime_type ?: pathinfo($file->stored_name, PATHINFO_EXTENSION)).') tidak dapat dikonversi langsung ke PDF.'
                    );
                    $mergedPages++;
                }
            }

            if ($mergedPages === 0) {
                throw new RuntimeException('Tidak ada halaman yang berhasil digabungkan ke PDF.');
            }

            $pdfBytes = $fpdi->Output('S');
            $fileName = 'Laporan_'.$this->sanitizeFileName($activity->drive_folder_name).'.pdf';

            $uploaded = $this->drive->uploadPdfContent(
                $activity->drive_folder_id,
                $fileName,
                $pdfBytes
            );

            $activity->update([
                'merged_pdf_file_id' => $uploaded['id'],
                'merged_pdf_file_url' => $uploaded['url'],
                'merged_pdf_file_name' => $uploaded['name'],
                'merged_pdf_generated_at' => now(),
            ]);

            return [
                'id' => $uploaded['id'],
                'name' => $uploaded['name'],
                'url' => (string) $uploaded['url'],
                'pages' => $mergedPages,
            ];
        } finally {
            File::deleteDirectory($workDir);
        }
    }

    protected function appendPdf(Fpdi $fpdi, string $pdfPath): int
    {
        $pageCount = $fpdi->setSourceFile($pdfPath);

        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $templateId = $fpdi->importPage($pageNo);
            $size = $fpdi->getTemplateSize($templateId);
            $orientation = $size['width'] > $size['height'] ? 'L' : 'P';

            $fpdi->AddPage($orientation, [$size['width'], $size['height']]);
            $fpdi->useTemplate($templateId);
        }

        return $pageCount;
    }

    protected function appendImage(Fpdi $fpdi, string $content, string $tempBase, string $originalName): int
    {
        $imagePath = $tempBase.'.jpg';

        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $img = @imagecreatefromstring($content);
            if ($img === false) {
                throw new RuntimeException('Data gambar tidak valid.');
            }

            $width = imagesx($img);
            $height = imagesy($img);

            // Buat background putih agar PNG transparan tidak menjadi hitam.
            $canvas = imagecreatetruecolor($width, $height);
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);
            imagecopy($canvas, $img, 0, 0, 0, 0, $width, $height);
            imagejpeg($canvas, $imagePath, 90);
            imagedestroy($img);
            imagedestroy($canvas);
        } else {
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if (! in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                throw new RuntimeException('Ekstensi GD tidak tersedia untuk konversi gambar '.$ext.'.');
            }
            $imagePath = $tempBase.'.'.$ext;
            File::put($imagePath, $content);
        }

        $info = @getimagesize($imagePath);
        if (! $info) {
            throw new RuntimeException('Ukuran gambar tidak dapat dibaca.');
        }

        [$imgW, $imgH] = $info;
        $orientation = $imgW > $imgH ? 'L' : 'P';
        $pageW = $orientation === 'L' ? 297.0 : 210.0;
        $pageH = $orientation === 'L' ? 210.0 : 297.0;
        $margin = 10.0;

        $maxW = $pageW - ($margin * 2);
        $maxH = $pageH - ($margin * 2);
        $ratio = min($maxW / $imgW, $maxH / $imgH);

        $drawW = $imgW * $ratio;
        $drawH = $imgH * $ratio;
        $x = ($pageW - $drawW) / 2;
        $y = ($pageH - $drawH) / 2;

        $fpdi->AddPage($orientation, 'A4');
        $fpdi->Image($imagePath, $x, $y, $drawW, $drawH);

        return 1;
    }

    protected function appendNoticePage(Fpdi $fpdi, ActivityFile $file, string $reason): void
    {
        $fpdi->AddPage('P', 'A4');
        $fpdi->SetMargins(20, 25, 20);
        $fpdi->SetFont('Helvetica', 'B', 13);
        $fpdi->Cell(0, 10, $this->latin1('Lampiran Tidak Dapat Digabung Otomatis'), 0, 1);

        $fpdi->Ln(4);
        $fpdi->SetFont('Helvetica', '', 11);
        $fpdi->MultiCell(0, 7, $this->latin1('Jenis: '.$file->type->label()));
        $fpdi->MultiCell(0, 7, $this->latin1('Nama Berkas: '.$file->stored_name));
        $fpdi->MultiCell(0, 7, $this->latin1('Keterangan: '.$reason));

        if ($file->drive_file_url) {
            $fpdi->Ln(3);
            $fpdi->SetTextColor(37, 99, 235);
            $fpdi->MultiCell(0, 7, $this->latin1('Tautan Google Drive: '.$file->drive_file_url));
            $fpdi->SetTextColor(0, 0, 0);
        }
    }

    protected function isPdfFile(ActivityFile $file): bool
    {
        $mime = strtolower((string) $file->mime_type);
        $ext = strtolower(pathinfo($file->stored_name, PATHINFO_EXTENSION));

        return $mime === 'application/pdf'
            || str_starts_with($mime, 'application/vnd.google-apps.')
            || $ext === 'pdf';
    }

    protected function isImageFile(ActivityFile $file): bool
    {
        $mime = strtolower((string) $file->mime_type);
        $ext = strtolower(pathinfo($file->stored_name, PATHINFO_EXTENSION));

        return str_starts_with($mime, 'image/')
            || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
    }

    protected function sanitizeFileName(string $name): string
    {
        $clean = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? $name;
        $clean = trim($clean, '_');

        return $clean !== '' ? Str::limit($clean, 120, '') : 'Kegiatan';
    }

    protected function latin1(string $text): string
    {
        return mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
    }
}
