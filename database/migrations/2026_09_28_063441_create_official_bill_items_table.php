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
        Schema::create('official_bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('official_bill_id')->constrained('official_bills')->cascadeOnDelete();

            $table->string('key_name')->index()->comment('شناسه سیستمی برای تطبیق خودکار');
            $table->string('title')->comment('عنوان فارسی قلم مندرج در قبض');
            $table->string('category', 50)->default('financial_cost')->comment('دسته‌بندی قلم');
            $table->decimal('amount', 15, 3)->default(0)->comment('مقدار عددی قلم (ریال یا کیلووات‌ساعت)');
            $table->string('unit', 20)->default('rial')->comment('واحد سنجش: rial, kwh, kw, percent');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('official_bill_items');
    }
};
