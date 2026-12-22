<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('learning_materials', function (Blueprint $table) {
            $table->renameColumn('slot_stage', 'slot_number');
        });
        foreach (['learning_materials', 'quizzes'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedTinyInteger('stage')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Do not fabricate a game stage for independent content.
        if (DB::table('learning_materials')->whereNull('stage')->exists()
            || DB::table('quizzes')->whereNull('stage')->exists()) {
            throw new RuntimeException('Rollback tidak aman: sudah ada konten independen tanpa Stage.');
        }
        foreach (['learning_materials', 'quizzes'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedTinyInteger('stage')->nullable(false)->change();
            });
        }
        Schema::table('learning_materials', function (Blueprint $table) {
            $table->renameColumn('slot_number', 'slot_stage');
        });
    }
};
