<?php

namespace App\Http\Middleware;

use App\Contracts\UserManagement\PackageSubscriptionInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasActivePackage
{
    public function __construct(
        private readonly PackageSubscriptionInterface $packageService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$this->packageService->validateUserAccess($user)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'پکیج نرم‌افزاری شما منقضی شده یا فعال نیست.'
                ], 403);
            }

            return redirect()->route('subscription.expired');
        }

        return $next($request);
    }
}
