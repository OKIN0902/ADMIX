<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('simulation_sessions', function (Blueprint $table) {
            $table->string('case_code', 32)->nullable();
            $table->json('case_snapshot')->nullable();
            $table->uuid('start_request_id')->nullable();
            $table->unsignedBigInteger('retry_of')->nullable();
            $table->unique(['user_id', 'start_request_id'], 'simulation_start_uuid_unique');
            $table->index(['user_id', 'case_code'], 'simulation_user_case_index');
        });
    }
    public function down(): void
    {
        Schema::table('simulation_sessions', function (Blueprint $table) {
            $table->dropUnique('simulation_start_uuid_unique');
            $table->dropIndex('simulation_user_case_index');
            $table->dropColumn(['case_code', 'case_snapshot', 'start_request_id', 'retry_of']);
        });
    }
};
