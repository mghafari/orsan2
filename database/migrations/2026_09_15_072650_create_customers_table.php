<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('address')->nullable();

            // تغییر از type_id به tariff_id (متصل به جدول تعرفه‌ها)
            $table->foreignId('tariff_id')->nullable()->constrained('tariffs')->nullOnDelete();

            $table->decimal('contracted_demand', 10, 2)->nullable()->comment('قدرت قراردادی');
            $table->enum('voltage_level', ['فوق توزیع', 'متوسط', 'ضعیف'])->nullable()->comment('سطح ولتاژ');
            $table->string('meter_number')->nullable()->comment('شماره بدنه کنتور');
            $table->string('bill_identifier')->nullable()->comment('شناسه قبض');
            $table->string('payment_identifier')->nullable()->comment('شناسه پرداخت');

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('customers');
    }
};
