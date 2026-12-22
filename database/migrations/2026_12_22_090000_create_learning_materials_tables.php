<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title', 180);
            $table->unsignedTinyInteger('stage');
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->string('video_url', 2048)->nullable();
            $table->string('source_disk', 40)->default('local');
            $table->string('source_path', 500);
            $table->string('source_filename', 255);
            $table->string('source_mime', 120);
            $table->unsignedBigInteger('source_size');
            $table->string('status', 16)->default('draft');
            $table->string('conversion_status', 16)->default('pending');
            $table->text('conversion_error')->nullable();
            $table->unsignedInteger('slide_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'conversion_status', 'stage', 'sort_order'], 'materials_student_listing_idx');
            $table->index(['created_by', 'updated_at']);
        });

        Schema::create('material_slides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_material_id')->constrained('learning_materials')->cascadeOnDelete();
            $table->unsignedInteger('slide_number');
            $table->string('disk', 40)->default('local');
            $table->string('path', 500);
            $table->string('mime_type', 80)->default('image/webp');
            $table->unsignedBigInteger('file_size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->timestamps();

            $table->unique(['learning_material_id', 'slide_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_slides');
        Schema::dropIfExists('learning_materials');
    }
};
