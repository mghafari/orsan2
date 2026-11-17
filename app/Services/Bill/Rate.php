<?php

namespace App\Services\Bill;

class Rate
{
    public function __construct(
        public readonly array $rate
    ) {}

    /**
     * نرخ‌های مابه‌التفاوت اجرای مقررات به تفکیک بازه‌ها
     */
    public function differnceRate(): array
    {
        $main = $this->mainRate();

        return [
            'mid'    => max(($main['mid']    - (float) ($this->rate['avg_mid_rate_market'] ?? 0)), 0),
            'peak'   => max(($main['peak']   - (float) ($this->rate['avg_peak_rate_market'] ?? 0)), 0),
            'low'    => max(($main['low']    - (float) ($this->rate['avg_low_rate_market'] ?? 0)), 0),
            'friday' => max(($main['friday'] - (float) ($this->rate['avg_peak_rate_market'] ?? 0)), 0),
        ];
    }

    /**
     * نرخ پایه تعرفه بر اساس ضرایب میان‌باری، اوج‌‌بار، کم‌باری و جمعه
     */
    public function mainRate(): array
    {
        $base = (float) ($this->rate['main_rate'] ?? 0);

        return [
            'mid'    => $base * (float) ($this->rate['mid_factor'] ?? 1),
            'peak'   => $base * (float) ($this->rate['peak_factor'] ?? 1),
            'low'    => $base * (float) ($this->rate['low_factor'] ?? 1),
            'friday' => $base * (float) ($this->rate['friday_factor'] ?? 1),
        ];
    }

    /**
     * نرخ نیابت انرژی (سقف بازار عمده‌فروشی با اعمال ضریب ۱.۳)
     */
    public function niabatRate(): array
    {
        $factor = (float) ($this->rate['niabat_factor'] ?? 1.3);

        return [
            'mid'    => round((float) ($this->rate['max_wholesale_mid_rate_market'] ?? 0) * $factor, 2),
            'peak'   => round((float) ($this->rate['max_wholesale_peak_rate_market'] ?? 0) * $factor, 2),
            'low'    => round((float) ($this->rate['max_wholesale_low_rate_market'] ?? 0) * $factor, 2),
            'friday' => round((float) ($this->rate['max_wholesale_peak_rate_market'] ?? 0) * $factor, 2),
        ];
    }

    /**
     * نرخ بازخرید عدم مصرف خارج از شبکه (۷۵٪ میانگین تابلوی اول بورس)
     */
    public function unUsedRate(): array
    {
        $factor = 0.75;

        return [
            'mid'    => (float) ($this->rate['avg_price_first_stock_board_mid'] ?? 0) * $factor,
            'peak'   => (float) ($this->rate['avg_price_first_stock_board_peak'] ?? 0) * $factor,
            'low'    => (float) ($this->rate['avg_price_first_stock_board_low'] ?? 0) * $factor,
            'friday' => (float) ($this->rate['avg_price_first_stock_board_peak'] ?? 0) * $factor,
        ];
    }

    /**
     * نرخ مابه‌التفاوت تابلوی برق آزاد (ECA Rate)
     * پشتیبانی از نام‌گذاری‌های رایج در آرایه نرخ دوره
     */
    public function ECA_rate(): float
    {
        return (float) (
            $this->rate['ECA_rate']
            ?? $this->rate['eca_rate']
            ?? $this->rate['ecaRate']
            ?? 0
        );
    }

    /**
     * متد کمکی با نام‌گذاری camelCase برای دسترسی به نرخ ECA
     */
    public function ecaRate(): float
    {
        return $this->ECA_rate();
    }

    public function dayCount(): int
    {
        return (int) ($this->rate['day_count'] ?? 30);
    }

    public function fridaysCount(): int
    {
        return (int) ($this->rate['friday_count'] ?? 4);
    }

    public function renewableRate(): float
    {
        return (float) ($this->rate['made16_rate'] ?? 0);
    }

    public function renewableDiffRate(): float
    {
        return max($this->renewableRate() - (float) ($this->rate['main_rate'] ?? 0), 0);
    }

    public function made16Percent(): float
    {
        return (float) ($this->rate['made16_percent'] ?? 0);
    }

    public function transitRate(): float
    {
        return (float) ($this->rate['transit_rate'] ?? 0);
    }

    public function abonman(): float
    {
        return (float) ($this->rate['abonman'] ?? 0);
    }

    public function powerPlantFuel(): float
    {
        return (float) round((($this->rate['tabsare14'] ?? 0) / 1.1), 2);
    }

    public function maxRateGreenbors(): float
    {
        return (float) ($this->rate['max_mid_rate_greenbors'] ?? 0);
    }

    public function avgRateMarket(): array
    {
        return [
            'mid'    => (float) ($this->rate['avg_mid_rate_market'] ?? 0),
            'peak'   => (float) ($this->rate['avg_peak_rate_market'] ?? 0),
            'low'    => (float) ($this->rate['avg_low_rate_market'] ?? 0),
            'friday' => (float) ($this->rate['avg_peak_rate_market'] ?? 0),
        ];
    }

    public function periodsHours(): array
    {
        return [
            'mid'  => (int) ($this->rate['mid_hour_count'] ?? 0),
            'peak' => (int) ($this->rate['peak_hour_count'] ?? 0),
            'low'  => (int) ($this->rate['low_hour_count'] ?? 0),
        ];
    }

    public function toArray(): array
    {
        return $this->rate;
    }
}
