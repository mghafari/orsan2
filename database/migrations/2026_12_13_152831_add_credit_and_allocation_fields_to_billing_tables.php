<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_ledger_entries', function (Blueprint $table) {
            $table->string('entry_type', 30)->default('invoice')->after('account_type'); // invoice | opening_balance | credit_adjustment
            $table->string('status', 20)->default('open')->change(); // open | partially_paid | settled | credit
            $table->text('description')->nullable()->after('status');
        });

        Schema::table('billing_payments', function (Blueprint $table) {
            $table->string('allocation_mode', 25)->default('pro_rata')->after('payment_method'); // pro_rata | direct_eligible
        });
    }

    public function down(): void
    {
        Schema::table('billing_ledger_entries', function (Blueprint $table) {
            $table->dropColumn(['entry_type', 'description']);
        });

        Schema::table('billing_payments', function (Blueprint $table) {
            $table->dropColumn('allocation_mode');
        });
    }
};
