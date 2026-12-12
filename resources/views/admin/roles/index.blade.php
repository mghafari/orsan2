@extends('layouts.master')
@section('title', 'مدیریت سطوح دسترسی نقش‌ها')

@section('content')
    <div class="container-fluid py-3" dir="rtl">
        <div class="mb-3">
            <h5 class="fw-bold mb-1" style="color: #143d2b;">
                <i class="ri-shield-keyhole-line me-1"></i> تنظیم داینامیک سطح دسترسی نقش‌های کاربری
            </h5>
            <p class="text-muted fs-12 mb-0">مجوزهای هر نقش را تیک بزنید و ذخیره کنید. نقش مدیر ارشد به صورت خودکار به تمام بخش‌ها دسترسی کامل دارد.</p>
        </div>

        <div class="row g-3">
            @foreach($roles as $role)
                @php $rolePermIds = $role->permissions->pluck('id')->all(); @endphp
                <div class="col-xl-4 col-md-6">
                    <div class="card custom-card shadow-sm border-0 h-100" style="border-top: 3.5px solid {{ $role->name === 'super_admin' ? '#1e293b' : ($role->name === 'manager' ? '#143d2b' : '#4e342e') }};">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h6 class="card-title mb-1 fw-bold">{{ $role->title }}</h6>
                            <small class="text-muted">{{ $role->description }}</small>
                        </div>

                        <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="d-flex flex-column h-100">
                            @csrf
                            <div class="card-body">
                                @if($role->name === 'super_admin')
                                    <div class="alert alert-success border-0 fs-13">
                                        <i class="ri-verified-badge-line fs-18 align-middle me-1"></i>
                                        این نقش دارای دسترسی کامل (Super Admin) به تمام ماژول‌ها و روت‌های سامانه است.
                                        گزارش ورود کاربران فقط برای همین نقش فعال است.
                                    </div>
                                @else
                                    @foreach($permissionGroups as $groupTitle => $perms)
                                        <div class="mb-3">
                                            <div class="fw-bold fs-12 px-2 py-1 rounded mb-2" style="background: #f1f5f9; color: #143d2b;">
                                                {{ $groupTitle }}
                                            </div>
                                            @foreach($perms as $perm)
                                                <div class="form-check mb-1 me-2">
                                                    <input class="form-check-input" type="checkbox"
                                                           name="permissions[]"
                                                           @disabled($perm->name === 'login_attempts.view')
                                                           value="{{ $perm->id }}"
                                                           id="role_{{ $role->id }}_perm_{{ $perm->id }}"
                                                        {{ in_array($perm->id, $rolePermIds) ? 'checked' : '' }}>
                                                    <label class="form-check-label fs-13" for="role_{{ $role->id }}_perm_{{ $perm->id }}">
                                                        {{ $perm->title }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                @endif
                            </div>

                            @if($role->name !== 'super_admin')
                                <div class="card-footer bg-transparent border-top text-end">
                                    <button type="submit" class="btn btn-sm text-white fw-bold px-4" style="background-color: #143d2b;">
                                        ذخیره دسترسی‌های {{ $role->title }}
                                    </button>
                                </div>
                            @endif
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
