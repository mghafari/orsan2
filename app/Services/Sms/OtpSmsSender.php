<?php

namespace App\Services\Sms;

use App\Contracts\Sms\SmsSenderInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class OtpSmsSender implements SmsSenderInterface
{
    public function sendOtp(string $mobile, string $code): bool
    {
        $relayUrl = config('services.otp_relay.url');
        $context = [];
        try {
            if (filled($relayUrl)) {
                $context['request_id'] = (string) Str::uuid();
                $this->sendViaRelay($relayUrl, $mobile, $code, $context['request_id']);
                return true;
            }

            $parameter = config('services.ippanel.otp_parameter');
            if (blank($parameter)) {
                throw new RuntimeException('Missing IPPanel setting: IPPANEL_OTP_PARAMETER.');
            }

            $this->sendPattern($mobile, [$parameter => $code], config('services.ippanel.otp_pattern'));

            return true;
        } catch (ConnectionException $e) {
            preg_match('/cURL error (\d+)/', $e->getMessage(), $matches);
            $message = filled($relayUrl) ? 'Could not connect to the OTP relay.' : 'Could not connect to the IPPanel SMS gateway.';
            $context['curl_errno'] = $matches[1] ?? null;
        } catch (RuntimeException $e) {
            $message = $e->getMessage();
        }

        try {
            Log::build([
                'driver' => 'daily',
                'path' => storage_path('logs/otp-sms.log'),
                'days' => 7,
            ])->error($message, $context);
            Log::warning($message, $context);
        } catch (\Exception) {
            error_log('OTP SMS: ' . $message . ' ' . json_encode($context));
        }

        return false;
    }

    private function sendViaRelay(string $url, string $mobile, string $code, string $id): void
    {
        $secret = config('services.otp_relay.secret');
        if (!is_string($secret) || strlen($secret) < 32) {
            throw new RuntimeException('OTP_RELAY_SECRET must contain at least 32 characters.');
        }
        if (!filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            throw new RuntimeException('OTP_RELAY_URL must be an HTTPS URL.');
        }

        $timestamp = (string) time();
        $body = json_encode(['mobile' => $mobile, 'code' => $code], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $timestamp."\n".$id."\n".$body, $secret);
        $response = $this->httpRequest()->withoutRedirecting()->connectTimeout(4)->timeout(15)
            ->withHeaders([
                'X-Orsan-Request-ID' => $id,
                'X-Request-ID' => $id,
                'X-Timestamp' => $timestamp,
                'X-Signature' => $signature,
            ])
            ->withBody($body, 'application/json')->post($url);

        if (!$response->successful() || $response->json('request_id') !== $id
            || $response->json('meta.status') !== true || !$response->json('data.message_outbox_ids.0')) {
            $reason = $response->json('error');
            $reason = is_string($reason) && preg_match('/^[a-z_]{1,48}$/D', $reason) ? $reason : 'unconfirmed';
            if ($reason === 'invalid_timestamp' && is_int($response->json('relay_unix_time'))
                && is_int($response->json('received_unix_time'))) {
                throw new RuntimeException(sprintf(
                    'OTP relay rejected timestamp. Sent UTC=%s, received header UTC=%s, Iran relay UTC=%s, relay minus sent=%+d seconds.',
                    gmdate('c', (int) $timestamp), gmdate('c', $response->json('received_unix_time')),
                    gmdate('c', $response->json('relay_unix_time')), $response->json('relay_unix_time') - (int) $timestamp
                ));
            }
            throw new RuntimeException(sprintf('OTP relay HTTP %d (%s).', $response->status(), $reason));
        }
    }

    private function httpRequest(): PendingRequest
    {
        $request = Http::acceptJson();
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA') && !ini_get('curl.cainfo')) {
            $request->withOptions(['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]);
        }
        return $request;
    }

    public function sendPattern($mobile, array $variables, $pattern): array
    {
        $settings = config('services.ippanel');
        $missing = array_keys(array_filter([
            'IPPANEL_API_KEY' => $settings['api_key'],
            'IPPANEL_BASE_URL' => $settings['base_url'],
            'IPPANEL_SENDER' => $settings['sender'],
            'IPPANEL_OTP_PATTERN' => $pattern,
        ], 'blank'));
        if ($missing) {
            throw new RuntimeException('Missing IPPanel settings: ' . implode(', ', $missing) . '.');
        }

        $recipient = preg_replace('/^09/', '+989', $mobile);
        $request = $this->httpRequest()->withHeaders(['Authorization' => $settings['api_key']])->timeout(10);

        $response = $request->post(rtrim($settings['base_url'], '/') . '/api/send', [
            'sending_type' => 'pattern',
            'from_number' => preg_replace('/^00/', '+', $settings['sender']),
            'code' => $pattern,
            'recipients' => [preg_replace('/^00/', '+', $recipient)],
            'params' => (object) $variables,
        ]);

        if (!$response->successful() || $response->json('meta.status') !== true || !$response->json('data.message_outbox_ids.0')) {
            $details = ['utc' => gmdate('Y-m-d\TH:i:s\Z')];
            foreach (['Server', 'Content-Type', 'X-Request-ID', 'Ar-Request-ID', 'CF-Ray'] as $header) {
                $value = $response->header($header);
                if ($value !== '') {
                    $details[$header] = substr($value, 0, 128);
                }
            }

            if ($response->status() === 502) {
                request()->attributes->set('ippanel_diagnostics', ['status' => 502] + $details);
            }

            throw new RuntimeException(sprintf(
                'IPPanel did not confirm SMS submission (HTTP %d). %s',
                $response->status(),
                json_encode($details, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES)
            ));
        }

        return $response->json();
    }
}
