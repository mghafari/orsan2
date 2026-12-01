<?php

namespace App\Exceptions\UserManagement;

use RuntimeException;

class NoActivePackageException extends RuntimeException
{
    public function __construct(string $message = 'کاربر فاقد پکیج نرم‌افزاری فعال است یا اعتبار پکیج به پایان رسیده است.')
    {
        parent::__construct($message);
    }
}
