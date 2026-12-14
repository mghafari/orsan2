<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_ledger_entries', function (Blueprint $table) {
            $table->string('period_code', 30)->change();
        });

        Schema::table('adjustment_calculations', function (Blueprint $table) {
            $table->string('period_code', 30)->change();
        });
    }

    public function down(): void
    {
        Schema::table('billing_ledger_entries', function (Blueprint $table) {
            $table->string('period_code', 10)->change();
        });

        Schema::table('adjustment_calculations', function (Blueprint $table) {
            $table->string('period_code', 10)->change();
        });
    }
};
