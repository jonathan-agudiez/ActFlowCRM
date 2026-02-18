<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('firms', function(Blueprint $table) {
      $table->id();
      $table->string('name');
      $table->string('slug')->unique();
      $table->string('brand_color',16)->nullable();
      $table->string('brand_logo_disk',32)->nullable();
      $table->string('brand_logo_path')->nullable();
      $table->string('support_email')->nullable();
      $table->string('website')->nullable();
      $table->string('address_line')->nullable();
      $table->timestamps();
    });
  }
  public function down(): void { Schema::dropIfExists('firms'); }
};
