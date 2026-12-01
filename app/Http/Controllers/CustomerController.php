<?php

namespace App\Http\Controllers;

use App\Contracts\UserManagement\CustomerAssignmentInterface;
use App\Exceptions\UserManagement\CustomerQuotaExceededException;
use App\Exceptions\UserManagement\NoActivePackageException;
use App\Models\Customer;
use App\Models\CustomerGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerAssignmentInterface $assignmentService
    ) {}

    public function index(Request $request)
    {
        $query = Customer::with('groups')->latest();

        // فیلتر جستجوی متنی
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('bill_identifier', 'like', "%{$search}%");
            });
        }

        // فیلتر سطح ولتاژ
        if ($request->filled('voltage_level')) {
            $query->where('voltage_level', $request->voltage_level);
        }

        // فیلتر بر اساس ساختار صورتحساب (۱: مجزا، ۲: واحد تجمیعی)
        if ($request->filled('billing_structure_type')) {
            $query->where('billing_structure_type', $request->billing_structure_type);
        }

        // فیلتر بر اساس گروه انتخابی از منوی کشویی
        if ($request->filled('group_id')) {
            $query->whereHas('groups', function ($q) use ($request) {
                $q->where('customer_groups.id', $request->group_id);
            });
        }

        $customers = $query->paginate(10)->withQueryString();

        // ارسال گروه‌ها به ویو برای ساخت منوی کشویی
        $groups = CustomerGroup::orderBy('priority')->get();

        return view('customers.index', compact('customers', 'groups'));
    }

    public function create(Request $request)
    {
        $user = $request->user();

        // جلوگیری از ورود به فرم در صورتی که ظرفیت پکیج کاربر تکمیل شده باشد
        if ($user && !$user->isSuperAdmin()) {
            $nextCount = $user->customers()->count() + 1;
            if (!$this->assignmentService->canAssignCount($user, $nextCount)) {
                return redirect()->route('customers.index')
                    ->with('error', 'پکیج فعال ندارید یا سقف مجاز تعداد مشترکین زیرمجموعه پکیج شما تکمیل شده است.');
            }
        }

        $groups = CustomerGroup::orderBy('priority')->get();
        return view('customers.create', compact('groups'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'                   => 'required|string|max:255',
            'billing_structure_type' => 'required|in:1,2',
            'address'                => 'nullable|string',
            'contracted_demand'      => 'nullable|numeric|min:0',
            'voltage_level'          => 'nullable|in:فوق توزیع,متوسط,ضعیف',
            'meter_number'           => 'nullable|string|max:100',
            'bill_identifier'        => 'nullable|string|max:100',
            'payment_identifier'     => 'nullable|string|max:100',
            'group_ids'              => 'nullable|array',
            'group_ids.*'            => 'exists:customer_groups,id',
        ], [
            'name.required'                   => 'درج نام مشترک الزامی است.',
            'billing_structure_type.required' => 'انتخاب ساختار پیش‌فرض صدور صورتحساب الزامی است.',
            'billing_structure_type.in'       => 'ساختار صدور صورتحساب انتخاب‌شده نامعتبر است.',
        ]);

        $user = $request->user();

        try {
            DB::transaction(function () use ($validated, $request, $user) {
                $customer = Customer::create($validated);

                // اتصال گروه‌های انتخاب شده به مشترک
                if ($request->has('group_ids')) {
                    $customer->groups()->sync($request->group_ids);
                }

                // افزودن خودکار مشترک جدید به زیرمجموعه کاربر مدیر (یا سایر کاربران غیر مدیر ارشد)
                if ($user && !$user->isSuperAdmin()) {
                    $this->assignmentService->attachCustomer($user, $customer->id, $user);
                }
            });
        } catch (NoActivePackageException|CustomerQuotaExceededException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->route('customers.index')
            ->with('success', 'مشترک جدید با موفقیت ثبت شد و به فهرست مشترکین شما اضافه گردید.');
    }

    public function edit(Customer $customer)
    {
        $groups = CustomerGroup::orderBy('priority')->get();
        return view('customers.edit', compact('customer', 'groups'));
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'name'                   => 'required|string|max:255',
            'billing_structure_type' => 'required|in:1,2',
            'address'                => 'nullable|string',
            'contracted_demand'      => 'nullable|numeric|min:0',
            'voltage_level'          => 'nullable|in:فوق توزیع,متوسط,ضعیف',
            'meter_number'           => 'nullable|string|max:100',
            'bill_identifier'        => 'nullable|string|max:100',
            'payment_identifier'     => 'nullable|string|max:100',
            'group_ids'              => 'nullable|array',
            'group_ids.*'            => 'exists:customer_groups,id',
        ], [
            'name.required'                   => 'درج نام مشترک الزامی است.',
            'billing_structure_type.required' => 'انتخاب ساختار پیش‌فرض صدور صورتحساب الزامی است.',
            'billing_structure_type.in'       => 'ساختار صدور صورتحساب انتخاب‌شده نامعتبر است.',
        ]);

        $customer->update($validated);

        // بروزرسانی گروه‌های متصل به مشترک
        $customer->groups()->sync($request->group_ids ?? []);

        return redirect()->route('customers.index')
            ->with('success', 'اطلاعات مشترک با موفقیت بروزرسانی شد.');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();
        return redirect()->route('customers.index')
            ->with('success', 'مشترک مورد نظر حذف شد.');
    }

    /**
     * واکشی دوره‌های دارای مصرف برای مشترک مشخص‌شده (AJAX)
     */
    public function consumptionPeriods(Customer $customer)
    {
        $consumptions = $customer->consumptions()
            ->with('period')
            ->orderByDesc('id')
            ->get();

        $data = $consumptions->map(function ($consumption) {
            $period = $consumption->period;
            if (!$period) {
                return null;
            }

            $monthTitle = $period->month_name
                ?? (\App\Models\PeriodType::MONTH_TITLE[$period->month] ?? $period->month);

            return [
                'value' => $period->id,
                'title' => "دوره {$monthTitle} {$period->year}",
            ];
        })
            ->filter()
            ->unique('value')
            ->values();

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }
}
