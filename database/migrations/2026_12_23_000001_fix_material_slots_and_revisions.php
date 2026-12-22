<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::table('learning_materials')->whereNull('stage')->orWhereNotBetween('stage', [1, 3])->exists()) {
            throw new RuntimeException('Ada materi dengan Stage kosong atau di luar 1–3. Periksa datanya sebelum migrasi.');
        }

        Schema::table('learning_materials', function (Blueprint $table) {
            $table->unsignedTinyInteger('slot_stage')->nullable()->unique();
            $table->foreignId('revision_of_id')->nullable()->unique()->constrained('learning_materials')->restrictOnDelete();
        });

        // Keep the oldest existing material ID as the canonical slot for each stage.
        // Other rows remain untouched as archived records (slot_stage NULL).
        // This safely keeps ID 1 as Stage 1 and archives ID 2.
        $canonicalSlots = DB::table('learning_materials')
            ->selectRaw('stage, MIN(id) as canonical_id')
            ->groupBy('stage')
            ->get();

        foreach ($canonicalSlots as $slot) {
            DB::table('learning_materials')
                ->where('id', $slot->canonical_id)
                ->update(['slot_stage' => $slot->stage]);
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
