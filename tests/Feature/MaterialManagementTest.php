<?php

namespace Tests\Feature;

use App\Jobs\ConvertMaterialToSlides;
use App\Models\LearningMaterial;
use App\Models\MaterialSlide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MaterialManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_upload_creates_draft_and_queues_slide_conversion(): void
    {
        Storage::fake('local');
        Queue::fake();
        Sanctum::actingAs(User::factory()->create(['role' => 'teacher']));

        $response = $this->post('/api/teacher/materials', [
            'title' => 'Pelayanan Prima Melalui Telepon',
            'stage' => 2,
            'sort_order' => 1,
            'description' => 'Etika dan teknik bertelepon.',
            'file' => UploadedFile::fake()->createWithContent('materi-telepon.pdf', "%PDF-1.7\n1 0 obj\n<<>>\nendobj\n%%EOF"),
        ], ['Accept' => 'application/json']);

        $response->assertStatus(202)
            ->assertJsonPath('material.status', 'draft')
            ->assertJsonPath('material.conversion_status', 'pending');

        $this->assertDatabaseHas('learning_materials', [
            'title' => 'Pelayanan Prima Melalui Telepon',
            'stage' => 2,
            'status' => 'draft',
            'conversion_status' => 'pending',
        ]);

        Queue::assertPushed(ConvertMaterialToSlides::class);
    }

    public function test_teacher_cannot_publish_material_before_conversion_is_ready(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        Sanctum::actingAs($teacher);

        $material = LearningMaterial::create([
            'created_by' => $teacher->id,
            'title' => 'Konsep Dasar Pelayanan Prima',
            'stage' => 1,
            'sort_order' => 1,
            'source_disk' => 'local',
            'source_path' => 'materials/source/test.pdf',
            'source_filename' => 'test.pdf',
            'source_mime' => 'application/pdf',
            'source_size' => 100,
            'status' => 'draft',
            'conversion_status' => 'pending',
        ]);

        $this->postJson('/api/teacher/materials/'.$material->id.'/publish')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Materi belum selesai dikonversi menjadi slide.');

        $this->assertDatabaseHas('learning_materials', [
            'id' => $material->id,
            'status' => 'draft',
        ]);
    }

    public function test_teacher_can_fetch_a_slide_image_from_private_storage(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $material = LearningMaterial::create([
            'created_by' => $teacher->id,
            'title' => 'Materi Uji Gambar',
            'stage' => 1,
            'source_disk' => 'local',
            'source_path' => 'materials/source/test.pdf',
            'source_filename' => 'test.pdf',
            'source_mime' => 'application/pdf',
            'source_size' => 100,
            'status' => 'draft',
            'conversion_status' => 'ready',
            'slide_count' => 1,
        ]);
        Storage::disk('local')->put('materials/slides/test.webp', 'fake-image');
        $slide = MaterialSlide::create([
            'learning_material_id' => $material->id,
            'slide_number' => 1,
            'disk' => 'local',
            'path' => 'materials/slides/test.webp',
            'mime_type' => 'image/webp',
            'file_size' => 10,
            'width' => 1280,
            'height' => 720,
        ]);

        Sanctum::actingAs($teacher);
        $this->get('/api/teacher/materials/'.$material->id.'/slides/'.$slide->id.'/image')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
    }

    public function test_students_only_receive_published_materials_with_ready_slides(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);

        $published = LearningMaterial::create([
            'created_by' => $teacher->id,
            'title' => 'Pelayanan Prima Melalui Telepon',
            'stage' => 2,
            'sort_order' => 1,
            'source_disk' => 'local',
            'source_path' => 'materials/source/telepon.pdf',
            'source_filename' => 'telepon.pdf',
            'source_mime' => 'application/pdf',
            'source_size' => 100,
            'status' => 'published',
            'conversion_status' => 'ready',
            'slide_count' => 1,
            'published_at' => now(),
        ]);
        Storage::disk('local')->put('materials/slides/slide-001.webp', 'fake-image');
        MaterialSlide::create([
            'learning_material_id' => $published->id,
            'slide_number' => 1,
            'disk' => 'local',
            'path' => 'materials/slides/slide-001.webp',
            'mime_type' => 'image/webp',
            'file_size' => 10,
            'width' => 1280,
            'height' => 720,
        ]);

        LearningMaterial::create([
            'created_by' => $teacher->id,
            'title' => 'Draft Materi',
            'stage' => 1,
            'source_disk' => 'local',
            'source_path' => 'materials/source/draft.pdf',
            'source_filename' => 'draft.pdf',
            'source_mime' => 'application/pdf',
            'source_size' => 100,
            'status' => 'draft',
            'conversion_status' => 'ready',
            'slide_count' => 1,
        ]);

        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));
        $this->getJson('/api/materials')
            ->assertOk()
            ->assertJsonCount(1, 'materials')
            ->assertJsonPath('materials.0.title', 'Pelayanan Prima Melalui Telepon')
            ->assertJsonPath('materials.0.stage', 2)
            ->assertJsonStructure(['materials' => [['thumbnail_url']]]);

        $this->getJson('/api/materials/'.$published->id)
            ->assertOk()
            ->assertJsonPath('material.slide_count', 1)
            ->assertJsonPath('material.slides.0.slide_number', 1);

        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));
        $this->get('/api/materials/'.$published->id.'/slides/1/image')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
    }

    public function test_student_cannot_manage_teacher_materials(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));

        $this->getJson('/api/teacher/materials')->assertForbidden();
    }
}
