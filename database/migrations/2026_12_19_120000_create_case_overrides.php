<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('case_overrides', function(Blueprint $table) {
   $table->string('case_code',32)->primary();
   $table->json('payload');
   $table->boolean('active')->default(true);
   $table->timestamps();
  });
 }
 public function down(): void { Schema::dropIfExists('case_overrides'); }
};
