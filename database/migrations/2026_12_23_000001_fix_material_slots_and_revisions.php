<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Never silently choose or delete an existing material (quizzes may reference it).
        $duplicates = DB::table('learning_materials')->select('stage')
            ->groupBy('stage')->havingRaw('COUNT(*) > 1')->pluck('stage')->all();
        if ($duplicates || DB::table('learning_materials')->whereNotBetween('stage', [1, 3])->exists()) {
            throw new RuntimeException('Selesaikan duplikasi/Stage materi tidak valid terlebih dahulu; data tidak dihapus. Stage duplikat: '.implode(', ', $duplicates));
        }
        Schema::table('learning_materials', function (Blueprint $table) {
            $table->unsignedTinyInteger('slot_stage')->nullable()->unique();
            $table->foreignId('revision_of_id')->nullable()->unique()->constrained('learning_materials')->restrictOnDelete();
        });
        DB::table('learning_materials')->update(['slot_stage' => DB::raw('stage')]);
    }
    public function down(): void
    {
        // Do not drop the distinction while unpublished revisions exist.
        if (DB::table('learning_materials')->whereNotNull('revision_of_id')->exists()) {
            throw new RuntimeException('Terbitkan atau selesaikan revisi materi sebelum rollback.');
        }
        Schema::table('learning_materials', function (Blueprint $table) {
            $table->dropForeign(['revision_of_id']);
            $table->dropUnique(['revision_of_id']);
            $table->dropUnique(['slot_stage']);
            $table->dropColumn(['revision_of_id', 'slot_stage']);
        });
    }
};
