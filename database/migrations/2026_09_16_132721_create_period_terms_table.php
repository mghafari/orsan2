<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('period_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_setting_id')->constrained()->cascadeOnDelete();

            // استفاده از 15 رقم کل و 4 رقم اعشار برای دقت بالا در مبالغ ریالی و ضرایب
            $table->decimal('value', 15, 4);
            $table->timestamps();

            // ترکیب این سه فیلد همیشه باید یکتا باشد
            $table->unique(['period_id', 'customer_group_id', 'term_setting_id'], 'period_group_term_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('period_terms');
    }
};
