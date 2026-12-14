<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('adjustment_rules', function (Blueprint $table) {
            // اختیاری کردن customer_id برای امکان ثبت ضریب پایه برای کل مشترکین در یک دوره
            $table->dropForeign(['customer_id']);
            $table->unsignedBigInteger('customer_id')->nullable()->change();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();

            // اتصال مستقیم به دوره صورتحساب
            $table->unsignedBigInteger('period_id')->nullable()->after('customer_id')->index();
            $table->string('period_code', 30)->nullable()->after('period_id')->index();

            // اختیاری کردن بازه تاریخی (چون مبنا کد/شناسه دوره است)
            $table->date('effective_from')->nullable()->change();

            $table->unique(['customer_id', 'period_code'], 'adj_rules_cust_period_unique');
        });
    }

    public function down(): void
    {
        Schema::table('adjustment_rules', function (Blueprint $table) {
            $table->dropUnique('adj_rules_cust_period_unique');
            $table->dropColumn(['period_id', 'period_code']);
        });
    }
};
