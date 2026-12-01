@extends('layouts.master')
@section('title', 'مدیریت پکیج‌های نرم‌افزاری')

@section('content')
    <div class="container-fluid py-3" dir="rtl">
        <div class="row g-3">
            <div class="col-xl-4">
                <div class="card custom-card shadow-sm border-0">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h6 class="card-title mb-0 fw-bold" style="color: #143d2b;">تعریف پکیج نرم‌افزاری جدید</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.packages.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-bold fs-13">عنوان پکیج:</label>
                                <input type="text" name="name" class="form-control" placeholder="مثلاً: پکیج نقره‌ای ۶ ماهه" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold fs-13">کد یکتای پکیج:</label>
                                <input type="text" name="code" class="form-control" placeholder="PKG-SILVER" dir="ltr" required>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label fw-bold fs-13">مدت اعتبار (روز):</label>
                                    <input type="number" name="duration_days" class="form-control" min="1" value="365" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-bold fs-13">سقف مشترکین:</label>
                                    <input type="number" name="max_customers" class="form-control" min="1" placeholder="خالی = نامحدود">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold fs-13">توضیحات:</label>
                                <textarea name="description" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="pkgActive" checked>
                                <label class="form-check-label" for="pkgActive">پکیج فعال و قابل تخصیص باشد</label>
                            </div>
                            <button type="submit" class="btn w-100 text-white fw-bold" style="background-color: #143d2b;">
                                ثبت پکیج
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-xl-8">
                <div class="card custom-card shadow-sm border-0">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h6 class="card-title mb-0 fw-bold" style="color: #4e342e;">لیست پکیج‌های تعریف‌شده</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle text-center mb-0 fs-13">
                                <thead style="background-color: #4e342e; color: #fff;">
                                <tr>
                                    <th class="py-3">کد</th>
                                    <th class="py-3">عنوان پکیج</th>
                                    <th class="py-3">مدت اعتبار</th>
                                    <th class="py-3">سقف مشترکین</th>
                                    <th class="py-3">کاربران فعال</th>
                                    <th class="py-3">وضعیت</th>
                                    <th class="py-3">حذف</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($packages as $pkg)
                                    <tr>
                                        <td><code>{{ $pkg->code }}</code></td>
                                        <td class="fw-bold text-end">{{ $pkg->name }}</td>
                                        <td>{{ $pkg->duration_days }} روز</td>
                                        <td>
                                            <span class="badge bg-info-subtle text-info">
                                                {{ $pkg->max_customers === null ? 'نامحدود' : $pkg->max_customers . ' مشترک' }}
                                            </span>
                                        </td>
                                        <td>{{ $pkg->active_users_count }} نفر</td>
                                        <td>
                                            <span class="badge {{ $pkg->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $pkg->is_active ? 'فعال' : 'غیرفعال' }}
                                            </span>
                                        </td>
                                        <td>
                                            <form action="{{ route('admin.packages.destroy', $pkg) }}" method="POST" onsubmit="return confirm('حذف شود؟');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="ri-delete-bin-line"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
