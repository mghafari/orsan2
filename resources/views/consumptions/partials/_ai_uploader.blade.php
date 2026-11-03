<!-- نوار ابزار و ورود دستی اقلام رسمی -->
<div class="card border border-light-subtle shadow-sm mb-4">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
            <div>
                <h6 class="card-title fs-13 fw-bold mb-0 text-dark">
                    <i class="ri-file-list-3-line text-primary me-1 align-middle"></i>
                    مدیریت و ثبت صورتحساب‌های رسمی (دستی / پیوست فایل)
                </h6>
                <span class="fs-11 text-muted">در صورت عدم دسترسی به هوش مصنوعی، اقلام مالی را دستی تکمیل و فایل‌ها را مستقیماً پیوست کنید.</span>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-success d-flex align-items-center gap-1" id="btn-manual-energy">
                    <i class="ri-edit-line fs-14"></i>
                    <span>ورود دستی اقلام انرژی</span>
                </button>
                <button type="button" class="btn btn-sm btn-outline-warning d-flex align-items-center gap-1" id="btn-manual-transit">
                    <i class="ri-edit-line fs-14"></i>
                    <span>ورود دستی اقلام ترانزیت</span>
                </button>
            </div>
        </div>

        <!-- فیلدهای پیوست مستقیم فایل‌های صورتحساب -->
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fs-12 text-muted mb-1">
                    <i class="ri-attachment-line me-1 text-success"></i>
                    فایل پیوست قبض انرژی (PDF یا تصویر)
                </label>
                <div class="input-group input-group-sm">
                    <input type="file" name="manual_energy_file" id="manual_energy_file" class="form-control" accept=".pdf,.png,.jpg,.jpeg">
                    <button type="button" class="btn btn-outline-secondary d-none" id="btn-clear-manual-energy" title="حذف فایل">
                        <i class="ri-close-line"></i>
                    </button>
                </div>
                <small class="text-muted fs-11" id="energy-file-help">در صورت آپلود مستقیم، فایل در بایگانی دوره ذخیره می‌شود.</small>
            </div>

            <div class="col-md-6">
                <label class="form-label fs-12 text-muted mb-1">
                    <i class="ri-attachment-line me-1 text-warning"></i>
                    فایل پیوست فاکتور ترانزیت (PDF یا تصویر)
                </label>
                <div class="input-group input-group-sm">
                    <input type="file" name="manual_transit_file" id="manual_transit_file" class="form-control" accept=".pdf,.png,.jpg,.jpeg">
                    <button type="button" class="btn btn-outline-secondary d-none" id="btn-clear-manual-transit" title="حذف فایل">
                        <i class="ri-close-line"></i>
                    </button>
                </div>
                <small class="text-muted fs-11" id="transit-file-help">پیوست مستقیم فاکتور ترانزیت جهت ممیزی و محاسبات بعدی.</small>
            </div>
        </div>
    </div>
</div>
