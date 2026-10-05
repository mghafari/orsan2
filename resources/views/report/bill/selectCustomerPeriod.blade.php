<div class="card custom-card shadow-sm border-0 mb-4">
    <div class="card-body p-3 p-md-4">
        <form action="{{ route('reports.bill') }}" method="GET" class="row g-3 align-items-end">
            {{-- انتخاب مشترک --}}
            <div class="col-lg-5 col-md-5">
                <label for="customerSelect" class="form-label fw-bold fs-13 text-dark">
                    <i class="ri-building-line text-custom-green me-1"></i> انتخاب مشترک صنعتی <span class="text-danger">*</span>
                </label>
                <select id="customerSelect" name="customer_id" class="form-select select2" required>
                    <option value="">-- جستجو و انتخاب مشترک --</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ (request('customer_id', request('customerId')) == $c->id) ? 'selected' : '' }}>
                            {{ $c->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- انتخاب دوره --}}
            <div class="col-lg-5 col-md-5">
                <label for="periodSelect" class="form-label fw-bold fs-13 text-dark">
                    <i class="ri-calendar-line text-custom-brown me-1"></i> دوره صورتحساب <span class="text-danger">*</span>
                </label>
                <select id="periodSelect" name="period_id" class="form-select" {{ empty(request('customer_id', request('customerId'))) ? 'disabled' : '' }} required>
                    <option value="">{{ empty(request('customer_id', request('customerId'))) ? 'ابتدا مشترک را انتخاب کنید' : '-- انتخاب دوره --' }}</option>
                    @if(isset($periods))
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" {{ (request('period_id', request('periodTypeId')) == $p->id) ? 'selected' : '' }}>
                                {{ $p->month_name ?? $p->month }} {{$p->year }}
                            </option>
                        @endforeach
                    @endif
                </select>
            </div>

            {{-- دکمه جستجو --}}
            <div class="col-lg-2 col-md-2">
                <button type="submit" class="btn btn-custom-green w-100 shadow-sm">
                    <i class="ri-search-line align-middle me-1"></i> مشاهده قبض
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        $(function () {
            const $customerSelect =$('#customerSelect');
            const $periodSelect =$('#periodSelect');
            const selectedPeriodId = "{{ request('period_id', request('periodTypeId')) }}";

            function loadPeriods(customerId, activePeriodId = null) {
                if (!customerId) {
                    $periodSelect.html('<option value="">ابتدا مشترک را انتخاب کنید</option>').prop('disabled', true);
                    return;
                }

                $periodSelect.prop('disabled', true).html('<option>در حال بارگذاری دوره‌ها...</option>');

                $.getJSON("{{ url('customers') }}/" + customerId + "/consumption-periods", function (response) {
                    if (response.success && response.data.length > 0) {
                        let options = '<option value="">-- انتخاب دوره --</option>';
                        $.each(response.data, function (i, item) {
                            const selected = (item.value == activePeriodId) ? 'selected' : '';
                            options += `<option value="${item.value}" ${selected}>${item.title}</option>`;
                        });
                        $periodSelect.html(options).prop('disabled', false);
                    } else {
                        $periodSelect.html('<option value="">هیچ دوره ثبتی یافت نشد</option>').prop('disabled', true);
                    }
                }).fail(function () {
                    $periodSelect.html('<option value="">خطا در دریافت دوره‌ها</option>').prop('disabled', true);
                });
            }

            $customerSelect.on('change', function () {
                loadPeriods($(this).val());
            });

            if ($customerSelect.val() && !selectedPeriodId) {
                loadPeriods($customerSelect.val());
            }
        });
    </script>
@endpush
