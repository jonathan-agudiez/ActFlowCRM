<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('client_portal_tokens', function(Blueprint $table){
      $table->id();
      $table->foreignId('poa_id')->constrained('poas')->cascadeOnDelete();
      $table->string('token',80)->unique();
      $table->timestampTz('expires_at')->nullable();
      $table->timestampTz('revoked_at')->nullable();
      $table->timestamps();
      $table->index(['poa_id','revoked_at']);
    });
  }
  public function down(): void { Schema::dropIfExists('client_portal_tokens'); }
};
