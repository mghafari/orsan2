<!-- کتابخانه‌های PDF.js و SweetAlert2 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
</script>

<script>
    // متغیرهای ذخیره‌سازی داده‌های رسمی به صورت سراسری
    window.officialEnergyPayload = {};
    window.officialTransitPayload = {};

    // ۱. توابع عمومی تبدیل ارقام و فرمت‌بندی ۳ رقم ۳ رقم
    function faToEn(str) {
        if (str === null || str === undefined) return '';
        const fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        const en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        let s = String(str);
        for (let i = 0; i < fa.length; i++) {
            s = s.replaceAll(fa[i], en[i]);
        }
        return s;
    }

    function removeCommas(str) {
        if (str === null || str === undefined) return '';
        return faToEn(str).replace(/,/g, '').trim();
    }

    function addCommas(nStr) {
        if (nStr === null || nStr === undefined || nStr === '') return '';
        let str = faToEn(nStr).trim();
        let isNegative = str.startsWith('-') || str.startsWith('−') || (str.startsWith('(') && str.endsWith(')'));
        let clean = str.replace(/[^0-9.]/g, '');
        if (!clean) return '0';
        let parts = clean.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        return (isNegative ? '-' : '') + parts.join('.');
    }

    $(document).ready(function () {
        const purchaseOptions = @json(defined('\App\Models\Purchase::TYPE_TITLE') ? \App\Models\Purchase::TYPE_TITLE : null) || {
            1: 'خرید دوجانبه',
                2: 'خرید از بورس انرژی',
                3: 'خرید سبز (ماده ۱۶)',
                4: 'تولید نیروگاه تجدیدپذیر',
                5: 'قطع‌نشو',
                6: 'گواهی صرفه‌جویی'
        };

        let currentPeriodHours = { mid: 0, peak: 0, low: 0, friday: 0, total: 0 };
        let currentPeriodFlags = { has_peak: 1, has_friday: 1 };
        const $container = $('#purchase-container');

        if ($.fn.select2) {
            $('.select2').select2({ placeholder: "جستجوی مشترک...", width: '100%', dir: "rtl" });
        }

        // پر کردن قدرت قراردادی هنگام انتخاب مشترک
        $('#customer_id').on('change', function() {
            const selectedOption = $(this).find('option:selected');
            if (selectedOption.val()) {
                const contractPower = selectedOption.data('contract-power');
                if (contractPower !== undefined) {
                    $('#contract_power').val(addCommas(contractPower));
                }
            } else {
                $('#contract_power').val('');
            }
        });

        // فرمت ۳ رقم ۳ رقم لحظه‌ای
        $(document).on('input', '.number-format', function() {
            let val = $(this).val();
            let isNeg = val.trim().startsWith('-') || val.trim().startsWith('−');
            let raw = val.replace(/[^0-9.]/g, '');
            let dotCount = (raw.match(/\./g) || []).length;
            if (dotCount > 1) raw = raw.replace(/\.+$/, '');
            let res = raw !== '' ? addCommas(raw) : '';
            $(this).val(isNeg ? '-' + res : res);
        });

        $('.number-format').each(function() {
            if ($(this).val()) {
                $(this).val(addCommas($(this).val()));
            }
        });

        // دریافت اطلاعات ساعات و تعرفه‌های دوره
        function fetchDynamicData(callback) {
            let customerId = $('#customer_id').val();
            let periodId   = $('#period_id').val();

            if (customerId && periodId) {
                $.ajax({
                    url: "{{ route('ajax.period.rates') }}",
                    type: "GET",
                    data: { customer_id: customerId, period_id: periodId },
                    success: function(res) {
                        if (res.success) {
                            currentPeriodHours = res.hours || currentPeriodHours;
                            currentPeriodFlags = res.flags || currentPeriodFlags;

                            if (currentPeriodFlags.has_peak == 0) {
                                $('.purchase-peak-container').slideUp().find('input').prop('required', false).val(0);
                            } else {
                                $('.purchase-peak-container').slideDown().find('input').prop('required', true);
                            }

                            if (currentPeriodFlags.has_friday == 0) {
                                $('.friday-container').slideUp().find('input').prop('required', false).val(0);
                            } else {
                                $('.friday-container').slideDown().find('input').prop('required', true);
                            }

                            calculateTotalActiveEnergy();
                            if (typeof callback === 'function') callback();
                        }
                    }
                });
            }
        }

        $('#customer_id, #period_id').on('change', function() {
            fetchDynamicData();
        });

        if ($('#customer_id').val() && $('#period_id').val()) {
            fetchDynamicData();
        }

        // محاسبه کل انرژی مصرفی و میانگین توان
        function calculateTotalActiveEnergy() {
            let mid    = parseFloat(removeCommas($('[name="all_mid_use"]').val())) || 0;
            let peak   = parseFloat(removeCommas($('[name="all_pik_use"]').val())) || 0;
            let low    = parseFloat(removeCommas($('[name="all_low_use"]').val())) || 0;
            let friday = parseFloat(removeCommas($('[name="all_friday_use"]').val())) || 0;

            let totalEnergy = mid + peak + low + friday;
            $('#total-active-energy').text(addCommas(totalEnergy));

            let totalHours = currentPeriodHours.total || (currentPeriodHours.mid + currentPeriodHours.peak + currentPeriodHours.low + currentPeriodHours.friday);
            if (totalHours > 0) {
                let avgPower = totalEnergy / totalHours;
                avgPower = Math.round(avgPower * 100) / 100;
                $('#avg-active-power').text(addCommas(avgPower));
            } else {
                $('#avg-active-power').text('0');
            }
        }

        $(document).on('input', '.calc-total', calculateTotalActiveEnergy);

        // تبدیل خودکار kW پایه به kWh بازه‌ها
        $(document).on('input', '.purchase-power-kw', function() {
            let $row = $(this).closest('.purchase-item');
            let kw = parseFloat(removeCommas($(this).val())) || 0;

            let midH  = currentPeriodHours.mid || 0;
            let peakH = currentPeriodHours.peak || 0;
            let lowH  = currentPeriodHours.low || 0;
            let friH  = currentPeriodHours.friday || 0;

            $row.find('[data-field="mid_usage"]').val(addCommas(Math.round(kw * midH)));
            $row.find('[data-field="peak_usage"]').val(addCommas(Math.round(kw * peakH)));
            $row.find('[data-field="low_usage"]').val(addCommas(Math.round(kw * lowH)));
            $row.find('[data-field="friday_usage"]').val(addCommas(Math.round(kw * friH)));
        });

        // تبدیل معکوس kWh به kW پایه
        $(document).on('input', '.kwh-input', function() {
            let $row = $(this).closest('.purchase-item');
            let periodType = $(this).data('period');
            let kwh = parseFloat(removeCommas($(this).val())) || 0;
            let h = currentPeriodHours[periodType] || 0;

            if (h > 0) {
                let kw = Math.round((kwh / h) * 1000) / 1000;
                $row.find('.purchase-power-kw').val(addCommas(kw));
            }
        });

        // مدیریت ایندکس‌های ردیف‌های خرید
        function reindexPurchases() {
            $container.find('.purchase-item').each(function (newIdx) {
                $(this).attr('data-index', newIdx);
                $(this).find('[data-field]').each(function () {
                    const field = $(this).data('field');
                    $(this).attr('name', `purchases[${newIdx}][${field}]`);
                });
            });
        }

        function buildRow(index) {
            let optHtml = '<option value="">انتخاب نوع...</option>';
            Object.keys(purchaseOptions).forEach(k => {
                optHtml += `<option value="${k}">${purchaseOptions[k]}</option>`;
            });

            return `
            <div class="purchase-item shadow-sm mb-3 p-3 bg-white border rounded" data-index="${index}" data-editing="1">
                <div class="row g-2 align-items-center mb-2">
                    <div class="col-xl-3 col-md-4">
                        <label class="form-label fs-13 mb-1 fw-bold text-primary">میزان خرید پایه (کیلووات kW)</label>
                        <input type="text" inputmode="decimal" class="form-control border-primary number-format purchase-power-kw" placeholder="مثال: 500" dir="ltr">
                    </div>
                    <div class="col-xl-3 col-md-4">
                        <label class="form-label fs-13 mb-1">نوع قرارداد خرید</label>
                        <select class="form-select" data-field="type" name="purchases[${index}][type]" required>${optHtml}</select>
                    </div>
                </div>
                <hr class="text-muted opacity-25 my-2">
                <div class="row g-2 align-items-center">
                    <div class="col-xl-2 col-md-3 col-6">
                        <label class="form-label fs-12 mb-1">خرید میانبار (kWh)</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="mid" data-field="mid_usage" required dir="ltr">
                    </div>
                    <div class="col-xl-1 col-md-3 col-6">
                        <label class="form-label fs-12 mb-1">نرخ میانبار</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="mid_rate" dir="ltr">
                    </div>
                    <div class="col-xl-2 col-md-3 col-6 purchase-peak-container">
                        <label class="form-label fs-12 mb-1">خرید پیک (kWh)</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="peak" data-field="peak_usage" required dir="ltr">
                    </div>
                    <div class="col-xl-1 col-md-3 col-6 purchase-peak-container">
                        <label class="form-label fs-12 mb-1">نرخ پیک</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="peak_rate" dir="ltr">
                    </div>
                    <div class="col-xl-2 col-md-3 col-6">
                        <label class="form-label fs-12 mb-1">خرید کمبار (kWh)</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="low" data-field="low_usage" required dir="ltr">
                    </div>
                    <div class="col-xl-1 col-md-3 col-6">
                        <label class="form-label fs-12 mb-1">نرخ کمبار</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="low_rate" dir="ltr">
                    </div>
                    <div class="col-xl-2 col-md-3 col-6 friday-container">
                        <label class="form-label fs-12 mb-1">خرید جمعه (kWh)</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="friday" data-field="friday_usage" required dir="ltr">
                    </div>
                    <div class="col-xl-1 col-md-3 col-6 friday-container">
                        <label class="form-label fs-12 mb-1">نرخ جمعه</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="friday_rate" dir="ltr">
                    </div>
                    <div class="col-12 text-end mt-3 border-top pt-2">
                        <button type="button" class="btn btn-sm btn-outline-primary edit-purchase d-none">ویرایش</button>
                        <button type="button" class="btn btn-sm btn-success save-purchase">تایید ردیف</button>
                        <button type="button" class="btn btn-sm btn-outline-danger remove-item">حذف</button>
                    </div>
                </div>
            </div>`;
        }

        $('#add-purchase').on('click', function () {
            const nextIdx = $container.find('.purchase-item').length;
            $container.append(buildRow(nextIdx));
            if (currentPeriodFlags.has_peak == 0) {
                $container.find('.purchase-item:last .purchase-peak-container').hide();
            }
            if (currentPeriodFlags.has_friday == 0) {
                $container.find('.purchase-item:last .friday-container').hide();
            }
        });

        $(document).on('click', '.save-purchase', function () {
            const $row = $(this).closest('.purchase-item');
            $row.attr('data-editing', '0');
            $(this).addClass('d-none');
            $row.find('.edit-purchase').removeClass('d-none');
        });

        $(document).on('click', '.edit-purchase', function () {
            const $row = $(this).closest('.purchase-item');
            $row.attr('data-editing', '1');
            $(this).addClass('d-none');
            $row.find('.save-purchase').removeClass('d-none');
        });

        $(document).on('click', '.remove-item', function () {
            $(this).closest('.purchase-item').remove();
            reindexPurchases();
        });

        // ۲. تابع درج خودکار ردیف‌های خرید استخراج‌شده توسط AI
        function populatePurchases(purchasesList) {
            if (!Array.isArray(purchasesList) || purchasesList.length === 0) return;

            $container.empty();

            purchasesList.forEach((p, idx) => {
                let mid    = parseFloat(removeCommas(p.mid_usage)) || 0;
                let peak   = parseFloat(removeCommas(p.peak_usage)) || 0;
                let low    = parseFloat(removeCommas(p.low_usage)) || 0;
                let friday = parseFloat(removeCommas(p.friday_usage)) || 0;

                if (mid === 0 && peak === 0 && low === 0 && friday === 0) return;

                $container.append(buildRow(idx));
                let $row = $container.find(`.purchase-item[data-index="${idx}"]`);

                $row.find('[data-field="mid_usage"]').val(addCommas(mid));
                $row.find('[data-field="peak_usage"]').val(addCommas(peak));
                $row.find('[data-field="low_usage"]').val(addCommas(low));
                $row.find('[data-field="friday_usage"]').val(addCommas(friday));

                if (p.mid_rate)    $row.find('[data-field="mid_rate"]').val(addCommas(p.mid_rate));
                if (p.peak_rate)   $row.find('[data-field="peak_rate"]').val(addCommas(p.peak_rate));
                if (p.low_rate)    $row.find('[data-field="low_rate"]').val(addCommas(p.low_rate));
                if (p.friday_rate) $row.find('[data-field="friday_rate"]').val(addCommas(p.friday_rate));

                if (p.type) {
                    $row.find('[data-field="type"]').val(String(p.type));
                }

                if (currentPeriodHours.mid > 0 && mid > 0) {
                    let kw = Math.round((mid / currentPeriodHours.mid) * 100) / 100;
                    $row.find('.purchase-power-kw').val(addCommas(kw));
                }

                if (currentPeriodFlags.has_peak == 0) {
                    $row.find('.purchase-peak-container').hide().find('input').prop('required', false);
                }
                if (currentPeriodFlags.has_friday == 0) {
                    $row.find('.friday-container').hide().find('input').prop('required', false);
                }

                $row.attr('data-editing', '1');
                $row.find('.edit-purchase').addClass('d-none');
                $row.find('.save-purchase').removeClass('d-none');
            });

            reindexPurchases();
        }

        // ۳. منطق بارگذاری هوش مصنوعی (AI Upload)
        $('#btn-trigger-energy').on('click', function() {
            $('#ai-energy-file').click();
        });

        $('#ai-energy-file').on('change', function() {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                this.value = '';
                uploadBillFile(file, 'energy');
            }
        });

        $('#btn-trigger-transit').on('click', function() {
            $('#ai-transit-file').click();
        });

        $('#ai-transit-file').on('change', function() {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                this.value = '';
                uploadBillFile(file, 'transit');
            }
        });
        function ensureHiddenInput(name, value) {
            let $form = $('#consumption-form');
            let $input = $form.find(`input[name="${name}"]`);
            if ($input.length === 0) {
                $input = $(`<input type="hidden" name="${name}" id="${name}">`);
                $form.prepend($input);
            }
            $input.val(value);
            return $input;
        }

        async function uploadBillFile(file, type) {
            if (!file) return;

            let $btn     = (type === 'energy') ? $('#btn-trigger-energy') : $('#btn-trigger-transit');
            let $loading = (type === 'energy') ? $('#ai-energy-loading') : $('#ai-transit-loading');
            let $badge   = (type === 'energy') ? $('#energy-status-badge') : $('#transit-status-badge');
            let $form    = $('#consumption-form');

            // تعریف در اسکوپ سراسری/بالایی تا همه توابع به آن دسترسی داشته باشند


            $btn.prop('disabled', true);
            $loading.removeClass('d-none').text('در حال آماده‌سازی و تبدیل باکیفیت سند...');

            let formData = new FormData();
            formData.append('bill_file', file);
            formData.append('bill_type', type);
            formData.append('_token', '{{ csrf_token() }}');

            // تبدیل صفحه اول PDF به تصویر شارپ PNG در حافظه
            if (file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf')) {
                try {
                    let imageBlob = await renderPdfFirstPageToImage(file);
                    formData.append('rendered_image', imageBlob, 'converted_page.png');
                } catch (err) {
                    console.warn('تبدیل PDF در کلاینت ناموفق بود، فایل خام ارسال می‌شود:', err);
                }
            }

            $loading.text('در حال استخراج و تحلیل ارقام صورتحساب...');

            $.ajax({
                url: "{{ route('ajax.extract.bill') }}",
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    $btn.prop('disabled', false);
                    $loading.addClass('d-none');

                    if (response && response.success) {
                        $badge.removeClass('bg-danger bg-secondary-subtle text-secondary')
                            .addClass('bg-success text-white')
                            .text('با موفقیت استخراج شد');

                        // استخراج ریشه‌ای آبجکت داده‌ها با پوشش چندلایه
                        let rootData = response.data || {};
                        let extracted = rootData.data ? rootData.data : rootData;

                        console.log("Raw Extracted Payload:", extracted);

                        if (type === 'energy') {
                            // ۱. مسیر فایل موقت
                            ensureHiddenInput('temp_energy_bill_file', response.temp_file_path || '');

                            // ۲. ادغام داده‌های مالی
                            let fin = Object.assign({}, extracted.official_financials || {}, extracted);
                            window.officialEnergyPayload = fin;
                            ensureHiddenInput('official_energy_data', JSON.stringify(fin));

                            // ۳. مقداردهی مشترک و دوره
                            let customerId = response.customer_id || extracted.customer_id;
                            let periodId   = response.period_id || extracted.period_id;

                            if (customerId) $('#customer_id').val(String(customerId)).trigger('change');
                            if (periodId)   $('#period_id').val(String(periodId)).trigger('change');

                            // ۴. درج مصارف چهارگانه در فیلدهای اصلی فرم
                            let midUse  = extracted.all_mid_use ?? 0;
                            let peakUse = extracted.all_pik_use ?? extracted.all_peak_use ?? 0;
                            let lowUse  = extracted.all_low_use ?? 0;
                            let friUse  = extracted.all_friday_use ?? 0;
                            let recUse  = extracted.reactive_use ?? 0;

                            $('[name="all_mid_use"]').val(addCommas(midUse));
                            $('[name="all_pik_use"]').val(addCommas(peakUse));
                            $('[name="all_low_use"]').val(addCommas(lowUse));
                            $('[name="all_friday_use"]').val(addCommas(friUse));
                            $('[name="reactive_use"]').val(addCommas(recUse));

                            // ۵. توان‌ها و مانده‌ها
                            let usePwr = extracted.use_power ?? 0;
                            let cntPwr = extracted.contract_power ?? 0;
                            let debt   = extracted.debt ?? 0;
                            let adj    = extracted.adjustment ?? 0;

                            if (usePwr) $('[name="use_power"]').val(addCommas(usePwr));
                            if (cntPwr) $('#contract_power').val(addCommas(cntPwr));
                            $('[name="debt"]').val(addCommas(debt));
                            $('[name="adjustment"]').val(addCommas(adj));

                            // ۶. رندر بخش اقلام مالی رسمی
                            if (typeof renderOfficialEnergyInputs === 'function') {
                                renderOfficialEnergyInputs(fin);
                            }

                            // ۷. پر کردن خریدهای ماده ۱۶ / بورس / دوجانبه
                            let purchasesCount = 0;
                            let purchases = extracted.purchases || [];
                            if (Array.isArray(purchases) && purchases.length > 0) {
                                populatePurchases(purchases);
                                purchasesCount = purchases.length;
                            }

                            // به‌روزرسانی محاسبات
                            if (typeof fetchDynamicData === 'function') {
                                fetchDynamicData(function() {
                                    if (typeof calculateTotalActiveEnergy === 'function') {
                                        calculateTotalActiveEnergy();
                                    }
                                });
                            }

                            // نمایش پیام موفقیت با SweetAlert2
                            showSuccessAlert({
                                title: 'اطلاعات صورتحساب انرژی درج شد',
                                billId: extracted.bill_identifier || 'نامشخص',
                                periodText: (response.extracted_year && response.extracted_month)
                                    ? `${response.extracted_year}/${response.extracted_month}`
                                    : 'نامشخص',
                                purchasesCount: purchasesCount,
                                totalPayable: fin.total_payable ? addCommas(fin.total_payable) + ' ریال' : null
                            }, response);

                        } else if (type === 'transit') {
                            ensureHiddenInput('temp_transit_bill_file', response.temp_file_path || '');

                            let td = Object.assign({}, extracted.transit_data || {}, extracted);
                            window.officialTransitPayload = td;
                            ensureHiddenInput('official_transit_data', JSON.stringify(td));

                            if (typeof renderOfficialTransitInputs === 'function') {
                                renderOfficialTransitInputs(td);
                            }

                            showSuccessAlert({
                                title: 'فاکتور ترانزیت شبکه درج شد',
                                billId: extracted.bill_identifier || td.bill_number || 'ثبت شد',
                                periodText: (response.extracted_year && response.extracted_month)
                                    ? `${response.extracted_year}/${response.extracted_month}`
                                    : 'ثبت شد',
                                purchasesCount: null,
                                totalPayable: td.transit_total_payable ? addCommas(td.transit_total_payable) + ' ریال' : null
                            }, response);
                        }
                    } else {
                        handleBillError($badge, response.message || 'سند نامعتبر تشخیص داده شد.');
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false);
                    $loading.addClass('d-none');
                    let msg = xhr.responseJSON?.message || 'خطا در ارتباط با سرور یا تصویر نامرتبط است.';
                    handleBillError($badge, msg);
                }
            });
        }

        // ۴. توابع Hybrid UX (درخشش سبز فیلدها + Toast گوشه صفحه + مودال هشدار در صورت نقص)
        function highlightAiFilledInputs() {
            let $inputs = $('input.form-control, select.form-select').not('[type="hidden"], [type="file"]');

            $inputs.each(function() {
                let val = $(this).val();
                if (val !== '' && val !== '0' && val !== null) {
                    let $target = $(this).hasClass('select2-hidden-accessible')
                        ? $(this).next('.select2-container').find('.select2-selection')
                        : $(this);

                    $target.removeClass('ai-glow-fade').addClass('ai-glow-active');

                    setTimeout(() => {
                        $target.addClass('ai-glow-fade').removeClass('ai-glow-active');
                    }, 1200);
                }
            });
        }

        function showSuccessAlert(info, response) {
            highlightAiFilledInputs();

            let missingWarnings = [];
            if (!response.customer_id) missingWarnings.push(`شناسه قبض (${info.billId}) در لیست مشترکین یافت نشد؛ لطفاً مشترک را دستی انتخاب کنید.`);
            if (!response.period_id)   missingWarnings.push(`دوره صورتحساب (${info.periodText}) در سیستم یافت نشد؛ لطفاً دوره را دستی انتخاب کنید.`);
            (response.quality_warnings || []).forEach(warning => missingWarnings.push(warning));

            if (missingWarnings.length > 0 && typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: '<span style="font-size: 16px; font-weight: 700; color: #143d2b;">ارقام خوانده شدند (نیاز به انتخاب دستی)</span>',
                    html: `
                        <div class="text-start fs-12" style="direction: rtl; line-height: 1.9;">
                            <p class="mb-2 text-dark fw-bold"><i class="ri-eye-line align-middle me-1"></i> نتیجه استخراج در فرم درج شد؛ موارد زیر را با اصل قبض تطبیق دهید.</p>
                            <div class="p-2 rounded bg-warning-subtle text-dark border border-warning">
                                <strong>موارد نیازمند بررسی:</strong>
                                <ul class="mb-0 ps-3 mt-1">
                                    ${missingWarnings.map(w => `<li>${w}</li>`).join('')}
                                </ul>
                            </div>
                        </div>
                    `,
                    confirmButtonText: 'متوجه شدم',
                    confirmButtonColor: '#143d2b'
                });
                return;
            }

            if (typeof Swal !== 'undefined') {
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-start',
                    showConfirmButton: false,
                    timer: 4200,
                    timerProgressBar: true,
                    customClass: { popup: 'ai-toast-popup' },
                    didOpen: (toast) => {
                        toast.addEventListener('mouseenter', Swal.stopTimer);
                        toast.addEventListener('mouseleave', Swal.resumeTimer);
                    }
                });

                Toast.fire({
                    icon: 'success',
                    title: `<span style="font-size: 13.5px; font-weight: 700; color: #143d2b;">${info.title}</span>`,
                    html: `
                        <div class="fs-11 text-muted mt-1" style="direction: rtl; text-align: right;">
                            <span>شناسه: <b class="text-dark font-monospace">${info.billId}</b></span> |
                            <span>دوره: <b class="text-dark">${info.periodText}</b></span>
                            ${info.totalPayable ? `<div class="mt-1 text-primary fw-bold">قابل پرداخت: ${info.totalPayable}</div>` : ''}
                        </div>
                    `
                });
            }
        }

        function handleBillError($badge, message) {
            $badge.removeClass('bg-success bg-secondary-subtle text-secondary')
                .addClass('bg-danger text-white')
                .text('خطا در اعتبارسنجی سند');

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: '<span style="font-size: 16px; font-weight: 700; color: #854d0e;">سند نامعتبر یا غیرقابل پردازش</span>',
                    text: message,
                    confirmButtonText: 'اصلاح و تلاش مجدد',
                    confirmButtonColor: '#854d0e'
                });
            } else {
                alert(message);
            }
        }

        // ۵. تبدیل صفحه اول PDF به تصویر شارپ PNG در حافظه
        function renderPdfFirstPageToImage(file) {
            return new Promise((resolve, reject) => {
                let reader = new FileReader();
                reader.onload = function(e) {
                    let typedArray = new Uint8Array(e.target.result);
                    pdfjsLib.getDocument(typedArray).promise.then(pdf => {
                        pdf.getPage(1).then(page => {
                            let viewport = page.getViewport({ scale: 2.5 });
                            let canvas = document.createElement('canvas');
                            let context = canvas.getContext('2d');
                            canvas.height = viewport.height;
                            canvas.width = viewport.width;

                            page.render({ canvasContext: context, viewport: viewport }).promise.then(() => {
                                canvas.toBlob(blob => {
                                    blob ? resolve(blob) : reject(new Error('Canvas toBlob failed'));
                                }, 'image/png', 0.95);
                            }).catch(reject);
                        }).catch(reject);
                    }).catch(reject);
                };
                reader.onerror = reject;
                reader.readAsArrayBuffer(file);
            });
        }

        // ۱. فیلدهای رسمی انرژی و ترانزیت
        const officialEnergyFields = [
            { key: 'energy_price',       label: 'بهای انرژی شبکه (نیابت)' },
            { key: 'difference_price',   label: 'مابه‌التفاوت اجرای مقررات' },
            { key: 'renewable_price',    label: 'ماده ۱۶ جهش تولید (تجدیدپذیر)' },
            { key: 'fuel_price',         label: 'سوخت نیروگاهی (تبصره ۱۴)' },
            { key: 'abonman',            label: 'آبونمان' },
            { key: 'tax',                label: 'مالیات بر ارزش افزوده (۱۰٪)' },
            { key: 'charge',             label: 'عوارض برق (۱۰٪)' },
            { key: 'abuse_power_price',  label: 'تجاوز از قدرت (دیماند)' },
            { key: 'reactive_price',     label: 'بهای توان راکتیو' },
            { key: 'unused_deduction',   label: 'بستانکاری بازخرید عدم مصرف' },
            { key: 'current_total',      label: 'صورتحساب دوره جاری' },
            { key: 'total_payable',      label: 'مبلغ کل قابل پرداخت قبض', highlight: true }
        ];

        const officialTransitFields = [
            { key: 'transit_kwh',           label: 'انرژی مشمول ترانزیت (kWh)' },
            { key: 'transit_rate',          label: 'نرخ مصوب ترانزیت (ریال)' },
            { key: 'transit_base_price',    label: 'هزینه ترانزیت خالص (ریال)' },
            { key: 'transit_tax',           label: 'مالیات ترانزیت (۱۰٪)' },
            { key: 'transit_debt',          label: 'بدهی / بستانکاری ترانزیت (ریال)' },
            { key: 'transit_adjustment',    label: 'تعدیلات ترانزیت (ریال)' },
            { key: 'transit_total_payable', label: 'مبلغ کل فاکتور ترانزیت', highlight: true }
        ];

// ۲. توابع رندر اینپوت‌ها در سطح اسکوپ اصلی
        function renderOfficialEnergyInputs(fin) {
            fin = fin || {};
            let html = '';
            officialEnergyFields.forEach(item => {
                let val = fin[item.key] !== undefined && fin[item.key] !== null ? addCommas(fin[item.key]) : '0';
                let borderClass = item.highlight ? 'border-success bg-success-subtle fw-bold text-success' : 'border-light-subtle';

                html += `
        <div class="col-xl-3 col-md-4 col-sm-6">
            <label class="form-label fs-11 text-muted mb-1 d-block text-truncate" title="${item.label}">${item.label}</label>
            <div class="input-group input-group-sm">
                <input type="text" inputmode="decimal"
                       class="form-control number-format official-energy-input font-monospace text-start ${borderClass}"
                       data-key="${item.key}" value="${val}" dir="ltr">
                <span class="input-group-text fs-10 px-1 bg-light text-muted">ریال</span>
            </div>
        </div>`;
            });

            $('#official-energy-items').html(html);
            $('#official-financial-card').removeClass('d-none');
            $('#energy-financial-section').removeClass('d-none');
            syncOfficialDataToJson();
        }

        function renderOfficialTransitInputs(fin) {
            fin = fin || {};
            let html = '';
            officialTransitFields.forEach(item => {
                let val = fin[item.key] !== undefined && fin[item.key] !== null ? addCommas(fin[item.key]) : '0';
                let borderClass = item.highlight ? 'border-warning bg-warning-subtle fw-bold text-dark' : 'border-light-subtle';
                let unit = item.key === 'transit_kwh' ? 'kWh' : 'ریال';

                html += `
        <div class="col-xl-3 col-md-4 col-sm-6">
            <label class="form-label fs-11 text-muted mb-1 d-block text-truncate" title="${item.label}">${item.label}</label>
            <div class="input-group input-group-sm">
                <input type="text" inputmode="decimal"
                       class="form-control number-format official-transit-input font-monospace text-start ${borderClass}"
                       data-key="${item.key}" value="${val}" dir="ltr">
                <span class="input-group-text fs-10 px-1 bg-light text-muted">${unit}</span>
            </div>
        </div>`;
            });

            $('#official-transit-items').html(html);
            $('#official-financial-card').removeClass('d-none');
            $('#transit-financial-section').removeClass('d-none');
            syncOfficialDataToJson();
        }

// ۳. اتصال رویداد دکمه‌های ورود دستی
        $(document).on('click', '#btn-manual-energy', function () {
            renderOfficialEnergyInputs(window.officialEnergyPayload || {});
            if ($('#energy-financial-section').length) {
                $('html, body').animate({
                    scrollTop: $('#energy-financial-section').offset().top - 90
                }, 300);
            }
            $(this).removeClass('btn-outline-success').addClass('btn-success text-white');
        });

        $(document).on('click', '#btn-manual-transit', function () {
            renderOfficialTransitInputs(window.officialTransitPayload || {});
            if ($('#transit-financial-section').length) {
                $('html, body').animate({
                    scrollTop: $('#transit-financial-section').offset().top - 90
                }, 300);
            }
            $(this).removeClass('btn-outline-warning').addClass('btn-warning text-dark');
        });







        function syncOfficialDataToJson() {
            let energyData = Object.assign({}, window.officialEnergyPayload || {});
            let hasEnergyInputs = false;

            $('.official-energy-input').each(function() {
                let key = $(this).data('key');
                if (key) {
                    hasEnergyInputs = true;
                    let val = removeCommas($(this).val());
                    energyData[key] = val !== '' ? (parseFloat(val) || 0) : 0;
                }
            });

            if (hasEnergyInputs || Object.keys(energyData).length > 0) {
                window.officialEnergyPayload = energyData;
                ensureHiddenInput('official_energy_data', JSON.stringify(energyData));
            }

            let transitData = Object.assign({}, window.officialTransitPayload || {});
            let hasTransitInputs = false;

            $('.official-transit-input').each(function() {
                let key = $(this).data('key');
                if (key) {
                    hasTransitInputs = true;
                    let val = removeCommas($(this).val());
                    transitData[key] = val !== '' ? (parseFloat(val) || 0) : 0;
                }
            });

            if (hasTransitInputs || Object.keys(transitData).length > 0) {
                window.officialTransitPayload = transitData;
                ensureHiddenInput('official_transit_data', JSON.stringify(transitData));
            }
        }

        // به‌روزرسانی در لحظه هنگام تایپ در هر کدام از فیلدهای رسمی
        $(document).on('input', '.official-energy-input, .official-transit-input', function() {
            syncOfficialDataToJson();
        });

        // مدیریت ارسال نهایی فرم (Submit)
        $('#consumption-form').on('submit', function (e) {
            // همگام‌سازی آخرین تغییرات ارقام به صورت رشته JSON در فیلدهای پنهان
            syncOfficialDataToJson();

            // حذف کاماها از فیلدهای عددی فرم فیزیکی
            $('.number-format').each(function() {
                $(this).val(removeCommas($(this).val()));
            });

            // فعال‌سازی تمام ردیف‌های خرید و تنظیم ایندکس‌ها جهت ارسال کامل آرایه purchases
            $container.find('.purchase-item').attr('data-editing', '1');
            reindexPurchases();

            // چاپ خروجی نهایی در کنسول برای کنترل و ردگیری
            console.log("Submitting Official Form Payload:", {
                temp_energy_file:  $('#temp_energy_bill_file').val(),
                official_energy:   $('#official_energy_data').val(),
                temp_transit_file: $('#temp_transit_bill_file').val(),
                official_transit:  $('#official_transit_data').val()
            });
        });

        $(document).on('input', '.official-energy-input, .official-transit-input', function() {
            syncOfficialDataToJson();
        });

        // ثبت نهایی فرم: پاک‌سازی کاماها، همگام‌سازی داده‌های رسمی و ایندکس‌گذاری
        $('#consumption-form').on('submit', function () {
            syncOfficialDataToJson();
            $('.number-format').each(function() {
                $(this).val(removeCommas($(this).val()));
            });
            $container.find('.purchase-item').attr('data-editing', '1');
            reindexPurchases();
        });
    });

    $('#btn-manual-energy').on('click', function () {
        $('#official-financial-card').removeClass('d-none');
        $('#energy-financial-section').removeClass('d-none');

        // اگر قبلاً هوش مصنوعی دیتایی نگذاشته بود، آبجکت خالی اولیه رندر شود
        if (!window.officialEnergyPayload || Object.keys(window.officialEnergyPayload).length === 0) {
            window.officialEnergyPayload = {
                energy_price: 0,
                difference_price: 0,
                renewable_price: 0,
                fuel_price: 0,
                abonman: 0,
                tax: 0,
                charge: 0,
                abuse_power_price: 0,
                reactive_price: 0,
                unused_deduction: 0,
                current_total: 0,
                total_payable: 0
            };
        }

        renderOfficialEnergyInputs(window.officialEnergyPayload);

        // اسکرول نرم به بخش اقلام مالی
        $('html, body').animate({
            scrollTop: $('#energy-financial-section').offset().top - 80
        }, 400);

        // تغییر استایل دکمه به حالت فعال
        $(this).removeClass('btn-outline-success').addClass('btn-success text-white');
    });

    // کلیک روی ورود دستی اقلام فاکتور ترانزیت
    $('#btn-manual-transit').on('click', function () {
        $('#official-financial-card').removeClass('d-none');
        $('#transit-financial-section').removeClass('d-none');

        if (!window.officialTransitPayload || Object.keys(window.officialTransitPayload).length === 0) {
            window.officialTransitPayload = {
                transit_kwh: 0,
                transit_rate: 0,
                transit_base_price: 0,
                transit_tax: 0,
                transit_debt: 0,
                transit_adjustment: 0,
                transit_total_payable: 0
            };
        }

        renderOfficialTransitInputs(window.officialTransitPayload);

        $('html, body').animate({
            scrollTop: $('#transit-financial-section').offset().top - 80
        }, 400);

        $(this).removeClass('btn-outline-warning').addClass('btn-warning text-dark');
    });

    // مدیریت دکمه‌های پاک‌کردن فایل‌های دستی
    $('#manual_energy_file').on('change', function () {
        $('#btn-clear-manual-energy').toggleClass('d-none', !this.files.length);
    });
    $('#btn-clear-manual-energy').on('click', function () {
        $('#manual_energy_file').val('');
        $(this).addClass('d-none');
    });

    $('#manual_transit_file').on('change', function () {
        $('#btn-clear-manual-transit').toggleClass('d-none', !this.files.length);
    });
    $('#btn-clear-manual-transit').on('click', function () {
        $('#manual_transit_file').val('');
        $(this).addClass('d-none');
    });
</script>
