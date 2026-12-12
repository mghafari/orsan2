<?php

use App\Models\Permission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Permission::firstOrCreate(['name' => 'login_attempts.view', 'guard_name' => 'web'], [
            'group' => 'admin',
            'group_title' => 'مدیریت کاربران',
            'title' => 'گزارش ورود کاربران (ویژه مدیر ارشد)',
        ]);
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('mobile', 32)->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->string('stage', 10);
            $table->boolean('successful');
            $table->dateTime('attempted_at')->index();
            $table->index(['user_id', 'attempted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
        Permission::where('name', 'login_attempts.view')->where('guard_name', 'web')->first()?->delete();
    }
};
