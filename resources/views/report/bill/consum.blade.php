<div class="row g-3 mb-4">
    <!-- جدول مصارف به تفکیک بازه‌ها -->
    <div class="col-xl-6 col-lg-12">
        <div class="card custom-card shadow-sm border-0 h-100">
            <div class="card-header bg-transparent border-bottom py-3">
                <h6 class="card-title fw-bold text-custom-brown mb-0">
                    <i class="ri-dashboard-2-line align-middle me-1"></i> مصارف کل ثبت‌شده در کنتور
                </h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle text-center mb-0">
                        <thead class="table-custom-header">
                        <tr>
                            <th class="py-3">بازه زمانی</th>
                            <th class="py-3">مصرف (kWh)</th>
                            <th class="py-3">سهم مصرف</th>
                            <th class="py-3">میانگین توان (kW)</th>
                        </tr>
                        </thead>
                        <tbody class="table-custom-body">
                        @php
                            $totalKwh = ($consumption->all_mid_use ?? 0) + ($consumption->all_pik_use ?? 0) + ($consumption->all_low_use ?? 0) + ($consumption->all_friday_use ?? 0);
                        @endphp
                        @foreach($rows as $row)
                            @php
                                $val = match($row['key']) {
                                    'mid'    => $consumption->all_mid_use ?? 0,
                                    'peak'   => $consumption->all_pik_use ?? 0,
                                    'low'    => $consumption->all_low_use ?? 0,
                                    'friday' => $consumption->all_friday_use ?? 0,
                                    default  => 0
                                };
                                $pct = $totalKwh > 0 ? round(($val / $totalKwh) * 100, 1) : 0;
                            @endphp
                            <tr>
                                <td class="fw-bold">{{ $row['label'] }}</td>
                                <td class="font-monospace">{{ number_format($val) }}</td>
                                <td><span class="badge bg-light text-dark font-monospace">%{{ $pct }}</span></td>
                                <td class="font-monospace text-muted">{{ number_format($val / 720, 1) }}</td>
                            </tr>
                        @endforeach
                        <tr class="fw-bold bg-light text-custom-green">
                            <td>مجموع دوره</td>
                            <td class="font-monospace fs-15">{{ number_format($totalKwh) }}</td>
                            <td class="font-monospace">100%</td>
                            <td class="font-monospace">{{ number_format($totalKwh / 720, 1) }}</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- چارت‌های تحلیلی سهم مصرف و ساعات -->
    <div class="col-xl-3 col-md-6">
        <div class="card custom-card shadow-sm border-0 h-100">
            <div class="card-header bg-transparent border-bottom py-3">
                <span class="fw-bold text-dark fs-13">پراکندگی مصرف در بازه‌ها</span>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center p-2">
                <div id="pie-consum" style="width: 100%; min-height: 240px;"></div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card custom-card shadow-sm border-0 h-100">
            <div class="card-header bg-transparent border-bottom py-3">
                <span class="fw-bold text-dark fs-13">پراکندگی ساعات در دوره</span>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center p-2">
                <div id="pie-tou" style="width: 100%; min-height: 240px;"></div>
            </div>
        </div>
    </div>
</div>
