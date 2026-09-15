<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->comment('کد تعرفه');
            $table->string('name')->comment('نام تعرفه');

            // ضریب ECA (معمولاً اعشاری است، بنابراین از decimal استفاده می‌کنیم)
            $table->decimal('eca_coefficient', 10, 4)->nullable()->comment('ضریب ECA');

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('tariffs');
    }
};
