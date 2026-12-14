<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->unsignedBigInteger('official_bill_id')->nullable()->index();
            $table->enum('account_type', ['energy', 'transit']); // تفکیک مستقل حساب انرژی و ترانزیت
            $table->string('period_code', 10); // مثال: 1405/03
            $table->date('period_start_date');
            $table->date('period_end_date');
            $table->date('issue_date');
            $table->date('due_date'); // مهلت پرداخت
            $table->date('eligible_from_date'); // فردای مهلت پرداخت (شروع شمول تعدیل)

            // مبالغ اولیه (ریال با دقت ۴ رقم اعشار)
            $table->decimal('initial_eligible_amount', 24, 4); // بهای برق دوره + اصل ماده ۳ - بستانکاری خارج بازار
            $table->decimal('initial_non_eligible_amount', 24, 4); // مالیات + عوارض + تعدیل دوره + جریمه ماده ۲۶

            // مانده‌های جاری پس از اعمال پرداخت‌ها به روش تسهیم نسبی
            $table->decimal('remaining_eligible_amount', 24, 4);
            $table->decimal('remaining_non_eligible_amount', 24, 4);

            $table->enum('status', ['open', 'partially_paid', 'settled'])->default('open');
            $table->timestamps();

            $table->index(['customer_id', 'account_type', 'status'], 'ble_cust_acc_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_ledger_entries');
    }
};
