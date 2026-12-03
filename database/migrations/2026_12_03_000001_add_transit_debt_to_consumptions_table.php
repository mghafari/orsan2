<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumptions', function (Blueprint $table) {
            $table->decimal('transit_debt', 20, 0)->default(0)->after('debt');
        });

        // Preserve the previous audit balance from each consumption's latest transit bill.
        $latestBills = DB::table('official_bills')
            ->selectRaw('MAX(id)')->where('bill_type', 'transit')->groupBy('consumption_id');
        $debts = DB::table('official_bill_items as items')
            ->join('official_bills as bills', 'bills.id', '=', 'items.official_bill_id')
            ->whereIn('bills.id', $latestBills)
            ->whereIn('items.key_name', ['transit_debt', 'debt', 'previous_debt']);

        DB::table('consumptions')
            ->whereIn('id', (clone $debts)->select('bills.consumption_id'))
            ->update(['transit_debt' => $debts->select('items.amount')
                ->whereColumn('bills.consumption_id', 'consumptions.id')
                ->orderByRaw("CASE items.key_name WHEN 'transit_debt' THEN 0 WHEN 'debt' THEN 1 ELSE 2 END")
                ->orderByDesc('items.id')->limit(1)]);
    }

    public function down(): void
    {
        Schema::table('consumptions', function (Blueprint $table) {
            $table->dropColumn('transit_debt');
        });
    }
};
