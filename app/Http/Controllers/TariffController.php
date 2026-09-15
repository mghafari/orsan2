<?php

namespace App\Http\Controllers;

use App\Models\Tariff;
use Illuminate\Http\Request;

class TariffController extends Controller
{
    public function index()
    {
        $tariffs = Tariff::latest()->paginate(10);
        return view('tariffs.index', compact('tariffs'));
    }

    public function create()
    {
        return view('tariffs.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|unique:tariffs,code',
            'name' => 'required|string|max:255',
            'eca_coefficient' => 'nullable|numeric',
        ]);

        Tariff::create($validated);

        return redirect()->route('tariffs.index')
            ->with('success', 'تعرفه جدید با موفقیت ثبت شد.');
    }

    public function edit(Tariff $tariff)
    {
        return view('tariffs.edit', compact('tariff'));
    }

    public function update(Request $request, Tariff $tariff)
    {
        $validated = $request->validate([
            'code' => 'required|string|unique:tariffs,code,' . $tariff->id,
            'name' => 'required|string|max:255',
            'eca_coefficient' => 'nullable|numeric',
        ]);

        $tariff->update($validated);

        return redirect()->route('tariffs.index')
            ->with('success', 'تعرفه با موفقیت ویرایش شد.');
    }

    public function destroy(Tariff $tariff)
    {
        $tariff->delete();

        return redirect()->route('tariffs.index')
            ->with('success', 'تعرفه با موفقیت حذف شد.');
    }
}
