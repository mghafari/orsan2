@extends('layouts.master')
@section('title', 'مدیریت کاربران، پکیج‌ها و مشترکین')

@section('content')
    <div class="container-fluid py-3" dir="rtl">
        <div class="card custom-card shadow-sm border-0">
            <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="card-title mb-0 fw-bold" style="color: #143d2b;">
                        <i class="ri-user-settings-line align-middle me-1"></i>
                        مدیریت کاربران، پکیج‌های فعال و مشترکین زیرمجموعه
                    </h5>
                    <span class="text-muted fs-12">تخصیص نقش کاربری، پکیج نرم‌افزاری و کنترل سهمیه مشترکین صنعتی</span>
                </div>
                <a href="{{ route('admin.users.create') }}" class="btn btn-sm text-white fw-bold" style="background-color: #143d2b;">
                    <i class="ri-user-add-line align-middle me-1"></i> تعریف کاربر جدید
                </a>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle text-center mb-0 fs-13">
                        <thead style="background-color: #143d2b; color: #fff;">
                        <tr>
                            <th class="py-3">نام و مشخصات</th>
                            <th class="py-3">نقش کاربری</th>
                            <th class="py-3">پکیج فعال و اعتبار</th>
                            <th class="py-3">سهمیه مشترکین</th>
                            <th class="py-3">وضعیت حساب</th>
                            <th class="py-3">عملیات</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($users as $u)
                            @php
                                $sub = $u->activePackage;
                                $role = $u->roles->first();
                                $maxCust = $sub?->max_customers_snapshot;
                            @endphp
                            <tr>
                                <td class="text-end px-3">
                                    <div class="fw-bold text-dark">{{ $u->name }}</div>
                                    <small class="text-muted d-block">{{ $u->email }} {{ $u->mobile ? ' | ' . $u->mobile : '' }}</small>
                                </td>
                                <td>
                                    @if($role)
                                        <span class="badge {{ $role->name === 'super_admin' ? 'bg-dark' : ($role->name === 'manager' ? 'bg-success-subtle text-success border border-success' : 'bg-light text-dark border') }}">
                                            {{ $role->title }}
                                        </span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning">بدون نقش</span>
                                    @endif
                                </td>
                                <td>
                                    @if($u->isSuperAdmin())
                                        <span class="badge bg-info-subtle text-info">دسترسی نامحدود سیستمی</span>
                                    @elseif($sub)
                                        <div class="fw-bold text-dark fs-12">{{ $sub->package->name }}</div>
                                        <small class="text-success">
                                            {{ $sub->remainingDays() }} روز باقی‌مانده (تا {{ $sub->expires_at->format('Y/m/d') }})
                                        </small>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger">فاقد پکیج فعال</span>
                                    @endif
                                </td>
                                <td>
                                    @if($u->isSuperAdmin())
                                        <span class="badge bg-light text-dark border">همه مشترکین</span>
                                    @else
                                        <span class="badge bg-primary-subtle text-primary fs-12">
                                            {{ $u->customers_count }} / {{ $maxCust === null ? '∞' : $maxCust }} مشترک
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if($u->is_active)
                                        <span class="badge bg-success-subtle text-success">فعال</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger">غیرفعال</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-success">
                                            <i class="ri-edit-box-line"></i> مدیریت
                                        </a>
                                        @if($u->id !== auth()->id())
                                            <form action="{{ route('admin.users.destroy', $u) }}" method="POST" onsubmit="return confirm('آیا از حذف این کاربر اطمینان دارید؟');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="ri-delete-bin-line"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-4 text-muted">کاربری ثبت نشده است.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($users->hasPages())
                <div class="card-footer bg-transparent">{{ $users->links() }}</div>
            @endif
        </div>
    </div>
@endsection
