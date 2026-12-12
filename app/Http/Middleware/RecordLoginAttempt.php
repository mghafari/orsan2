<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\OtpAuthService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RecordLoginAttempt
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $verify = $request->routeIs('login.verify-otp');
        $successful = $verify && $response->isSuccessful() && $request->user() !== null;
        if (!$successful && !in_array($response->getStatusCode(), [422, 429], true)
            && !($response->isRedirection() && $request->hasSession() && $request->session()->has('errors') && !$request->user())) {
            return;
        }

        $input = $request->input('mobile');
        $mobile = is_scalar($input) ? app(OtpAuthService::class)->normalizeMobile((string) $input) : '';
        $userId = $successful ? $request->user()->getKey() : User::where('mobile', $mobile)->value('id');

        DB::table('login_attempts')->insert([
            'user_id' => $userId,
            'mobile' => $mobile === '' ? null : substr($mobile, 0, 32),
            'ip_address' => $request->ip(),
            'stage' => $verify ? 'verify' : 'request',
            'successful' => $successful,
            'attempted_at' => now('UTC'),
        ]);
    }
}
