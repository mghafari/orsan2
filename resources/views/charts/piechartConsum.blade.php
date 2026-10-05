@php
    $consumObj = $bill->consum;
    $rateArray = $bill->rate?->rate ?? [];

    // استخراج مقادیر مصرف به تفکیک بازه‌ها
    $consumSeries = [];
    $consumLabels = [];
    foreach($rows as $row) {
        $consumLabels[] = $row['label'];
        $consumSeries[] = (float) ($consumObj->{$row['key']} ?? 0);
    }

    // ساعات بازه‌های سه‌گانه
    $touSeries = [
        (float) ($rateArray['mid_hour_count'] ?? 0),
        (float) ($rateArray['peak_hour_count'] ?? 0),
        (float) ($rateArray['low_hour_count'] ?? 0),
    ];
@endphp

<script>
    document.addEventListener("DOMContentLoaded", function () {
        // بررسی وجود کتابخانه ApexCharts
        if (typeof ApexCharts === 'undefined') {
            console.warn('ApexCharts library is not loaded.');
            return;
        }

        // ۱. نمودار سهم مصرف انرژی در بازه‌های زمانی
        const consumEl = document.querySelector("#pie-consum");
        if (consumEl) {
            const consumOptions = {
                series: @json($consumSeries),
                labels: @json($consumLabels),
                chart: {
                    height: 260,
                    type: "donut",
                    fontFamily: 'inherit',
                },
                colors: ["#2A9D8F", "#E76F51", "#264653", "#F4A261"],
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
                    markers: { radius: 12 }
                },
                tooltip: {
                    y: {
                        formatter: function (value) {
                            return Number(value).toLocaleString('fa-IR') + " kWh";
                        }
                    }
                },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '60%',
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: 'کل مصرف',
                                    formatter: function (w) {
                                        const total = w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                        return Math.round(total).toLocaleString('fa-IR');
                                    }
                                }
                            }
                        }
                    }
                }
            };
            const chartConsum = new ApexCharts(consumEl, consumOptions);
            chartConsum.render();
        }

        // ۲. نمودار توزیع ساعات در شبانه‌روز (TOU)
        const touEl = document.querySelector("#pie-tou");
        if (touEl) {
            const touOptions = {
                series: @json($touSeries),
                labels: ["میان‌باری", "اوج‌بار", "کم‌باری"],
                chart: {
                    height: 260,
                    type: "pie",
                    fontFamily: 'inherit',
                },
                colors: ["#1a4d2e", "#c5221f", "#8b5a2b"],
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
                    markers: { radius: 12 }
                },
                tooltip: {
                    y: {
                        formatter: function (value) {
                            return value + " ساعت در شبانه‌روز";
                        }
                    }
                }
            };
            const chartTou = new ApexCharts(touEl, touOptions);
            chartTou.render();
        }
    });
</script>
