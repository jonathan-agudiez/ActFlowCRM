<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void
  {
    Schema::create('user_prefs', function (Blueprint $table) {
      $table->id();
      $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
      $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

      $table->boolean('email_task_due')->default(true);
      $table->boolean('email_task_overdue')->default(true);
      $table->boolean('email_invoice_paid')->default(false);

      $table->string('timezone')->default('UTC');

      $table->timestamps();
      $table->unique(['firm_id','user_id']);
    });

    Schema::table('invoices', function (Blueprint $table) {
      if (!Schema::hasColumn('invoices', 'due_on')) {
        $table->date('due_on')->nullable()->after('issued_on');
      }
      if (!Schema::hasColumn('invoices', 'client_name')) {
        $table->string('client_name')->nullable()->after('poa_id');
      }
      if (!Schema::hasColumn('invoices', 'client_email')) {
        $table->string('client_email')->nullable()->after('client_name');
      }
      if (!Schema::hasColumn('invoices', 'notes')) {
        $table->text('notes')->nullable();
      }
      if (!Schema::hasColumn('invoices', 'vat_rate')) {
        $table->decimal('vat_rate', 6, 3)->default(0);
      }
      if (!Schema::hasColumn('invoices', 'tax_amount')) {
        $table->decimal('tax_amount', 12, 2)->default(0);
      }
      if (!Schema::hasColumn('invoices', 'total_amount')) {
        $table->decimal('total_amount', 12, 2)->default(0);
      }
    });

    Schema::create('invoice_items', function (Blueprint $table) {
      $table->id();
      $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
      $table->string('description');
      $table->decimal('qty', 10, 2)->default(1);
      $table->decimal('unit_price', 12, 2)->default(0);
      $table->decimal('line_total', 12, 2)->default(0);
      $table->timestamps();
      $table->index(['invoice_id']);
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('invoice_items');
    Schema::table('invoices', function (Blueprint $table) {
      foreach (['due_on','client_name','client_email','notes','vat_rate','tax_amount','total_amount'] as $col) {
        if (Schema::hasColumn('invoices', $col)) {
          $table->dropColumn($col);
        }
      }
    });
    Schema::dropIfExists('user_prefs');
  }
};
