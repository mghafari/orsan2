<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Tariff;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index()
    {
        // لود کردن مشترکین به همراه نام تعرفه متصل به آن‌ها (Eager Loading)
        $customers = Customer::with('tariff')->latest()->paginate(10);
        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        $tariffs = Tariff::all();
        return view('customers.create', compact('tariffs'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'tariff_id' => 'nullable|exists:tariffs,id',
            'contracted_demand' => 'nullable|numeric|min:0',
            'voltage_level' => 'nullable|in:فوق توزیع,متوسط,ضعیف',
            'meter_number' => 'nullable|string|max:100',
            'bill_identifier' => 'nullable|string|max:100',
            'payment_identifier' => 'nullable|string|max:100',
        ]);

        Customer::create($validated);

        return redirect()->route('customers.index')
            ->with('success', 'مشترک جدید با موفقیت ثبت شد.');
    }

    public function edit(Customer $customer)
    {
        $tariffs = Tariff::all();
        return view('customers.edit', compact('customer', 'tariffs'));
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'tariff_id' => 'nullable|exists:tariffs,id',
            'contracted_demand' => 'nullable|numeric|min:0',
            'voltage_level' => 'nullable|in:فوق توزیع,متوسط,ضعیف',
            'meter_number' => 'nullable|string|max:100',
            'bill_identifier' => 'nullable|string|max:100',
            'payment_identifier' => 'nullable|string|max:100',
        ]);

        $customer->update($validated);

        return redirect()->route('customers.index')
            ->with('success', 'اطلاعات مشترک با موفقیت بروزرسانی شد.');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'مشترک مورد نظر حذف شد.');
    }
}
