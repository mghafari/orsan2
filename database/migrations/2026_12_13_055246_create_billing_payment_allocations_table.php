<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_payment_id')->constrained('billing_payments')->cascadeOnDelete();
            $table->foreignId('billing_ledger_entry_id')->constrained('billing_ledger_entries')->cascadeOnDelete();
            $table->decimal('allocated_to_eligible', 24, 4);
            $table->decimal('allocated_to_non_eligible', 24, 4);
            $table->decimal('allocation_ratio', 18, 12); // ضریب تسهیم نسبی (alpha)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_payment_allocations');
    }
};
