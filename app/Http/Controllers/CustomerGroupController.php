<?php

namespace App\Http\Controllers;

use App\Models\CustomerGroup;
use Illuminate\Http\Request;

class CustomerGroupController extends Controller
{
    public function index()
    {
        // نمایش گروه‌ها به ترتیب اولویت
        $groups = CustomerGroup::orderBy('priority')->paginate(10);
        return view('customer-groups.index', compact('groups'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:customer_groups,name',
            'priority' => 'required|integer|min:0',
        ]);

        CustomerGroup::create($validated);

        return redirect()->route('customer-groups.index')
            ->with('success', 'گروه جدید با موفقیت ایجاد شد.');
    }

    public function update(Request $request, CustomerGroup $customerGroup)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:customer_groups,name,' . $customerGroup->id,
            'priority' => 'required|integer|min:0',
        ]);

        $customerGroup->update($validated);

        return redirect()->route('customer-groups.index')
            ->with('success', 'اطلاعات گروه با موفقیت بروزرسانی شد.');
    }

    public function destroy(CustomerGroup $customerGroup)
    {
        // بررسی اینکه آیا این گروه به مشترکی متصل است یا خیر (اختیاری برای امنیت بیشتر)
        if ($customerGroup->customers()->count() > 0) {
            return back()->with('error', 'امکان حذف این گروه وجود دارد زیرا به برخی کارخانه‌ها متصل است.');
        }

        $customerGroup->delete();

        return redirect()->route('customer-groups.index')
            ->with('success', 'گروه مورد نظر حذف شد.');
    }
}
