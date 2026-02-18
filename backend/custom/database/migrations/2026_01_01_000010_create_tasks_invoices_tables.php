<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('tasks', function(Blueprint $table){
      $table->id();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->foreignId('poa_id')->nullable()->constrained('poas')->nullOnDelete();
      $table->string('title');
      $table->string('status')->default('open');
      $table->timestampTz('due_at')->nullable();
      $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamps();
      $table->index(['firm_id','status']);
      $table->index(['firm_id','due_at']);
    });

    Schema::create('invoices', function(Blueprint $table){
      $table->id();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->foreignId('poa_id')->nullable()->constrained('poas')->nullOnDelete();
      $table->string('number')->nullable();
      $table->string('currency',3)->default('EUR');
      $table->decimal('amount',12,2)->default(0);
      $table->string('status')->default('issued');
      $table->date('issued_on')->nullable();
      $table->date('paid_on')->nullable();
      $table->timestamps();
      $table->index(['firm_id','issued_on']);
      $table->index(['firm_id','status']);
    });
  }
  public function down(): void {
    Schema::dropIfExists('invoices');
    Schema::dropIfExists('tasks');
  }
};
