<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumptions', function (Blueprint $table) {
            $table->decimal('transit_adjustment', 18, 0)
                ->default(0)
                ->after('adjustment')
                ->comment('تعدیلات فاکتور رسمی ترانزیت برق (ریال)');
        });
    }

    public function down(): void
    {
        Schema::table('consumptions', function (Blueprint $table) {
            $table->dropColumn('transit_adjustment');
        });
    }
};
