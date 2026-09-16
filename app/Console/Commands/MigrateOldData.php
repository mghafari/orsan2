<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrateOldData extends Command
{
    // نام دستوری که در ترمینال اجرا خواهیم کرد
    protected $signature = 'data:migrate-old';

    protected $description = 'انتقال امن و هوشمند دیتا از دیتابیس قدیم (orsan) به ساختار جدید';

    public function handle()
    {
        $this->info('🚀 در حال شروع عملیات انتقال دیتا...');

        // -------------------------------------------------
        // مرحله اول: انتقال تنظیمات و کلیدها (Term Settings)
        // -------------------------------------------------
        $this->warn('1. در حال انتقال کلیدهای تنظیمات...');
        $settings = DB::table('orsan.term_settings')->get();
        foreach ($settings as $setting) {
            DB::table('term_settings')->updateOrInsert(
                ['id' => $setting->id], // حفظ ID برای جلوگیری از به هم ریختن روابط
                (array) $setting
            );
        }

        // -------------------------------------------------
        // مرحله دوم: تبدیل دسته‌بندی‌های قدیم به گروه‌های داینامیک جدید
        // -------------------------------------------------
        $this->warn('2. در حال ایجاد گروه‌های داینامیک مشترکین...');
        $types = DB::table('orsan.types')->get();
        foreach ($types as $type) {
            DB::table('customer_groups')->updateOrInsert(
                ['id' => $type->id],
                [
                    'name' => $type->name,
                    'priority' => 10, // اولویت پیش‌فرض
                    'created_at' => $type->created_at,
                    'updated_at' => $type->updated_at,
                ]
            );
        }

        // -------------------------------------------------
        // مرحله سوم: استخراج دوره‌های یکتا (بدون تکرار)
        // -------------------------------------------------
        $this->warn('3. در حال ایجاد دوره‌های زمانی مستقل...');
        $oldPeriods = DB::table('orsan.period_types')
            ->select('month', 'year')
            ->distinct()
            ->get();

        foreach ($oldPeriods as $period) {
            DB::table('periods')->updateOrInsert(
                ['month' => $period->month, 'year' => $period->year],
                ['status' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        // -------------------------------------------------
        // مرحله چهارم: انتقال مقادیر ریالی و ضرایب به معماری جدید
        // -------------------------------------------------
        $this->warn('4. در حال پردازش و انتقال بیش از 3200 رکورد مقادیر (لطفاً صبر کنید)...');

        // دریافت دیتا از قدیم با اتصال به ماه و سال
        $oldTypeTerms = DB::table('orsan.type_terms')
            ->join('orsan.period_types', 'orsan.type_terms.period_type_id', '=', 'orsan.period_types.id')
            ->select(
                'orsan.type_terms.*',
                'orsan.period_types.month',
                'orsan.period_types.year',
                'orsan.period_types.type_id'
            )
            ->get();

        // ایجاد نوار پیشرفت در ترمینال
        $bar = $this->output->createProgressBar(count($oldTypeTerms));
        $bar->start();

        foreach ($oldTypeTerms as $term) {
            // پیدا کردن ID دوره جدید بر اساس ماه و سال
            $newPeriod = DB::table('periods')
                ->where('month', $term->month)
                ->where('year', $term->year)
                ->first();

            if ($newPeriod) {
                DB::table('period_terms')->updateOrInsert([
                    'period_id' => $newPeriod->id,
                    'customer_group_id' => $term->type_id, // Type قبلی همان Group جدید است
                    'term_setting_id' => $term->term_id,
                ], [
                    'value' => $term->value,
                    'created_at' => $term->created_at,
                    'updated_at' => $term->updated_at,
                ]);
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info('✅ انتقال تمام دیتاها به معماری جدید با موفقیت انجام شد!');
    }
}
