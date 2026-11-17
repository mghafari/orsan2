<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up()
{
Schema::table('consumptions', function (Blueprint $table) {
// ۱: دو قبض مجزا (انرژی + ترانزیت)، ۲: قبض واحد تجمیعی
$table->tinyInteger('billing_structure_type')->default(1)->after('period_id')
->comment('1: دو قبض مجزا انرژی و ترانزیت, 2: قبض واحد تجمیعی');
});
}

public function down()
{
Schema::table('consumptions', function (Blueprint $table) {
$table->dropColumn('billing_structure_type');
});
}
};
