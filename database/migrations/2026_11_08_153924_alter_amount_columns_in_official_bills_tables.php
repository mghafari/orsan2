<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ۱. افزایش سقف رقم در جدول اقلام رسمی
        Schema::table('official_bill_items', function (Blueprint $table) {
            $table->decimal('amount', 20, 2)->change();
        });

        // ۲. افزایش سقف رقم در جدول اصلی صورتحساب‌های رسمی
        Schema::table('official_bills', function (Blueprint $table) {
            if (Schema::hasColumn('official_bills', 'total_amount')) {
                $table->decimal('total_amount', 20, 2)->change();
            }
        });

        // ۳. بررسی و افزایش سقف ستون‌های مالی در جدول consumptions
        Schema::table('consumptions', function (Blueprint $table) {
            if (Schema::hasColumn('consumptions', 'debt')) {
                $table->decimal('debt', 20, 2)->change();
            }
            if (Schema::hasColumn('consumptions', 'adjustment')) {
                $table->decimal('adjustment', 20, 2)->change();
            }
            if (Schema::hasColumn('consumptions', 'transit_adjustment')) {
                $table->decimal('transit_adjustment', 20, 2)->change();
            }
        });
    }

    public function down(): void
    {
        //
    }
};
