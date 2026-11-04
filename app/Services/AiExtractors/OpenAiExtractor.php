<?php

namespace App\Services\AiExtractors;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAiExtractor extends BaseExtractor
{
    public function __construct(protected array $config = []) {}

    public function extract(UploadedFile $file, string $billType = 'energy'): array
    {
        Log::info("OpenAI extraction started");

        $apiKey = !empty($this->config['api_key']) ? $this->config['api_key'] : env('OPENAI_API_KEY');
        $model = !empty($this->config['model']) ? $this->config['model'] : env('OPENAI_MODEL', 'gpt-4o');
        $proxy = env('AI_HTTP_PROXY');

        if (empty($apiKey)) {
            return ['success' => false, 'message' => 'کلید OPENAI_API_KEY در تنظیمات ثبت نشده است.'];
        }

        try {
            $mimeType = $file->getMimeType();

            // ۱. مدیریت فایل‌های PDF (تبدیل به تصویر)
            if ($mimeType === 'application/pdf') {
                if (!extension_loaded('imagick')) {
                    return [
                        'success' => false,
                        'message' => 'برای پردازش فایل PDF توسط OpenAI، افزونه Imagick در PHP سرور الزامی است. لطفاً تصویر قبض (JPG یا PNG) را آپلود کنید.'
                    ];
                }

                $imagick = new \Imagick();
                $imagick->setResolution(150, 150);
                $imagick->readImage($file->getRealPath() . '[0]');
                $imagick->setImageFormat('png');

                $base64 = base64_encode($imagick->getImageBlob());
                $mimeType = 'image/png';

                $imagick->clear();
                $imagick->destroy();
            } else {
                $base64 = base64_encode(file_get_contents($file->getRealPath()));
            }

            // ۲. تنظیم کلاینت HTTP به همراه پروکسی لوکال و دور زدن SSL پروکسی
            $http = Http::timeout(90)->withToken($apiKey);

            if (!empty($proxy)) {
                $http = $http->withOptions([
                    'proxy'  => $proxy,
                    'verify' => false,
                ]);
            }

            // ۳. ارسال درخواست به اندپوینت OpenAI
            $response = $http->post('https://api.openai.com/v1/chat/completions', [
                'model' => $model,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $this->getSystemPrompt($billType)
                    ],
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'image_url',
                                'image_url' => [
                                    'url' => "data:{$mimeType};base64,{$base64}"
                                ]
                            ]
                        ]
                    ]
                ]
            ]);

            if ($response->successful()) {
                $rawJson = $response->json('choices.0.message.content');
                $data = json_decode($rawJson, true) ?? [];
                return $this->matchEntities($data, $billType);
            }

            // ثبت دقیق متن خطای ارسالی از سمت سرور OpenAI در لاگ
            $errorBody = $response->json();
            $errorMessage = $errorBody['error']['message'] ?? $response->body();
            Log::error("OpenAI API returned error: " . $response->status() . " - " . $errorMessage);

            return [
                'success' => false,
                'message' => 'خطای OpenAI: ' . $errorMessage
            ];

        } catch (\Exception $e) {
            Log::error("OpenAI Extraction Exception: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'خطای سیستمی در ارتباط با OpenAI: ' . $e->getMessage()
            ];
        }
    }
}
