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
        Schema::create('official_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumption_id')->constrained('consumptions')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('period_id')->constrained('periods')->cascadeOnDelete();

            $table->string('bill_serial')->nullable()->comment('شناسه / سریال صورتحساب');
            $table->string('file_path')->nullable()->comment('مسیر فایل اسکن یا PDF');
            $table->decimal('total_amount', 15, 0)->default(0)->comment('مبلغ کل قابل پرداخت صورتحساب (ریال)');
            $table->json('raw_ai_payload')->nullable()->comment('پاسخ خام دریافتی از هوش مصنوعی');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('official_bills');
    }
};
