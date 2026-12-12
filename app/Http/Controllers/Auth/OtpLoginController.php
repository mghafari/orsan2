<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\OtpAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class OtpLoginController extends Controller
{
    public function __construct(
        private readonly OtpAuthService $otpService
    ) {}

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function sendOtp(Request $request): JsonResponse
    {
        // نرمال‌سازی قبل از اعتبارسنجی تا اعداد فارسی و +98 نیز پذیرفته شوند
        $request->merge([
            'mobile' => $this->otpService->normalizeMobile((string) $request->input('mobile')),
        ]);

        $validated = $request->validate([
            'mobile' => ['required', 'regex:/^09[0-9]{9}$/'],
        ], [
            'mobile.required' => 'لطفاً شماره موبایل خود را وارد کنید.',
            'mobile.regex'    => 'فرمت شماره موبایل صحیح نیست (مثال: 09123456789).',
        ]);

        try {
            $result = $this->otpService->requestOtp($validated['mobile']);

            return response()->json([
                'success'  => true,
                'message'  => 'کد تایید ۵ رقمی به شماره موبایل شما پیامک شد.',
                'mobile'   => $validated['mobile'],
                'cooldown' => $result['cooldown'],
            ]);
        } catch (RuntimeException $e) {
            $payload = [
                'success' => false,
                'message' => $e->getMessage(),
            ];
            if ($request->attributes->has('ippanel_diagnostics')) {
                $payload['gateway'] = $request->attributes->get('ippanel_diagnostics');
            }

            return response()->json($payload, 422);
        }
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $request->merge([
            'mobile' => $this->otpService->normalizeMobile((string) $request->input('mobile')),
            'code'   => $this->otpService->toEnglishDigits((string) $request->input('code')),
        ]);

        $validated = $request->validate([
            'mobile'   => ['required', 'regex:/^09[0-9]{9}$/'],
            'code'     => ['required', 'digits:5'],
            'remember' => ['nullable', 'boolean'],
        ], [
            'mobile.required' => 'شماره موبایل نامعتبر است.',
            'code.required'   => 'لطفاً کد تایید ۵ رقمی را وارد کنید.',
            'code.digits'     => 'کد تایید باید دقیقاً ۵ رقم باشد.',
        ]);

        try {
            $this->otpService->verifyAndLogin(
                $validated['mobile'],
                $validated['code'],
                $request->boolean('remember', true)
            );

            $request->session()->regenerate();

            return response()->json([
                'success'      => true,
                'message'      => 'ورود با موفقیت انجام شد. در حال انتقال به سامانه...',
                'redirect_url' => redirect()->intended(route('dashboard'))->getTargetUrl(),
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'با موفقیت از حساب کاربری خارج شدید.');
    }
}
