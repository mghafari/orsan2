@php
    $sections = [
        'tariff'    => ['تعرفه و هزینه‌های پایه', 'ri-bill-line', 'primary'],
        'exchange'  => ['بورس برق', 'ri-exchange-line', 'success'],
        'market'    => ['بازار عمده‌فروشی', 'ri-bar-chart-grouped-line', 'info'],
        'renewable' => ['برق سبز و تجدیدپذیر', 'ri-leaf-line', 'teal'],
        'calendar'  => ['بازه‌های زمانی (TOU)', 'ri-time-line', 'warning'],
    ];

    $bandStyles = [
        'peak'   => ['color' => 'danger',  'icon' => 'ri-fire-line'],
        'pik'    => ['color' => 'danger',  'icon' => 'ri-fire-line'],
        'mid'    => ['color' => 'primary', 'icon' => 'ri-sun-line'],
        'low'    => ['color' => 'success', 'icon' => 'ri-moon-line'],
        'friday' => ['color' => 'info',    'icon' => 'ri-calendar-check-line'],
    ];

    $grouped = $rateLabels->except(['friday_count', 'abonman', 'made16_rate'])->groupBy(function ($label, $key) {
        $key = strtolower($key);
        return match (true) {
            $key === 'allowable_power_factor', str_contains($label, 'ضریب قدرت مجاز راکتیو') => 'tariff',
            str_contains($key, 'made16'), str_contains($key, 'greenbors') => 'renewable',
            str_contains($key, 'market') => 'market',
            str_contains($key, 'stock_board') => 'exchange',
            str_ends_with($key, '_factor'), str_ends_with($key, '_percent') => [],
            $key === 'day_count', str_ends_with($key, '_hour_count') => 'calendar',
            in_array($key, ['main_rate', 'transit_rate', 'tabsare14', 'eca_rate', 'ecarate']) => 'tariff',
            default => 'renewable',
        };
    }, preserveKeys: true);

    // اصلاح فرمت اعداد: فقط صفرهای اعشاری انتهایی حذف می‌شوند نه صفرهای عدد صحیح
    $formatRate = function ($value) use ($toFa) {
        $formatted = $toFa($value, 4);
        return str_contains($formatted, '.')
            ? preg_replace('/\.?۰+$/u', '', $formatted)
            : $formatted;
    };

    $baseRates   = isset($rate->rate['main_rate']) ? $rate->mainRate() : [];
    $highestRate = $baseRates ? max($baseRates) : 0;
@endphp

@push('styles')
    <style>
        #tab-period-rates {
            container-type: inline-size;
        }
        .rate-kpi-card {
            border: 1px solid rgba(0, 0, 0, .06);
            border-radius: .75rem;
            padding: 1rem 1.1rem;
            background: var(--custom-white, #fff);
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .rate-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 .35rem 1rem rgba(0, 0, 0, .06);
        }
        .period-rate-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.15rem;
            align-items: start;
        }
        @container (min-width: 56rem) {
            .period-rate-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .period-rate-card {
            border: 1px solid rgba(0, 0, 0, .06);
            border-radius: .85rem;
            overflow: hidden;
        }
        .period-rate-card .card-header {
            padding: .85rem 1.15rem;
            background-color: rgba(var(--light-rgb, 248, 249, 250), .65);
            border-bottom: 1px solid rgba(0, 0, 0, .05);
        }
        .period-rate-grid .table {
            table-layout: fixed;
            min-width: 21rem;
        }
        .period-rate-grid th {
            white-space: normal;
            line-height: 1.55;
            font-weight: 600;
            color: var(--text-muted, #6c757d);
        }
        .period-rate-grid th:first-child {
            width: 44%;
            text-align: start;
        }
        .period-rate-grid td,
        .period-rate-grid tbody th {
            padding: .72rem .75rem !important;
            vertical-align: middle;
        }
        .period-rate-grid td {
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }
        .period-rate-grid tbody tr {
            transition: background-color .15s ease;
        }
        .period-rate-grid tbody tr:hover {
            background-color: rgba(var(--primary-rgb, 13, 110, 253), .03);
        }
        .rate-change-badge {
            display: inline-flex;
            align-items: center;
            gap: .2rem;
            padding: .22rem .5rem;
            border-radius: .45rem;
            font-size: .76rem;
            font-weight: 600;
        }
    </style>
@endpush

@if($baseRates)
    <section class="rate-summary card custom-card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="avatar avatar-sm rounded bg-primary-transparent text-primary">
                        <i class="ri-flashlight-line fs-16" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h3 class="fs-15 fw-bold mb-0">تعرفه پایه به تفکیک بازه مصرف</h3>
                        <small class="text-muted fs-12">مقایسه بصری نرخ پایه در ساعات شبانه‌روز و روزهای تعطیل</small>
                    </div>
                </div>
                <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                    واحد: <strong>ریال / کیلووات‌ساعت</strong>
                </span>
            </div>

            <div class="rate-band-grid row g-3 mt-1">
                @foreach($rows as $band)
                    @php
                        $bandKey   = $band['key'];
                        $bandRate  = $baseRates[$bandKey] ?? 0;
                        $style     = $bandStyles[$bandKey] ?? ['color' => 'primary', 'icon' => 'ri-flash-line'];
                        $ratio     = $highestRate > 0 ? round(max(0, $bandRate) / $highestRate * 100, 1) : 0;
                    @endphp
                    <div class="col-6 col-xl-3">
                        <div class="rate-kpi-card h-100">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted fs-13 fw-medium">{{ $band['label'] }}</span>
                                <span class="avatar avatar-xs rounded-circle bg-{{ $style['color'] }}-transparent text-{{ $style['color'] }}">
                                    <i class="{{ $style['icon'] }} fs-13" aria-hidden="true"></i>
                                </span>
                            </div>

                            <div class="d-flex align-items-baseline justify-content-between gap-1">
                                <bdi dir="ltr" class="fw-bold fs-18 text-dark">{{ $formatRate($bandRate) }}</bdi>
                                <span class="fs-11 text-muted">{{ $toFa($ratio) }}٪ سقف</span>
                            </div>

                            <div class="progress mt-2 bg-{{ $style['color'] }}-transparent" style="height: .42rem" aria-hidden="true">
                                <div class="progress-bar bg-{{ $style['color'] }} rounded-pill" style="width: {{ $ratio }}%"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif

<div class="period-rate-grid">
    @foreach([['tariff'], ['exchange'], ['market', 'calendar'], ['renewable']] as $column)
        @continue(!$grouped->hasAny($column))
        <div class="d-flex flex-column gap-3">
            @foreach($column as $group)
                @continue(!$grouped->has($group))
                @php
                    [$heading, $icon, $color] = $sections[$group];
                @endphp

                <section class="card custom-card period-rate-card shadow-sm mb-0">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar avatar-sm rounded bg-{{ $color }}-transparent text-{{ $color }}">
                                <i class="{{ $icon }} fs-16" aria-hidden="true"></i>
                            </span>
                            <h3 class="fs-15 fw-bold mb-0" id="period-rates-{{ $group }}">{{ $heading }}</h3>
                        </div>
                        <span class="badge bg-{{ $color }}-transparent text-{{ $color }} fs-11">
                            {{ $toFa($grouped[$group]->count()) }} مورد
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" aria-labelledby="period-rates-{{ $group }}">
                            <thead class="table-light">
                            <tr>
                                <th scope="col" class="px-3 fs-12">شرح آیتم</th>
                                <th scope="col" class="px-3 text-end fs-12">مقدار دوره</th>
                                <th scope="col" class="px-3 text-end fs-12" title="تغییر ریالی/مقداری نسبت به دوره قبل">تغییر مقدار</th>
                                @if($group !== 'calendar')
                                    <th scope="col" class="px-3 text-end fs-12" title="درصد تغییر نسبت به دوره قبل">درصد تغییر</th>
                                @endif
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($grouped[$group] as $key => $label)
                                @php
                                    $val     = $rate->rate[$key] ?? 0;
                                    $amount  = $rateChanges[$key]['amount'] ?? null;
                                    $percent = $rateChanges[$key]['percent'] ?? null;
                                @endphp
                                <tr>
                                    <th scope="row" class="px-3 fw-normal text-dark fs-13">{{ $label }}</th>

                                    <td class="px-3 text-end fw-bold fs-14 text-dark">
                                        <bdi dir="ltr">{{ $formatRate($val) }}</bdi>
                                    </td>

                                    <td class="px-3 text-end text-nowrap fs-13">
                                        @if($amount !== null)
                                            <bdi dir="ltr" @class([
                                                    'text-danger'  => $amount > 0,
                                                    'text-success' => $amount < 0,
                                                    'text-muted'   => $amount == 0,
                                                ])>
                                                {{ $amount > 0 ? '+' : '' }}{{ $formatRate($amount) }}
                                            </bdi>
                                        @else
                                            <span class="text-muted opacity-50" title="مقدار دوره قبل موجود نیست">—</span>
                                        @endif
                                    </td>

                                    @if($group !== 'calendar')
                                        <td class="px-3 text-end text-nowrap">
                                            @if($percent !== null)
                                                @if($percent > 0)
                                                    <span class="rate-change-badge bg-danger-transparent text-danger">
                                                            <i class="ri-arrow-up-s-line"></i>
                                                            <bdi dir="ltr">+{{ $formatRate($percent) }}٪</bdi>
                                                        </span>
                                                @elseif($percent < 0)
                                                    <span class="rate-change-badge bg-success-transparent text-success">
                                                            <i class="ri-arrow-down-s-line"></i>
                                                            <bdi dir="ltr">{{ $formatRate($percent) }}٪</bdi>
                                                        </span>
                                                @else
                                                    <span class="rate-change-badge bg-light text-muted">
                                                            بدون تغییر
                                                        </span>
                                                @endif
                                            @else
                                                <span class="text-muted opacity-50" title="مقدار دوره قبل موجود نیست یا صفر است">—</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endforeach
        </div>
    @endforeach
</div>
