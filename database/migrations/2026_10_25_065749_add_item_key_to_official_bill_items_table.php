<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('official_bill_items', function (Blueprint $table) {
            $table->string('item_key', 50)->nullable()->after('official_bill_id');
        });
    }

    public function down(): void
    {
        Schema::table('official_bill_items', function (Blueprint $table) {
            $table->dropColumn('item_key');
        });
    }
};
