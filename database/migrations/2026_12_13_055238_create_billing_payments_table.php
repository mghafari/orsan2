<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->enum('account_type', ['energy', 'transit', 'combined']);
            $table->enum('payment_method', ['cash_bank', 'commodity_offset', 'tax_office_collection'])->default('cash_bank');
            $table->date('payment_date'); // تاریخ فیش یا تاریخ احراز تبدیل تعهد کالا
            $table->date('effective_date'); // تاریخ مؤثر در محاسبه تعدیل
            $table->decimal('amount', 24, 4);
            $table->string('tracking_code')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'account_type', 'effective_date'], 'bp_cust_acc_eff_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_payments');
    }
};
