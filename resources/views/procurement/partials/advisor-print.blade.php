<div id="procurement-print-view" class="procurement-print-view" dir="rtl">
    <header class="print-report-header">
        <div>
            <div class="print-brand">اُرسان | مشاور خرید برق</div>
            <h1>گزارش بهینه‌سازی سبد خرید برق</h1>
        </div>
        <div class="print-report-meta">
            <div><span>مشترک</span><strong>{{ $customer->name }}</strong></div>
            <div><span>دوره</span><strong>{{ $period->month_name ?? $period->name }} {{ $period->year }}</strong></div>
        </div>
    </header>

    <section class="print-report-section">
        <h2 class="print-section-title">خلاصه مدیریتی</h2>
        <div class="print-kpi-grid">
            <div class="print-kpi">
                <span>مصرف کل دوره</span>
                <strong class="print-number">{{ number_format($totalGrossKwh) }} <small>kWh</small></strong>
            </div>
            <div class="print-kpi">
                <span>توان میانگین دوره</span>
                <strong class="print-number">{{ number_format($averageCustomerKw, 1) }} <small>kW</small></strong>
            </div>
            <div class="print-kpi">
                <span>هزینه بدون خرید جدید</span>
                <strong class="print-number">{{ number_format($fin['baseline_total_outflow']) }} <small>ریال</small></strong>
            </div>
            <div class="print-kpi">
                <span>هزینه با سبد پیشنهادی</span>
                <strong class="print-number">{{ number_format($fin['optimal_total_outflow']) }} <small>ریال</small></strong>
            </div>
            <div class="print-kpi print-kpi-saving">
                <span>صرفه‌جویی برآوردی</span>
                <strong class="print-number">{{ number_format($fin['net_profit']) }} <small>ریال</small></strong>
            </div>
        </div>
        <div class="print-unit-costs">
            <span>بهای تمام‌شده بدون خرید جدید: <strong class="print-number">{{ number_format($baseTotalPerKwh) }} ریال/kWh</strong></span>
            <span>بهای تمام‌شده با سبد پیشنهادی: <strong class="print-number">{{ number_format($optTotalPerKwh) }} ریال/kWh</strong></span>
            <span>کاهش هزینه: <strong class="print-number">{{ number_format($savedPerKwh) }} ریال/kWh</strong></span>
        </div>
    </section>

    <section class="print-report-section">
        <h2 class="print-section-title">۱. برنامه بهینه خرید به تفکیک کانال‌ها</h2>
        <p class="print-report-note"><strong>منطق پیشنهاد:</strong> {{ $plan['renewable']['reason'] }}</p>
        <table class="print-table">
            <thead>
            <tr>
                <th>کانال خرید</th>
                <th>توان پایه<br>(kW)</th>
                <th>میان‌باری<br>(kWh)</th>
                <th>اوج‌بار<br>(kWh)</th>
                <th>کم‌باری<br>(kWh)</th>
                <th>اوج جمعه<br>(kWh)</th>
                <th>مجموع خرید<br>(kWh)</th>
                <th>نرخ واحد<br>(ریال)</th>
                <th>مبلغ خرید<br>(ریال)</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <th>تجدیدپذیر (ماده ۱۶)</th>
                <td class="print-number">{{ ($plan['renewable']['power_kw'] ?? 0) > 0 ? number_format($plan['renewable']['power_kw'], 1) : '—' }}</td>
                <td class="print-number">{{ number_format($plan['renewable']['slots']['mid'] ?? 0) }}</td>
                <td class="print-number">{{ number_format($plan['renewable']['slots']['peak'] ?? 0) }}</td>
                <td class="print-number">{{ number_format($plan['renewable']['slots']['low'] ?? 0) }}</td>
                <td class="print-number">{{ number_format($plan['renewable']['slots']['friday'] ?? 0) }}</td>
                <td class="print-number">{{ number_format($plan['renewable']['total_kwh'] ?? 0) }}</td>
                <td class="print-number">{{ number_format($plan['renewable']['rate'] ?? 0) }}</td>
                <td class="print-number">{{ number_format($plan['renewable']['cost'] ?? 0) }}</td>
            </tr>
            <tr>
                <th>بار ثابت</th>
                <td class="print-number">{{ number_format($plan['flat']['power_kw'] ?? 0, 1) }}</td>
                <td class="print-number">{{ number_format($plan['flat']['slots']['mid'] ?? 0) }}</td>
                <td class="print-number">{{ number_format($plan['flat']['slots']['peak'] ?? 0) }}</td>
                <td class="print-number">{{ number_format($plan['flat']['slots']['low'] ?? 0) }}</td>
                <td class="print-number">{{ number_format($plan['flat']['slots']['friday'] ?? 0) }}</td>
                <td class="print-number">{{ number_format($plan['flat']['total_kwh'] ?? 0) }}</td>
                <td class="print-number">{{ number_format($plan['flat']['rate'] ?? 0) }}</td>
                <td class="print-number">{{ number_format($plan['flat']['cost'] ?? 0) }}</td>
            </tr>
            <tr>
                <th>بار بازه‌ای</th>
                <td>متغیر بازه‌ای</td>
                <td class="print-number">{{ number_format($plan['slot']['slots']['mid'] ?? 0) }}<small class="print-rate">نرخ {{ number_format($plan['slot']['rates']['mid'] ?? 0) }}</small></td>
                <td class="print-number">{{ number_format($plan['slot']['slots']['peak'] ?? 0) }}<small class="print-rate">نرخ {{ number_format($plan['slot']['rates']['peak'] ?? 0) }}</small></td>
                <td class="print-number">{{ number_format($plan['slot']['slots']['low'] ?? 0) }}<small class="print-rate">نرخ {{ number_format($plan['slot']['rates']['low'] ?? 0) }}</small></td>
                <td class="print-number">{{ number_format($plan['slot']['slots']['friday'] ?? 0) }}<small class="print-rate">نرخ {{ number_format($plan['slot']['rates']['friday'] ?? 0) }}</small></td>
                <td class="print-number">{{ number_format($plan['slot']['total_kwh'] ?? 0) }}</td>
                <td>طبق بازه</td>
                <td class="print-number">{{ number_format($plan['slot']['cost'] ?? 0) }}</td>
            </tr>
            </tbody>
            <tfoot>
            <tr>
                <th colspan="6">جمع سبد خرید جدید</th>
                <td class="print-number">{{ number_format($planTotalKwh) }}</td>
                <td>—</td>
                <td class="print-number">{{ number_format($fin['total_new_purchase_cost']) }}</td>
            </tr>
            </tfoot>
        </table>
    </section>

    <section class="print-report-section print-balance-section">
        <h2 class="print-section-title">۲. موازنه مصرف و تأمین انرژی</h2>
        <table class="print-table">
            <thead>
            <tr>
                <th>بازه</th>
                <th>ساعات</th>
                <th>مصرف کل (kWh)</th>
                <th>کل خرید (kWh)</th>
                <th>تأمین شبکه (kWh)</th>
                <th>مازاد عدم مصرف (kWh)</th>
                <th>بستانکاری عدم مصرف (ریال)</th>
            </tr>
            </thead>
            <tbody>
            @foreach($result['slot_balance'] as $balanceRow)
                <tr>
                    <th>{{ $balanceRow['label'] }}</th>
                    <td class="print-number">{{ $balanceRow['hours'] }}</td>
                    <td class="print-number">{{ number_format($balanceRow['gross_consumption']) }}</td>
                    <td class="print-number">{{ number_format($balanceRow['total_purchased']) }}</td>
                    <td class="print-number">{{ number_format($balanceRow['unmet_grid_kwh']) }}</td>
                    <td class="print-number">{{ number_format($balanceRow['unused_kwh']) }}</td>
                    <td class="print-number">{{ number_format($balanceRow['refund_credit']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <section class="print-report-section print-page-break">
        <h2 class="print-section-title">۳. مقایسه صورتحساب شبیه‌سازی‌شده</h2>
        <table class="print-table print-bill-table">
            <thead>
            <tr>
                <th>ردیف هزینه</th>
                <th>بدون خرید جدید (ریال)</th>
                <th>با سبد پیشنهادی (ریال)</th>
                <th>کاهش هزینه (ریال)</th>
            </tr>
            </thead>
            <tbody>
            <tr><th>بهای انرژی تأمین‌شده (نیابت شبکه)</th><td class="print-number">{{ number_format($baseBill->niabatPrice) }}</td><td class="print-number">{{ number_format($simBill->niabatPrice) }}</td><td class="print-number">{{ number_format($baseBill->niabatPrice - $simBill->niabatPrice) }}</td></tr>
            <tr><th>مابه‌التفاوت اجرای مقررات</th><td class="print-number">{{ number_format($baseBill->differencePrice) }}</td><td class="print-number">{{ number_format($simBill->differencePrice) }}</td><td class="print-number">{{ number_format($baseBill->differencePrice - $simBill->differencePrice) }}</td></tr>
            <tr><th>ماده ۱۶ قانون جهش تولید</th><td class="print-number">{{ number_format($baseBill->renewablePrice) }}</td><td class="print-number">{{ number_format($simBill->renewablePrice) }}</td><td class="print-number">{{ number_format($baseBill->renewablePrice - $simBill->renewablePrice) }}</td></tr>
            <tr><th>سوخت نیروگاهی (تبصره ۱۴)</th><td class="print-number">{{ number_format($baseBill->powerPlantFuelPrice) }}</td><td class="print-number">{{ number_format($simBill->powerPlantFuelPrice) }}</td><td class="print-number">{{ number_format($baseBill->powerPlantFuelPrice - $simBill->powerPlantFuelPrice) }}</td></tr>
            <tr><th>تجاوز از قدرت (دیماند)</th><td class="print-number">{{ number_format($baseBill->abuseOfPowerPrice) }}</td><td class="print-number">{{ number_format($simBill->abuseOfPowerPrice) }}</td><td class="print-number">{{ number_format($baseBill->abuseOfPowerPrice - $simBill->abuseOfPowerPrice) }}</td></tr>
            <tr><th>انرژی راکتیو</th><td class="print-number">{{ number_format($baseBill->reactivePrice) }}</td><td class="print-number">{{ number_format($simBill->reactivePrice) }}</td><td class="print-number">{{ number_format($baseBill->reactivePrice - $simBill->reactivePrice) }}</td></tr>
            <tr><th>آبونمان</th><td class="print-number">{{ number_format($baseBill->abonmanPrice) }}</td><td class="print-number">{{ number_format($simBill->abonmanPrice) }}</td><td class="print-number">{{ number_format($baseBill->abonmanPrice - $simBill->abonmanPrice) }}</td></tr>
            <tr><th>بستانکاری خرید مصرف‌نشده</th><td class="print-number">-{{ number_format($baseBill->unUsedPurchaseDeduction) }}</td><td class="print-number">-{{ number_format($simBill->unUsedPurchaseDeduction) }}</td><td class="print-number">{{ number_format($simBill->unUsedPurchaseDeduction - $baseBill->unUsedPurchaseDeduction) }}</td></tr>
            <tr><th>عوارض برق</th><td class="print-number">{{ number_format($baseBill->chargePrice) }}</td><td class="print-number">{{ number_format($simBill->chargePrice) }}</td><td class="print-number">{{ number_format($baseBill->chargePrice - $simBill->chargePrice) }}</td></tr>
            <tr><th>مالیات بر ارزش افزوده</th><td class="print-number">{{ number_format($baseBill->taxPrice) }}</td><td class="print-number">{{ number_format($simBill->taxPrice) }}</td><td class="print-number">{{ number_format($baseBill->taxPrice - $simBill->taxPrice) }}</td></tr>
            <tr><th>ترانزیت با مالیات</th><td class="print-number">{{ number_format($baseBill->transitPriceWithTax()) }}</td><td class="print-number">{{ number_format($simBill->transitPriceWithTax()) }}</td><td class="print-number">{{ number_format($baseBill->transitPriceWithTax() - $simBill->transitPriceWithTax()) }}</td></tr>
            </tbody>
            <tfoot>
            <tr><th>جمع صورتحساب دوره جاری</th><td class="print-number">{{ number_format($baseBill->currentPeriodTotal()) }}</td><td class="print-number">{{ number_format($simBill->currentPeriodTotal()) }}</td><td class="print-number">{{ number_format($baseBill->currentPeriodTotal() - $simBill->currentPeriodTotal()) }}</td></tr>
            <tr><th>هزینه نهایی هر kWh (قبض + خرید)</th><td class="print-number">{{ number_format($baseTotalPerKwh) }} ریال</td><td class="print-number">{{ number_format($optTotalPerKwh) }} ریال</td><td class="print-number">{{ number_format($savedPerKwh) }} ریال</td></tr>
            <tr><th>جمع کل پرداخت (قبض + خرید قراردادها)</th><td class="print-number">{{ number_format($fin['baseline_total_outflow']) }}</td><td class="print-number">{{ number_format($fin['optimal_total_outflow']) }}</td><td class="print-number">{{ number_format($fin['net_profit']) }}</td></tr>
            </tfoot>
        </table>
        <p class="print-footer-note">مبالغ هزینه‌های صورتحساب از خروجی موتور محاسباتی قبض و مقادیر خرید از سبد پیشنهادی همین سناریو استخراج شده‌اند.</p>
    </section>
</div>
