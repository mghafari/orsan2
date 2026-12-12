<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('consumption_extra_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumption_id')->constrained()->cascadeOnDelete();
            $table->string('bill_type', 10);
            $table->string('title');
            $table->bigInteger('amount');
            $table->string('source_key', 32)->nullable();
            $table->timestamps();
            $table->unique(['consumption_id', 'bill_type', 'source_key'], 'extra_bill_source_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consumption_extra_items');
    }
};
