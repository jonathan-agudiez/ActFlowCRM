<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void
  {
    Schema::table('firms', function (Blueprint $table) {
      if (!Schema::hasColumn('firms', 'invoice_prefix')) {
        $table->string('invoice_prefix', 20)->default('INV')->after('address_line');
      }
      if (!Schema::hasColumn('firms', 'invoice_next_number')) {
        $table->unsignedInteger('invoice_next_number')->default(1)->after('invoice_prefix');
      }
      if (!Schema::hasColumn('firms', 'invoice_pad')) {
        $table->unsignedSmallInteger('invoice_pad')->default(5)->after('invoice_next_number');
      }
      if (!Schema::hasColumn('firms', 'invoice_yearly_reset')) {
        $table->boolean('invoice_yearly_reset')->default(true)->after('invoice_pad');
      }
      if (!Schema::hasColumn('firms', 'invoice_last_year')) {
        $table->unsignedSmallInteger('invoice_last_year')->nullable()->after('invoice_yearly_reset');
      }
    });
  }

  public function down(): void
  {
    Schema::table('firms', function (Blueprint $table) {
      foreach (['invoice_prefix','invoice_next_number','invoice_pad','invoice_yearly_reset','invoice_last_year'] as $col) {
        if (Schema::hasColumn('firms', $col)) {
          $table->dropColumn($col);
        }
      }
    });
  }
};
