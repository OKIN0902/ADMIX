<?php

namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use App\Models\MaterialSlide;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentMaterialController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = LearningMaterial::published()
            ->withCount('slides')
            ->with('firstSlide')
            ->orderBy('slot_number')
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($request->filled('slot_number')) {
            $query->where('slot_number', $request->integer('slot_number'));
        }

        return response()->json([
            'materials' => $query->get()->map(fn (LearningMaterial $material) => [
                'id' => $material->id,
                'title' => $material->title,
                'slot_number' => $material->slot_number,
                'sort_order' => $material->sort_order,
                'description' => $material->description,
                'slide_count' => $material->slide_count,
                'thumbnail_url' => $material->firstSlide
                    ? route('student.materials.slides.image', [$material, $material->firstSlide])
                    : null,
                'video_url' => $material->video_url,
                'detail_url' => route('student.materials.show', $material),
            ]),
        ]);
    }

    public function show(LearningMaterial $material): JsonResponse
    {
        abort_unless($material->slot_number !== null && $material->status === 'published' && $material->conversion_status === 'ready', 404);
        $material->load('slides');

        return response()->json([
            'material' => [
                'id' => $material->id,
                'title' => $material->title,
                'slot_number' => $material->slot_number,
                'description' => $material->description,
                'content' => $material->content,
                'video_url' => $material->video_url,
                'slide_count' => $material->slide_count,
                'slides' => $material->slides->map(fn (MaterialSlide $slide) => [
                    'slide_number' => $slide->slide_number,
                    'width' => $slide->width,
                    'height' => $slide->height,
                    'image_url' => route('student.materials.slides.image', [$material, $slide]),
                ])->values(),
            ],
        ]);
    }

    public function slideImage(int $material, int $slide): BinaryFileResponse
    {
        $materialModel = LearningMaterial::published()->findOrFail($material);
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
}
