<div class="card custom-card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <h5 class="section-title">۱. مشخصات مشترک و دوره صورتحساب</h5>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-medium text-dark">مشترک صنعتی <span class="text-danger">*</span></label>
                <select name="customer_id" id="customer_id" class="form-select select2" required>
                    <option value="">جستجو و انتخاب...</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" data-contract-power="{{ $customer->contracted_demand ?? 0 }}"
                            {{ (old('customer_id', $consumption->customer_id ?? '') == $customer->id) ? 'selected' : '' }}>
                            {{ $customer->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium text-dark">دوره زمانی <span class="text-danger">*</span></label>
                <select name="period_id" id="period_id" class="form-select" required>
                    <option value="">انتخاب دوره فعال...</option>
                    @foreach($activePeriods as $period)
                        <option value="{{ $period->id }}"
                            {{ (old('period_id', $consumption->period_id ?? '') == $period->id) ? 'selected' : '' }}>
                            دوره {{ $period->month_name }} {{ $period->year }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
</div>
