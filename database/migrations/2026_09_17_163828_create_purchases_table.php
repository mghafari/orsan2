<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();

            // اتصال به جدول مصارف (با حذف مصرف، خریدهای آن هم حذف می‌شوند)
            $table->foreignId('consumption_id')->constrained('consumptions')->cascadeOnDelete();

            // نوع خرید (۱=بورس، ۲=دوجانبه و ...)
            $table->tinyInteger('type');

            // مقادیر خرید کل و نرخ کل
            $table->decimal('all_usage', 15, 3)->default(0);
            $table->decimal('rate', 15, 2)->default(0);

            // مقادیر اوج‌بار (پیک)
            $table->decimal('peak_usage', 15, 3)->default(0);
            $table->decimal('peak_rate', 15, 2)->default(0);

            // مقادیر میان‌باری
            $table->decimal('mid_usage', 15, 3)->default(0);
            $table->decimal('mid_rate', 15, 2)->default(0);

            // مقادیر کم‌باری
            $table->decimal('low_usage', 15, 3)->default(0);
            $table->decimal('low_rate', 15, 2)->default(0);

            // مقادیر روز جمعه
            $table->decimal('friday_usage', 15, 3)->default(0);
            $table->decimal('friday_rate', 15, 2)->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
