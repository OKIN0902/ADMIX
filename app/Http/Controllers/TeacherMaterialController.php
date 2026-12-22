<?php

namespace App\Http\Controllers;

use App\Jobs\ConvertMaterialToSlides;
use App\Models\LearningMaterial;
use App\Models\MaterialSlide;
use App\Services\FixedMaterialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use ZipArchive;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TeacherMaterialController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = LearningMaterial::fixedSlots()->withCount('slides')->with(['firstSlide', 'revision']);

        if ($request->filled('slot_number')) {
            $query->where('slot_number', $request->integer('slot_number'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where('title', 'like', '%'.$search.'%');
        }

        $materials = $query->orderBy('slot_number')->orderBy('sort_order')->paginate(20);

        return response()->json([
            'materials' => $materials->through(fn (LearningMaterial $material) => $this->summary($material)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(['message' => 'Materi ADMIX tetap tiga. Gunakan revisi berkas pada materi yang tersedia.'], 405);
    }


    public function show(LearningMaterial $material): JsonResponse
    {
        abort_unless($material->slot_number !== null, 404);
        $material->load(['slides', 'revision.slides']);
        $revision = $material->revision;
        return response()->json([
            'material' => [
                ...$this->summary($material),
                'content' => $material->content,
                'video_url' => $material->video_url,
                'slides' => $this->slideList($material),
                'revision_slides' => $revision && $revision->conversion_status === 'ready' ? $this->slideList($revision) : [],
            ],
        ]);
    }

    private function slideList(LearningMaterial $material): array
    {
        return $material->slides->map(fn (MaterialSlide $slide) => [
            'id' => $slide->id, 'slide_number' => $slide->slide_number,
            'width' => $slide->width, 'height' => $slide->height,
            'image_url' => route('teacher.materials.slides.image', [$material, $slide]),
        ])->values()->all();
    }


    public function update(Request $request, LearningMaterial $material): JsonResponse
    {
        abort_unless($material->slot_number !== null, 404);
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:180'],
            'slot_number' => ['sometimes', 'required', 'integer', 'between:1,3'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:10000'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'content' => ['sometimes', 'nullable', 'string', 'max:50000'],
            'video_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
        ]);

        abort_if(isset($data['slot_number']) && (int) $data['slot_number'] !== $material->slot_number, 422, 'Nomor materi tidak dapat diubah.');
        abort_if(isset($data['sort_order']) && (int) $data['sort_order'] !== $material->sort_order, 422, 'Urutan materi tidak dapat diubah.');
        unset($data['slot_number'], $data['sort_order']);
        if ($data === []) {
            return response()->json(['message' => 'Tidak ada perubahan materi.'], 422);
        }

        $material->update($data);
        return response()->json(['message' => 'Materi berhasil diperbarui.', 'material' => $this->summary($material->fresh())]);
    }

    public function replaceSource(Request $request, LearningMaterial $material, FixedMaterialService $service): JsonResponse
    {
        abort_unless($material->slot_number !== null, 404);
        $data = $request->validate(['file' => ['required', 'file', 'max:51200']]);
        $file = $data['file'];
        $this->assertSupportedSourceFile($file);
        $revision = $service->startRevision($material, $file);
        ConvertMaterialToSlides::dispatch($revision->id, $revision->source_path);
        return response()->json([
            'message' => 'Revisi diterima. Materi lama tetap aktif sampai revisi diterbitkan.',
            'material' => $this->summary($material->fresh()),
        ], 202);
    }


    public function publish(Request $request, LearningMaterial $material, FixedMaterialService $service): JsonResponse
    {
        abort_unless($material->slot_number !== null, 404);
        $data = $request->validate(['revision_id' => ['nullable', 'integer', 'min:1']]);
        $slot = $service->publish($material, isset($data['revision_id']) ? (int) $data['revision_id'] : null);
        return response()->json(['message' => 'Materi berhasil diterbitkan.', 'material' => $this->summary($slot)]);
    }


    public function unpublish(LearningMaterial $material): JsonResponse
    {
        return response()->json(['message' => 'Materi tetap aktif. Unggah revisi jika perlu diperbarui.'], 405);
    }


    public function destroy(LearningMaterial $material): JsonResponse
    {
        return response()->json(['message' => 'Tiga materi tetap tidak dapat dihapus.'], 405);
    }


    public function slideImage(int $material, int $slide): BinaryFileResponse
    {
        // Resolve the nested resource explicitly. This avoids ambiguity in
        // implicit nested route-model binding for /materials/{material}/slides/{slide}.
        $materialModel = LearningMaterial::findOrFail($material);
        abort_unless($materialModel->slot_number !== null || $materialModel->revision_of_id !== null, 404);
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
            'slot_number' => $material->slot_number,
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
            'revision_id' => $material->revision?->id,
            'revision_status' => $material->revision?->conversion_status,
            'revision_error' => $material->revision?->conversion_error,
            'revision_filename' => $material->revision?->source_filename,
            'revision_slide_count' => $material->revision?->slide_count,
            'source_filename' => $material->source_filename,
            'source_size' => $material->source_size,
            'published_at' => $material->published_at?->toISOString(),
            'updated_at' => $material->updated_at?->toISOString(),
        ];
    }
}
