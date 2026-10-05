<div class="card custom-card border-0 shadow-sm mb-4" style="background: #fdfaf6; border-right: 4px solid #8b5a2b !important;">
    <div class="card-body p-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h5 class="fw-bold mb-1 text-custom-brown">
                    <i class="ri-sparkling-fill align-middle text-warning me-1"></i> خواندن هوشمند اطلاعات صورتحساب (AI)
                </h5>
                <p class="text-muted fs-13 mb-0">
                    فایل PDF یا تصویر قبض دوره را انتخاب کنید تا کنتور، دیماند، بدهی، تعدیلات و خریدها به صورت خودکار پر شوند.
                </p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <input type="file" id="ai-bill-file" class="d-none" accept=".pdf,.png,.jpg,.jpeg">
                <button type="button" class="btn btn-outline-dark px-4 shadow-sm" id="btn-trigger-ai">
                    <i class="ri-file-upload-line align-middle me-1"></i> انتخاب فایل صورتحساب
                </button>
                <div id="ai-loading" class="d-none mt-2 text-custom-green fs-13 fw-medium">
                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                    در حال خواندن و تحلیل صورتحساب...
                </div>
            </div>
        </div>
    </div>
</div>
