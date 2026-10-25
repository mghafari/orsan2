<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumptions', function (Blueprint $table) {
            // ذخیره مسیر فایل‌های صورتحساب رسمی
            $table->string('energy_bill_file')->nullable()->after('adjustment_type')->comment('مسیر فایل صورتحساب انرژی');
            $table->string('transit_bill_file')->nullable()->after('energy_bill_file')->comment('مسیر فایل صورتحساب ترانزیت');

            // ذخیره ارقام مالی رسمی استخراج‌شده توسط هوش مصنوعی
            $table->json('official_bill_data')->nullable()->after('transit_bill_file')->comment('مبالغ مالی رسمی صورتحساب انرژی و ترانزیت');
        });
    }

    public function down(): void
    {
        Schema::table('consumptions', function (Blueprint $table) {
            $table->dropColumn(['energy_bill_file', 'transit_bill_file', 'official_bill_data']);
        });
    }
};
