<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ۱. افزودن ستون‌های فارسی به roles
        if (Schema::hasTable('roles') && !Schema::hasColumn('roles', 'title')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->string('title')->after('name');
                $table->string('description')->nullable()->after('title');
                $table->boolean('is_system')->default(true)->after('description');
            });
        }

        // ۲. افزودن ستون‌های دسته‌بندی به permissions
        if (Schema::hasTable('permissions') && !Schema::hasColumn('permissions', 'group')) {
            Schema::table('permissions', function (Blueprint $table) {
                $table->string('group')->after('name');
                $table->string('group_title')->after('group');
                $table->string('title')->after('group_title');
            });
        }

        // ۳. افزودن وضعیت فعال/غیرفعال به جدول users (سازگار با ورود OTP)
        if (!Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $afterColumn = Schema::hasColumn('users', 'sms_code') ? 'sms_code' : 'email';
                $table->boolean('is_active')->default(true)->after($afterColumn);
            });
        }

        // ۴. جدول پکیج‌های نرم‌افزاری
        if (!Schema::hasTable('packages')) {
            Schema::create('packages', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('code')->unique();
                $table->text('description')->nullable();
                $table->unsignedInteger('duration_days');
                $table->unsignedInteger('max_customers')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // ۵. جدول اشتراک و پکیج فعال کاربران
        if (!Schema::hasTable('user_packages')) {
            Schema::create('user_packages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('package_id')->constrained()->restrictOnDelete();
                $table->dateTime('starts_at');
                $table->dateTime('expires_at');
                $table->unsignedInteger('max_customers_snapshot')->nullable();
                $table->enum('status', ['active', 'expired', 'revoked'])->default('active');
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status', 'expires_at']);
            });
        }

        // ۶. جدول رابط چندبه‌چند کاربر و مشترک صنعتی
        if (!Schema::hasTable('customer_user')) {
            Schema::create('customer_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['user_id', 'customer_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_user');
        Schema::dropIfExists('user_packages');
        Schema::dropIfExists('packages');

        if (Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }

        if (Schema::hasTable('permissions')) {
            Schema::table('permissions', function (Blueprint $table) {
                $cols = array_filter(['group', 'group_title', 'title'], fn ($c) => Schema::hasColumn('permissions', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('roles')) {
            Schema::table('roles', function (Blueprint $table) {
                $cols = array_filter(['title', 'description', 'is_system'], fn ($c) => Schema::hasColumn('roles', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
