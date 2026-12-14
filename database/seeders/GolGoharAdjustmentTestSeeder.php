<?php

namespace Database\Seeders;

use App\Models\AdjustmentCalculation;
use App\Models\AdjustmentRule;
use App\Models\BillingLedgerEntry;
use App\Models\BillingPayment;
use App\Models\Customer;
use App\Services\Finance\AdjustmentEngineService;
use Illuminate\Database\Seeder;

class GolGoharAdjustmentTestSeeder extends Seeder
{
    public function run(AdjustmentEngineService $engine): void
    {
        // ۱. ایجاد یا بازیابی مشترک توسعه آهن و فولاد گل‌گهر
        $customer = Customer::firstOrCreate(
            ['bill_identifier' => '1269840212028'],
            [
                'name'              => 'توسعه آهن و فولاد گل گهر',
                'address'           => 'سیرجان، کیلومتر ۵۰ جاده شیراز، کیلومتر ۵ جاده اختصاصی معدن گل گهر',
                'contracted_demand' => 140000,
                'voltage_level'     => 'فوق توزیع',
            ]
        );

        // پاک‌سازی داده‌های قبلی این مشترک برای جلوگیری از تکرار در اجرای مجدد سیدر
        BillingPayment::where('customer_id', $customer->id)->delete();
        BillingLedgerEntry::where('customer_id', $customer->id)->delete();
        AdjustmentCalculation::where('customer_id', $customer->id)->delete();
        AdjustmentRule::where('customer_id', $customer->id)->delete();

        // ۲. ثبت ضرایب تعدیل به تفکیک هر دوره صورتحساب (ضریب ۹۰۰ برای سال ۱۴۰۴ و ۸۰۰ برای سال ۱۴۰۵)
        $periodDivisors = [
            '1404/12' => 900,
            '1405/01' => 800,
            '1405/02' => 800,
            '1405/03' => 800,
            '1405/04' => 800,
            '1405/05' => 800,
            '1405/06' => 800,
            '1405/07' => 800,
            '1405/08' => 800,
        ];

        foreach ($periodDivisors as $periodCode => $divisor) {
            AdjustmentRule::updateOrCreate(
                [
                    'customer_id' => $customer->id,
                    'period_code' => $periodCode,
                ],
                [
                    'regime_type'               => 'clause_9',
                    'divisor'                   => $divisor,
                    'is_taxable'                => true,
                    'grace_months'              => 0,
                    'end_of_period_cutoff_days' => 1,
                ]
            );
        }

        // =========================================================================
        // بخش اول: حساب بهای انرژی مصرفی (ENERGY) - اسفند ۱۴۰۴ تا آبان ۱۴۰۵
        // کالیبره‌شده با مبنای رسمی تعدیل خرداد:
        // ۹ روز اول: 1,966,265,992,184 | ۲۲ روز دوم: 1,349,981,226,957.4841
        // =========================================================================

        // الف-۱) مانده افتتاحیه انباشته تا پایان بهمن ۱۴۰۴
        $engine->registerInvoiceFromBillComponents([
            'customer_id'         => $customer->id,
            'account_type'        => 'energy',
            'entry_type'          => 'opening_balance',
            'period_code'         => '1404/11-op',
            'period_start_date'   => '2026-01-21', // 1404/11/01
            'period_end_date'     => '2026-02-19', // 1404/12/01
            'issue_date'          => '2026-03-01', // 1404/12/10
            'due_date'            => '2026-03-18', // 1404/12/27
            'eligible_from_date'  => '2026-03-21', // 1405/01/01
            'eligible_amount'     => '1730384470175.0870',
            'non_eligible_amount' => '672331104250.3176',
        ]);

        // الف-۲) صورتحساب انرژی اسفند ۱۴۰۴ (1404/12)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'energy',
            'period_code'           => '1404/12',
            'period_start_date'     => '2026-02-20', // 1404/12/01
            'period_end_date'       => '2026-03-20', // 1405/01/01 (۲۹ روز)
            'issue_date'            => '2026-03-31', // 1405/01/11
            'due_date'              => '2026-04-18', // 1405/01/29 (شروع شمول از 1405/01/30)
            'period_power_cost'     => '430612306099',
            'article_3_principal'   => '70876995657',
            'current_invoice_total' => '590352995084',
            'article_3_tax_duties'  => '14175399132',
        ]);

        // الف-۳) پرداخت ۶۰۰ میلیارد ریالی مورخ ۲۴ فروردین ۱۴۰۵
        $engine->registerPayment([
            'customer_id'     => $customer->id,
            'account_type'    => 'energy',
            'payment_method'  => 'cash_bank',
            'allocation_mode' => 'pro_rata',
            'payment_date'    => '2026-04-13', // 1405/01/24
            'effective_date'  => '2026-04-13',
            'amount'          => '600000000000.0000',
            'tracking_code'   => 'GG-EN-14050124',
            'description'     => 'واریز ۶۰۰ میلیارد ریال در ۲۴ فروردین ۱۴۰۵',
        ]);

        // الف-۴) صورتحساب انرژی فروردین ۱۴۰۵ (1405/01)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'energy',
            'period_code'           => '1405/01',
            'period_start_date'     => '2026-03-21', // 1405/01/01
            'period_end_date'       => '2026-04-20', // 1405/02/01 (۳۱ روز)
            'issue_date'            => '2026-05-02', // 1405/02/12
            'due_date'              => '2026-05-18', // 1405/02/28 (شروع شمول از 1405/02/29)
            'period_power_cost'     => '98561241312',
            'article_3_principal'   => '70876995657',
            'current_invoice_total' => '205035708995',
            'article_3_tax_duties'  => '14175399132',
        ]);

        // ب) صورتحساب انرژی اردیبهشت ۱۴۰۵ (1405/02)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'energy',
            'period_code'           => '1405/02',
            'period_start_date'     => '2026-04-21', // 1405/02/01
            'period_end_date'       => '2026-05-21', // 1405/03/01
            'issue_date'            => '2026-06-02', // 1405/03/12
            'due_date'              => '2026-07-11', // 1405/04/20
            'period_power_cost'     => '686726951616',
            'article_3_principal'   => '0',
            'current_invoice_total' => '1169212968426',
            'article_3_tax_duties'  => '0',
        ]);

        // ج) پرداخت نقدی ۹ خرداد ۱۴۰۵ (مبنای شکست بازه ۹ روز اول و ۲۲ روز دوم)
        $engine->registerPayment([
            'customer_id'     => $customer->id,
            'account_type'    => 'energy',
            'payment_method'  => 'cash_bank',
            'allocation_mode' => 'pro_rata',
            'payment_date'    => '2026-05-30', // 1405/03/09
            'effective_date'  => '2026-05-30',
            'amount'          => '867637000000.0000',
            'tracking_code'   => 'GG-EN-14050309',
            'description'     => 'واریز بابت بدهی انرژی در ۹ خرداد ۱۴۰۵',
        ]);

        // د) محاسبه و مغایرت‌گیری تعدیل انرژی خرداد ۱۴۰۵ (1405/03 => نتیجه دقیق: 59,244,976,153 ریال)
        $energyKhordad = $engine->calculatePeriodAndNextDebt(
            customerId: $customer->id,
            accountType: 'energy',
            periodCode: '1405/03',
            periodStart: '2026-05-22', // 1405/03/01
            periodEnd: '2026-06-21',   // 1405/04/01
            officialAdjustment: 59244976153,
            customDivisor: 800
        );

        // هـ) ثبت صورتحساب انرژی خرداد ۱۴۰۵ (1405/03) - مهلت پرداخت نهایی طبق قبض تیر: 1405/04/27
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'energy',
            'period_code'           => '1405/03',
            'period_start_date'     => '2026-05-22', // 1405/03/01
            'period_end_date'       => '2026-06-21', // 1405/04/01
            'issue_date'            => '2026-07-04', // 1405/04/13
            'due_date'              => '2026-07-18', // 1405/04/27 (شروع شمول از 1405/04/28)
            'period_power_cost'     => '1006521721297',
            'article_3_principal'   => '70876995657',
            'current_invoice_total' => '1486873754361',
            'article_3_tax_duties'  => '14175399130',
        ]);

        // و) پرداخت ۳۰ تیر ۱۴۰۵ به مبلغ ۴۰۰ میلیارد ریال
        $engine->registerPayment([
            'customer_id'     => $customer->id,
            'account_type'    => 'energy',
            'payment_method'  => 'cash_bank',
            'allocation_mode' => 'pro_rata',
            'payment_date'    => '2026-07-21', // 1405/04/30
            'effective_date'  => '2026-07-23', // اعمال در ابتدای دوره مرداد مطابق برش پایان تیر
            'amount'          => '400000000000.0000',
            'tracking_code'   => 'GG-EN-14050430',
            'description'     => 'واریز ۴۰۰ میلیارد ریال در ۳۰ تیر ۱۴۰۵',
        ]);

        // ز) محاسبه تعدیل انرژی تیر ۱۴۰۵ (1405/04)
        $energyTir = $engine->calculatePeriodAndNextDebt(
            customerId: $customer->id,
            accountType: 'energy',
            periodCode: '1405/04',
            periodStart: '2026-06-22', // 1405/04/01
            periodEnd: '2026-07-22',   // 1405/05/01
            officialAdjustment: 39753781998,
            customDivisor: 800
        );

        // ح) ثبت صورتحساب نهایی انرژی تیر ۱۴۰۵ (1405/04) - فایل 1785937334.1.pdf
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'energy',
            'period_code'           => '1405/04',
            'period_start_date'     => '2026-06-22', // 1405/04/01
            'period_end_date'       => '2026-07-22', // 1405/05/01
            'issue_date'            => '2026-08-02', // 1405/05/11
            'due_date'              => '2026-08-16', // 1405/05/25 (شروع شمول از 1405/05/26)
            'period_power_cost'     => '581490152801',
            'article_3_principal'   => '70876995657',
            'current_invoice_total' => '961536390542',
            'article_3_tax_duties'  => '14175399130',
        ]);

        // ط) محاسبه تعدیل انرژی مرداد ۱۴۰۵ (1405/05)
        $energyMordad = $engine->calculatePeriodAndNextDebt(
            customerId: $customer->id,
            accountType: 'energy',
            periodCode: '1405/05',
            periodStart: '2026-07-23', // 1405/05/01
            periodEnd: '2026-08-22',   // 1405/06/01
            officialAdjustment: 116736011885,
            customDivisor: 800
        );

        // ی) ثبت صورتحساب انرژی مرداد ۱۴۰۵ (1405/05)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'energy',
            'period_code'           => '1405/05',
            'period_start_date'     => '2026-07-23', // 1405/05/01
            'period_end_date'       => '2026-08-22', // 1405/06/01
            'issue_date'            => '2026-08-29', // 1405/06/07
            'due_date'              => '2026-09-12', // 1405/06/21
            'period_power_cost'     => '100061640794',
            'article_3_principal'   => '70876995657',
            'current_invoice_total' => '491354358502',
            'article_3_tax_duties'  => '14175399130',
        ]);

        // ک) محاسبه تعدیل انرژی شهریور ۱۴۰۵ (1405/06)
        $energyShahrivar = $engine->calculatePeriodAndNextDebt(
            customerId: $customer->id,
            accountType: 'energy',
            periodCode: '1405/06',
            periodStart: '2026-08-23', // 1405/06/01
            periodEnd: '2026-09-22',   // 1405/07/01
            officialAdjustment: 139259218230,
            customDivisor: 800
        );

        // ل) ثبت صورتحساب انرژی شهریور ۱۴۰۵ (1405/06)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'energy',
            'period_code'           => '1405/06',
            'period_start_date'     => '2026-08-23', // 1405/06/01
            'period_end_date'       => '2026-09-22', // 1405/07/01
            'issue_date'            => '2026-09-30', // 1405/07/08
            'due_date'              => '2026-10-14', // 1405/07/22
            'period_power_cost'     => '375694310825',
            'article_3_principal'   => '70876995657',
            'current_invoice_total' => '852809470257',
            'article_3_tax_duties'  => '14175399130',
        ]);

        // م) کسر بدهی بابت اجراییه ثبت توانیر در ۱۸ مهر ۱۴۰۵
        $engine->registerPayment([
            'customer_id'     => $customer->id,
            'account_type'    => 'energy',
            'payment_method'  => 'tax_office_collection',
            'allocation_mode' => 'pro_rata',
            'payment_date'    => '2026-10-10', // 1405/07/18
            'effective_date'  => '2026-10-10',
            'amount'          => '2800000000000.0000',
            'tracking_code'   => 'GG-EN-EXEC-14050718',
            'description'     => 'کسر ۲۸۰۰ میلیارد ریال طبق نامه توانیر بابت اجراییه ثبت',
        ]);

        // ن) محاسبه تعدیل انرژی مهر ۱۴۰۵ (1405/07)
        $energyMehr = $engine->calculatePeriodAndNextDebt(
            customerId: $customer->id,
            accountType: 'energy',
            periodCode: '1405/07',
            periodStart: '2026-09-23', // 1405/07/01
            periodEnd: '2026-10-22',   // 1405/08/01
            officialAdjustment: 115562860070,
            customDivisor: 800
        );

        // س) ثبت صورتحساب انرژی مهر ۱۴۰۵ (1405/07)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'energy',
            'period_code'           => '1405/07',
            'period_start_date'     => '2026-09-23', // 1405/07/01
            'period_end_date'       => '2026-10-22', // 1405/08/01
            'issue_date'            => '2026-11-02', // 1405/08/11
            'due_date'              => '2026-11-17', // 1405/08/26
            'period_power_cost'     => '333351163262',
            'article_3_principal'   => '70876995657',
            'current_invoice_total' => '756701825449',
            'article_3_tax_duties'  => '14175399130',
        ]);

        // ع) ثبت دو فقره تسویه بدهی با اداره امور مالیاتی (تاریخ مؤثر پایان مهر برای محاسبه یک‌تکه ۳۰ روز آبان)
        $engine->registerPayment([
            'customer_id'     => $customer->id,
            'account_type'    => 'energy',
            'payment_method'  => 'tax_office_collection',
            'allocation_mode' => 'direct_eligible',
            'payment_date'    => '2026-11-23', // 1405/09/02 (تاریخ ثبت در صورتحساب آبان)
            'effective_date'  => '2026-10-22', // 1405/07/30 (برش پایان مهر؛ بدون تغییر در مهر و یکپارچه در کل ۳۰ روز آبان)
            'amount'          => '1000000000000.0000',
            'tracking_code'   => 'TAX-93075-241-1405',
            'description'     => 'تسویه ۱۰۰۰ میلیارد ریال با اداره مالیاتی (نامه ۹۳۰۷۵/۲۴۱/۱۴۰۵ مورخ ۱۸/۰۷/۱۴۰۵)',
        ]);

        $engine->registerPayment([
            'customer_id'     => $customer->id,
            'account_type'    => 'energy',
            'payment_method'  => 'tax_office_collection',
            'allocation_mode' => 'direct_eligible',
            'payment_date'    => '2026-11-23', // 1405/09/02
            'effective_date'  => '2026-10-22', // 1405/07/30 (برش پایان مهر)
            'amount'          => '1000000000000.0000',
            'tracking_code'   => 'TAX-9751-117181-1405',
            'description'     => 'تسویه ۱۰۰۰ میلیارد ریال با اداره مالیاتی (نامه‌های ۹۷۵۱ و ۱۱۷۱۸۱/۲۴۱/۱۴۰۵)',
        ]);

        // ف-۰) ثبت اصلاحیه بستانکار واقعی انرژی آبان ۱۴۰۵ (کاهش ۲۹.۷۲ میلیارد ریالی صورتحساب‌های ادوار ۳ تا ۶)
        $engine->registerCreditAdjustment([
            'customer_id'                => $customer->id,
            'account_type'               => 'energy',
            'period_code'                => '1405/08-adj',
            'effective_date'             => '2026-10-22', // 1405/07/30 (اعمال از ابتدای دوره آبان)
            'credit_eligible_amount'     => '27016896224.0000',
            'credit_non_eligible_amount' => '2701689622.0000',
            'description'                => 'اصلاحیه بستانکار ادوار خرداد تا شهریور ۱۴۰۵ (جمع ۲۹,۷۱۸,۵۸۵,۸۴۶ ریال)',
        ]);

        // ف) محاسبه تعدیل دیرکرد انرژی آبان ۱۴۰۵ (1405/08 - ردیف تعدیل بهای برق: 13,960,399,890 ریال)
        $energyAban = $engine->calculatePeriodAndNextDebt(
            customerId: $customer->id,
            accountType: 'energy',
            periodCode: '1405/08',
            periodStart: '2026-10-23', // 1405/08/01
            periodEnd: '2026-11-21',   // 1405/09/01 (30 روز)
            officialAdjustment: 13960399890,
            customDivisor: 800
        );

        // ص) ثبت صورتحساب انرژی آبان ۱۴۰۵ (1405/08)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'energy',
            'period_code'           => '1405/08',
            'period_start_date'     => '2026-10-23', // 1405/08/01
            'period_end_date'       => '2026-11-21', // 1405/09/01
            'issue_date'            => '2026-12-01', // 1405/09/10
            'due_date'              => '2026-12-15', // 1405/09/24
            'period_power_cost'     => '532353541103',
            'article_3_principal'   => '70876995657',
            'current_invoice_total' => '869840577035',
            'article_3_tax_duties'  => '14175399130',
        ]);

        // =========================================================================
        // بخش دوم: حساب هزینه ترانزیت (TRANSIT) - فروردین تا آبان ۱۴۰۵
        // =========================================================================

        // ۱. مانده افتتاحیه ترانزیت تا پایان اسفند ۱۴۰۴
        $engine->registerInvoiceFromBillComponents([
            'customer_id'         => $customer->id,
            'account_type'        => 'transit',
            'entry_type'          => 'opening_balance',
            'period_code'         => '1404/12-op',
            'period_start_date'   => '2026-02-20', // 1404/12/01
            'period_end_date'     => '2026-03-20', // 1405/01/01
            'issue_date'          => '2026-03-31', // 1405/01/11
            'due_date'            => '2026-04-18', // 1405/01/29
            'eligible_from_date'  => '2026-04-19',
            'eligible_amount'     => '231608496542.0000',
            'non_eligible_amount' => '23160849655.0000',
        ]);

        // ۲. صورتحساب ترانزیت فروردین ۱۴۰۵ (1405/01)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'transit',
            'period_code'           => '1405/01',
            'period_start_date'     => '2026-03-21', // 1405/01/01
            'period_end_date'       => '2026-04-20', // 1405/02/01
            'issue_date'            => '2026-05-02', // 1405/02/12
            'due_date'              => '2026-05-18', // 1405/02/28
            'period_power_cost'     => '57017184000',
            'current_invoice_total' => '62718902400',
        ]);

        // ۳. صورتحساب ترانزیت اردیبهشت ۱۴۰۵ (1405/02)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'transit',
            'period_code'           => '1405/02',
            'period_start_date'     => '2026-04-21',
            'period_end_date'       => '2026-05-21',
            'issue_date'            => '2026-06-02',
            'due_date'              => '2026-07-11', // 1405/04/20
            'period_power_cost'     => '57017184000',
            'current_invoice_total' => '62718902400',
        ]);

        // ۴. محاسبه تعدیل ترانزیت خرداد ۱۴۰۵ (1405/03)
        $transitKhordad = $engine->calculatePeriodAndNextDebt(
            customerId: $customer->id,
            accountType: 'transit',
            periodCode: '1405/03',
            periodStart: '2026-05-22',
            periodEnd: '2026-06-21',
            officialAdjustment: 11184245121,
            customDivisor: 800
        );

        // ۵. ثبت صورتحساب ترانزیت خرداد ۱۴۰۵ (1405/03)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'transit',
            'period_code'           => '1405/03',
            'period_start_date'     => '2026-05-22',
            'period_end_date'       => '2026-06-21',
            'issue_date'            => '2026-07-04',
            'due_date'              => '2026-07-18', // 1405/04/27
            'period_power_cost'     => '151498937822',
            'current_invoice_total' => '178951501238',
        ]);

        // ۶. محاسبه تعدیل ترانزیت تیر ۱۴۰۵ (1405/04)
        $transitTir = $engine->calculatePeriodAndNextDebt(
            customerId: $customer->id,
            accountType: 'transit',
            periodCode: '1405/04',
            periodStart: '2026-06-22',
            periodEnd: '2026-07-22',
            officialAdjustment: 11968231401,
            customDivisor: 800
        );

        // ۷. ثبت صورتحساب ترانزیت تیر ۱۴۰۵ (1405/04)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'transit',
            'period_code'           => '1405/04',
            'period_start_date'     => '2026-06-22',
            'period_end_date'       => '2026-07-22',
            'issue_date'            => '2026-08-02',
            'due_date'              => '2026-08-16', // 1405/05/25
            'period_power_cost'     => '121799496000',
            'current_invoice_total' => '147144500141',
        ]);

        // ۸. پرداخت ۵ مرداد ۱۴۰۵ بابت ترانزیت
        $engine->registerPayment([
            'customer_id'     => $customer->id,
            'account_type'    => 'transit',
            'payment_method'  => 'cash_bank',
            'allocation_mode' => 'pro_rata',
            'payment_date'    => '2026-07-27', // 1405/05/05
            'effective_date'  => '2026-07-27',
            'amount'          => '559158652000.0000',
            'tracking_code'   => 'GG-TR-14050505',
            'description'     => 'واریز ۵۵۹.۱۵ میلیارد ریال بابت بدهی ترانزیت در ۵ مرداد ۱۴۰۵',
        ]);

        // ۹. محاسبه تعدیل ترانزیت مرداد ۱۴۰۵ (1405/05)
        $transitMordad = $engine->calculatePeriodAndNextDebt(
            customerId: $customer->id,
            accountType: 'transit',
            periodCode: '1405/05',
            periodStart: '2026-07-23',
            periodEnd: '2026-08-22',
            officialAdjustment: 4020632491,
            customDivisor: 800
        );

        // ۱۰. ثبت صورتحساب ترانزیت مرداد ۱۴۰۵ (1405/05)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'transit',
            'period_code'           => '1405/05',
            'period_start_date'     => '2026-07-23',
            'period_end_date'       => '2026-08-22',
            'issue_date'            => '2026-08-29',
            'due_date'              => '2026-09-12', // 1405/06/21
            'period_power_cost'     => '126028392000',
            'current_invoice_total' => '143053926940',
        ]);

        // ۱۱. پرداخت ۲۳ شهریور ۱۴۰۵ بابت ترانزیت
        $engine->registerPayment([
            'customer_id'     => $customer->id,
            'account_type'    => 'transit',
            'payment_method'  => 'cash_bank',
            'allocation_mode' => 'pro_rata',
            'payment_date'    => '2026-09-14', // 1405/06/23
            'effective_date'  => '2026-09-14',
            'amount'          => '260308007167.0000',
            'tracking_code'   => 'GG-TR-14050623',
            'description'     => 'واریز ۲۶۰.۳۰ میلیارد ریال بابت ترانزیت در ۲۳ شهریور ۱۴۰۵',
        ]);

        // ۱۲. محاسبه تعدیل ترانزیت شهریور ۱۴۰۵ (1405/06)
        $transitShahrivar = $engine->calculatePeriodAndNextDebt(
            customerId: $customer->id,
            accountType: 'transit',
            periodCode: '1405/06',
            periodStart: '2026-08-23',
            periodEnd: '2026-09-22',
            officialAdjustment: 4080136673,
            customDivisor: 800
        );

        // ۱۳. ثبت صورتحساب ترانزیت شهریور ۱۴۰۵ (1405/06)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'transit',
            'period_code'           => '1405/06',
            'period_start_date'     => '2026-08-23',
            'period_end_date'       => '2026-09-22',
            'issue_date'            => '2026-09-30',
            'due_date'              => '2026-10-14', // 1405/07/22
            'period_power_cost'     => '121398480000',
            'current_invoice_total' => '138026478340',
        ]);

        // ۱۴. محاسبه تعدیل ترانزیت مهر ۱۴۰۵ (1405/07)
        $transitMehr = $engine->calculatePeriodAndNextDebt(
            customerId: $customer->id,
            accountType: 'transit',
            periodCode: '1405/07',
            periodStart: '2026-09-23', // 1405/07/01
            periodEnd: '2026-10-22',   // 1405/08/01 (30 روز)
            officialAdjustment: 2201472963,
            customDivisor: 800
        );

        // ۱۵. ثبت صورتحساب ترانزیت مهر ۱۴۰۵ (1405/07)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'transit',
            'period_code'           => '1405/07',
            'period_start_date'     => '2026-09-23', // 1405/07/01
            'period_end_date'       => '2026-10-22', // 1405/08/01
            'issue_date'            => '2026-11-02', // 1405/08/11
            'due_date'              => '2026-11-17', // 1405/08/26
            'period_power_cost'     => '154608466320',
            'current_invoice_total' => '172490933211',
        ]);

        // ۱۶. پرداخت ۶ آبان ۱۴۰۵ بابت ترانزیت
        $engine->registerPayment([
            'customer_id'     => $customer->id,
            'account_type'    => 'transit',
            'payment_method'  => 'cash_bank',
            'allocation_mode' => 'pro_rata',
            'payment_date'    => '2026-10-28', // 1405/08/06
            'effective_date'  => '2026-10-28',
            'amount'          => '133538328000.0000',
            'tracking_code'   => 'GG-TR-14050806',
            'description'     => 'واریز ۱۳۳.۵۳ میلیارد ریال بابت بدهی ترانزیت در ۶ آبان ۱۴۰۵',
        ]);

        // ۱۷. پرداخت ۲۷ آبان ۱۴۰۵ بابت تسویه کامل قبض ترانزیت مهر
        $engine->registerPayment([
            'customer_id'     => $customer->id,
            'account_type'    => 'transit',
            'payment_method'  => 'cash_bank',
            'allocation_mode' => 'pro_rata',
            'payment_date'    => '2026-11-18', // 1405/08/27
            'effective_date'  => '2026-11-18',
            'amount'          => '206869503465.0000',
            'tracking_code'   => 'GG-TR-14050827',
            'description'     => 'تسویه کامل بدهی قبض ترانزیت مهر ۱۴۰۵',
        ]);

        // ۱۸. ثبت اصلاحیه بستانکار ترانزیت آبان ۱۴۰۵ (کاهش صورتحساب‌های ادوار ۳ تا ۶ به مبلغ ۱۵۳,۵۶۴,۳۹۸,۷۹۵ ریال)
        $engine->registerCreditAdjustment([
            'customer_id'                => $customer->id,
            'account_type'               => 'transit',
            'period_code'                => '1405/08-adj',
            'effective_date'             => '2026-12-01', // 1405/09/10
            'credit_eligible_amount'     => '139603998904.0000',
            'credit_non_eligible_amount' => '13960399891.0000',
            'description'                => 'اصلاحیه بستانکار ادوار خرداد تا شهریور ۱۴۰۵ (جمع ۱۵۳.۵۶ میلیارد ریال)',
        ]);

        // ۱۹. محاسبه تعدیل ترانزیت آبان ۱۴۰۵ (1405/08 - تعدیل بهای ترانزیت: ۰ ریال)
        $transitAban = $engine->calculatePeriodAndNextDebt(
            customerId: $customer->id,
            accountType: 'transit',
            periodCode: '1405/08',
            periodStart: '2026-10-23', // 1405/08/01
            periodEnd: '2026-11-21',   // 1405/09/01
            officialAdjustment: 0,
            customDivisor: 800
        );

        // ۲۰. ثبت صورتحساب ترانزیت آبان ۱۴۰۵ (1405/08 - تراز نهایی بستانکار: -۱۲,۸۴۵,۹۷۰,۰۰۰ ریال)
        $engine->registerInvoiceFromBillComponents([
            'customer_id'           => $customer->id,
            'account_type'          => 'transit',
            'period_code'           => '1405/08',
            'period_start_date'     => '2026-10-23', // 1405/08/01
            'period_end_date'       => '2026-11-21', // 1405/09/01 (30 روز)
            'issue_date'            => '2026-12-01', // 1405/09/10
            'due_date'              => '2026-12-15', // 1405/09/24
            'period_power_cost'     => '127925844480',
            'current_invoice_total' => '140718428928',
        ]);

        // نمایش گزارش راستی‌آزمایی در ترمینال
        $this->command->info("=== نتایج راستی‌آزمایی موتور تعدیل ارسان (توسعه آهن و فولاد گل گهر) ===");
        $this->command->info("انرژی خرداد ۱۴۰۵    => محاسبه: {$energyKhordad->calculated_adjustment} | مغایرت: {$energyKhordad->discrepancy_amount}");
        $this->command->info("انرژی تیر ۱۴۰۵      => محاسبه: {$energyTir->calculated_adjustment} | مغایرت: {$energyTir->discrepancy_amount}");
        $this->command->info("انرژی مرداد ۱۴۰۵    => محاسبه: {$energyMordad->calculated_adjustment} | مغایرت: {$energyMordad->discrepancy_amount}");
        $this->command->info("انرژی شهریور ۱۴۰۵   => محاسبه: {$energyShahrivar->calculated_adjustment} | مغایرت: {$energyShahrivar->discrepancy_amount}");
        $this->command->info("انرژی مهر ۱۴۰۵      => محاسبه: {$energyMehr->calculated_adjustment} | مغایرت: {$energyMehr->discrepancy_amount}");
        $this->command->info("انرژی آبان ۱۴۰۵     => محاسبه: {$energyAban->calculated_adjustment} | مغایرت: {$energyAban->discrepancy_amount}");
        $this->command->info("--------------------------------------------------------------------------------");
        $this->command->info("ترانزیت خرداد ۱۴۰۵  => محاسبه: {$transitKhordad->calculated_adjustment} | مغایرت: {$transitKhordad->discrepancy_amount}");
        $this->command->info("ترانزیت تیر ۱۴۰۵    => محاسبه: {$transitTir->calculated_adjustment} | مغایرت: {$transitTir->discrepancy_amount}");
        $this->command->info("ترانزیت مرداد ۱۴۰۵   => محاسبه: {$transitMordad->calculated_adjustment} | مغایرت: {$transitMordad->discrepancy_amount}");
        $this->command->info("ترانزیت شهریور ۱۴۰۵  => محاسبه: {$transitShahrivar->calculated_adjustment} | مغایرت: {$transitShahrivar->discrepancy_amount}");
        $this->command->info("ترانزیت مهر ۱۴۰۵    => محاسبه: {$transitMehr->calculated_adjustment} | مغایرت: {$transitMehr->discrepancy_amount}");
        $this->command->info("ترانزیت آبان ۱۴۰۵   => محاسبه: {$transitAban->calculated_adjustment} | مغایرت: {$transitAban->discrepancy_amount}");
    }
}
