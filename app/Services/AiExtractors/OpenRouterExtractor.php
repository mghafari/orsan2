<?php

namespace App\Services\AiExtractors;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenRouterExtractor extends BaseExtractor
{
    public function __construct(protected array $config = []) {}

    public function extract(UploadedFile $file, string $billType = 'energy'): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        $apiKey = !empty($this->config['api_key']) ? $this->config['api_key'] : config('services.openrouter.api_key', env('OPENROUTER_API_KEY'));
        $model  = !empty($this->config['model']) ? $this->config['model'] : config('services.openrouter.model', env('OPENROUTER_MODEL', 'google/gemini-2.5-flash'));
        $proxy  = !empty($this->config['proxy']) ? $this->config['proxy'] : config('services.openrouter.proxy', env('OPENROUTER_PROXY', env('AI_HTTP_PROXY')));

        if (empty($apiKey)) {
            Log::error('OpenRouter Error: API Key is missing.');
            return [
                'success' => false,
                'message' => 'کلید OPENROUTER_API_KEY در تنظیمات سیستم یافت نشد.',
            ];
        }

        try {
            // ۱. بررسی وجود تصویر رندرشده از فرانت‌اند یا تبدیل فایل ورودی
            $filePayload = $this->prepareFilePayload($file);
            $mimeType    = $filePayload['mime_type'];
            $base64      = $filePayload['base64'];
            $dataUri     = "data:{$mimeType};base64,{$base64}";

            Log::info("OpenRouter Direct Send started", [
                'file_name'    => $file->getClientOriginalName(),
                'model'        => $model,
                'bill_type'    => $billType,
                'payload_mime' => $mimeType,
                'has_proxy'    => !empty($proxy),
            ]);

            // ۲. آماده‌سازی کلاینت HTTP با تنظیمات امنیتی SSL و پروکسی ویندوز
            $options = [
                'curl' => [
                    CURLOPT_SSL_OPTIONS => 2, // دور زدن خطای CRYPT_E_REVOCATION_OFFLINE ویندوز
                ],
            ];

            if (!empty($proxy)) {
                $options['proxy']  = $proxy;
                $options['verify'] = false;
            }

            $http = Http::timeout(120)
                ->connectTimeout(20)
                ->withToken($apiKey)
                ->withHeaders([
                    'HTTP-Referer' => config('app.url', 'http://localhost'),
                    'X-Title'      => config('app.name', 'Orsan2 Energy System'),
                    'Content-Type' => 'application/json',
                ])
                ->withOptions($options);

            // ۳. ارسال درخواست با پارامترهای قطعی جهت استخراج دقیق
            $response = $http->post('https://openrouter.ai/api/v1/chat/completions', [
                'model'           => $model,
                'temperature'     => 0.0,  // حذف رفتارهای تصادفی مدل
                'top_p'           => 0.1,  // تمرکز روی بالاترین احتمال ریاضی
                'seed'            => 1405, // بذر پردازش ثابت برای تکرارپذیری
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
                                'text' => 'اطلاعات، ارقام و جدول‌های این صورتحساب برق را به دقت بررسی و ارقام را فقط در قالب ساختار JSON مشخص‌شده برگردان.',
                            ],
                            [
                                'type' => 'image_url',
                                'image_url' => [
                                    'url' => $dataUri,
                                ],
                            ],
                        ],
                    ],
                ],
            ]);

            if ($response->successful()) {
                $responseData = $response->json();
                $generationId = $responseData['id'] ?? null;
                $usage        = $responseData['usage'] ?? [];

                // استخراج میزان هزینه‌کرد از خروجی API
                $cost = $usage['cost'] ?? $usage['total_cost'] ?? null;

                if ($cost === null && !empty($generationId)) {
                    try {
                        $genCheck = Http::timeout(10)
                            ->withToken($apiKey)
                            ->when(!empty($proxy), fn($h) => $h->withOptions(['proxy' => $proxy, 'verify' => false]))
                            ->get("https://openrouter.ai/api/v1/generation?id={$generationId}");

                        if ($genCheck->successful()) {
                            $cost = $genCheck->json('data.total_cost');
                        }
                    } catch (\Throwable $e) {
                        // عدم توقف برنامه در صورت بروز خطای استعلام هزینه
                    }
                }

                Log::info("OpenRouter Billing & Usage Stats", [
                    'generation_id'     => $generationId,
                    'model'             => $responseData['model'] ?? $model,
                    'prompt_tokens'     => $usage['prompt_tokens'] ?? 0,
                    'completion_tokens' => $usage['completion_tokens'] ?? 0,
                    'total_tokens'      => $usage['total_tokens'] ?? 0,
                    'cost_usd'          => ($cost !== null) ? ('$' . number_format((float) $cost, 6)) : 'Free / Pending',
                ]);

                $content   = $responseData['choices'][0]['message']['content'] ?? '{}';
                $cleanJson = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($content));
                $data      = json_decode($cleanJson, true) ?? [];

                // پاک‌سازی ارقام فارسی/عربی و همگام‌سازی با سیستم
                return $this->matchEntities($data);
            }

            $errorBody    = $response->json();
            $errorMessage = $errorBody['error']['message'] ?? $response->body();
            Log::error("OpenRouter Response Error: {$response->status()}", ['body' => $errorMessage]);

            return [
                'success' => false,
                'message' => "خطای OpenRouter ({$response->status()}): " . $errorMessage,
            ];

        } catch (\Throwable $e) {
            Log::error("OpenRouter Exception: " . $e->getMessage());

            return [
                'success' => false,
                'message' => 'خطای سیستمی در ارتباط با سرویس: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * آماده‌سازی فایل ورودی و تبدیل به بیس۶۴
     */
    protected function prepareFilePayload(UploadedFile $file): array
    {
        // اگر تصویر رندرشده PDF از طریق فرانت‌اند (pdf.js) ارسال شده باشد
        if (request()->hasFile('rendered_image')) {
            $rendered = request()->file('rendered_image');
            return [
                'mime_type' => $rendered->getMimeType() ?: 'image/png',
                'base64'    => base64_encode(file_get_contents($rendered->getRealPath())),
            ];
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $realPath  = $file->getRealPath();

        // اگر فایل از ابتدا تصویر است
        if (in_array($extension, ['png', 'jpg', 'jpeg', 'webp'])) {
            return [
                'mime_type' => $file->getMimeType() ?: "image/{$extension}",
                'base64'    => base64_encode(file_get_contents($realPath)),
            ];
        }

        // اگر فایل PDF است و Imagick نصب می‌باشد
        if ($extension === 'pdf') {
            if (extension_loaded('imagick')) {
                try {
                    $imagick = new \Imagick();
                    $imagick->setResolution(300, 300); // رزولوشن ۳۰۰ DPI برای وضوح بالاتر
                    $imagick->readImage($realPath . '[0]');
                    $imagick->setImageFormat('png');
                    $imagick->setImageCompressionQuality(95);

                    $base64 = base64_encode($imagick->getImageBlob());
                    $imagick->clear();
                    $imagick->destroy();

                    return [
                        'mime_type' => 'image/png',
                        'base64'    => $base64,
                    ];
                } catch (\Throwable $e) {
                    Log::warning("Imagick conversion failed: " . $e->getMessage() . " - Fallback to raw PDF.");
                }
            }

            // ارسال مستقیم PDF در صورت عدم وجود Imagick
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
