<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('adjustment_rules');

        Schema::create('adjustment_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->enum('regime_type', ['clause_9', 'budget_penalty'])->default('clause_9'); // بند ۹ تعرفه‌ها یا وجه التزام بودجه
            $table->unsignedInteger('divisor')->default(800); // 800 برای ۱۴۰۵، 900 برای ۱۴۰۴، 1622 برای وجه التزام
            $table->boolean('is_taxable')->default(true); // در بند ۹ مشمول ۱۰٪ مالیات و ۱۰٪ عوارض است
            $table->unsignedTinyInteger('grace_months')->default(0); // 0 برای بند ۹، 2 ماه برای وجه التزام بودجه
            $table->unsignedTinyInteger('end_of_period_cutoff_days')->default(1); // روز برش ثبت واریزی پایان ماه
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'effective_from'], 'adj_rules_cust_eff_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adjustment_rules');
    }
};
