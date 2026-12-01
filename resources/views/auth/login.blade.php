<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ورود به سامانه | کاوشگران انرژی اُرسان</title>

    <link rel="icon" href="{{ asset('assets/images/brand-logos/favicon.ico') }}" type="image/x-icon">
    <link href="{{ asset('assets/libs/bootstrap/css/bootstrap.rtl.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/icons.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/toastr/toastr.min.css') }}">

    <style>
        :root {
            --orsan-dark: #0f1d18;
            --orsan-green: #143d2b;
            --orsan-emerald: #10b981;
            --orsan-brown: #4e342e;
        }

        body {
            font-family: 'Vazirmatn', Tahoma, sans-serif;
            min-height: 100vh;
            margin: 0;
            background: radial-gradient(circle at top right, #1b4d37 0%, #0f1d18 55%, #09120f 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .login-card {
            width: 100%;
            max-width: 430px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
            overflow: hidden;
            border-top: 5px solid var(--orsan-emerald);
        }

        .login-header {
            background: #f8fafc;
            padding: 28px 24px 20px;
            text-align: center;
            border-bottom: 1px solid #e2e8f0;
        }

        .login-header img {
            max-height: 54px;
            margin-bottom: 12px;
        }

        .login-header h5 {
            color: var(--orsan-green);
            font-weight: 800;
            margin-bottom: 4px;
            font-size: 17px;
        }

        .login-header p {
            color: #64748b;
            font-size: 12.5px;
            margin-bottom: 0;
        }

        .login-body {
            padding: 26px 28px 30px;
        }

        .mobile-input-group {
            position: relative;
        }

        .mobile-input-group input {
            height: 48px;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-align: center;
            border-radius: 10px;
            border: 1.5px solid #cbd5e1;
            padding-left: 42px;
            transition: all 0.2s;
        }

        .mobile-input-group input:focus {
            border-color: var(--orsan-green);
            box-shadow: 0 0 0 0.22rem rgba(20, 61, 43, 0.15);
        }

        .mobile-input-group i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
            color: #64748b;
        }

        /* باکس‌های ۵ رقمی OTP */
        .otp-inputs {
            display: flex;
            justify-content: center;
            gap: 10px;
            direction: ltr;
            margin: 18px 0;
        }

        .otp-digit {
            width: 50px;
            height: 54px;
            text-align: center;
            font-size: 22px;
            font-weight: 800;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            color: var(--orsan-green);
            background: #f8fafc;
            transition: all 0.18s;
        }

        .otp-digit:focus {
            outline: none;
            border-color: var(--orsan-emerald);
            background: #ffffff;
            box-shadow: 0 0 0 0.2rem rgba(16, 185, 129, 0.18);
            transform: translateY(-2px);
        }

        .btn-orsan {
            background: var(--orsan-green);
            color: #ffffff;
            height: 46px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
            border: none;
            transition: all 0.2s;
        }

        .btn-orsan:hover:not(:disabled) {
            background: #1b523a;
            color: #ffffff;
        }

        .btn-orsan:disabled {
            opacity: 0.7;
        }

        .mobile-pill {
            background: #ecfdf5;
            color: var(--orsan-green);
            border: 1px solid #a7f3d0;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 13px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .dev-code-box {
            background: #fffbeb;
            border: 1px dashed #f59e0b;
            color: #92400e;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 12px;
            text-align: center;
            margin-top: 10px;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="اُرسان">
        <h5>سامانه پایش انرژی و تحلیل صورتحساب اُرسان</h5>
        <p>ورود امن از طریق رمز یکبار مصرف پیامکی</p>
    </div>

    <div class="login-body">

        {{-- مرحله اول: دریافت شماره موبایل --}}
        <form id="step-mobile-form">
            <div class="mb-3">
                <label for="mobile" class="form-label fw-bold text-dark fs-13">شماره تلفن همراه:</label>
                <div class="mobile-input-group">
                    <input type="tel"
                           id="mobile"
                           name="mobile"
                           class="form-control"
                           placeholder="09123456789"
                           maxlength="13"
                           dir="ltr"
                           autocomplete="tel"
                           required
                           autofocus>
                    <i class="ri-smartphone-line"></i>
                </div>
                <small class="text-muted d-block mt-1 fs-11">کد تایید ۵ رقمی به شماره ثبت‌شده شما در سیستم ارسال می‌شود.</small>
            </div>

            <button type="submit" id="btn-send-otp" class="btn btn-orsan w-100">
                <span class="btn-text">دریافت کد تایید پیامکی</span>
                <span class="spinner-border spinner-border-sm d-none" role="status"></span>
            </button>
        </form>

        {{-- مرحله دوم: ورود کد یکبار مصرف --}}
        <form id="step-otp-form" class="d-none">
            <div class="mobile-pill mb-3">
                <span>کد ارسال شد به: <strong id="display-mobile" dir="ltr"></strong></span>
                <button type="button" id="btn-edit-mobile" class="btn btn-link btn-sm text-decoration-none p-0 fw-bold" style="color: #4e342e;">
                    <i class="ri-edit-line"></i> تغییر شماره
                </button>
            </div>

            <label class="form-label fw-bold text-dark fs-13 d-block text-center mb-0">کد تایید ۵ رقمی را وارد کنید:</label>

            <div class="otp-inputs">
                <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="0" autocomplete="one-time-code">
                <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="1">
                <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="2">
                <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="3">
                <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="4">
            </div>

            <div id="dev-code-alert" class="dev-code-box d-none">
                کد تست محیط لوکال: <strong id="dev-code-val" class="fs-14"></strong>
            </div>

            <div class="d-flex justify-content-between align-items-center my-3 fs-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember" checked>
                    <label class="form-check-label text-muted" for="remember">مرا به خاطر بسپار</label>
                </div>

                <div>
                    <span id="timer-wrapper" class="text-muted">ارسال مجدد تا <strong id="countdown" class="text-dark">02:00</strong></span>
                    <button type="button" id="btn-resend-otp" class="btn btn-link btn-sm p-0 text-success fw-bold text-decoration-none d-none">
                        ارسال مجدد کد
                    </button>
                </div>
            </div>

            <button type="submit" id="btn-verify-otp" class="btn btn-orsan w-100">
                <span class="btn-text">تایید و ورود به سامانه</span>
                <span class="spinner-border spinner-border-sm d-none" role="status"></span>
            </button>
        </form>

    </div>
</div>

<script src="{{ asset('assets/js/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('assets/vendor/toastr/toastr.min.js') }}"></script>
<script>
    toastr.options = {
        closeButton: true,
        progressBar: true,
        positionClass: "toast-top-left",
        timeOut: "3500"
    };

    @if(session('info'))
    toastr.info("{{ session('info') }}");
    @endif
    @if(session('warning'))
    toastr.warning("{{ session('warning') }}");
    @endif

    document.addEventListener('DOMContentLoaded', function () {
        const csrfToken     = document.querySelector('meta[name="csrf-token"]').content;
        const stepMobile    = document.getElementById('step-mobile-form');
        const stepOtp       = document.getElementById('step-otp-form');
        const mobileInput   = document.getElementById('mobile');
        const displayMobile = document.getElementById('display-mobile');
        const digitInputs   = Array.from(document.querySelectorAll('.otp-digit'));
        const countdownEl   = document.getElementById('countdown');
        const timerWrapper  = document.getElementById('timer-wrapper');
        const resendBtn     = document.getElementById('btn-resend-otp');
        const devCodeAlert  = document.getElementById('dev-code-alert');
        const devCodeVal    = document.getElementById('dev-code-val');

        let verifiedMobile = '';
        let timerInterval  = null;

        const toEnDigits = (str) => str.replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
            .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));

        function setLoading(btn, isLoading) {
            btn.disabled = isLoading;
            btn.querySelector('.btn-text').classList.toggle('d-none', isLoading);
            btn.querySelector('.spinner-border').classList.toggle('d-none', !isLoading);
        }

        function startTimer(seconds) {
            clearInterval(timerInterval);
            let remaining = seconds;
            timerWrapper.classList.remove('d-none');
            resendBtn.classList.add('d-none');

            const updateDisplay = () => {
                const m = String(Math.floor(remaining / 60)).padStart(2, '0');
                const s = String(remaining % 60).padStart(2, '0');
                countdownEl.textContent = `${m}:${s}`;
            };

            updateDisplay();
            timerInterval = setInterval(() => {
                remaining--;
                if (remaining <= 0) {
                    clearInterval(timerInterval);
                    timerWrapper.classList.add('d-none');
                    resendBtn.classList.remove('d-none');
                } else {
                    updateDisplay();
                }
            }, 1000);
        }

        async function sendOtpRequest(btn) {
            setLoading(btn, true);
            try {
                const res = await fetch("{{ route('login.send-otp') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ mobile: toEnDigits(mobileInput.value) })
                });

                const data = await res.json();

                if (!res.ok || !data.success) {
                    const errMsg = data.errors?.mobile?.[0] || data.message || 'خطا در ارسال کد تایید';
                    toastr.error(errMsg);
                    return;
                }

                verifiedMobile = data.mobile;
                displayMobile.textContent = verifiedMobile;
                toastr.success(data.message);

                // نمایش کد در محیط لوکال برای تست سریع
                if (data.dev_code) {
                    devCodeAlert.classList.remove('d-none');
                    devCodeVal.textContent = data.dev_code;
                }

                stepMobile.classList.add('d-none');
                stepOtp.classList.remove('d-none');
                digitInputs.forEach(inp => inp.value = '');
                digitInputs[0].focus();
                startTimer(data.cooldown || 120);

            } catch (e) {
                toastr.error('ارتباط با سرور برقرار نشد.');
            } finally {
                setLoading(btn, false);
            }
        }

        // ارسال مرحله اول
        stepMobile.addEventListener('submit', function (e) {
            e.preventDefault();
            sendOtpRequest(document.getElementById('btn-send-otp'));
        });

        // ارسال مجدد کد
        resendBtn.addEventListener('click', function () {
            sendOtpRequest(document.getElementById('btn-verify-otp'));
        });

        // بازگشت برای اصلاح شماره موبایل
        document.getElementById('btn-edit-mobile').addEventListener('click', function () {
            clearInterval(timerInterval);
            devCodeAlert.classList.add('d-none');
            stepOtp.classList.add('d-none');
            stepMobile.classList.remove('d-none');
            mobileInput.focus();
        });

        // مدیریت هوشمند باکس‌های ۵ رقمی (حرکت خودکار و Paste)
        digitInputs.forEach((input, idx) => {
            input.addEventListener('input', (e) => {
                const val = toEnDigits(e.target.value).replace(/[^0-9]/g, '');
                e.target.value = val.slice(-1);

                if (val && idx < digitInputs.length - 1) {
                    digitInputs[idx + 1].focus();
                }

                // ارسال خودکار فرم پس از پر شدن رقم پنجم
                if (digitInputs.every(d => d.value.length === 1)) {
                    stepOtp.dispatchEvent(new Event('submit'));
                }
            });

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !input.value && idx > 0) {
                    digitInputs[idx - 1].focus();
                }
            });

            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasted = toEnDigits((e.clipboardData || window.clipboardData).getData('text'))
                    .replace(/[^0-9]/g, '')
                    .slice(0, 5);

                pasted.split('').forEach((char, i) => {
                    if (digitInputs[i]) digitInputs[i].value = char;
                });

                if (pasted.length === 5) {
                    stepOtp.dispatchEvent(new Event('submit'));
                }
            });
        });

        // تایید کد و ورود
        stepOtp.addEventListener('submit', async function (e) {
            e.preventDefault();
            const code = digitInputs.map(d => d.value).join('');
            if (code.length !== 5) {
                toastr.warning('لطفاً هر ۵ رقم کد تایید را وارد کنید.');
                return;
            }

            const btn = document.getElementById('btn-verify-otp');
            setLoading(btn, true);

            try {
                const res = await fetch("{{ route('login.verify-otp') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        mobile: verifiedMobile,
                        code: code,
                        remember: document.getElementById('remember').checked
                    })
                });

                const data = await res.json();

                if (!res.ok || !data.success) {
                    const errMsg = data.errors?.code?.[0] || data.message || 'کد تایید نامعتبر است.';
                    toastr.error(errMsg);
                    digitInputs.forEach(d => d.value = '');
                    digitInputs[0].focus();
                    return;
                }

                toastr.success(data.message);
                window.location.href = data.redirect_url;

            } catch (e) {
                toastr.error('خطا در ارتباط با سرور.');
            } finally {
                setLoading(btn, false);
            }
        });
    });
</script>
</body>
</html>
