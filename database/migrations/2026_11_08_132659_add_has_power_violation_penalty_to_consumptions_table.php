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
        Schema::table('consumptions', function (Blueprint $table) {
            // پیش‌فرض true (1) است یعنی طبق روال عادی اگر مازاد بود محاسبه شود
            $table->boolean('apply_abuse_penalty')
                ->default(true)
                ->after('use_power')
                ->comment('اعمال جریمه تجاوز از قدرت در صورت مازاد بودن دیماند');
            //
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('consumptions', function (Blueprint $table) {
            //
        });
    }
};
