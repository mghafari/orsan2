<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Purchase extends Model
{
    use HasFactory;

    // ۱. ثابت‌های اصلی انواع قراردادهای خرید (شماره ۳ اختصاصی بورس سبز)
    public const TYPE_BILATERAL            = 1;  // قرارداد دوجانبه
    public const TYPE_BOURSE               = 2;  // خرید از بورس انرژی (تابلوی فیزیکی)
    public const TYPE_GREEN_BOURSE         = 3;  // خرید از بورس سبز (تابلوی سبز)
    public const TYPE_RENEWABLE_INVESTOR   = 4;  // انرژی تجدیدپذیر تحت مالکیت سرمایه‌گذار (احداث نیروگاه)
    public const TYPE_RENEWABLE_NON_OWNED  = 5;  // انرژی تجدیدپذیر غیر تحت مالکیت سرمایه‌گذار
    public const TYPE_FREE_BOARD           = 6;  // تابلوی برق آزاد
    public const TYPE_GUARANTEED           = 7;  // برق تضمینی
    public const TYPE_SMALL_SCALE          = 8;  // انرژی خریداری شده از نیروگاه مقیاس کوچک (DG)
    public const TYPE_CUT_IMMUNE           = 9;  // طرح قطع‌نشو
    public const TYPE_SAVING_CERTIFICATE   = 10; // گواهی صرفه‌جویی

    // ۲. مترادف‌های نام‌گذاری (سازگاری با سرویس‌ها و کدهای قبلی)
    public const TYPE_ENERGY_EXCHANGE           = self::TYPE_BOURSE;
    public const TYPE_SPECIAL                   = self::TYPE_CUT_IMMUNE;
    public const TYPE_ENERGY_SAVING_CERTIFICATE = self::TYPE_SAVING_CERTIFICATE;
    public const TYPE_SAVING                    = self::TYPE_SAVING_CERTIFICATE;
    public const TYPE_CERTIFICATE               = self::TYPE_SAVING_CERTIFICATE;

    // ۳. آرایه عناوین رسمی
    public const TYPE_TITLE = [
        self::TYPE_BILATERAL           => 'قرارداد دوجانبه',
        self::TYPE_BOURSE              => 'خرید از بورس انرژی',
        self::TYPE_GREEN_BOURSE        => 'خرید از بورس سبز (تابلوی سبز)',
        self::TYPE_RENEWABLE_INVESTOR  => 'انرژی خریداری شده تحت مالکیت سرمایه‌گذار',
        self::TYPE_RENEWABLE_NON_OWNED => 'انرژی خریداری شده غیر تحت مالکیت سرمایه‌گذار',
        self::TYPE_FREE_BOARD          => 'تابلوی برق آزاد',
        self::TYPE_GUARANTEED          => 'برق تضمینی',
        self::TYPE_SMALL_SCALE         => 'انرژی خریداری شده از نیروگاه مقیاس کوچک',
        self::TYPE_CUT_IMMUNE          => 'طرح قطع‌نشو',
        self::TYPE_SAVING_CERTIFICATE  => 'گواهی صرفه‌جویی',
    ];

    protected $fillable = [
        'consumption_id',

        'type',
        'document_path',
        'document_file',
        'description',
        'mid_usage',
        'mid_rate',
        'peak_usage',
        'peak_rate',
        'low_usage',
        'low_rate',
        'friday_usage',
        'friday_rate',
        'all_usage',
    ];

    protected $casts = [
        'type'         => 'integer',
        'mid_usage'    => 'float',
        'mid_rate'     => 'float',
        'peak_usage'   => 'float',
        'peak_rate'    => 'float',
        'low_usage'    => 'float',
        'low_rate'     => 'float',
        'friday_usage' => 'float',
        'friday_rate'  => 'float',
        'all_usage'    => 'float',
    ];

    protected $appends = [
        'type_title',
        'total_usage',
    ];

    public function getTypeTitleAttribute(): string
    {
        return self::TYPE_TITLE[$this->type] ?? 'قرارداد نامشخص';
    }

    public function getTotalUsageAttribute(): float
    {
        return (float) ($this->mid_usage + $this->peak_usage + $this->low_usage + $this->friday_usage);
    }

    public function getFilePathAttribute(): ?string
    {
        return $this->document_file ?: $this->document_path;
    }

    public function consumption(): BelongsTo
    {
        return $this->belongsTo(Consumption::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }


}
