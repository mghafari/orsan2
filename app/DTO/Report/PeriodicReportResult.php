<?php

namespace App\DTO\Report;

use App\Models\Customer;
use App\Models\Period;
use Illuminate\Support\Collection;

class PeriodicReportResult
{
    public function __construct(
        public Customer $customer,
        public ?Period $fromPeriod,
        public ?Period $toPeriod,
        public Collection $rows,
        public array $summary,
        public array $extremes,
        public array $charts,
        public array $skippedPeriods = [],
        public array $analysis = []
    ) {}

    public function hasData(): bool
    {
        return $this->rows->isNotEmpty();
    }

    public function hasSkippedPeriods(): bool
    {
        return !empty($this->skippedPeriods);
    }

    public function periodsCount(): int
    {
        return $this->rows->count();
    }

    public function toArray(): array
    {
        return [
            'customer'        => $this->customer,
            'from_period'     => $this->fromPeriod,
            'to_period'       => $this->toPeriod,
            'rows'            => $this->rows->all(),
            'summary'         => $this->summary,
            'extremes'        => $this->extremes,
            'charts'          => $this->charts,
            'skipped_periods' => $this->skippedPeriods,
        ];
    }
}
