<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('poa_events', function(Blueprint $table){
      $table->id();
      $table->foreignId('poa_id')->constrained('poas')->cascadeOnDelete();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->string('type');
      $table->string('title');
      $table->text('note')->nullable();
      $table->timestampTz('happened_at')->nullable();
      $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamps();
      $table->index(['firm_id','happened_at']);
    });
  }
  public function down(): void { Schema::dropIfExists('poa_events'); }
};
