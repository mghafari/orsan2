<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PackageController extends Controller
{
    public function index()
    {
        Gate::authorize('packages.manage');

        $packages = Package::withCount(['subscriptions as active_users_count' => function ($q) {
            $q->where('status', 'active')->where('expires_at', '>=', now());
        }])->latest()->get();

        return view('admin.packages.index', compact('packages'));
    }

    public function store(Request $request)
    {
        Gate::authorize('packages.manage');

        $data = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'code'          => ['required', 'string', 'max:50', 'unique:packages,code'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'max_customers' => ['nullable', 'integer', 'min:1'],
            'description'   => ['nullable', 'string'],
            'is_active'     => ['boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        Package::create($data);

        return back()->with('success', 'پکیج نرم‌افزاری جدید ثبت شد.');
    }

    public function update(Request $request, Package $package)
    {
        Gate::authorize('packages.manage');

        $data = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'code'          => ['required', 'string', 'max:50', Rule::unique('packages', 'code')->ignore($package->id)],
            'duration_days' => ['required', 'integer', 'min:1'],
            'max_customers' => ['nullable', 'integer', 'min:1'],
            'description'   => ['nullable', 'string'],
            'is_active'     => ['boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $package->update($data);

        return back()->with('success', 'پکیج به‌روزرسانی شد.');
    }

    public function destroy(Package $package)
    {
        Gate::authorize('packages.manage');

        if ($package->subscriptions()->exists()) {
            return back()->with('error', 'این پکیج دارای سابقه تخصیص به کاربران است و قابل حذف نیست؛ می‌توانید آن را غیرفعال کنید.');
        }

        $package->delete();
        return back()->with('success', 'پکیج حذف شد.');
    }
}
