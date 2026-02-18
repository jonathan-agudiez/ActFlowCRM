<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('firm_domains', function(Blueprint $table){
      $table->id();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->string('hostname')->unique();
      $table->boolean('is_primary')->default(false);
      $table->string('verification_token',80)->nullable();
      $table->timestampTz('verified_at')->nullable();
      $table->timestamps();
      $table->index(['firm_id','is_primary']);
    });
  }
  public function down(): void { Schema::dropIfExists('firm_domains'); }
};
