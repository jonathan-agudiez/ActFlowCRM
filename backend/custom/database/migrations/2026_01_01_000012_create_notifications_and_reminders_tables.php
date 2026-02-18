<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void
  {
    Schema::create('notifications', function (Blueprint $table) {
      $table->id();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

      $table->string('type')->default('info'); // task.due_soon, task.overdue, invoice.paid...
      $table->string('title');
      $table->text('body')->nullable();
      $table->string('severity')->default('info'); // info|warning|danger

      $table->string('link_type')->nullable(); // poa|task|invoice
      $table->unsignedBigInteger('link_id')->nullable();

      $table->timestampTz('read_at')->nullable();
      $table->timestamps();

      $table->index(['firm_id','user_id','read_at']);
      $table->index(['firm_id','type']);
    });

    Schema::create('task_reminders', function (Blueprint $table) {
      $table->id();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
      $table->string('kind'); // due_soon|overdue
      $table->date('sent_on')->index(); // dedupe per day
      $table->timestamps();
      $table->unique(['task_id','kind','sent_on']);
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('task_reminders');
    Schema::dropIfExists('notifications');
  }
};
