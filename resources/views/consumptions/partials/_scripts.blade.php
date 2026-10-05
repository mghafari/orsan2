<script>
    // توابع کمکی تبدیل و قالب‌بندی اعداد (پشتیبانی کامل از ارقام منفی و اعشاری)
    function removeCommas(str) {
        if (str === null || str === undefined) return '';
        return (str + '').replace(/,/g, '');
    }

    function addCommas(nStr) {
        if (nStr === null || nStr === undefined || nStr === '') return '';
        let str = String(nStr).trim();
        let isNegative = str.startsWith('-');
        let clean = str.replace(/[^0-9.]/g, '');
        if (!clean) return '0';
        let parts = clean.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        return (isNegative ? '-' : '') + parts.join('.');
    }

    $(document).ready(function () {
        const purchaseOptions = @json(\App\Models\Purchase::TYPE_TITLE);
        let currentPeriodHours = { mid: 0, peak: 0, low: 0, friday: 0, total: 0 };
        let currentPeriodFlags = { has_peak: 1, has_friday: 1 };
        const $container =$('#purchase-container'); // رفع مشکل آیدی کانتینر

        $('.select2').select2({ placeholder: "جستجوی مشترک...", width: '100%', dir: "rtl" });

        // پر کردن قدرت قراردادی از روی مشترک
        $('#customer_id').on('change', function() {
            const selectedOption = $(this).find('option:selected');
            if (selectedOption.val()) {
                const contractPower = selectedOption.data('contract-power');
                $('#contract_power').val(addCommas(contractPower));
            } else {
                $('#contract_power').val('');
            }
        });

        // سه‌رقم سه‌رقم کردن لحظه‌ای ورودی‌ها
        $(document).on('input', '.number-format', function() {
            let isNeg = $(this).val().trim().startsWith('-');
            let raw = $(this).val().replace(/[^0-9.]/g, '');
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

        // دریافت اطلاعات ساعات و پرچم‌های دوره از کنترلر
        function fetchDynamicData(callback) {
            let customerId = $('#customer_id').val();
            let periodId = $('#period_id').val();

            if (customerId && periodId) {
                $.ajax({
                    url: "{{ route('ajax.period.rates') }}",
                    type: "GET",
                    data: { customer_id: customerId, period_id: periodId },
                    success: function(res) {
                        if (res.success) {
                            currentPeriodHours = res.hours;
                            currentPeriodFlags = res.flags;

                            if (currentPeriodFlags.has_peak == 0) {
                                $('.purchase-peak-container').slideUp().find('input').prop('required', false).val(0);                             } else {$('.purchase-peak-container').slideDown().find('input').prop('required', true);
                            }

                            if (currentPeriodFlags.has_friday == 0) {
                                $('.friday-container').slideUp().find('input').prop('required', false).val(0);                             } else {$('.friday-container').slideDown().find('input').prop('required', true);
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
            let mid = parseFloat(removeCommas($('[name="all_mid_use"]').val())) || 0;
            let peak = parseFloat(removeCommas($('[name="all_pik_use"]').val())) || 0;
            let low = parseFloat(removeCommas($('[name="all_low_use"]').val())) || 0;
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

        // تبدیل kW پایه به kWh بازه‌ها
        $(document).on('input', '.purchase-power-kw', function() {
            let $row =$(this).closest('.purchase-item');
            let kw = parseFloat(removeCommas($(this).val())) || 0;

            $row.find('[data-field="mid_usage"]').val(addCommas(kw * currentPeriodHours.mid));
            $row.find('[data-field="peak_usage"]').val(addCommas(kw * currentPeriodHours.peak));
            $row.find('[data-field="low_usage"]').val(addCommas(kw * currentPeriodHours.low));
            $row.find('[data-field="friday_usage"]').val(addCommas(kw * currentPeriodHours.friday));
        });

        // تبدیل معکوس kWh به kW پایه
        $(document).on('input', '.kwh-input', function() {
            let $row =$(this).closest('.purchase-item');
            let periodType = $(this).data('period');
            let kwh = parseFloat(removeCommas($(this).val())) || 0;
            let h = currentPeriodHours[periodType] || 0;

            if (h > 0) {
                let kw = Math.round((kwh / h) * 1000) / 1000;
                $row.find('.purchase-power-kw').val(addCommas(kw));
            }
        });

        // مدیریت ردیف‌های خرید
        function reindexPurchases() {
            $container.find('.purchase-item').each(function (newIdx) {
                $(this).attr('data-index', newIdx);$(this).find('[data-field]').each(function () {
                    const field = $(this).data('field');$(this).attr('name', `purchases[${newIdx}][${field}]`);
                });
            });
        }

        function buildRow(index) {
            let optHtml = '<option value="">انتخاب نوع...</option>';
            Object.keys(purchaseOptions).forEach(k => {
                optHtml += `<option value="${k}">${purchaseOptions[k]}</option>`;
            });

            return `
            <div class="purchase-item shadow-sm" data-index="${index}" data-editing="1">
                <div class="row g-2 align-items-center mb-2">
                    <div class="col-xl-3 col-md-4">
                        <label class="form-label fs-13 mb-1 fw-bold text-primary">میزان خرید پایه (کیلووات - kW)</label>
                        <input type="text" inputmode="decimal" class="form-control border-primary number-format purchase-power-kw" placeholder="مثال: 500" dir="ltr">
                    </div>
                    <div class="col-xl-2 col-md-4">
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
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="mid_rate" required dir="ltr">
                    </div>
                    <div class="col-xl-2 col-md-3 col-6 purchase-peak-container">
                        <label class="form-label fs-12 mb-1">خرید پیک (kWh)</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="peak" data-field="peak_usage" required dir="ltr">
                    </div>
                    <div class="col-xl-1 col-md-3 col-6 purchase-peak-container">
                        <label class="form-label fs-12 mb-1">نرخ پیک</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="peak_rate" required dir="ltr">
                    </div>
                    <div class="col-xl-2 col-md-3 col-6">
                        <label class="form-label fs-12 mb-1">خرید کمبار (kWh)</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="low" data-field="low_usage" required dir="ltr">
                    </div>
                    <div class="col-xl-1 col-md-3 col-6">
                        <label class="form-label fs-12 mb-1">نرخ کمبار</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="low_rate" required dir="ltr">
                    </div>
                    <div class="col-xl-2 col-md-3 col-6 friday-container">
                        <label class="form-label fs-12 mb-1">خرید جمعه (kWh)</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="friday" data-field="friday_usage" required dir="ltr">
                    </div>
                    <div class="col-xl-1 col-md-3 col-6 friday-container">
                        <label class="form-label fs-12 mb-1">نرخ جمعه</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="friday_rate" required dir="ltr">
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
            const $row = $(this).closest('.purchase-item');$row.attr('data-editing', '0');
            $(this).addClass('d-none');$row.find('.edit-purchase').removeClass('d-none');
        });

        $(document).on('click', '.edit-purchase', function () {
            const $row = $(this).closest('.purchase-item');$row.attr('data-editing', '1');
            $(this).addClass('d-none');$row.find('.save-purchase').removeClass('d-none');
        });

        $(document).on('click', '.remove-item', function () {$(this).closest('.purchase-item').remove();
            reindexPurchases();
        });

        // -------------------------------------------------------------
        // منطق هوش مصنوعی (AI Upload & Auto-fill)
        // -------------------------------------------------------------
        $('#btn-trigger-ai').on('click', function() {
            $('#ai-bill-file').click();
        });

        $('#ai-bill-file').on('change', function() {
            let file = this.files[0];
            if (!file) return;

            let formData = new FormData();
            formData.append('bill_file', file);
            formData.append('_token', '{{ csrf_token() }}');

            $('#btn-trigger-ai').prop('disabled', true);
            $('#ai-loading').removeClass('d-none');

            $.ajax({
                url: "{{ route('ajax.extract.bill') }}",
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    $('#btn-trigger-ai').prop('disabled', false);
                    $('#ai-loading').addClass('d-none');

                    if (response.success) {
                        let d = response.data?.data || response.data || {};

                        // انتخاب مشترک و دوره
                        if (response.customer_id) {
                            $('#customer_id').val(String(response.customer_id)).trigger('change');
                        }
                        if (response.period_id) {
                            $('#period_id').val(String(response.period_id)).trigger('change');
                        }

                        // مقادیر انرژی
                        $('[name="all_mid_use"]').val(addCommas(d.all_mid_use ?? 0));
                        $('[name="all_pik_use"]').val(addCommas(d.all_pik_use ?? 0));
                        $('[name="all_low_use"]').val(addCommas(d.all_low_use ?? 0));
                        $('[name="all_friday_use"]').val(addCommas(d.all_friday_use ?? 0));
                        $('[name="reactive_use"]').val(addCommas(d.reactive_use ?? 0));

                        // دیماند
                        if (d.use_power) $('[name="use_power"]').val(addCommas(d.use_power));
                        if (d.contract_power) $('#contract_power').val(addCommas(d.contract_power));

                        // مالی
                        $('[name="debt"]').val(addCommas(d.debt ?? 0));
                        $('[name="adjustment"]').val(addCommas(d.adjustment ?? 0));

                        // درج خریدها
                        let purchasesList = d.purchases || [];
                        if (Array.isArray(purchasesList) && purchasesList.length > 0) {
                            $container.empty();

                            purchasesList.forEach((p, idx) => {
                                let mid = parseFloat(removeCommas(p.mid_usage)) || 0;
                                let peak = parseFloat(removeCommas(p.peak_usage)) || 0;
                                let low = parseFloat(removeCommas(p.low_usage)) || 0;
                                let friday = parseFloat(removeCommas(p.friday_usage)) || 0;

                                if (mid === 0 && peak === 0 && low === 0 && friday === 0) return;

                                $container.append(buildRow(idx));
                                let $row =$container.find(`.purchase-item[data-index="${idx}"]`);

                                $row.find('[data-field="mid_usage"]').val(addCommas(mid));
                                $row.find('[data-field="peak_usage"]').val(addCommas(peak));
                                $row.find('[data-field="low_usage"]').val(addCommas(low));
                                $row.find('[data-field="friday_usage"]').val(addCommas(friday));

                                $row.find('[data-field="mid_rate"]').val(p.mid_rate ? addCommas(p.mid_rate) : '');
                                $row.find('[data-field="peak_rate"]').val(p.peak_rate ? addCommas(p.peak_rate) : '');
                                $row.find('[data-field="low_rate"]').val(p.low_rate ? addCommas(p.low_rate) : '');
                                $row.find('[data-field="friday_rate"]').val(p.friday_rate ? addCommas(p.friday_rate) : '');

                                // فعال‌سازی جهت انتخاب نوع خرید توسط کاربر
                                $row.attr('data-editing', '1');
                                $row.find('.edit-purchase').addClass('d-none');$row.find('.save-purchase').removeClass('d-none');
                            });

                            reindexPurchases();
                        }

                        fetchDynamicData(function() {
                            calculateTotalActiveEnergy();
                            $('#ai-review-alert').remove(); // حذف پیام قبلی در صورت آپلود مجدد
                            $('#consumption-form').prepend(`
                            <div id="ai-review-alert" class="alert alert-warning alert-dismissible fade show shadow-sm border-2 mb-4 d-flex align-items-center" role="alert">
                                <i class="ri-alert-line fs-22 me-2"></i>
                                <div style="color: red">
                                    <strong>توجه:</strong> اطلاعات صورتحساب به صورت خودکار جایگزین شد. لطفاً قبل از ثبت نهایی، ارقام دیماند، مصارف و ردیف‌های خرید را به دقت بررسی نمایید.
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        `);

                            // اسکرول نرم به ابتدای فرم جهت مشاهده کاربر
                            $('html, body').animate({
                                scrollTop: $("#consumption-form").offset().top - 80
                            }, 500);
                        });
                    }
                },
                error: function(xhr) {
                    $('#btn-trigger-ai').prop('disabled', false);
                    $('#ai-loading').addClass('d-none');
                    alert(xhr.responseJSON?.message || 'خطا در ارتباط با سرور.');
                }
            });
        });

        // پاک‌سازی کاماها قبل از سابمیت فرم
        $('#consumption-form').on('submit', function () {
            $('.number-format').each(function() {
                $(this).val(removeCommas($(this).val()));
            });
            $container.find('.purchase-item').attr('data-editing', '1');
            reindexPurchases();
        });
    });
    // نمایش پیام هشدار بررسی اطلاعات

</script>
