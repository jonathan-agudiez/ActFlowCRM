<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('activity_logs', function(Blueprint $table){
      $table->id();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
      $table->string('action');
      $table->json('payload')->nullable();
      $table->timestamps();
      $table->index(['firm_id','action']);
    });
  }
  public function down(): void { Schema::dropIfExists('activity_logs'); }
};
