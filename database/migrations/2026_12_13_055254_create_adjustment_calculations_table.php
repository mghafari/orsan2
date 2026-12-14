<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adjustment_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->enum('account_type', ['energy', 'transit']);
            $table->string('period_code', 10);
            $table->date('period_start_date');
            $table->date('period_end_date');
            $table->unsignedInteger('divisor_used');

            // نتایج تعدیل دوره جاری
            $table->decimal('calculated_adjustment', 20, 0); // مبلغ تعدیل دوره (Q) گرد شده به ریال
            $table->decimal('adjustment_duties', 20, 0)->default(0); // عوارض ۱۰٪ تعدیل
            $table->decimal('adjustment_vat', 20, 0)->default(0); // مالیات ۱۰٪ تعدیل

            // مغایرت‌گیری با قبض رسمی
            $table->decimal('official_bill_adjustment', 20, 0)->nullable();
            $table->decimal('discrepancy_amount', 20, 0)->nullable();

            // وضعیت بدهی انتقالی برای صورتحساب بعدی
            $table->decimal('next_bill_overdue_eligible', 24, 4); // L دوره بعد
            $table->decimal('next_bill_unmatured_eligible', 24, 4); // O دوره جاری
            $table->decimal('next_bill_non_eligible', 24, 4); // مانده غیرمشمول + تعدیل جدید و مالیاتش
            $table->decimal('next_bill_total_carried_forward', 20, 0); // جمع بدهی انتقالی به قبض بعدی

            $table->json('calculation_steps'); // ریز ضرب و تقسیم بازه‌ها
            $table->timestamps();

            $table->unique(['customer_id', 'account_type', 'period_code'], 'adj_calc_cust_acc_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adjustment_calculations');
    }
};
