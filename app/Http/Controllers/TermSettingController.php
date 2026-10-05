<?php

namespace App\Http\Controllers;

use App\Models\TermSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TermSettingController extends Controller
{
    public function index()
    {
        $settings = TermSetting::orderBy('id', 'desc')->paginate(15);
        $statuses = TermSetting::STATUS_TITLE;

        return view('term-settings.index', compact('settings', 'statuses'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'key_name' => 'required|string|max:255|regex:/^[a-zA-Z0-9_]+$/|unique:term_settings,key_name',
            'status' => ['required', Rule::in([TermSetting::ACTIVE_STATUS, TermSetting::DEACTIVE_STATUS])],
        ], [
            'key_name.regex' => 'کلید سیستمی فقط می‌تواند شامل حروف انگلیسی، عدد و آندرلاین (_) باشد.',
            'key_name.unique' => 'این کلید سیستمی قبلاً در سیستم ثبت شده است.',
        ]);

        TermSetting::create($validated);

        return redirect()->route('term-settings.index')
            ->with('success', 'پارامتر جدید با موفقیت به دیکشنری سیستم افزوده شد.');
    }

    public function update(Request $request, TermSetting $termSetting)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'key_name' => 'required|string|max:255|regex:/^[a-zA-Z0-9_]+$/|unique:term_settings,key_name,' . $termSetting->id,
            'status' => ['required', Rule::in([TermSetting::ACTIVE_STATUS, TermSetting::DEACTIVE_STATUS])],
        ], [
            'key_name.regex' => 'کلید سیستمی فقط می‌تواند شامل حروف انگلیسی، عدد و آندرلاین (_) باشد.',
            'key_name.unique' => 'این کلید سیستمی برای آیتم دیگری ثبت شده است.',
        ]);

        $termSetting->update($validated);

        return redirect()->route('term-settings.index')
            ->with('success', 'پارامتر با موفقیت بروزرسانی شد.');
    }

    public function destroy(TermSetting $termSetting)
    {
        // بررسی وابستگی به مقادیر دوره‌ها قبل از حذف فیزیکی
        if ($termSetting->periodTerms()->exists()) {
            return back()->with('error', 'این پارامتر در دوره‌های قبلی مقداردهی شده و امکان حذف ندارد. می‌توانید وضعیت آن را به «غیرفعال» تغییر دهید.');
        }

        $termSetting->delete();

        return redirect()->route('term-settings.index')
            ->with('success', 'پارامتر مورد نظر حذف شد.');
    }
}
