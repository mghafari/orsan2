<?php

namespace App\Services\AiExtractors;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiExtractor extends BaseExtractor
{
    public function __construct(protected array $config = []) {}

    public function extract(UploadedFile $file, string $billType = 'energy'): array
    {
        // ۱. افزایش سقف زمان اجرای PHP برای پردازش‌های سنگین AI و پروکسی
        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        $base64 = base64_encode(file_get_contents($file->getRealPath()));
        $mimeType = $file->getMimeType();

        $rawKeys = !empty($this->config['api_key']) ? $this->config['api_key'] : env('GEMINI_API_KEY');
        $apiKeys = array_filter(array_map('trim', explode(',', $rawKeys)));
        $model = !empty($this->config['model']) ? $this->config['model'] : env('GEMINI_MODEL', 'gemini-3.8-flash');

        if (empty($apiKeys)) {
            return ['success' => false, 'message' => 'کلید API جمینای تنظیم نشده است.'];
        }

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $this->getSystemPrompt($billType)],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data' => $base64
                            ]
                        ]
                    ]
                ]
            ],
            'generationConfig' => [
                'response_mime_type' => 'application/json',
                'temperature' => 0.1
            ]
        ];

        $proxy = env('AI_HTTP_PROXY');

        foreach ($apiKeys as $index => $apiKey) {
            try {
                // تنظیم تایم‌اوت هر تلاش روی ۳۵ ثانیه و ۲ بار Retry با وقفه ۱.۵ ثانیه‌ای
                $response = Http::retry(2, 1500, function ($exception) {
                    return $exception instanceof \Illuminate\Http\Client\RequestException
                        && in_array($exception->response?->status(), [429, 503]);
                })
                    ->timeout(35)
                    ->connectTimeout(10)
                    ->when(!empty($proxy), function ($http) use ($proxy) {
                        return $http->withOptions([
                            'proxy'  => $proxy,
                            'verify' => false,
                        ]);
                    })
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", $payload);

                if ($response->successful()) {
                    $rawJson = $response->json('candidates.0.content.parts.0.text');
                    $data = json_decode($rawJson, true) ?? [];
                    return $this->matchEntities($data, $billType);
                }

                $status = $response->status();
                Log::warning("Gemini Key #{$index} returned status {$status}: " . $response->body());

                // اگر کلید به دلیل ریت یا شلوغی با خطا مواجه شد، کلید بعدی تست می‌شود
                if (in_array($status, [429, 503])) {
                    continue;
                }

            } catch (\Exception $e) {
                Log::error("Gemini Key #{$index} Exception: " . $e->getMessage());
            }
        }

        return [
            'success' => false,
            'message' => 'سرورهای هوش مصنوعی گوگل در این لحظه ترافیک سنگینی دارند (خطای ۵۰۳). لطفاً ۱ تا ۲ دقیقه بعد مجدداً دکمه آپلود را بزنید.'
        ];
    }
}
