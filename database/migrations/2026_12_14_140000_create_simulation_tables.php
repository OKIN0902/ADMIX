<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('simulation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('current_step')->default(0);
            $table->unsignedTinyInteger('mistakes')->default(0);
            $table->boolean('order_found')->default(false);
            $table->string('status', 16)->default('active');
            $table->unsignedTinyInteger('stars')->default(0);
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('simulation_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('simulation_session_id')->constrained()->cascadeOnDelete();
            $table->uuid('request_id');
            $table->string('kind', 12);
            $table->text('input');
            $table->json('result');
            $table->timestamps();
            $table->unique(['simulation_session_id', 'request_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simulation_messages');
        Schema::dropIfExists('simulation_sessions');
    }
};
