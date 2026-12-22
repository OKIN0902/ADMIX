<?php

namespace App\Jobs;

use App\Models\LearningMaterial;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

class ConvertMaterialToSlides implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 360;

    public function __construct(public int $materialId, public string $sourcePath)
    {
        $this->onQueue('materials');
    }

    public function handle(): void
    {
        set_time_limit(0);
        $material = LearningMaterial::find($this->materialId);
        if (! $material) {
            return;
        }

        if ($material->source_path !== $this->sourcePath) {
            return; // A newer upload superseded this queued conversion.
        }

        $material->update(['conversion_status' => 'processing', 'conversion_error' => null]);

        $workDir = storage_path('app/tmp/material-conversions/'.Str::uuid());
        $profileDir = $workDir.'/lo-profile';
        $createdPaths = [];
        $oldPaths = [];

        try {
            if (! Storage::disk($material->source_disk)->exists($material->source_path)) {
                throw new \RuntimeException('Berkas sumber materi tidak ditemukan.');
            }

            if (! is_dir($workDir) && ! mkdir($workDir, 0775, true) && ! is_dir($workDir)) {
                throw new \RuntimeException('Direktori sementara konversi tidak dapat dibuat.');
            }

            $sourcePath = Storage::disk($material->source_disk)->path($material->source_path);
            $extension = strtolower(pathinfo($material->source_filename, PATHINFO_EXTENSION));
            $pdfPath = $sourcePath;

            if ($extension === 'pptx') {
                if (! mkdir($profileDir, 0775, true) && ! is_dir($profileDir)) {
                    throw new \RuntimeException('Profil LibreOffice tidak dapat dibuat.');
                }

                $convert = new Process([
                    'soffice',
                    '-env:UserInstallation=file://'.$profileDir,
                    '--headless',
                    '--convert-to', 'pdf',
                    '--outdir', $workDir,
                    $sourcePath,
                ]);
                $convert->setTimeout(180);
                $convert->run();

                if (! $convert->isSuccessful()) {
                    throw new \RuntimeException('Konversi PPTX ke PDF gagal: '.trim($convert->getErrorOutput()));
                }

                $pdfPath = $workDir.'/'.pathinfo($sourcePath, PATHINFO_FILENAME).'.pdf';
                if (! is_file($pdfPath)) {
                    throw new \RuntimeException('LibreOffice tidak menghasilkan berkas PDF.');
                }
            } elseif ($extension !== 'pdf') {
                throw new \RuntimeException('Format sumber materi tidak didukung.');
            }

            $info = new Process(['pdfinfo', $pdfPath]);
            $info->setTimeout(30);
            $info->run();
            if (! $info->isSuccessful()) {
                throw new \RuntimeException('PDF tidak dapat dibaca atau rusak.');
            }

            if (! preg_match('/^Pages:\s+(\d+)/mi', $info->getOutput(), $matches)) {
                throw new \RuntimeException('Jumlah halaman PDF tidak dapat diketahui.');
            }

            $pageCount = (int) $matches[1];
            if ($pageCount < 1 || $pageCount > 100) {
                throw new \RuntimeException('Materi harus memiliki 1 sampai 100 halaman slide.');
            }

            $prefix = $workDir.'/slide';
            $render = new Process([
                'pdftoppm', '-f', '1', '-l', (string) $pageCount,
                '-r', '120', '-png', $pdfPath, $prefix,
            ]);
            $render->setTimeout(180);
            $render->run();
            if (! $render->isSuccessful()) {
                throw new \RuntimeException('Halaman PDF gagal dirender menjadi gambar.');
            }

            $pngFiles = glob($prefix.'-*.png') ?: [];
            natsort($pngFiles);
            $pngFiles = array_values($pngFiles);
            if (count($pngFiles) !== $pageCount) {
                throw new \RuntimeException('Jumlah gambar hasil konversi tidak sesuai jumlah halaman PDF.');
            }

            $generation = (string) Str::uuid();
            $newSlides = [];
            foreach ($pngFiles as $index => $pngPath) {
                $webpPath = $workDir.'/slide-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT).'.webp';
                $webp = new Process(['cwebp', '-quiet', '-q', '88', $pngPath, '-o', $webpPath]);
                $webp->setTimeout(30);
                $webp->run();
                if (! $webp->isSuccessful() || ! is_file($webpPath)) {
                    throw new \RuntimeException('Gambar slide gagal dikonversi ke WebP.');
                }

                $relativePath = 'materials/'.$material->id.'/slides/'.$generation.'/slide-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT).'.webp';
                $contents = file_get_contents($webpPath);
                if ($contents === false || ! Storage::disk('local')->put($relativePath, $contents)) {
                    throw new \RuntimeException('Gambar slide gagal disimpan.');
                }
                $createdPaths[] = $relativePath;
                $dimensions = getimagesize($webpPath);

                $newSlides[] = [
                    'learning_material_id' => $material->id,
                    'slide_number' => $index + 1,
                    'disk' => 'local',
                    'path' => $relativePath,
                    'mime_type' => 'image/webp',
                    'file_size' => strlen($contents),
                    'width' => $dimensions[0] ?? null,
                    'height' => $dimensions[1] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $committed = DB::transaction(function () use ($material, $newSlides, &$oldPaths, $pageCount): bool {
                $locked = LearningMaterial::whereKey($material->id)->lockForUpdate()->first();
                if (! $locked || $locked->source_path !== $this->sourcePath) {
                    return false;
                }

                $oldPaths = $locked->slides()->pluck('path')->all();
                $locked->slides()->delete();
                foreach ($newSlides as $slide) {
                    $locked->slides()->create($slide);
                }
                $locked->update([
                    'slide_count' => $pageCount,
                    'conversion_status' => 'ready',
                    'conversion_error' => null,
                ]);

                return true;
            });

            if (! $committed) {
                foreach ($createdPaths as $path) {
                    Storage::disk('local')->delete($path);
                }
                return; // A newer upload owns the material now.
            }

            foreach ($oldPaths as $oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        } catch (Throwable $exception) {
            foreach ($createdPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            $current = LearningMaterial::find($this->materialId);
            if ($current && $current->source_path === $this->sourcePath) {
                $current->update([
                    'conversion_status' => 'failed',
                    'conversion_error' => mb_substr($exception->getMessage(), 0, 2000),
                ]);
            }
            Log::error('ADMIX material conversion failed', [
                'material_id' => $material->id,
                'exception' => $exception->getMessage(),
            ]);
            throw $exception;
        } finally {
            if (is_dir($workDir)) {
                $this->removeDirectory($workDir);
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        $material = LearningMaterial::find($this->materialId);
        if ($material && $material->source_path === $this->sourcePath) {
            $material->update([
                'conversion_status' => 'failed',
                'conversion_error' => mb_substr($exception?->getMessage() ?? 'Konversi materi gagal.', 0, 2000),
            ]);
        }
    }

    private function removeDirectory(string $directory): void
    {
        $items = scandir($directory);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory.'/'.$item;
            if (is_dir($path) && ! is_link($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($directory);
    }
}
