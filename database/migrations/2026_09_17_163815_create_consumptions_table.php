<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consumptions', function (Blueprint $table) {
            $table->id();

            // روابط (ارتباط با مشترک، دوره زمانی و کاربر ثبت‌کننده)
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // مقادیر انرژی و دیماند (دقت 3 رقم اعشار برای پشتیبانی از ضرایب کنتور)
            $table->decimal('all_mid_use', 15, 3)->default(0);
            $table->decimal('all_pik_use', 15, 3)->default(0);
            $table->decimal('all_low_use', 15, 3)->default(0);
            $table->decimal('all_friday_use', 15, 3)->default(0);

            $table->decimal('reactive_use', 15, 3)->default(0);
            $table->decimal('contract_power', 15, 3)->default(0);
            $table->decimal('use_power', 15, 3)->default(0);

            // پارامترهای مالی (مبالغ ریالی معمولاً بدون اعشار یا با دقت صفر ذخیره می‌شوند)
            $table->decimal('debt', 15, 0)->default(0);
            $table->decimal('adjustment', 15, 0)->default(0);
            $table->boolean('adjustment_type')->default(false)->comment('0: عدم محاسبه در مالیات, 1: محاسبه در مالیات');

            // فیلدهای کنترلی
            $table->boolean('is_locked')->default(false)->comment('پس از صدور قبض این فیلد true می‌شود تا قابل ویرایش نباشد');

            $table->timestamps();
            $table->softDeletes(); // پشتیبانی از حذف نرم

            // قفل امنیتی دیتابیس: جلوگیری از ثبت دو فرم مصرف برای یک کارخانه در یک ماه
            $table->unique(['customer_id', 'period_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consumptions');
    }
};
