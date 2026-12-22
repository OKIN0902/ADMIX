<?php

namespace App\Http\Controllers;

use App\Jobs\ConvertMaterialToSlides;
use App\Models\LearningMaterial;
use App\Models\MaterialSlide;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use ZipArchive;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TeacherMaterialController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = LearningMaterial::query()->withCount('slides')->with('firstSlide')->latest('updated_at');

        if ($request->filled('stage')) {
            $query->where('stage', $request->integer('stage'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where('title', 'like', '%'.$search.'%');
        }

        $materials = $query->orderBy('stage')->orderBy('sort_order')->paginate(20);

        return response()->json([
            'materials' => $materials->through(fn (LearningMaterial $material) => $this->summary($material)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'stage' => ['required', 'integer', 'between:1,3'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:10000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'content' => ['nullable', 'string', 'max:50000'],
            'video_url' => ['nullable', 'url', 'max:2048'],
            'file' => ['required', 'file', 'max:51200'],
        ]);

        $file = $data['file'];
        $this->assertSupportedSourceFile($file);
        unset($data['file']);
        $filename = Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs('materials/source', $filename, 'local');

        if (! $path) {
            return response()->json(['message' => 'Berkas materi gagal disimpan.'], 500);
        }

        try {
            $material = LearningMaterial::create([
                ...$data,
                'created_by' => $request->user()->id,
                'source_disk' => 'local',
                'source_path' => $path,
                'source_filename' => $file->getClientOriginalName(),
                'source_mime' => $file->getMimeType() ?: 'application/octet-stream',
                'source_size' => $file->getSize(),
                'status' => 'draft',
                'conversion_status' => 'pending',
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        ConvertMaterialToSlides::dispatch($material->id, $path);

        return response()->json([
            'message' => 'Materi diterima. Konversi slide sedang diproses.',
            'material' => $this->summary($material->fresh()),
        ], 202);
    }

    public function show(LearningMaterial $material): JsonResponse
    {
        $material->load('slides');

        return response()->json([
            'material' => [
                ...$this->summary($material),
                'content' => $material->content,
                'video_url' => $material->video_url,
                'slides' => $material->slides->map(fn (MaterialSlide $slide) => [
                    'id' => $slide->id,
                    'slide_number' => $slide->slide_number,
                    'width' => $slide->width,
                    'height' => $slide->height,
                    'image_url' => route('teacher.materials.slides.image', [$material, $slide]),
                ])->values(),
            ],
        ]);
    }

    public function update(Request $request, LearningMaterial $material): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:180'],
            'stage' => ['sometimes', 'required', 'integer', 'between:1,3'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:10000'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'content' => ['sometimes', 'nullable', 'string', 'max:50000'],
            'video_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
        ]);

        if ($data === []) {
            return response()->json(['message' => 'Tidak ada perubahan materi.'], 422);
        }

        $material->update($data);
        return response()->json(['message' => 'Materi berhasil diperbarui.', 'material' => $this->summary($material->fresh())]);
    }

    public function replaceSource(Request $request, LearningMaterial $material): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:51200'],
        ]);
        $file = $data['file'];
        $this->assertSupportedSourceFile($file);
        $filename = Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
        $newPath = $file->storeAs('materials/source', $filename, 'local');

        if (! $newPath) {
            return response()->json(['message' => 'Berkas materi gagal disimpan.'], 500);
        }

        $oldDisk = $material->source_disk;
        $oldPath = $material->source_path;

        try {
            DB::transaction(function () use ($material, $file, $newPath): void {
                $material->quizzes()->update(['status' => 'draft', 'published_at' => null]);
                $material->update([
                    'source_disk' => 'local',
                    'source_path' => $newPath,
                    'source_filename' => $file->getClientOriginalName(),
                    'source_mime' => $file->getMimeType() ?: 'application/octet-stream',
                    'source_size' => $file->getSize(),
                    'status' => 'draft',
                    'published_at' => null,
                    'conversion_status' => 'pending',
                    'conversion_error' => null,
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($newPath);
            throw $exception;
        }

        Storage::disk($oldDisk)->delete($oldPath);
        ConvertMaterialToSlides::dispatch($material->id, $newPath);

        return response()->json([
            'message' => 'Berkas baru diterima. Konversi slide sedang diproses.',
            'material' => $this->summary($material->fresh()),
        ], 202);
    }

    public function publish(LearningMaterial $material): JsonResponse
    {
        abort_unless($material->conversion_status === 'ready' && $material->slides()->exists(), 422, 'Materi belum selesai dikonversi menjadi slide.');
        $material->update(['status' => 'published', 'published_at' => now()]);

        return response()->json(['message' => 'Materi berhasil diterbitkan.', 'material' => $this->summary($material->fresh())]);
    }

    public function unpublish(LearningMaterial $material): JsonResponse
    {
        $material->quizzes()->update(['status' => 'draft', 'published_at' => null]);
        $material->update(['status' => 'draft', 'published_at' => null]);

        return response()->json(['message' => 'Materi dikembalikan menjadi draft.', 'material' => $this->summary($material->fresh())]);
    }

    public function destroy(LearningMaterial $material): JsonResponse
    {
        $material->quizzes()->update(['status' => 'draft', 'published_at' => null]);
        foreach ($material->slides as $slide) {
            Storage::disk($slide->disk)->delete($slide->path);
        }
        Storage::disk($material->source_disk)->delete($material->source_path);
        $material->delete();

        return response()->json(['message' => 'Materi berhasil dihapus.']);
    }

    public function slideImage(int $material, int $slide): BinaryFileResponse
    {
        // Resolve the nested resource explicitly. This avoids ambiguity in
        // implicit nested route-model binding for /materials/{material}/slides/{slide}.
        $materialModel = LearningMaterial::findOrFail($material);
        $slideModel = MaterialSlide::query()
            ->where('learning_material_id', $materialModel->id)
            ->findOrFail($slide);

        $path = Storage::disk($slideModel->disk)->path($slideModel->path);
        abort_unless(is_file($path) && is_readable($path), 404, 'Gambar slide tidak ditemukan.');

        return response()->file($path, [
            'Content-Type' => $slideModel->mime_type,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Validate the actual file signature and Office Open XML package structure.
     * Laravel's MIME guess may identify valid PPTX files as generic OOXML/ZIP.
     */
    private function assertSupportedSourceFile(UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        if ($extension === 'pdf') {
            $handle = fopen($path, 'rb');
            $signature = $handle !== false ? fread($handle, 5) : false;
            if ($handle !== false) {
                fclose($handle);
            }

            if ($signature !== '%PDF-') {
                throw ValidationException::withMessages([
                    'file' => 'Berkas tidak memiliki signature PDF yang valid.',
                ]);
            }

            return;
        }

        if ($extension === 'pptx') {
            $zip = new ZipArchive();
            $opened = $zip->open($path);

            if ($opened !== true) {
                throw ValidationException::withMessages([
                    'file' => 'Berkas PPTX bukan paket ZIP Office Open XML yang valid.',
                ]);
            }

            $validPackage = $zip->locateName('[Content_Types].xml') !== false
                && $zip->locateName('ppt/presentation.xml') !== false
                && $zip->locateName('ppt/slides/slide1.xml') !== false;

            $zip->close();

            if (! $validPackage) {
                throw ValidationException::withMessages([
                    'file' => 'Struktur berkas PPTX tidak lengkap atau tidak valid.',
                ]);
            }

            return;
        }

        throw ValidationException::withMessages([
            'file' => 'Format materi harus PDF atau PPTX.',
        ]);
    }

    private function summary(LearningMaterial $material): array
    {
        return [
            'id' => $material->id,
            'title' => $material->title,
            'stage' => $material->stage,
            'sort_order' => $material->sort_order,
            'description' => $material->description,
            'status' => $material->status,
            'conversion_status' => $material->conversion_status,
            'conversion_error' => $material->conversion_error,
            'slide_count' => $material->slide_count,
            'thumbnail_url' => $material->firstSlide
                ? route('teacher.materials.slides.image', [$material, $material->firstSlide])
                : null,
            'slides_count' => $material->slides_count ?? $material->slides()->count(),
            'source_filename' => $material->source_filename,
            'source_size' => $material->source_size,
            'published_at' => $material->published_at?->toISOString(),
            'updated_at' => $material->updated_at?->toISOString(),
        ];
    }
}
