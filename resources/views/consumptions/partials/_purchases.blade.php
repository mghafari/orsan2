@php
    use App\Models\Purchase;
    $purchaseItems = old('purchases');
    if (!$purchaseItems) {
        $purchaseItems = (isset($consumption) && $consumption->purchases->count() > 0)
                         ? $consumption->purchases->toArray()
                         : [[]];
    }
@endphp

<div class="card custom-card shadow-sm border-0 mb-4">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center border-bottom pb-3">
        <h5 class="card-title text-custom-brown fw-bold mb-0">
            <i class="ri-shopping-cart-2-line me-1 align-middle"></i> خریدهای بورس / قرارداد دوجانبه
        </h5>
        <button type="button" class="btn btn-sm btn-custom-green shadow-sm" id="add-purchase">
            <i class="ri-add-line align-middle me-1"></i> افزودن ردیف خرید
        </button>
    </div>
    <div class="card-body bg-light p-3">
        <div id="purchase-container">
            @foreach($purchaseItems as $index => $purchase)
                <div class="purchase-item shadow-sm" data-index="{{ $index }}" data-editing="{{ empty($purchase['type']) ? '1' : '0' }}">
                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-xl-3 col-md-4">
                            <label class="form-label fs-13 mb-1 fw-bold text-primary">میزان خرید پایه (کیلووات - kW)</label>
                            <input type="text" inputmode="decimal" class="form-control border-primary number-format purchase-power-kw"
                                   placeholder="مثال: 500" dir="ltr">
                        </div>
                        <div class="col-xl-2 col-md-4">
                            <label class="form-label fs-13 mb-1">نوع قرارداد خرید</label>
                            <select class="form-select" data-field="type" name="purchases[{{ $index }}][type]" required>
                                <option value="">انتخاب نوع...</option>
                                @foreach(Purchase::TYPE_TITLE as $typeKey => $typeTitle)
                                    <option value="{{ $typeKey }}" {{ (isset($purchase['type']) && (int)$purchase['type'] === (int)$typeKey) ? 'selected' : '' }}>
                                        {{ $typeTitle }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <hr class="text-muted opacity-25 my-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-xl-2 col-md-3 col-6">
                            <label class="form-label fs-12 mb-1">خرید میانبار (kWh)</label>
                            <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="mid" data-field="mid_usage"
                                   name="purchases[{{ $index }}][mid_usage]" value="{{ $purchase['mid_usage'] ?? '' }}" required dir="ltr">
                        </div>
                        <div class="col-xl-1 col-md-3 col-6">
                            <label class="form-label fs-12 mb-1">نرخ میانبار</label>
                            <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="mid_rate"
                                   name="purchases[{{ $index }}][mid_rate]" value="{{ $purchase['mid_rate'] ?? '' }}" required dir="ltr">
                        </div>

                        <div class="col-xl-2 col-md-3 col-6 purchase-peak-container">
                            <label class="form-label fs-12 mb-1">خرید پیک (kWh)</label>
                            <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="peak" data-field="peak_usage"
                                   name="purchases[{{ $index }}][peak_usage]" value="{{ $purchase['peak_usage'] ?? '' }}" required dir="ltr">
                        </div>
                        <div class="col-xl-1 col-md-3 col-6 purchase-peak-container">
                            <label class="form-label fs-12 mb-1">نرخ پیک</label>
                            <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="peak_rate"
                                   name="purchases[{{ $index }}][peak_rate]" value="{{ $purchase['peak_rate'] ?? '' }}" required dir="ltr">
                        </div>

                        <div class="col-xl-2 col-md-3 col-6">
                            <label class="form-label fs-12 mb-1">خرید کمبار (kWh)</label>
                            <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="low" data-field="low_usage"
                                   name="purchases[{{ $index }}][low_usage]" value="{{ $purchase['low_usage'] ?? '' }}" required dir="ltr">
                        </div>
                        <div class="col-xl-1 col-md-3 col-6">
                            <label class="form-label fs-12 mb-1">نرخ کمبار</label>
                            <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="low_rate"
                                   name="purchases[{{ $index }}][low_rate]" value="{{ $purchase['low_rate'] ?? '' }}" required dir="ltr">
                        </div>

                        <div class="col-xl-2 col-md-3 col-6 friday-container">
                            <label class="form-label fs-12 mb-1">خرید جمعه (kWh)</label>
                            <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="friday" data-field="friday_usage"
                                   name="purchases[{{ $index }}][friday_usage]" value="{{ $purchase['friday_usage'] ?? '' }}" required dir="ltr">
                        </div>
                        <div class="col-xl-1 col-md-3 col-6 friday-container">
                            <label class="form-label fs-12 mb-1">نرخ جمعه</label>
                            <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="friday_rate"
                                   name="purchases[{{ $index }}][friday_rate]" value="{{ $purchase['friday_rate'] ?? '' }}" required dir="ltr">
                        </div>

                        <div class="col-12 text-end mt-3 border-top pt-2">
                            <button type="button" class="btn btn-sm btn-outline-primary edit-purchase {{ empty($purchase['type']) ? 'd-none' : '' }}">ویرایش</button>
                            <button type="button" class="btn btn-sm btn-success save-purchase {{ empty($purchase['type']) ? '' : 'd-none' }}">تایید ردیف</button>
                            <button type="button" class="btn btn-sm btn-outline-danger remove-item">حذف</button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
