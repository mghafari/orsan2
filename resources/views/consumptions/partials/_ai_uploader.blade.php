{{-- بخش بارگذاری دوگانه صورتحساب انرژی و ترانزیت --}}
<div class="row g-3 mb-4">
    {{-- باکس ۱: صورتحساب انرژی (اصلی) --}}
    <div class="col-md-6 col-12">
        <div class="card custom-card border-0 shadow-sm h-100" style="background: #fdfaf6; border-right: 4px solid #143d2b !important;">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="ri-flashlight-line text-success me-1"></i> ۱. صورتحساب انرژی (اصلی)
                    </h6>
                    <span id="energy-status-badge" class="badge bg-secondary-subtle text-secondary fs-11">در انتظار بارگذاری</span>
                </div>
                <p class="text-muted fs-11 mb-3">
                    کنتور، دیماند، بدهی، تعدیلات، خریدها و اقلام مالی قبض توانیر به صورت خودکار خوانده می‌شوند.
                </p>
                <input type="file" id="ai-energy-file" class="d-none" accept=".pdf,.png,.jpg,.jpeg">
                <button type="button" class="btn btn-sm btn-outline-dark w-100" id="btn-trigger-energy">
                    <i class="ri-upload-cloud-line align-middle me-1"></i> انتخاب فایل صورتحساب انرژی
                </button>
                <div id="ai-energy-loading" class="d-none mt-2 text-success fs-12 fw-medium text-center">
                    <span class="spinner-border spinner-border-sm me-1"></span> در حال خواندن صورتحساب انرژی...
                </div>
            </div>
        </div>
    </div>

    {{-- باکس ۲: صورتحساب ترانزیت (شبکه) --}}
    <div class="col-md-6 col-12">
        <div class="card custom-card border-0 shadow-sm h-100" style="background: #fdfaf6; border-right: 4px solid #854d0e !important;">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="ri-route-line text-warning me-1"></i> ۲. صورتحساب ترانزیت (جابجایی توان)
                    </h6>
                    <span id="transit-status-badge" class="badge bg-secondary-subtle text-secondary fs-11">در انتظار بارگذاری</span>
                </div>
                <p class="text-muted fs-11 mb-3">
                    میزان کیلووات ترانزیت، نرخ مصوب و جمع کل فاکتور ترانزیت استخراج و ذخیره خواهد شد.
                </p>
                <input type="file" id="ai-transit-file" class="d-none" accept=".pdf,.png,.jpg,.jpeg">
                <button type="button" class="btn btn-sm btn-outline-dark w-100" id="btn-trigger-transit">
                    <i class="ri-upload-cloud-line align-middle me-1"></i> انتخاب فایل صورتحساب ترانزیت
                </button>
                <div id="ai-transit-loading" class="d-none mt-2 text-warning fs-12 fw-medium text-center">
                    <span class="spinner-border spinner-border-sm me-1"></span> در حال خواندن صورتحساب ترانزیت...
                </div>
            </div>
        </div>
    </div>
</div>

{{-- فیلدهای مخفی نگهداری فایل‌های موقت و داده‌های رسمی --}}
<input type="hidden" name="temp_energy_bill_file" id="temp_energy_bill_file">
<input type="hidden" name="temp_transit_bill_file" id="temp_transit_bill_file">
<input type="hidden" name="official_energy_data" id="official_energy_data">
<input type="hidden" name="official_transit_data" id="official_transit_data">

{{-- باکس پیش‌نمایش و بازبینی اقلام رسمی استخراج‌شده --}}
{{-- فیلدهای مخفی جهت ذخیره خروجی نهایی JSON --}}
<input type="hidden" name="temp_energy_bill_file" id="temp_energy_bill_file">
<input type="hidden" name="temp_transit_bill_file" id="temp_transit_bill_file">
<input type="hidden" name="official_energy_data" id="official_energy_data">
<input type="hidden" name="official_transit_data" id="official_transit_data">

{{-- باکس مبالغ رسمی استخراج‌شده با امکان ویرایش دستی --}}
<div id="official-financial-card" class="card custom-card border-0 shadow-sm mb-4 d-none" style="background: #ffffff; border-right: 4px solid #143d2b !important;">
    <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
        <div>
            <h6 class="card-title mb-0 fs-12 fw-bold text-dark">
                <i class="ri-edit-box-line text-success align-middle me-1"></i> مبالغ مالی رسمی استخراج‌شده از صورتحساب (جهت مغایرت‌گیری و ممیزی)
            </h6>
            <span class="text-muted fs-11">مقادیر به صورت خودکار از قبض خوانده شده‌اند؛ در صورت وجود اختلاف می‌توانید آن‌ها را اصلاح کنید.</span>
        </div>
        <span class="badge bg-success-subtle text-success fs-11">قابلیت ویرایش دستی فعال</span>
    </div>
    <div class="card-body p-3">
        {{-- بخش ۱: اقلام مالی صورتحساب انرژی --}}
        <div id="energy-financial-section" class="d-none">
            <h6 class="fs-12 fw-bold text-dark border-bottom pb-2 mb-3">
                <i class="ri-flashlight-line text-success me-1"></i> اقلام رسمی قبض انرژی (توانیر / برق منطقه‌ای)
            </h6>
            <div class="row g-2" id="official-energy-items">
                {{-- با جاوااسکریپت به صورت اینپوت‌های قابل ویرایش تولید می‌شود --}}
            </div>
        </div>

        {{-- بخش ۲: اقلام مالی صورتحساب ترانزیت --}}
        <div id="transit-financial-section" class="d-none mt-3 pt-3 border-top">
            <h6 class="fs-12 fw-bold text-dark border-bottom pb-2 mb-3">
                <i class="ri-route-line text-warning me-1"></i> اقلام رسمی فاکتور ترانزیت شبکه
            </h6>
            <div class="row g-2" id="official-transit-items">
                {{-- با جاوااسکریپت تولید می‌شود --}}
            </div>
        </div>
    </div>
</div>
