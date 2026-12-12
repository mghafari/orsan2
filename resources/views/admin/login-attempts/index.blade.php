@extends('layouts.master')
@section('title', 'گزارش ورود کاربران')

@section('content')
<div class="container-fluid py-3" dir="rtl">
    <h5 class="fw-bold mb-3">گزارش ورود کاربران</h5>
    <div class="card custom-card"><div class="card-body">
        @if($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="get" action="{{ route('admin.login-attempts.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="user_id" class="form-label">کاربر</label>
                <select id="user_id" name="user_id" class="form-select">
                    <option value="">همه کاربران</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->name }} ({{ $user->mobile }})</option>
                    @endforeach
                </select>
            </div>
            @foreach(['from' => 'از تاریخ شمسی', 'to' => 'تا تاریخ شمسی'] as $key => $label)
                <div class="col-md-2">
                    <label class="form-label" for="{{ $key }}">{{ $label }}</label>
                    <input class="form-control audit-date" id="{{ $key }}" name="{{ $key }}" value="{{ request($key) }}"
                           dir="ltr" autocomplete="off" placeholder="۱۴۰۵/۰۹/۰۱">
                </div>
            @endforeach
            <div class="col-md-auto">
                <button class="btn btn-primary">اعمال فیلتر</button>
                <a class="btn btn-light" href="{{ route('admin.login-attempts.index') }}">پاک کردن</a>
            </div>
        </form>
    </div></div>
    <div class="card custom-card"><div class="card-body">
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr>
                <th>تاریخ و ساعت (تهران)</th><th>کاربر</th><th>شماره موبایل</th><th>آدرس IP</th><th>مرحله</th><th>نتیجه</th>
            </tr></thead>
            <tbody>
            @forelse($attempts as $attempt)
                <tr>
                    <td><bdi>{{ verta(\Illuminate\Support\Carbon::parse($attempt->attempted_at, 'UTC')->timezone('Asia/Tehran'))->format('Y/m/d H:i:s') }}</bdi></td>
                    <td>{{ $attempt->user_name ?? '—' }}</td>
                    <td><bdi>{{ $attempt->mobile ?? '—' }}</bdi></td>
                    <td><bdi>{{ $attempt->ip_address ?? '—' }}</bdi></td>
                    <td>{{ $attempt->stage === 'verify' ? 'تأیید کد ورود' : 'درخواست کد' }}</td>
                    <td><span class="badge {{ $attempt->successful ? 'bg-success' : 'bg-danger' }}">{{ $attempt->successful ? 'موفق' : 'ناموفق' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">رکوردی برای نمایش وجود ندارد.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        {{ $attempts->links() }}
    </div></div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/persianDatepicker-default.css') }}">
@endpush
@push('scripts')
<script>
    jQuery(function ($) {
        $('.audit-date').persianDatepicker({ formatDate: 'YYYY/MM/DD', isRTL: true });
    });
</script>
@endpush
