<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('documents', function(Blueprint $table){
      $table->id();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->string('name');
      $table->string('mime')->nullable();
      $table->unsignedBigInteger('size_bytes')->default(0);
      $table->string('storage_disk',32)->default('local');
      $table->string('storage_path');
      $table->string('sha256',64)->nullable();
      $table->string('tag')->nullable();
      $table->string('uploaded_via',32)->default('crm');
      $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
      $table->string('uploaded_ip')->nullable();
      $table->string('uploaded_user_agent')->nullable();
      $table->timestampTz('uploaded_at')->nullable();
      $table->timestamps();
      $table->index(['firm_id','tag']);
    });

    Schema::create('poa_documents', function(Blueprint $table){
      $table->id();
      $table->foreignId('poa_id')->constrained('poas')->cascadeOnDelete();
      $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
      $table->string('tag')->nullable();
      $table->timestamps();
      $table->unique(['poa_id','document_id']);
      $table->index(['poa_id','tag']);
    });
  }
  public function down(): void {
    Schema::dropIfExists('poa_documents');
    Schema::dropIfExists('documents');
  }
};
