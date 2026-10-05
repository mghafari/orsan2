<div class="card custom-card shadow-sm border-0 mb-4 bg-light">
    <div class="card-body p-4">
        <h5 class="section-title">۳. مانده مالی و تعدیلات دوره (ریال)</h5>
        <div class="row g-3 align-items-center">
            <div class="col-md-4">
                <label class="form-label fw-medium fs-13 text-dark">بدهکاری دوره قبل</label>
                <input type="text" inputmode="numeric" class="form-control number-format" name="debt"
                       value="{{ old('debt', $consumption->debt ?? 0) }}" required dir="ltr">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-medium fs-13 text-dark">مبلغ تعدیل بهای برق</label>
                <input type="text" inputmode="numeric" class="form-control number-format" name="adjustment"
                       value="{{ old('adjustment', $consumption->adjustment ?? 0) }}" required dir="ltr">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-medium fs-13 d-block text-dark">نحوه محاسبه در مالیات</label>
                <div class="form-check form-check-inline mt-2">
                    <input class="form-check-input" type="radio" name="adjustment_type" value="1" {{ old('adjustment_type', $consumption->adjustment_type ?? 1) == 1 ? 'checked' : '' }}>
                    <label class="form-check-label fs-13">محاسبه شود</label>
                </div>
                <div class="form-check form-check-inline mt-2">
                    <input class="form-check-input" type="radio" name="adjustment_type" value="0" {{ old('adjustment_type', $consumption->adjustment_type ?? 1) == 0 ? 'checked' : '' }}>
                    <label class="form-check-label fs-13">محاسبه نشود</label>
                </div>
            </div>
        </div>
    </div>
</div>
