<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('permissions', function(Blueprint $table){
      $table->id();
      $table->string('key')->unique();
      $table->string('label')->nullable();
      $table->timestamps();
    });

    Schema::create('roles', function(Blueprint $table){
      $table->id();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->string('name');
      $table->timestamps();
      $table->unique(['firm_id','name']);
    });

    Schema::create('role_permissions', function(Blueprint $table){
      $table->id();
      $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
      $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
      $table->unique(['role_id','permission_id']);
    });

    Schema::create('firm_user_roles', function(Blueprint $table){
      $table->id();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
      $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
      $table->boolean('active')->default(true);
      $table->timestamps();
      $table->unique(['firm_id','user_id']);
    });
  }
  public function down(): void {
    Schema::dropIfExists('firm_user_roles');
    Schema::dropIfExists('role_permissions');
    Schema::dropIfExists('roles');
    Schema::dropIfExists('permissions');
  }
};
