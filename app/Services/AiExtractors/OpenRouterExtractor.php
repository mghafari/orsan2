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
            @set_time_limit(240);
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
            // ۱. آماده‌سازی سبک تصویر ورودی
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

            // افزایش تایم‌اوت به ۱۸۰ ثانیه برای جلوگیری از cURL error 28
            $http = Http::timeout(180)
                ->connectTimeout(25)
                ->withToken($apiKey)
                ->withHeaders([
                    'HTTP-Referer' => config('app.url', 'http://localhost'),
                    'X-Title'      => config('app.name', 'Orsan2 Energy System'),
                    'Content-Type' => 'application/json',
                ])
                ->withOptions($options);

            // ۳. بدنه درخواست با خاموش کردن تفکر اضافی (Thinking) برای بازگشت به زیر ۶ ثانیه
            $requestPayload = [
                'model'           => $model,
                'temperature'     => 0.0,
                'top_p'           => 0.1,
                'seed'            => 1405,
                // غیرفعال کردن تایم تفکر مدل‌های استدلالی در OpenRouter
                'reasoning'       => [
                    'effort' => 'none',
                ],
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
                                'type' => 'image_url',
                                'image_url' => [
                                    'url' => $dataUri,
                                ],
                            ],
                        ],
                    ],
                ],
            ];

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
                            ->when(!empty($proxy), fn($h) => $h->withOptions(['proxy' => $proxy, 'verify' => false]))
                            ->get("https://openrouter.ai/api/v1/generation?id={$generationId}");

                        if ($genCheck->successful()) {
                            $cost = $genCheck->json('data.total_cost');
                        }
                    } catch (\Throwable $e) {}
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

                if (!is_array($data) || $data === []) {
                    return ['success' => false, 'message' => 'پاسخ مدل خالی یا JSON نامعتبر بود؛ سند استخراج‌شده نیست.'];
                }

                $result = $this->matchEntities($data, $billType);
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
            Log::error("OpenRouter Exception: " . $e->getMessage());

            return [
                'success' => false,
                'message' => 'خطای سیستمی در ارتباط با سرویس: ' . $e->getMessage(),
            ];
        }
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
                    $imagick->setResolution(150, 150); // کاهش رزولوشن به ۱۵۰ DPI برای سرعت حداکثری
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
                    Log::warning("Imagick conversion failed: " . $e->getMessage());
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
