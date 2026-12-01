<?php

namespace App\Services\AiExtractors;

use App\Models\Customer;
use App\Models\Period;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenRouterExtractor extends BaseExtractor
{
    public function __construct(protected array $config = []) {}

    public function extract(UploadedFile $file, string $billType = 'energy'): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(240);
        }

        $apiKey = $this->config['api_key']
            ?? config('services.openrouter.api_key')
            ?? env('OPENROUTER_API_KEY');

        $model = $this->config['model']
            ?? config('services.openrouter.model')
            ?? env('OPENROUTER_MODEL', 'google/gemini-2.5-flash');

        $proxy = $this->config['proxy']
            ?? config('services.openrouter.proxy')
            ?? env('OPENROUTER_PROXY')
            ?? env('AI_HTTP_PROXY');

        if (empty($apiKey)) {
            Log::error('OpenRouter Error: API Key is missing.');
            return [
                'success' => false,
                'message' => 'کلید OPENROUTER_API_KEY در تنظیمات سیستم یافت نشد.',
            ];
        }

        try {
            // ۱. آماده‌سازی سبک تصویر ورودی
            $filePayload = $this->prepareFilePayload($file);
            $mimeType    = $filePayload['mime_type'];
            $base64      = $filePayload['base64'];
            $dataUri     = "data:{$mimeType};base64,{$base64}";

            Log::info('OpenRouter Direct Send started', [
                'file_name'    => $file->getClientOriginalName(),
                'model'        => $model,
                'bill_type'    => $billType,
                'payload_mime' => $mimeType,
                'has_proxy'    => !empty($proxy),
            ]);

            // ۲. آماده‌سازی کلاینت HTTP با تنظیمات SSL و پروکسی
            $options = [
                'curl' => [
                    CURLOPT_SSL_OPTIONS => 2,
                ],
            ];

            if (!empty($proxy)) {
                $options['proxy']  = $proxy;
                $options['verify'] = false;
            }

            $http = Http::timeout(180)
                ->connectTimeout(25)
                ->withToken($apiKey)
                ->withHeaders([
                    'HTTP-Referer' => config('app.url', 'http://localhost'),
                    'X-Title'      => config('app.name', 'Orsan2 Energy System'),
                ])
                ->withOptions($options);

            // ۳. بدنه درخواست به OpenRouter
            $requestPayload = [
                'model'           => $model,
                'temperature'     => 0.0,
                'top_p'           => 0.1,
                'seed'            => 1405,
                'max_tokens'      => 4000,
                'response_format' => ['type' => 'json_object'],
                'messages'        => [
                    [
                        'role'    => 'system',
                        'content' => $this->getSystemPrompt($billType),
                    ],
                    [
                        'role'    => 'user',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => 'اطلاعات، ارقام و جدول‌های این صورتحساب را به دقت استخراج کرده و صرفاً در قالب ساختار JSON بدون هیچ متن اضافی برگردان.',
                            ],
                            [
                                'type'      => 'image_url',
                                'image_url' => [
                                    'url' => $dataUri,
                                ],
                            ],
                        ],
                    ],
                ],
            ];

            // اعمال پارامتر reasoning فقط برای مدل‌های پشتیبانی‌کننده جهت جلوگیری از خطای 400
            if ($this->supportsReasoningControl($model)) {
                $requestPayload['reasoning'] = ['effort' => 'none'];
            }

            $response = $http->post('https://openrouter.ai/api/v1/chat/completions', $requestPayload);

            if ($response->successful()) {
                $responseData = $response->json();
                $generationId = $responseData['id'] ?? null;
                $usage        = $responseData['usage'] ?? [];
                $cost         = $usage['cost'] ?? $usage['total_cost'] ?? null;

                if ($cost === null && !empty($generationId)) {
                    try {
                        $genCheck = Http::timeout(6)
                            ->withToken($apiKey)
                            ->when(!empty($proxy), fn ($h) => $h->withOptions(['proxy' => $proxy, 'verify' => false]))
                            ->get("https://openrouter.ai/api/v1/generation?id={$generationId}");

                        if ($genCheck->successful()) {
                            $cost = $genCheck->json('data.total_cost');
                        }
                    } catch (\Throwable $e) {
                        // نادیده گرفتن خطای استعلام هزینه در صورت کندی شبکه
                    }
                }

                Log::info('OpenRouter Billing & Usage Stats', [
                    'generation_id'     => $generationId,
                    'model'             => $responseData['model'] ?? $model,
                    'prompt_tokens'     => $usage['prompt_tokens'] ?? 0,
                    'completion_tokens' => $usage['completion_tokens'] ?? 0,
                    'total_tokens'      => $usage['total_tokens'] ?? 0,
                    'cost_usd'          => ($cost !== null) ? ('$' . number_format((float) $cost, 6)) : 'Free / Pending',
                ]);

                $content = $responseData['choices'][0]['message']['content'] ?? '{}';
                $data    = $this->parseJsonContent($content);

                if (!is_array($data) || $data === []) {
                    return [
                        'success' => false,
                        'message' => 'پاسخ مدل خالی یا JSON نامعتبر بود؛ سند استخراج‌شده نیست.',
                    ];
                }

                $result               = $this->matchEntities($data, $billType);
                $result['model_used'] = $responseData['model'] ?? $model;

                return $result;
            }

            $errorBody    = $response->json();
            $errorMessage = $errorBody['error']['message'] ?? $response->body();
            Log::error("OpenRouter Response Error: {$response->status()}", ['body' => $errorMessage]);

            return [
                'success' => false,
                'message' => "خطای OpenRouter ({$response->status()}): " . $errorMessage,
            ];

        } catch (\Throwable $e) {
            Log::error('OpenRouter Exception: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'خطای سیستمی در ارتباط با سرویس: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * تکمیل و مقاوم‌سازی تطبیق مشترک و دوره در دیتابیس
     */
    public function matchEntities(array $data, string $billType = 'energy'): array
    {
        $result  = parent::matchEntities($data, $billType);
        $payload = isset($result['data']) && is_array($result['data']) ? $result['data'] : $data;

        $rawBillId = (string) ($data['bill_identifier']
            ?? $data['bill_id']
            ?? $payload['bill_identifier']
            ?? $payload['bill_id']
            ?? '');

        $normalizedBillId = $this->normalizeDigitsOnly($rawBillId);
        $rawCustomerName  = trim((string) ($data['customer_name']
            ?? $data['subscriber_name']
            ?? $payload['customer_name']
            ?? ''));

        $accessDeniedCustomer = false;

        // ۱. اگر BaseExtractor مشترک را پیدا نکرده بود، با جستجوی نرمال‌شده و چندمرحله‌ای آن را بیاب
        if (empty($result['customer_id'])) {
            $customer = $this->findAccessibleCustomer($normalizedBillId, $rawCustomerName);

            if ($customer) {
                $result['customer_id'] = $customer->id;
            } elseif ($normalizedBillId !== '') {
                // بررسی وجود مشترک در کل سیستم (خارج از محدوده دسترسی کاربر فعلی)
                $existsGlobally = Customer::withoutAccessFilter()
                    ->get(['id', 'bill_identifier'])
                    ->contains(fn (Customer $c) => $this->normalizeDigitsOnly((string) $c->bill_identifier) === $normalizedBillId);

                if ($existsGlobally) {
                    $accessDeniedCustomer = true;
                }
            }

            Log::info(static::class . ' Enhanced Customer Match:', [
                'raw_bill_id'            => $rawBillId,
                'normalized_bill_id'     => $normalizedBillId,
                'raw_customer_name'      => $rawCustomerName,
                'resolved_customer_id'   => $result['customer_id'] ?? null,
                'access_denied_customer' => $accessDeniedCustomer,
            ]);
        }

        // ۲. اگر BaseExtractor دوره را پیدا نکرده بود، بر اساس سال و ماه نرمال‌شده جستجو کن
        if (empty($result['period_id'])) {
            $year  = (int) $this->normalizeDigitsOnly((string) ($data['year'] ?? $data['period_year'] ?? $payload['year'] ?? 0));
            $month = (int) $this->normalizeDigitsOnly((string) ($data['month'] ?? $data['period_month'] ?? $payload['month'] ?? 0));

            if ($year > 0 && $month >= 1 && $month <= 12) {
                $period = Period::where('year', $year)->where('month', $month)->first();
                if ($period) {
                    $result['period_id'] = $period->id;
                }
            }
        }

        // تزریق مقادیر تطبیق‌یافته در هر دو سطح روت و data برای انتقال مطمئن به فرانت‌اند
        $result['bill_identifier']        = $normalizedBillId ?: null;
        $result['access_denied_customer'] = $accessDeniedCustomer;

        if (isset($result['data']) && is_array($result['data'])) {
            $result['data']['customer_id']            = $result['customer_id'] ?? null;
            $result['data']['period_id']              = $result['period_id'] ?? null;
            $result['data']['bill_identifier']        = $normalizedBillId ?: null;
            $result['data']['access_denied_customer'] = $accessDeniedCustomer;
        }

        return $result;
    }

    /**
     * جستجوی مشترک در بین مشترکین مجاز کاربر با حذف خط تیره، فاصله و تبدیل ارقام فارسی
     */
    protected function findAccessibleCustomer(string $normalizedBillId, string $rawCustomerName): ?Customer
    {
        $accessibleCustomers = Customer::all();

        // اولویت اول: تطبیق دقیق شناسه قبض (بدون در نظر گرفتن خط تیره، فاصله یا فارسی بودن ارقام)
        if ($normalizedBillId !== '') {
            $byBillId = $accessibleCustomers->first(function (Customer $customer) use ($normalizedBillId) {
                $dbBillId = $this->normalizeDigitsOnly((string) $customer->bill_identifier);
                return $dbBillId !== '' && $dbBillId === $normalizedBillId;
            });

            if ($byBillId) {
                return $byBillId;
            }
        }

        // اولویت دوم: تطبیق نام مشترک با نرمال‌سازی حروف فارسی/عربی (ک/ك و ی/ي)
        if (mb_strlen($rawCustomerName) >= 3) {
            $cleanTargetName = $this->normalizePersianText($rawCustomerName);

            return $accessibleCustomers->first(function (Customer $customer) use ($cleanTargetName) {
                $dbName = $this->normalizePersianText((string) $customer->name);
                return $dbName !== '' && (
                        str_contains($dbName, $cleanTargetName) || str_contains($cleanTargetName, $dbName)
                    );
            });
        }

        return null;
    }

    protected function normalizeDigitsOnly(string $value): string
    {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $converted = str_replace($arabic, $english, str_replace($persian, $english, $value));
        return preg_replace('/\D/', '', $converted) ?? '';
    }

    protected function normalizePersianText(string $text): string
    {
        $text = str_replace(['ك', 'ي', 'ة', 'أ', 'إ', 'آ'], ['ک', 'ی', 'ه', 'ا', 'ا', 'ا'], $text);
        $text = preg_replace('/^(شرکت|کارخانه|مجتمع|صنایع)\s+/u', '', trim($text)) ?? $text;
        return preg_replace('/\s+/u', ' ', trim($text)) ?? '';
    }

    /**
     * استخراج ایمن JSON حتی در صورت وجود متن اضافه اطراف پاسخ مدل
     */
    protected function parseJsonContent(string $content): array
    {
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($content)) ?? trim($content);
        $decoded = json_decode($clean, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($clean, '{');
        $end   = strrpos($clean, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $subJson = substr($clean, $start, $end - $start + 1);
            $decoded = json_decode($subJson, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    protected function supportsReasoningControl(string $model): bool
    {
        $m = strtolower($model);
        return str_contains($m, 'gemini-2.5')
            || str_contains($m, 'gemini-3')
            || str_contains($m, 'deepseek-r1')
            || str_contains($m, 'o1')
            || str_contains($m, 'o3');
    }

    /**
     * آماده‌سازی فایل ورودی و تبدیل به فرمت سبک
     */
    protected function prepareFilePayload(UploadedFile $file): array
    {
        if (request()->hasFile('rendered_image')) {
            $rendered = request()->file('rendered_image');
            $mime = $rendered->getMimeType() ?: 'image/jpeg';
            return [
                'mime_type' => $mime,
                'base64'    => base64_encode(file_get_contents($rendered->getRealPath())),
            ];
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $realPath  = $file->getRealPath();

        if (in_array($extension, ['png', 'jpg', 'jpeg', 'webp'])) {
            return [
                'mime_type' => $file->getMimeType() ?: "image/{$extension}",
                'base64'    => base64_encode(file_get_contents($realPath)),
            ];
        }

        if ($extension === 'pdf') {
            if (extension_loaded('imagick')) {
                try {
                    $imagick = new \Imagick();
                    $imagick->setResolution(150, 150);
                    $imagick->readImage($realPath . '[0]');
                    $imagick->setImageFormat('jpeg');
                    $imagick->setImageCompressionQuality(85);

                    $base64 = base64_encode($imagick->getImageBlob());
                    $imagick->clear();
                    $imagick->destroy();

                    return [
                        'mime_type' => 'image/jpeg',
                        'base64'    => $base64,
                    ];
                } catch (\Throwable $e) {
                    Log::warning('Imagick conversion failed: ' . $e->getMessage());
                }
            }

            return [
                'mime_type' => 'application/pdf',
                'base64'    => base64_encode(file_get_contents($realPath)),
            ];
        }

        return [
            'mime_type' => $file->getMimeType(),
            'base64'    => base64_encode(file_get_contents($realPath)),
        ];
    }
}
