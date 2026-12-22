<?php

namespace Tests\Feature;

use App\Jobs\ConvertMaterialToSlides;
use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FixedMaterialRevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_revision_stays_private_until_explicit_publication_and_preserves_quiz(): void
    {
        Storage::fake('local');
        Queue::fake();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'murid']);
        Storage::disk('local')->put('materials/source/original.pdf', '%PDF-original');
        Storage::disk('local')->put('materials/old.webp', 'old');
        $slot = LearningMaterial::create([
            'created_by' => $teacher->id, 'title' => 'Materi 1', 'stage' => 1, 'slot_number' => 1,
            'sort_order' => 1, 'source_disk' => 'local', 'source_path' => 'materials/source/original.pdf',
            'source_filename' => 'original.pdf', 'source_mime' => 'application/pdf', 'source_size' => 13,
            'status' => 'published', 'conversion_status' => 'ready', 'slide_count' => 1, 'published_at' => now(),
        ]);
        $oldSlide = $slot->slides()->create(['slide_number' => 1, 'disk' => 'local', 'path' => 'materials/old.webp', 'mime_type' => 'image/webp', 'file_size' => 3, 'width' => 100, 'height' => 100]);
        $quiz = Quiz::create(['created_by' => $teacher->id, 'title' => 'Quiz', 'stage' => 1, 'learning_material_id' => $slot->id, 'duration_minutes' => 10, 'status' => 'published', 'published_at' => now()]);
        Sanctum::actingAs($teacher);
        $this->postJson('/api/teacher/materials', [])->assertStatus(405);
        $this->deleteJson('/api/teacher/materials/'.$slot->id)->assertStatus(405);
        $this->putJson('/api/teacher/materials/'.$slot->id, ['slot_number' => 2])->assertStatus(422);
        $file = UploadedFile::fake()->createWithContent('revision.pdf', '%PDF-new');
        $this->post('/api/teacher/materials/'.$slot->id.'/source', ['file' => $file], ['Accept' => 'application/json'])->assertStatus(202);
        $revision = $slot->revision()->firstOrFail();
        Queue::assertPushed(ConvertMaterialToSlides::class);
        $this->assertSame('published', $slot->fresh()->status);
        $this->assertSame('published', $quiz->fresh()->status);
        $this->postJson('/api/teacher/materials/'.$slot->id.'/publish', ['revision_id' => $revision->id])->assertStatus(422);
        Storage::disk('local')->put('materials/new.webp', 'new');
        $newSlide = $revision->slides()->create(['slide_number' => 1, 'disk' => 'local', 'path' => 'materials/new.webp', 'mime_type' => 'image/webp', 'file_size' => 3, 'width' => 100, 'height' => 100]);
        $revision->update(['conversion_status' => 'ready', 'slide_count' => 1]);
        $this->getJson('/api/teacher/materials/'.$slot->id)->assertOk()->assertJsonPath('material.revision_id', $revision->id)->assertJsonPath('material.revision_slides.0.id', $newSlide->id);
        $this->getJson('/api/teacher/materials')->assertJsonCount(1, 'materials.data');
        Sanctum::actingAs($student);
        $this->getJson('/api/materials')->assertJsonCount(1, 'materials')->assertJsonPath('materials.0.id', $slot->id);
        $this->getJson('/api/materials/'.$revision->id)->assertNotFound();
        $this->get('/api/materials/'.$slot->id.'/slides/'.$oldSlide->id.'/image')->assertOk();
        Sanctum::actingAs($teacher);
        $this->postJson('/api/teacher/materials/'.$slot->id.'/publish', ['revision_id' => $revision->id + 1])->assertStatus(409);
        $this->postJson('/api/teacher/materials/'.$slot->id.'/publish', ['revision_id' => $revision->id])->assertOk();
        $this->assertSame($slot->id, $newSlide->fresh()->learning_material_id);
        $this->assertSame($slot->id, $quiz->fresh()->learning_material_id);
        $this->assertSame('published', $quiz->fresh()->status);
        $this->assertNull($slot->revision()->first());
        Sanctum::actingAs($student);
        $this->get('/api/materials/'.$slot->id.'/slides/'.$newSlide->id.'/image')->assertOk();
    }
}
