<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('poa_requirements', function(Blueprint $table){
      $table->id();
      $table->string('poa_type');
      $table->string('phase');
      $table->string('tag');
      $table->string('label');
      $table->boolean('required')->default(true);
      $table->unsignedInteger('sort')->default(100);
      $table->timestamps();
      $table->unique(['poa_type','tag']);
      $table->index(['poa_type','phase']);
    });
  }
  public function down(): void { Schema::dropIfExists('poa_requirements'); }
};
