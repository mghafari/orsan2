<?php

namespace Tests\Unit;

use App\DTO\Bill\BillResult;
use App\Models\OfficialBill;
use App\Models\OfficialBillItem;
use App\Services\Bill\BillAuditService;
use App\Services\Bill\TransitCalculator;
use App\ValueObjects\ConsumData;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TransitDebtTest extends TestCase
{
    public static function balances(): array
    {
        return [[1, 0], [1, 25000], [1, -25000], [2, 0], [2, 25000], [2, -25000]];
    }

    #[DataProvider('balances')]
    public function test_audit_compares_independent_balances_and_counts_debt_once(int $structure, int $debt): void
    {
        $consum = ConsumData::fromArray([
            'billing_structure_type' => $structure,
            'usePower' => 100,
            'transit_debt' => $debt,
        ]);
        $rate = new class {
            public function transitRate(): int { return 1000; }
            public function dayCount(): int { return 30; }
        };
        $transit = new TransitCalculator($rate, $consum);
        $unified = $structure === 2;
        $bill = new BillResult(
            niabatPrice: 0, differencePrice: 0, renewablePrice: 0, powerPlantFuelPrice: 0,
            reactivePrice: 0, abuseOfPowerPrice: 0, abonmanPrice: 0, transitPrice: $transit->price(),
            unUsedPurchaseDeduction: 0, chargePrice: 0, taxPrice: $unified ? $transit->tax() : 0,
            debt: 5000, adjustment: 0, details: [], rate: $rate, consum: $consum,
            purchases: null, reactive: null, loadFactor: null, transit: $transit,
        );
        $officialPayable = ($unified ? 115000 : 110000) + 25000;
        $official = new OfficialBill(['total_amount' => $officialPayable]);
        $official->setRelation('items', collect([
            new OfficialBillItem(['key_name' => 'transit_debt', 'amount' => 25000]),
        ]));
        $service = $this->getMockBuilder(BillAuditService::class)->onlyMethods(['resolveOfficialBill'])->getMock();
        $service->method('resolveOfficialBill')->willReturnCallback(
            fn ($bill, $type) => $type === ($unified ? 'unified' : 'transit') ? $official : null
        );
        $audit = $service->audit($bill);
        $row = ($unified ? $audit->items : $audit->transitItems)->firstWhere('label', 'بدهی ترانزیت');

        self::assertSame((float) ($debt - 25000), $row['diff']);
        self::assertSame((float) ($unified ? 115000 + $debt : 5000), $bill->totalPrice());
        self::assertSame((float) (110000 + $debt), $bill->transitTotalPrice());
        self::assertSame((float) abs(25000 - $debt), $unified ? $audit->totalDiscrepancy : $audit->transitDiscrepancy);
    }
}
