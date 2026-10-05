<?php

namespace App\Services\AiExtractors;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenRouterExtractor extends BaseExtractor
{
    public function __construct(protected array $config = []) {}

    public function extract(UploadedFile $file): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        $apiKey = !empty($this->config['api_key']) ? $this->config['api_key'] : env('OPENROUTER_API_KEY');
        $model  = !empty($this->config['model']) ? $this->config['model'] : env('OPENROUTER_MODEL', 'google/gemini-2.5-flash');
        $proxy  = env('AI_HTTP_PROXY');

        if (empty($apiKey)) {
            Log::error('OpenRouter Error: API Key is missing.');
            return ['success' => false, 'message' => 'کلید OPENROUTER_API_KEY تنظیم نشده است.'];
        }

        try {
            $extension = strtolower($file->getClientOriginalExtension());
            $mimeType  = ($extension === 'pdf') ? 'application/pdf' : $file->getMimeType();
            $base64    = base64_encode(file_get_contents($file->getRealPath()));
            $dataUri   = "data:{$mimeType};base64,{$base64}";

            Log::info("OpenRouter Direct Send started", [
                'file_name' => $file->getClientOriginalName(),
                'model'     => $model,
            ]);

            // آماده‌سازی کلاینت HTTP
            $http = Http::timeout(120)
                ->connectTimeout(20)
                ->withToken($apiKey)
                ->withHeaders([
                    'HTTP-Referer' => config('app.url', 'http://localhost'),
                    'X-Title'      => config('app.name', 'Orsan2 Energy System'),
                    'Content-Type' => 'application/json',
                ]);

            if (!empty($proxy)) {
                $http = $http->withOptions([
                    'proxy'  => $proxy,
                    'verify' => false,
                ]);
            }

            // ارسال درخواست به OpenRouter
            $response = $http->post('https://openrouter.ai/api/v1/chat/completions', [
                'model' => $model,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $this->getSystemPrompt(),
                    ],
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => 'اطلاعات و جداول تمام صفحات این صورتحساب برق را به دقت بررسی و ارقام را فقط در قالب ساختار JSON مشخص‌شده برگردان.',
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

                // ۱. استخراج مستقیم هزینه از پاسخ
                $cost = $usage['cost'] ?? $usage['total_cost'] ?? null;

                // ۲. در صورتی که هزینه در پاسخ اولیه نباشد، از اندپوینت generation دریافت می‌شود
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
                        // در صورت خطا در استعلام هزینه، فرآیند اصلی متوقف نمی‌شود
                    }
                }

                // ثبت دقیق هزینه و توکن‌ها در لاگ لاراول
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
}
