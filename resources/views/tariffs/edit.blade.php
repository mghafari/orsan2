@extends('layouts.master')
@section('title', 'ویرایش تعرفه')

@section('content')
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <h1 class="page-title fw-semibold fs-18 mb-0 text-custom-brown">ویرایش تعرفه: {{ $tariff->name }}</h1>
        <div class="ms-md-1 ms-0">
            <a href="{{ route('tariffs.index') }}" class="btn btn-light btn-wave border">بازگشت به لیست</a>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-6 col-lg-8 col-md-12 mx-auto">
            <div class="card custom-card shadow-sm border-0">
                <div class="card-body p-4">
                    <form action="{{ route('tariffs.update', $tariff->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        @include('tariffs.partials.form', ['buttonText' => 'بروزرسانی تغییرات'])
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
