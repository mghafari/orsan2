@extends('layouts.master')
@section('title', 'ویرایش مشترک')

@section('content')
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <h1 class="page-title fw-semibold fs-18 mb-0 text-custom-brown">ویرایش اطلاعات مشترک: {{ $customer->name }}</h1>
        <div class="ms-md-1 ms-0">
            <a href="{{ route('customers.index') }}" class="btn btn-light btn-wave border">بازگشت به لیست</a>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-8 col-lg-10 col-md-12 mx-auto">
            <div class="card custom-card shadow-sm border-0">
                <div class="card-body p-4">
                    <form action="{{ route('customers.update', $customer->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        @include('customers.partials.form', ['buttonText' => 'بروزرسانی تغییرات'])
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
