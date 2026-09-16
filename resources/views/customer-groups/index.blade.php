@extends('layouts.master')
@section('title', 'مدیریت گروه‌های مشترکین')

@section('content')
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <div>
            <h1 class="page-title fw-bold fs-20 mb-1" style="color: #8b5a2b;">
                <i class="ri-folder-settings-line align-middle me-1"></i> گروه‌های داینامیک مشترکین
            </h1>
            <p class="text-muted fs-13 mb-0">تعریف دسته‌بندی‌ها و اولویت‌های بازنویسی نرخ‌ها</p>
        </div>
    </div>

    <div class="row">
        <!-- فرم ثبت گروه جدید -->
        <div class="col-xl-4 col-lg-5 mb-4">
            <div class="card custom-card shadow-sm border-0">
                <div class="card-header bg-transparent border-bottom">
                    <div class="card-title fw-bold" style="color: #8b5a2b;">افزودن گروه جدید</div>
                </div>
                <div class="card-body">
                    <form action="{{ route('customer-groups.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-medium">نام گروه <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="مثلا: صنایع سیمان فوق توزیع" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">اولویت بازنویسی <span class="text-danger">*</span></label>
                            <input type="number" name="priority" class="form-control" value="{{ old('priority', 10) }}" min="0" required>
                            <div class="form-text fs-11 text-muted">عدد بزرگتر به معنای اولویت بالاتر در بازنویسی نرخ‌ها است.</div>
                        </div>
                        <button type="submit" class="btn w-100 shadow-sm" style="background-color: #1a4d2e; color: white;">
                            ذخیره گروه
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- جدول لیست گروه‌ها -->
        <div class="col-xl-8 col-lg-7">
            <div class="card custom-card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap align-middle mb-0">
                            <thead style="background-color: #f9fbf9; border-bottom: 2px solid #8b5a2b;">
                            <tr>
                                <th class="text-center" style="width: 50px;">#</th>
                                <th>نام گروه</th>
                                <th class="text-center">اولویت</th>
                                <th class="text-center">تعداد مشترکین متصل</th>
                                <th class="text-center" style="width: 120px;">عملیات</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($groups as $group)
                                <tr>
                                    <td class="text-center text-muted">{{ $loop->iteration }}</td>
                                    <td class="fw-bold text-dark">{{ $group->name }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border px-2 py-1">{{ $group->priority }}</span>
                                    </td>
                                    <td class="text-center">
                                    <span class="badge bg-success-transparent text-success px-2 py-1">
                                        {{ $group->customers()->count() }} کارخانه
                                    </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-2">
                                            <!-- دکمه ویرایش (میتوانید مودال بگذارید یا به صفحه ویرایش هدایت کنید) -->
                                            <button type="button" class="btn btn-sm btn-outline-info rounded-circle" data-bs-toggle="modal" data-bs-toggle="tooltip" title="ویرایش" data-bs-target="#editModal{{ $group->id }}">
                                                <i class="ri-edit-line"></i>
                                            </button>

                                            <form action="{{ route('customer-groups.destroy', $group->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" onclick="return confirm('آیا از حذف این گروه مطمئن هستید؟')" data-bs-toggle="tooltip" title="حذف">
                                                    <i class="ri-delete-bin-line"></i>
                                                </button>
                                            </form>
                                        </div>

                                        <!-- مودال ویرایش هر گروه -->
                                        <div class="modal fade text-start" id="editModal{{ $group->id }}" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form action="{{ route('customer-groups.update', $group->id) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="modal-header">
                                                            <h5 class="modal-title fs-16">ویرایش گروه: {{ $group->name }}</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="mb-3 text-start">
                                                                <label class="form-label fw-medium">نام گروه</label>
                                                                <input type="text" name="name" class="form-control" value="{{ $group->name }}" required>
                                                            </div>
                                                            <div class="mb-3 text-start">
                                                                <label class="form-label fw-medium">اولویت</label>
                                                                <input type="number" name="priority" class="form-control" value="{{ $group->priority }}" min="0" required>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button>
                                                            <button type="submit" class="btn text-white" style="background-color: #1a4d2e;">بروزرسانی</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center p-4 text-muted">هیچ گروهی تعریف نشده است.</td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($groups->hasPages())
                    <div class="card-footer border-top-0 bg-white p-3 d-flex justify-content-center">
                        {{ $groups->withQueryString()->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
