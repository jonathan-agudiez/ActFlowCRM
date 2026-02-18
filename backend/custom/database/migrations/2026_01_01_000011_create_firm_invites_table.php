<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('firm_invites', function(Blueprint $table){
      $table->id();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->string('email')->index();
      $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
      $table->string('token',80)->unique();
      $table->timestampTz('expires_at')->nullable();
      $table->foreignId('invited_by_user_id')->nullable()->constrained('users')->nullOnDelete();
      $table->timestampTz('accepted_at')->nullable();
      $table->foreignId('accepted_user_id')->nullable()->constrained('users')->nullOnDelete();
      $table->timestampTz('revoked_at')->nullable();
      $table->timestamps();
      $table->index(['firm_id','email']);
    });
  }
  public function down(): void { Schema::dropIfExists('firm_invites'); }
};
