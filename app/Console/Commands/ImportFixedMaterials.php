<?php

namespace App\Console\Commands;

use App\Jobs\ConvertMaterialToSlides;
use App\Models\LearningMaterial;
use App\Models\User;
use App\Services\FixedMaterialService;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportFixedMaterials extends Command
{
    protected $signature = 'admix:import-fixed-materials {directory : Folder berisi Materi 1.pdf, Materi 2.pdf, Materi 3.pdf} {--teacher= : ID akun guru} {--replace-existing : Ganti materi yang sudah ada tanpa mengubah ID}';
    protected $description = 'Siapkan tiga materi awal dan terbitkan setelah berhasil dikonversi';

    public function handle(FixedMaterialService $service): int
    {
        $teacher = User::where('role', 'teacher')->when($this->option('teacher'), fn ($q, $id) => $q->whereKey($id))->orderBy('id')->first();
        if (!$teacher) {
            $this->error('Buat akun guru terlebih dahulu atau gunakan --teacher=ID.');
            return self::FAILURE;
        }
        $directory = rtrim($this->argument('directory'), '/\\');
        $titles = [1 => 'Konsep Dasar Pelayanan Prima', 2 => 'Pelayanan Prima Melalui Telepon', 3 => 'Pelayanan Prima Secara Tertulis'];
        $sources = [];
        // Check every input before changing any slot.
        foreach ($titles as $number => $title) {
            $path = $directory.'/Materi '.$number.'.pdf';
            if (!is_file($path) || !is_readable($path) || filesize($path) > 51200 * 1024 || file_get_contents($path, false, null, 0, 5) !== '%PDF-') {
                $this->error('PDF tidak valid: '.$path);
                return self::FAILURE;
            }
            $slot = LearningMaterial::fixedSlots()->where('slot_number', $number)->first();
            $same = $slot && Storage::disk($slot->source_disk)->exists($slot->source_path)
                && hash_file('sha256', Storage::disk($slot->source_disk)->path($slot->source_path)) === hash_file('sha256', $path);
            if ($slot && !$same && !$this->option('replace-existing')) {
                $this->error('Materi '.$number.' sudah memiliki materi berbeda. Gunakan --replace-existing jika memang ingin mengganti.');
                return self::FAILURE;
            }
            if ($slot && $slot->revision()->exists()) {
                $this->error('Materi '.$number.' memiliki revisi tertunda. Selesaikan revisi sebelum impor awal.');
                return self::FAILURE;
            }
            if ($slot && !$same && in_array($slot->conversion_status, ['pending', 'processing'], true)) {
                $this->error('Tunggu konversi materi Materi '.$number.' sebelum mengganti.');
                return self::FAILURE;
            }
            $sources[$number] = [$path, $slot, $same];
        }
        foreach ($sources as $number => [$path, $slot, $same]) {
            $this->info('Materi '.$number.': '.$titles[$number]);
            if ($slot && $same && $slot->status === 'published' && $slot->conversion_status === 'ready' && $slot->slides()->exists()) {
                $this->line('Sudah terbit; dilewati.');
                continue;
            }
            if (!$slot) {
                $file = new UploadedFile($path, basename($path), 'application/pdf', null, true);
                $stored = $file->storeAs('materials/source', Str::uuid().'.pdf', 'local');
                if (!$stored) { $this->error('Berkas gagal disimpan.'); return self::FAILURE; }
                try {
                    $slot = LearningMaterial::create([
                        'created_by' => $teacher->id, 'title' => $titles[$number], 'stage' => null,
                        'slot_number' => $number, 'sort_order' => $number,
                        'source_disk' => 'local', 'source_path' => $stored, 'source_filename' => basename($path),
                        'source_mime' => 'application/pdf', 'source_size' => filesize($path),
                        'status' => 'draft', 'conversion_status' => 'pending',
                    ]);
                } catch (\Throwable $e) {
                    Storage::disk('local')->delete($stored);
                    throw $e;
                }
                (new ConvertMaterialToSlides($slot->id, $slot->source_path))->handle();
                $service->publish($slot);
            } elseif ($same) {
                if ($slot->conversion_status !== 'ready') {
                    (new ConvertMaterialToSlides($slot->id, $slot->source_path))->handle();
                }
                $service->publish($slot);
            } else {
                $file = new UploadedFile($path, basename($path), 'application/pdf', null, true);
                $revision = $service->startRevision($slot, $file);
                (new ConvertMaterialToSlides($revision->id, $revision->source_path))->handle();
                $service->publish($slot, $revision->id);
            }
            $slot->update(['title' => $titles[$number], 'stage' => null, 'sort_order' => $number]);
            $this->info('Terbit: '.$slot->fresh()->slide_count.' slide.');
        }
        return self::SUCCESS;
    }
}
