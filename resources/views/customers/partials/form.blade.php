<style>
    .btn-custom-green { background-color: #1a4d2e; color: white; border: none; }
    .btn-custom-green:hover { background-color: #133a22; color: white; }
    .text-custom-brown { color: #8b5a2b; }
</style>

<div class="row">
    <!-- اطلاعات پایه -->
    <div class="col-md-6 mb-3">
        <label class="form-label fw-medium text-custom-brown">نام مشترک / کارخانه <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control" value="{{ old('name', $customer->name ?? '') }}" placeholder="مثلاً: سیمان..." required>
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-medium text-custom-brown">گروه‌های مشترک <span class="text-muted fs-11">(امکان انتخاب چند گروه)</span></label>
        <select name="group_ids[]" class="form-select" multiple style="height: 100px;">
            @foreach($groups as $group)
                <option value="{{ $group->id }}"
                    {{ (is_array(old('group_ids')) && in_array($group->id, old('group_ids'))) || (isset($customer) && $customer->groups->contains($group->id)) ? 'selected' : '' }}>
                    {{ $group->name }} (اولویت: {{ $group->priority }})
                </option>
            @endforeach
        </select>
        <div class="form-text fs-11 text-muted">برای انتخاب چند مورد، کلید Ctrl را نگه دارید.</div>
    </div>

    <!-- اطلاعات فنی -->
    <div class="col-md-6 mb-3">
        <label class="form-label fw-medium text-custom-brown">قدرت قراردادی (kW)</label>
        <input type="number" step="0.01" name="contracted_demand" class="form-control" value="{{ old('contracted_demand', $customer->contracted_demand ?? '') }}" placeholder="مثلاً: 1500">
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-medium text-custom-brown">سطح ولتاژ</label>
        <select name="voltage_level" class="form-select">
            <option value="">-- انتخاب سطح ولتاژ --</option>
            <option value="فوق توزیع" {{ old('voltage_level', $customer->voltage_level ?? '') == 'فوق توزیع' ? 'selected' : '' }}>فوق توزیع</option>
            <option value="متوسط" {{ old('voltage_level', $customer->voltage_level ?? '') == 'متوسط' ? 'selected' : '' }}>متوسط</option>
            <option value="ضعیف" {{ old('voltage_level', $customer->voltage_level ?? '') == 'ضعیف' ? 'selected' : '' }}>ضعیف</option>
        </select>
    </div>

    <!-- اطلاعات قبض و کنتور -->
    <div class="col-md-4 mb-3">
        <label class="form-label fw-medium text-custom-brown">شماره بدنه کنتور</label>
        <input type="text" name="meter_number" class="form-control" value="{{ old('meter_number', $customer->meter_number ?? '') }}" dir="ltr">
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-medium text-custom-brown">شناسه قبض</label>
        <input type="text" name="bill_identifier" class="form-control" value="{{ old('bill_identifier', $customer->bill_identifier ?? '') }}" dir="ltr">
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-medium text-custom-brown">شناسه پرداخت</label>
        <input type="text" name="payment_identifier" class="form-control" value="{{ old('payment_identifier', $customer->payment_identifier ?? '') }}" dir="ltr">
    </div>

    <div class="col-12 mb-4">
        <label class="form-label fw-medium text-custom-brown">آدرس مشترک</label>
        <textarea name="address" class="form-control" rows="2">{{ old('address', $customer->address ?? '') }}</textarea>
    </div>
</div>

<div class="d-flex justify-content-end mt-2 border-top pt-3">
    <a href="{{ route('customers.index') }}" class="btn btn-light btn-wave border me-2">انصراف</a>
    <button type="submit" class="btn btn-custom-green btn-wave px-5 shadow-sm">
        {{ $buttonText ?? 'ذخیره اطلاعات' }}
    </button>
</div>
