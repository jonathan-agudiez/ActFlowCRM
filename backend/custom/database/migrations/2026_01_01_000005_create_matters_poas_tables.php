<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('matters', function(Blueprint $table){
      $table->id();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->string('title');
      $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
      $table->string('status')->default('open');
      $table->timestamps();
      $table->index(['firm_id','status']);
    });

    Schema::create('poas', function(Blueprint $table){
      $table->id();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->foreignId('matter_id')->nullable()->constrained('matters')->nullOnDelete();
      $table->string('client_name');
      $table->string('client_email')->nullable();
      $table->string('poa_type')->default('general');
      $table->string('status')->default('intake');
      $table->timestamps();
      $table->index(['firm_id','status']);
      $table->index(['firm_id','client_email']);
    });
  }
  public function down(): void {
    Schema::dropIfExists('poas');
    Schema::dropIfExists('matters');
  }
};
