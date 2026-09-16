<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. ابتدا ستون tariff_id و کلید خارجی آن را از جدول مشترکین حذف می‌کنیم
        if (Schema::hasColumn('customers', 'tariff_id')) {
            Schema::table('customers', function (Blueprint $table) {
                // اگر کلید خارجی روی این ستون تعریف کرده بودی، اول آن را حذف می‌کنیم
                $table->dropForeign(['tariff_id']);
                $table->dropColumn('tariff_id');
            });
        }

        // 2. حالا خود جدول تعرفه‌ها را پاک می‌کنیم
        Schema::dropIfExists('tariffs');
    }

    public function down(): void
    {
        // از آنجا که این یک عملیات پاکسازی است، متد down را خالی می‌گذاریم
        // یا می‌توانی ساختار اولیه را اینجا برگردانی (اختیاری)
    }
};
