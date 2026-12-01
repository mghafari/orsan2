<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('customer_user', 'assigned_by')) {
            Schema::table('customer_user', function (Blueprint $table) {
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Some installations already owned this column before this repair.
        // Preserve their assignment history on rollback.
    }
};
