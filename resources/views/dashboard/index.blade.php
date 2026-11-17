@extends('dashboard.app')

@section('title', 'پیشخوان مدیریتی')
@section('page-title', 'پیشخوان پایش انرژی و عملیات')

@section('content')
    <!-- ردیف اول: کارت‌های KPI -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small d-block mb-1">مجموع مصرف دوره</span>
                        <h4 class="fw-bold mb-1">{{ number_format($stats['total_consumption'] ?? 18450) }} <small class="fs-6 fw-normal text-muted">MWh</small></h4>
                        <span class="badge bg-success bg-opacity-10 text-success small">
                            <i class="bi bi-arrow-down-short"></i> ۴.۲٪ بهینه‌تر از دوره قبل
                        </span>
                    </div>
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-lightning-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small d-block mb-1">مشترکین صنعتی فعال</span>
                        <h4 class="fw-bold mb-1">{{ $stats['active_clients'] ?? 64 }} <small class="fs-6 fw-normal text-muted">واحد</small></h4>
                        <span class="badge bg-info bg-opacity-10 text-info small">
                            <i class="bi bi-plus"></i> ۳ قرارداد جدید در ماه جاری
                        </span>
                    </div>
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-building-check"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small d-block mb-1">صورت‌حساب‌های صادرشده</span>
                        <h4 class="fw-bold mb-1">{{ number_format($stats['total_billed'] ?? 4280) }} <small class="fs-6 fw-normal text-muted">میلیون تومان</small></h4>
                        <span class="badge bg-warning bg-opacity-10 text-warning small">
                            ۸ صورت‌حساب در انتظار تایید
                        </span>
                    </div>
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small d-block mb-1">سرنخ‌های فعال CRM</span>
                        <h4 class="fw-bold mb-1">{{ $stats['crm_leads'] ?? 19 }} <small class="fs-6 fw-normal text-muted">فرصت</small></h4>
                        <span class="badge bg-success bg-opacity-10 text-success small">
                            نرخ تبدیل ۳۲٪
                        </span>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-funnel-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ردیف دوم: نمودارها -->
    <div class="row g-3 mb-4">
        <!-- نمودار روند مصرف به تفکیک بازه بار -->
        <div class="col-12 col-lg-8">
            <div class="card h-100">
                <div class="card-header bg-white border-0 pt-3 px-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0">روند مصرف انرژی دوره‌ای (به تفکیک بازه تعرفه)</h6>
                        <small class="text-muted">مقایسه مصرف کم‌باری، میان‌باری و پرباری در ۶ ماه اخیر</small>
                    </div>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary active">MWh</button>
                        <button type="button" class="btn btn-outline-secondary">ریالی</button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="consumptionTrendChart" style="min-height: 310px;"></div>
                </div>
            </div>
        </div>

        <!-- نمودار سهم تعرفه‌ها -->
        <div class="col-12 col-lg-4">
            <div class="card h-100">
                <div class="card-header bg-white border-0 pt-3 px-3">
                    <h6 class="fw-bold mb-0">توزیع بار مصرفی دوره</h6>
                    <small class="text-muted">سهم هر بازه زمانی از کل مصرف</small>
                </div>
                <div class="card-body d-flex flex-column justify-content-center">
                    <div id="tariffShareChart" style="min-height: 260px;"></div>
                    <div class="mt-3 pt-2 border-top d-flex justify-content-around text-center small">
                        <div>
                            <span class="text-muted d-block">ضریب بار میانگین</span>
                            <strong class="text-dark">۰.۸۴</strong>
                        </div>
                        <div>
                            <span class="text-muted d-block">دیماند قراردادی</span>
                            <strong class="text-primary">۴۲.۵ MW</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ردیف سوم: جدول صورت‌حساب‌ها و سرنخ‌های CRM -->
    <div class="row g-3">
        <!-- جدول آخرین محاسبات قبوض -->
        <div class="col-12 col-xl-8">
            <div class="card h-100">
                <div class="card-header bg-white border-0 pt-3 px-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">آخرین محاسبات دوره‌ای و صورت‌حساب‌ها</h6>
                    <a href="#" class="btn btn-sm btn-light text-primary">مشاهده همه</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-muted">
                            <tr>
                                <th class="ps-3">نام مشترک صنعتی</th>
                                <th>دوره قرائت</th>
                                <th>مصرف کل (kWh)</th>
                                <th>مبلغ نهایی (تومان)</th>
                                <th>وضعیت</th>
                                <th class="text-end pe-3">عملیات</th>
                            </tr>
                            </thead>
                            <tbody class="small">
                            @forelse($recentBills ?? [] as $bill)
                                <tr>
                                    <td class="ps-3 fw-medium">{{ $bill->client_name }}</td>
                                    <td>{{ $bill->period }}</td>
                                    <td>{{ number_format($bill->consumption) }}</td>
                                    <td class="fw-bold">{{ number_format($bill->amount) }}</td>
                                    <td>
                                        <span class="badge bg-{{ $bill->status_color }} bg-opacity-10 text-{{ $bill->status_color }}">
                                            {{ $bill->status_label }}
                                        </span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="#" class="btn btn-sm btn-light"><i class="bi bi-eye"></i></a>
                                    </td>
                                </tr>
                            @empty
                                <!-- داده‌های نمونه پیش‌فرض -->
                                <tr>
                                    <td class="ps-3 fw-medium">مجتمع فولاد و نورد کاوه</td>
                                    <td>آبان ۱۴۰۵</td>
                                    <td>۴,۱۲۰,۵۰۰</td>
                                    <td class="fw-bold">۹۸۵,۴۰۰,۰۰۰</td>
                                    <td><span class="badge bg-success bg-opacity-10 text-success">صادر شده</span></td>
                                    <td class="text-end pe-3"><button class="btn btn-sm btn-light"><i class="bi bi-file-earmark-text"></i></button></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 fw-medium">صنایع سیمان غرب</td>
                                    <td>آبان ۱۴۰۵</td>
                                    <td>۳,۴۸۰,۲۰۰</td>
                                    <td class="fw-bold">۸۱۲,۰۰۰,۰۰۰</td>
                                    <td><span class="badge bg-warning bg-opacity-10 text-warning">در انتظار تایید</span></td>
                                    <td class="text-end pe-3"><button class="btn btn-sm btn-light"><i class="bi bi-check2-circle"></i></button></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 fw-medium">پتروشیمی پارس جنوبی (واحد ۲)</td>
                                    <td>آبان ۱۴۰۵</td>
                                    <td>۶,۸۹۰,۰۰۰</td>
                                    <td class="fw-bold">۱,۶۴۰,۲۵۰,۰۰۰</td>
                                    <td><span class="badge bg-success bg-opacity-10 text-success">پرداخت شده</span></td>
                                    <td class="text-end pe-3"><button class="btn btn-sm btn-light"><i class="bi bi-file-earmark-text"></i></button></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 fw-medium">کارخانجات کاشی و سرامیک الوند</td>
                                    <td>مهر ۱۴۰۵</td>
                                    <td>۱,۹۵۰,۸۰۰</td>
                                    <td class="fw-bold">۴۳۰,۱۰۰,۰۰۰</td>
                                    <td><span class="badge bg-danger bg-opacity-10 text-danger">نیاز به بازبینی</span></td>
                                    <td class="text-end pe-3"><button class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></button></td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- پنل سرنخ‌های CRM -->
        <div class="col-12 col-xl-4">
            <div class="card h-100">
                <div class="card-header bg-white border-0 pt-3 px-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">سرنخ‌های جدید CRM</h6>
                    <a href="#" class="btn btn-sm btn-primary">+ سرنخ جدید</a>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-column gap-3">
                        <div class="p-2.5 border rounded-3 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold small">گروه صنعتی مپنا - واحد توربین</div>
                                <small class="text-muted">دیماند درخواستی: ۱۲ مگاوات</small>
                            </div>
                            <span class="badge bg-primary bg-opacity-10 text-primary">ارسال پروپوزال</span>
                        </div>

                        <div class="p-2.5 border rounded-3 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold small">شرکت داروسازی ابوریحان</div>
                                <small class="text-muted">دیماند درخواستی: ۳.۵ مگاوات</small>
                            </div>
                            <span class="badge bg-warning bg-opacity-10 text-warning">جلسه فنی</span>
                        </div>

                        <div class="p-2.5 border rounded-3 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold small">ذوب‌آهن آلیاژی یزد</div>
                                <small class="text-muted">دیماند درخواستی: ۱۸ مگاوات</small>
                            </div>
                            <span class="badge bg-success bg-opacity-10 text-success">تایید اولیه</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @php
        $offPeakData = $chartData['off_peak'] ?? [4400, 4800, 5100, 4900, 5300, 5600];
        $midPeakData = $chartData['mid_peak'] ?? [6200, 6500, 6800, 6400, 6900, 7200];
        $peakData    = $chartData['peak']     ?? [3100, 3400, 3900, 3600, 3200, 2950];
        $monthsData  = $chartData['months']   ?? ['خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان'];
        $shareData   = $chartData['share']    ?? [36, 46, 18];
    @endphp
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // نمودار ستونی روند مصرف
            const trendOptions = {
                series: [
                    { name: 'کم‌باری', data: @json($offPeakData) },
                    { name: 'میان‌باری', data: @json($midPeakData) },
                    { name: 'پرباری', data: @json($peakData) }
                ],
                chart: {
                    type: 'bar',
                    height: 310,
                    stacked: true,
                    fontFamily: 'Vazirmatn, sans-serif',
                    toolbar: { show: false }
                },
                colors: ['#10b981', '#0284c7', '#f59e0b'],
                plotOptions: {
                    bar: { borderRadius: 4, columnWidth: '45%' }
                },
                dataLabels: { enabled: false },
                xaxis: {
                    categories: @json($monthsData)
                },
                legend: { position: 'top', horizontalAlign: 'right' },
                tooltip: {
                    y: { formatter: (val) => val.toLocaleString('fa-IR') + ' MWh' }
                }
            };
            new ApexCharts(document.querySelector("#consumptionTrendChart"), trendOptions).render();

            // نمودار دونات سهم بازه‌های بار
            const shareOptions = {
                series: @json($shareData),
                labels: ['کم‌باری', 'میان‌باری', 'پرباری'],
                chart: {
                    type: 'donut',
                    height: 250,
                    fontFamily: 'Vazirmatn, sans-serif'
                },
                colors: ['#10b981', '#0284c7', '#f59e0b'],
                legend: { position: 'bottom' },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '68%',
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: 'مجموع مصرف',
                                    formatter: () => '۱۸,۴۵۰'
                                }
                            }
                        }
                    }
                }
            };
            new ApexCharts(document.querySelector("#tariffShareChart"), shareOptions).render();
        });
    </script>
@endpush
