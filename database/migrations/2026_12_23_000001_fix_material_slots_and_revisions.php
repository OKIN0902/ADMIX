<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Legacy records are retained. Only the oldest ID for each valid legacy
        // stage becomes an initial slot; other records stay outside the catalog.
        Schema::table('learning_materials', function (Blueprint $table) {
            $table->unsignedTinyInteger('slot_stage')->nullable()->unique();
            $table->foreignId('revision_of_id')->nullable()->unique()->constrained('learning_materials')->restrictOnDelete();
        });
        foreach (DB::table('learning_materials')->whereBetween('stage', [1, 3])
            ->selectRaw('stage, MIN(id) as canonical_id')->groupBy('stage')->get() as $slot) {
            DB::table('learning_materials')->where('id', $slot->canonical_id)->update(['slot_stage' => $slot->stage]);
        }
    }

    public function down(): void
    {
        if (DB::table('learning_materials')->whereNotNull('revision_of_id')->exists()) {
            throw new RuntimeException('Selesaikan revisi materi sebelum rollback.');
        }
        Schema::table('learning_materials', function (Blueprint $table) {
            $table->dropForeign(['revision_of_id']);
            $table->dropUnique(['revision_of_id']);
            $table->dropUnique(['slot_stage']);
            $table->dropColumn(['revision_of_id', 'slot_stage']);
        });
    }
};
