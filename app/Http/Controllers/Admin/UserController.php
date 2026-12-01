<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\UserManagement\CustomerAssignmentInterface;
use App\Contracts\UserManagement\PackageSubscriptionInterface;
use App\Exceptions\UserManagement\CustomerQuotaExceededException;
use App\Exceptions\UserManagement\NoActivePackageException;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Hekmatinasser\Verta\Verta;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use App\Services\Auth\OtpAuthService;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(
        private readonly PackageSubscriptionInterface $packageService,
        private readonly OtpAuthService $otpService,
        private readonly CustomerAssignmentInterface $assignmentService
    ) {}

    public function index()
    {
        Gate::authorize('users.manage');

        $users = User::with(['roles', 'activePackage.package'])
            ->withCount('customers')
            ->latest()
            ->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        Gate::authorize('users.manage');

        $roles     = Role::all();
        $packages  = Package::active()->get();
        $customers = Customer::orderBy('name')->get();

        return view('admin.users.form', compact('roles', 'packages', 'customers'));
    }

    public function store(Request $request)
    {
        Gate::authorize('users.manage');

        if (is_string($request->input('mobile'))) {
            $request->merge(['mobile' => $this->otpService->normalizeMobile($request->input('mobile'))]);
        }

        $this->preparePackageStartDate($request);

        $data = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'email'          => ['required', 'email', 'unique:users,email'],
            'mobile'         => ['required', 'string', 'regex:/^09[0-9]{9}$/', Rule::unique('users', 'mobile')],
            'role_id'        => ['required', 'exists:roles,id'],
            'is_active'      => ['boolean'],
            'package_id'     => ['nullable', 'exists:packages,id'],
            'starts_at'      => ['nullable', 'date'],
            'customer_ids'   => ['nullable', 'array'],
            'customer_ids.*' => ['exists:customers,id'],
        ]);

        try {
            DB::transaction(function () use ($request, $data) {
                $user = User::create([
                    'name'      => $data['name'],
                    'email'     => $data['email'],
                    'mobile'    => $data['mobile'],
                    'is_active' => $request->boolean('is_active'),
                ]);

                $role = Role::findOrFail($data['role_id']);
                $user->syncRoles([$role]);

                if (!empty($data['package_id'])) {
                    $package  = Package::findOrFail($data['package_id']);
                    $startsAt = !empty($data['starts_at']) ? Carbon::parse($data['starts_at']) : now();
                    $this->packageService->assignPackage($user, $package, $startsAt, $request->user());
                }

                if (!empty($data['customer_ids'])) {
                    $this->assignmentService->syncUserCustomers($user, $data['customer_ids'], $request->user());
                }
            });
        } catch (NoActivePackageException|CustomerQuotaExceededException $e) {
            return back()->withInput()->withErrors(['customer_ids' => $e->getMessage()]);
        }

        return redirect()->route('admin.users.index')->with('success', 'کاربر جدید با موفقیت ایجاد شد.');
    }

    public function edit(User $user)
    {
        Gate::authorize('users.manage');

        $user->load(['roles', 'activePackage.package', 'customers', 'packages.package']);
        $roles     = Role::all();
        $packages  = Package::active()->get();
        $customers = Customer::orderBy('name')->get();

        return view('admin.users.form', compact('user', 'roles', 'packages', 'customers'));
    }

    public function update(Request $request, User $user)
    {
        Gate::authorize('users.manage');

        if (is_string($request->input('mobile'))) {
            $request->merge(['mobile' => $this->otpService->normalizeMobile($request->input('mobile'))]);
        }

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'mobile'    => ['required', 'string', 'regex:/^09[0-9]{9}$/', Rule::unique('users', 'mobile')->ignore($user)],
            'role_id'   => ['required', 'exists:roles,id'],
            'is_active' => ['boolean'],
        ]);

        $payload = [
            'name'      => $data['name'],
            'email'     => $data['email'],
            'mobile'    => $data['mobile'],
            'is_active' => $request->boolean('is_active'),
        ];

        $user->update($payload);

        $role = Role::findOrFail($data['role_id']);
        $user->syncRoles([$role]);

        return redirect()->route('admin.users.index')->with('success', 'اطلاعات کاربر به‌روزرسانی شد.');
    }

    private function preparePackageStartDate(Request $request): void
    {
        if (!$request->has('starts_at_jalali')) {
            return;
        }

        $input = $request->input('starts_at_jalali');
        if ($input === null || $input === '') {
            $request->merge(['starts_at' => null]);
            return;
        }

        $date = is_string($input) ? $this->otpService->toEnglishDigits(trim($input)) : '';
        if (!preg_match('~^([1-9][0-9]{3})/([0-9]{1,2})/([0-9]{1,2})$~D', $date, $parts)
            || !Verta::isValidDate((int) $parts[1], (int) $parts[2], (int) $parts[3])) {
            throw ValidationException::withMessages([
                'starts_at_jalali' => 'تاریخ شروع پکیج را به‌صورت شمسی و با قالب سال/ماه/روز وارد کنید.',
            ]);
        }

        $gregorian = Verta::jalaliToGregorian((int) $parts[1], (int) $parts[2], (int) $parts[3]);
        $request->merge(['starts_at' => sprintf('%04d-%02d-%02d', ...$gregorian)]);
    }

    public function assignPackage(Request $request, User $user)
    {
        Gate::authorize('packages.manage');

        $this->preparePackageStartDate($request);

        $data = $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'starts_at'  => ['required', 'date'],
            'notes'      => ['nullable', 'string', 'max:500'],
        ]);

        $package = Package::findOrFail($data['package_id']);
        $this->packageService->assignPackage(
            $user,
            $package,
            Carbon::parse($data['starts_at']),
            $request->user(),
            $data['notes'] ?? null
        );

        return back()->with('success', "پکیج «{$package->name}» برای کاربر «{$user->name}» فعال شد.");
    }

    public function syncCustomers(Request $request, User $user)
    {
        Gate::authorize('users.manage');

        $data = $request->validate([
            'customer_ids'   => ['nullable', 'array'],
            'customer_ids.*' => ['exists:customers,id'],
        ]);

        try {
            $this->assignmentService->syncUserCustomers(
                $user,
                $data['customer_ids'] ?? [],
                $request->user()
            );

            return back()->with('success', "مشترکین زیرمجموعه کاربر «{$user->name}» با موفقیت به‌روزرسانی شد.");
        } catch (NoActivePackageException|CustomerQuotaExceededException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(User $user)
    {
        Gate::authorize('users.manage');

        if ($user->id === auth()->id()) {
            return back()->with('error', 'امکان حذف حساب کاربری خودتان وجود ندارد.');
        }

        $user->delete();
        return back()->with('success', 'کاربر حذف شد.');
    }
}
