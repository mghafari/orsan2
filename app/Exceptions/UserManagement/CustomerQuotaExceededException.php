<?php

namespace App\Exceptions\UserManagement;

use RuntimeException;

class CustomerQuotaExceededException extends RuntimeException
{
    public function __construct(int $maxAllowed, int $requestedCount, string $packageName)
    {
        $message = "تعداد مشترکین انتخاب‌شده ({$requestedCount} مشترک) بیشتر از سقف مجاز پکیج «{$packageName}» (حداکثر {$maxAllowed} مشترک) است.";
        parent::__construct($message);
    }
}
