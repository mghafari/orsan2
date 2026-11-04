<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

interface BillExtractorInterface
{
    /**
     * استخراج داده‌های صورتحساب و برگرداندن ساختار داده‌ای استاندارد
     *
     * @param UploadedFile $file
     * @return array
     */
    public function extract(UploadedFile $file, string $billType = 'energy'): array;
}
