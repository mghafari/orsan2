<div class="card custom-card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <h5 class="section-title">۲. مقادیر مصارف ثبت‌شده در کنتور</h5>
        <div class="row g-3">
            <div class="col-lg-3 col-md-6">
                <label class="form-label fw-medium fs-13 text-dark">مصرف میان‌باری (kWh)</label>
                <input type="text" inputmode="decimal" class="form-control number-format calc-total" name="all_mid_use"
                       value="{{ old('all_mid_use', $consumption->all_mid_use ?? '') }}" required dir="ltr">
            </div>
            <div class="col-lg-3 col-md-6">
                <label class="form-label fw-medium fs-13 text-dark">مصرف اوج‌بار (kWh)</label>
                <input type="text" inputmode="decimal" class="form-control number-format calc-total" name="all_pik_use"
                       value="{{ old('all_pik_use', $consumption->all_pik_use ?? '') }}" required dir="ltr">
            </div>
            <div class="col-lg-3 col-md-6">
                <label class="form-label fw-medium fs-13 text-dark">مصرف کم‌باری (kWh)</label>
                <input type="text" inputmode="decimal" class="form-control number-format calc-total" name="all_low_use"
                       value="{{ old('all_low_use', $consumption->all_low_use ?? '') }}" required dir="ltr">
            </div>
            <div class="col-lg-3 col-md-6 friday-container">
                <label class="form-label fw-medium fs-13 text-dark">مصرف جمعه (kWh)</label>
                <input type="text" inputmode="decimal" class="form-control number-format calc-total" name="all_friday_use"
                       value="{{ old('all_friday_use', $consumption->all_friday_use ?? '') }}" required dir="ltr">
            </div>

            <div class="col-12"><hr class="text-muted my-2"></div>

            <div class="col-lg-4 col-md-6">
                <label class="form-label fw-medium fs-13 text-dark">انرژی راکتیو (kVARh)</label>
                <input type="text" inputmode="decimal" class="form-control number-format" name="reactive_use"
                       value="{{ old('reactive_use', $consumption->reactive_use ?? '') }}" required dir="ltr">
            </div>
            <div class="col-lg-4 col-md-6">
                <label class="form-label fw-medium fs-13 text-custom-brown">دیماند مصرفی (kW)</label>
                <input type="text" inputmode="decimal" class="form-control number-format fw-bold" name="use_power"
                       value="{{ old('use_power', $consumption->use_power ?? '') }}" required dir="ltr">
            </div>
            <div class="col-lg-4 col-md-6">
                <label class="form-label fw-medium fs-13 text-dark">قدرت قراردادی (kW)</label>
                <input type="text" inputmode="decimal" class="form-control number-format bg-light" id="contract_power" name="contract_power"
                       value="{{ old('contract_power', $consumption->contract_power ?? '') }}" required dir="ltr">
            </div>
        </div>
    </div>
</div>

<!-- بنر مجموع انرژی -->
<div class="total-consumption-box d-flex justify-content-between align-items-center mb-4">
    <div class="d-flex align-items-center">
        <i class="ri-dashboard-3-line fs-32 me-3 text-warning"></i>
        <div>
            <h6 class="mb-1 fw-bold fs-16">مجموع انرژی مصرفی در این دوره:</h6>
            <span class="fs-13" style="color: #c3e6cb;">
                <i class="ri-flashlight-line align-middle"></i> میانگین توان:
                <span id="avg-active-power" class="fw-bold text-white font-monospace fs-15">0</span> کیلووات (kW)
            </span>
        </div>
    </div>
    <div class="text-end">
        <span id="total-active-energy" class="fs-24 fw-bold text-warning font-monospace">0</span>
        <span class="fs-14 ms-1">کیلووات ساعت (kWh)</span>
    </div>
</div>
