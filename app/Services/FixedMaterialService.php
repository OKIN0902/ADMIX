<?php

namespace App\Services;

use App\Models\LearningMaterial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class FixedMaterialService
{
    public function startRevision(LearningMaterial $material, UploadedFile $file): LearningMaterial
    {
        $filename = Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs('materials/source', $filename, 'local');
        abort_unless($path, 500, 'Berkas materi gagal disimpan.');
        $obsolete = [];
        try {
            $revision = DB::transaction(function () use ($material, $file, $path, &$obsolete) {
                $slot = LearningMaterial::fixedSlots()->lockForUpdate()->findOrFail($material->id);
                $previous = $slot->revision()->lockForUpdate()->first();
                abort_if($previous && in_array($previous->conversion_status, ['pending', 'processing'], true), 409, 'Tunggu konversi revisi yang sedang berjalan.');
                if ($previous) {
                    $obsolete = $this->files($previous);
                    $previous->delete();
                }
                return LearningMaterial::create([
                    'created_by' => $slot->created_by,
                    'title' => $slot->title, 'stage' => $slot->stage,
                    'sort_order' => $slot->sort_order, 'description' => $slot->description,
                    'content' => $slot->content, 'video_url' => $slot->video_url,
                    'revision_of_id' => $slot->id,
                    'source_disk' => 'local', 'source_path' => $path,
                    'source_filename' => $file->getClientOriginalName(),
                    'source_mime' => $file->getMimeType() ?: 'application/octet-stream',
                    'source_size' => $file->getSize(), 'status' => 'draft',
                    'conversion_status' => 'pending',
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        $this->removeFiles($obsolete);
        return $revision;
    }

    public function publish(LearningMaterial $material, ?int $expectedRevisionId = null): LearningMaterial
    {
        $obsolete = [];
        $slot = DB::transaction(function () use ($material, $expectedRevisionId, &$obsolete) {
            $slot = LearningMaterial::fixedSlots()->lockForUpdate()->findOrFail($material->id);
            $revision = $slot->revision()->lockForUpdate()->first();
            if ($revision) {
                abort_unless($expectedRevisionId !== null && $revision->id === $expectedRevisionId, 409, 'Revisi berubah. Preview revisi terbaru sebelum menerbitkan.');
                abort_unless($revision->conversion_status === 'ready' && $revision->slides()->exists(), 422, 'Revisi belum siap diterbitkan.');
                $obsolete = $this->files($slot);
                $slot->slides()->delete();
                // Slide rows keep their own IDs; the canonical material ID and quiz references remain unchanged.
                $revision->slides()->update(['learning_material_id' => $slot->id]);
                $slot->update([
                    'source_disk' => $revision->source_disk, 'source_path' => $revision->source_path,
                    'source_filename' => $revision->source_filename, 'source_mime' => $revision->source_mime,
                    'source_size' => $revision->source_size, 'slide_count' => $revision->slide_count,
                    'conversion_status' => 'ready', 'conversion_error' => null,
                    'status' => 'published', 'published_at' => now(),
                ]);
                $revision->delete();
            } else {
                abort_if($expectedRevisionId !== null, 409, 'Revisi sudah berubah atau diterbitkan.');
                abort_unless($slot->conversion_status === 'ready' && $slot->slides()->exists(), 422, 'Materi belum siap diterbitkan.');
                $slot->update(['status' => 'published', 'published_at' => now()]);
            }
            return $slot->fresh();
        });
        $this->removeFiles($obsolete);
        return $slot;
    }

    private function files(LearningMaterial $material): array
    {
        $files = $material->slides()->get(['disk', 'path'])->map(fn ($slide) => [$slide->disk, $slide->path])->all();
        if ($material->source_path) {
            $files[] = [$material->source_disk, $material->source_path];
        }
        return $files;
    }
    private function removeFiles(array $files): void
    {
        foreach ($files as [$disk, $path]) {
            // A failed cleanup must not turn a successfully committed publication into an apparent failure.
            try { Storage::disk($disk)->delete($path); } catch (Throwable $e) { report($e); }
        }
    }
}
