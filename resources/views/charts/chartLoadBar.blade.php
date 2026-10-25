@php
    $cMid         = (float) ($bill->consum?->mid ?? 0);
    $cPeak        = (float) ($bill->consum?->peak ?? 0);
    $cLow         = (float) ($bill->consum?->low ?? 0);
    $cFriday      = (float) ($bill->consum?->friday ?? $bill->consum?->peak_friday ?? 0);
    $cTotalActive = $cMid + $cPeak + $cLow + $cFriday;

    $rateInfo     = $bill->rate?->rate ?? [];
    $hMid         = (float) ($rateInfo['mid_hour_count'] ?? 12);
    $hPeak        = (float) ($rateInfo['peak_hour_count'] ?? 6);
    $hLow         = (float) ($rateInfo['low_hour_count'] ?? 6);

    $lfVal        = (float) $bill->loadFactor();
    $pContract    = (float) $bill->contractPower();
    $pMaxDemand   = (float) $bill->maxDemand();
    $pAvgPower    = $cTotalActive > 0 ? round($cTotalActive / 720, 1) : 0;
@endphp

<script>
    (function() {
        function renderTabConsumptionCharts() {
            if (typeof ApexCharts === 'undefined') {
                setTimeout(renderTabConsumptionCharts, 100);
                return;
            }

            // ۱. نمودار گیج ضریب بار
            const gaugeEl = document.getElementById("chart-load-factor-gauge");
            if (gaugeEl) {
                gaugeEl.innerHTML = '';
                const val = {{ $lfVal }};
                const color = val >= 70 ? '#10b981' : (val >= 50 ? '#f59e0b' : '#ef4444');

                new ApexCharts(gaugeEl, {
                    series: [val],
                    chart: { type: 'radialBar', height: 230, sparkline: { enabled: true } },
                    plotOptions: {
                        radialBar: {
                            startAngle: -100,
                            endAngle: 100,
                            track: { background: "#f1f5f9", strokeWidth: '95%' },
                            dataLabels: {
                                name: { show: true, fontSize: '12px', color: '#64748b', offsetY: -10 },
                                value: {
                                    offsetY: 5,
                                    fontSize: '22px',
                                    fontWeight: '700',
                                    fontFamily: 'inherit',
                                    formatter: v => v + '%'
                                }
                            }
                        }
                    },
                    fill: { colors: [color] },
                    labels: ['ضریب بار']
                }).render();
            }

            // ۲. نمودار میله‌ای سطوح توان (کاملاً راست‌به‌چپ RTL)
            const hierarchyEl = document.getElementById("chart-power-hierarchy");
            if (hierarchyEl) {
                hierarchyEl.innerHTML = '';
                new ApexCharts(hierarchyEl, {
                    series: [{
                        name: 'توان الکتریکی',
                        data: [{{ $pContract }}, {{ $pMaxDemand }}, {{ $pAvgPower }}]
                    }],
                    chart: {
                        type: 'bar',
                        height: 190,
                        fontFamily: 'inherit',
                        toolbar: { show: false }
                    },
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            distributed: true,
                            borderRadius: 6,
                            barHeight: '50%',
                            dataLabels: { position: 'bottom' }
                        }
                    },
                    colors: ['#10b981', '#ef4444', '#3b82f6'],
                    yaxis: {
                        opposite: true,
                        labels: { style: { fontFamily: 'inherit', fontSize: '12px', fontWeight: 600 } }
                    },
                    xaxis: {
                        categories: ['قدرت مجاز قراردادی', 'دیماند ماکزیمم (پیک)', 'توان میانگین خطوط'],
                        reversed: true,
                        labels: {
                            style: { fontFamily: 'inherit', fontSize: '11px' },
                            formatter: v => Number(v).toLocaleString('fa-IR') + ' kW'
                        }
                    },
                    dataLabels: {
                        enabled: true,
                        textAnchor: 'start',
                        offsetX: -5,
                        style: { fontFamily: 'inherit', fontSize: '11px', fontWeight: 700, colors: ['#334155'] },
                        formatter: v => Number(v).toLocaleString('fa-IR') + ' kW'
                    },
                    legend: { show: false },
                    tooltip: {
                        theme: 'light',
                        y: { formatter: v => Number(v).toLocaleString('fa-IR') + ' کیلووات' }
                    }
                }).render();
            }

            // ۳. نمودار سهم مصرف در بازه‌های زمانی (شناسه اختصاصی: chart-consum-share)
            const consumEl = document.getElementById("chart-consum-share");
            if (consumEl) {
                consumEl.innerHTML = '';
                new ApexCharts(consumEl, {
                    series: [{{ $cMid }}, {{ $cPeak }}, {{ $cLow }}, {{ $cFriday }}],
                    labels: ['میان‌باری', 'اوج‌بار', 'کم‌باری', 'جمعه'],
                    chart: {
                        type: 'donut',
                        height: 290,
                        width: '100%',
                        fontFamily: 'inherit'
                    },
                    colors: ['#3b82f6', '#ef4444', '#10b981', '#f59e0b'],
                    stroke: { width: 2, colors: ['#ffffff'] },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '68%',
                                labels: {
                                    show: true,
                                    total: {
                                        show: true,
                                        label: 'مجموع مصرف',
                                        fontSize: '12px',
                                        fontFamily: 'inherit',
                                        color: '#64748b',
                                        formatter: () => '{{ number_format($cTotalActive) }} kWh'
                                    },
                                    value: {
                                        fontSize: '15px',
                                        fontWeight: 700,
                                        fontFamily: 'inherit',
                                        color: '#1e293b',
                                        formatter: v => Number(Math.round(v)).toLocaleString('fa-IR') + ' kWh'
                                    }
                                }
                            }
                        }
                    },
                    dataLabels: {
                        enabled: true,
                        formatter: val => Math.round(val) + '%',
                        style: { fontFamily: 'inherit', fontSize: '11px' }
                    },
                    legend: {
                        position: 'bottom',
                        fontFamily: 'inherit',
                        fontSize: '12px',
                        itemMargin: { horizontal: 6, vertical: 2 }
                    },
                    tooltip: {
                        theme: 'light',
                        y: { formatter: v => Number(Math.round(v)).toLocaleString('fa-IR') + ' کیلووات‌ساعت' }
                    }
                }).render();
            }

            // ۴. نمودار توزیع ساعات تعرفه در شبانه‌روز (شناسه اختصاصی: chart-tou-distribution)
            const touEl = document.getElementById("chart-tou-distribution");
            if (touEl) {
                touEl.innerHTML = '';
                const hoursData = [{{ $hMid }}, {{ $hPeak }}, {{ $hLow }}];

                new ApexCharts(touEl, {
                    series: hoursData,
                    labels: [
                        'میان‌باری ({{ $hMid }} ساعت)',
                        'اوج‌بار ({{ $hPeak }} ساعت)',
                        'کم‌باری ({{ $hLow }} ساعت)'
                    ],
                    chart: {
                        type: 'donut',
                        height: 290,
                        width: '100%',
                        fontFamily: 'inherit'
                    },
                    colors: ['#3b82f6', '#ef4444', '#10b981'],
                    stroke: { width: 2, colors: ['#ffffff'] },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '68%',
                                labels: {
                                    show: true,
                                    total: {
                                        show: true,
                                        label: 'شبانه‌روز',
                                        fontSize: '12px',
                                        fontFamily: 'inherit',
                                        color: '#64748b',
                                        formatter: () => '۲۴ ساعت'
                                    },
                                    value: {
                                        fontSize: '15px',
                                        fontWeight: 700,
                                        fontFamily: 'inherit',
                                        color: '#1e293b',
                                        formatter: v => v + ' ساعت'
                                    }
                                }
                            }
                        }
                    },
                    dataLabels: {
                        enabled: true,
                        formatter: function(val, opts) {
                            const idx = opts.dataPointIndex ?? opts.seriesIndex ?? 0;
                            return (hoursData[idx] ?? Math.round(val)) + 'h';
                        },
                        style: { fontFamily: 'inherit', fontSize: '11px' }
                    },
                    legend: {
                        position: 'bottom',
                        fontFamily: 'inherit',
                        fontSize: '12px',
                        itemMargin: { horizontal: 6, vertical: 2 }
                    },
                    tooltip: {
                        theme: 'light',
                        y: { formatter: v => v + ' ساعت در شبانه‌روز' }
                    }
                }).render();
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener("DOMContentLoaded", renderTabConsumptionCharts);
        } else {
            renderTabConsumptionCharts();
        }

        document.querySelectorAll('[data-bs-toggle="tab"], [data-bs-toggle="pill"]').forEach(tab => {
            tab.addEventListener('shown.bs.tab', () => window.dispatchEvent(new Event('resize')));
        });
    })();
</script>
