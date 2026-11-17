<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // 1: دو قبض مجزا (انرژی + ترانزیت) | 2: قبض واحد تجمیعی
            $table->tinyInteger('billing_structure_type')
                ->default(1)
                ->after('contracted_demand')
                ->comment('ساختار پیش‌فرض صورتحساب مشترک: 1=مجزا، 2=واحد');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('billing_structure_type');
        });
    }
};
