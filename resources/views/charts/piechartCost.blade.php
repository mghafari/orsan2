@php
    $percentData = $costPerKw->percent();

    // فیلتر کردن ردیف‌های صفر برای تمیز و خوانا ماندن نمودار
    $activeCosts = array_filter($percentData, fn($item) => ($item['price'] ?? 0) > 0);
    $chartData   = !empty($activeCosts) ? $activeCosts : $percentData;

    $series = array_values(array_column($chartData, 'price'));
    $labels = array_values(array_keys($chartData));
@endphp

<script>
    (function () {
        let attempts = 0;
        const maxAttempts = 30; // حداکثر ۳ ثانیه تلاش برای لود شدن کتابخانه و المان

        function initChart() {
            const chartElement = document.querySelector("#pie-cost");

            // ۱. بررسی آماده بودن المان HTML در صفحه
            if (!chartElement) {
                if (attempts++ < maxAttempts) {
                    setTimeout(initChart, 100);
                }
                return;
            }

            // ۲. جلوگیری از ارور در صورت لود نشدن همزمان کتابخانه ApexCharts
            if (typeof ApexCharts === 'undefined') {
                if (attempts++ < maxAttempts) {
                    setTimeout(initChart, 100);
                } else {
                    console.error("ApexCharts library not loaded.");
                }
                return;
            }

            @if(count($series) > 0 && array_sum($series) > 0)
            const options = {
                series: @json($series),
                labels: @json($labels),
                chart: {
                    height: 320,
                    type: "donut",
                    fontFamily: 'inherit',
                    toolbar: { show: false }
                },
                // پالت رنگی هماهنگ سازمانی (طیف‌های سبز تیره، قهوه‌ای، آجری، سرمه‌ای و طلایی)
                colors: ["#1a4d2e", "#8b5a2b", "#2a9d8f", "#e76f51", "#264653", "#e9c46a", "#457b9d"],
                stroke: {
                    show: true,
                    colors: ['#ffffff'],
                    width: 2
                },
                dataLabels: {
                    enabled: true,
                    formatter: function (val) {
                        return Math.round(val) + "%";
                    },
                    dropShadow: { enabled: false }
                },
                legend: {
                    position: "bottom",
                    horizontalAlign: "center",
                    fontSize: "12px",
                    markers: { radius: 12 },
                    itemMargin: { horizontal: 6, vertical: 4 }
                },
                tooltip: {
                    y: {
                        formatter: function (value, { seriesIndex, w }) {
                            const percent = w.globals.seriesPercent[seriesIndex][0];
                            return Number(value).toLocaleString('fa-IR') + " ریال (" + percent.toFixed(1) + "%)";
                        }
                    }
                },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '62%',
                            labels: {
                                show: true,
                                name: {
                                    show: true,
                                    fontSize: '13px',
                                    fontWeight: 600,
                                    offsetY: -5
                                },
                                value: {
                                    show: true,
                                    fontSize: '15px',
                                    fontWeight: 700,
                                    formatter: function (val) {
                                        return Number(val).toLocaleString('fa-IR') + ' ریال';
                                    }
                                },
                                total: {
                                    show: true,
                                    label: 'مجموع سبد هزینه',
                                    fontSize: '12px',
                                    formatter: function (w) {
                                        const sum = w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                        return Number(sum).toLocaleString('fa-IR') + ' ریال';
                                    }
                                }
                            }
                        }
                    }
                }
            };

            try {
                // پاکسازی محتوای قبلی قبل از رندر مجدد
                chartElement.innerHTML = '';
                const chart = new ApexCharts(chartElement, options);
                chart.render();
            } catch (e) {
                console.error("Chart render error:", e);
                chartElement.innerHTML = '<div class="alert alert-danger fs-12 p-2 m-2 text-center">خطا در ترسیم نمودار</div>';
            }
            @else
                chartElement.innerHTML = '<div class="text-center text-muted p-4 fs-13">داده‌ای برای این دوره ثبت نشده است</div>';
            @endif
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initChart);
        } else {
            initChart();
        }
    })();
</script>
