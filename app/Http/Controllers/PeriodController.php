<?php

namespace App\Http\Controllers;

use App\Models\Period;
use App\Models\PeriodTerm;
use App\Models\TermSetting;
use App\Models\CustomerGroup;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PeriodController extends Controller
{
    // -----------------------------------------------------
    // 1. مدیریت خود دوره‌ها (ثبت ماه و سال)
    // -----------------------------------------------------

    public function index()
    {
        // نمایش دوره‌ها به ترتیب جدیدترین ماه و سال
        $periods = Period::orderBy('year', 'desc')->orderBy('month', 'desc')->paginate(12);
        return view('periods.index', compact('periods'));
    }

    public function create()
    {
        return view('periods.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'min:1400', 'max:1499'],
            'status' => ['required', 'in:1,-1'],
        ]);

        // جلوگیری از ثبت دوره تکراری (مثلاً دو تا خرداد 1405)
        $exists = Period::where('month', $validated['month'])
            ->where('year', $validated['year'])
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'این دوره (ماه و سال) از قبل در سیستم ثبت شده است.');
        }

        Period::create($validated);

        return redirect()->route('periods.index')->with('success', 'دوره جدید با موفقیت ایجاد شد.');
    }

    // متدهای edit, update و destroy برای کوتاه شدن کد در اینجا آورده نشده‌اند
    // اما دقیقاً مشابه سایر کنترلرها پیاده‌سازی می‌شوند.

    // -----------------------------------------------------
    // 2. مدیریت داینامیک نرخ‌ها (قلب تپنده سیستم)
    // -----------------------------------------------------

    public function rates(Request $request, Period $period)
    {
        // 1. دریافت تمام گروه‌ها برای نمایش در تب‌ها (بر اساس اولویت)
        $groups = CustomerGroup::orderBy('priority')->get();

        // 2. پیدا کردن گروه انتخاب شده (اگر انتخاب نشده بود، اولین گروه را می‌آوریم)
        $selectedGroupId = $request->get('group_id', $groups->first()->id ?? null);

        // 3. دریافت تمام آیتم‌های فعال برای فرم (آبونمان، ترانزیت و...)
        $termSettings = TermSetting::where('status', TermSetting::ACTIVE_STATUS)->get();

        // 4. استخراج مقادیری که قبلاً برای این دوره و این گروه ثبت شده است
        // تا بتوانیم در فرم نمایش دهیم (پر کردن فیلدها برای ویرایش)
        $existingTerms = PeriodTerm::where('period_id', $period->id)
            ->where('customer_group_id', $selectedGroupId)
            ->pluck('value', 'term_setting_id')
            ->toArray();

        $previousPeriod = Period::where(function ($query) use ($period) {
            $query->where('year', '<', $period->year)
                ->orWhere(function ($query) use ($period) {
                    $query->where('year', $period->year)->where('month', '<', $period->month);
                });
        })->orderByDesc('year')->orderByDesc('month')->first();

        $previousTerms = $previousPeriod && $selectedGroupId !== null
            ? $previousPeriod->periodTerms()
                ->where('customer_group_id', $selectedGroupId)
                ->whereIn('term_setting_id', $termSettings->modelKeys())
                ->pluck('value', 'term_setting_id')
                ->all()
            : [];

        return view('periods.rates', compact(
            'period', 'groups', 'selectedGroupId', 'termSettings', 'existingTerms', 'previousPeriod', 'previousTerms'
        ));
    }

    public function storeRates(Request $request, Period $period)
    {
        $validated = $request->validate([
            'group_id' => 'required|exists:customer_groups,id',
            'terms' => 'nullable|array',
            // فقط اعداد (ریال یا ضرایب اعشاری) را قبول می‌کنیم
            'terms.*' => 'nullable|numeric'
        ]);

        $groupId = $validated['group_id'];

        // وقتی فرم ارسال می‌شود، در آرایه terms روی هر فیلد یک حلقه می‌زنیم
        if (!empty($validated['terms'])) {
            foreach ($validated['terms'] as $termSettingId => $value) {
                // اگر مقداری وارد نشده بود، رکوردی ثبت نمی‌کنیم
                if (is_null($value)) {
                    continue;
                }

                // با استفاده از updateOrInsert، اگر نرخ از قبل بوده آپدیت می‌شود، در غیر این صورت درج می‌شود
                PeriodTerm::updateOrInsert(
                    [
                        'period_id' => $period->id,
                        'customer_group_id' => $groupId,
                        'term_setting_id' => $termSettingId,
                    ],
                    [
                        'value' => $value,
                        'updated_at' => now(),
                    ]
                );
            }
        }

        return redirect()->route('periods.rates', ['period' => $period->id, 'group_id' => $groupId])
            ->with('success', 'نرخ‌های گروه انتخاب شده با موفقیت ذخیره شد.');
    }
}
