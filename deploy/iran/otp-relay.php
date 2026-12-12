<?php
declare(strict_types=1);

// Standalone PHP 8.1+ endpoint for the Iranian host. Prefer hosting environment
// variables. On panels without them, fill in the empty defaults in this copy.
$secret = getenv('OTP_RELAY_SECRET') ?: '13a07cca398a8f7d8ffc28940ed049c7476fc3ceca5d14afacc8c803d5a7de6a3f66245e55884b001b117085f84a8978e696c45ac618f17ca8fa8380c4255a6f2d10f9669573757a8f4843ddcef6b4ee' ;
; // e.g. 64 random hex characters
$apiKey = getenv('IPPANEL_API_KEY') ?: '';
$pattern = getenv('IPPANEL_OTP_PATTERN') ?: '';
$parameter = getenv('IPPANEL_OTP_PARAMETER') ?: 'code';
$sender = getenv('IPPANEL_SENDER') ?: '+983000505';
$stateDirectory = getenv('OTP_RELAY_STATE_DIR') ?: ''; // private writable absolute path

// POST JSON {"mobile":"09123456789","code":"12345"} over HTTPS.
// X-Orsan-Request-ID: lowercase UUID; X-Timestamp: Unix seconds (within 120 seconds).
// X-Signature: lowercase hex HMAC-SHA256(secret as key, exact message below):
// $timestamp . "\n" . $requestId . "\n" . $rawBody
// On retry reuse the same request ID and body. Results are retained for 24 hours.
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function reply(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    reply(405, ['error' => 'post_required']);
}
if (!in_array(strtolower((string) ($_SERVER['HTTPS'] ?? '')), ['on', '1'], true)
    && (int) ($_SERVER['SERVER_PORT'] ?? 0) !== 443) {
    reply(403, ['error' => 'https_required']);
}
$missing = [];
if (strlen($secret) < 32) $missing[] = 'secret';
if (trim($apiKey) === '') $missing[] = 'api_key';
if (trim($pattern) === '') $missing[] = 'pattern';
if (!function_exists('curl_init')) $missing[] = 'curl';
if ($missing) {
    error_log('OTP relay configuration: '.implode(', ', $missing));
    reply(503, ['error' => 'relay_config_'.implode('_', $missing)]);
}

$id = $_SERVER['HTTP_X_ORSAN_REQUEST_ID'] ?? $_SERVER['HTTP_X_REQUEST_ID'] ?? '';
$stamp = $_SERVER['HTTP_X_TIMESTAMP'] ?? '';
$signature = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
$raw = file_get_contents('php://input', false, null, 0, 2049);
if ($raw === false || strlen($raw) > 2048) {
    reply(413, ['error' => 'invalid_body_size']);
}
if ($id === '' || $stamp === '' || $signature === '') {
    reply(401, ['error' => 'missing_signature_headers']);
}
if (!preg_match('/^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/D', $id)) {
    reply(401, ['error' => 'invalid_request_id']);
}
if (!preg_match('/^[0-9]{10}$/D', $stamp)) {
    reply(401, ['error' => 'invalid_timestamp_format']);
}
$relayTime = time();
if (abs($relayTime - (int) $stamp) > 120) {
    reply(401, ['error' => 'invalid_timestamp', 'relay_unix_time' => $relayTime, 'received_unix_time' => (int) $stamp]);
}
if (!hash_equals(hash_hmac('sha256', $stamp."\n".$id."\n".$raw, $secret), $signature)) {
    reply(401, ['error' => 'signature_mismatch']);
}
header('X-Request-ID: '.$id);
$input = json_decode($raw, true);
$mobile = $input['mobile'] ?? null;
$code = $input['code'] ?? null;
if (!is_string($mobile) || !preg_match('/^(?:0|\+98)(9[0-9]{9})$/D', $mobile, $match)
    || !is_string($code) || !preg_match('/^[0-9]{5}$/D', $code)) {
    reply(422, ['error' => 'invalid_mobile_or_code']);
}
$recipient = '+98'.$match[1];
$documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
if (!$documentRoot) {
    reply(503, ['error' => 'private_storage_unavailable']);
}
$directory = $stateDirectory ?: dirname($documentRoot).'/orsan-otp-state';
umask(0077);
if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
    reply(503, ['error' => 'private_storage_unavailable']);
}
$directory = realpath($directory);
if (!$directory || $directory === $documentRoot || str_starts_with($directory, $documentRoot.DIRECTORY_SEPARATOR)
    || !is_writable($directory)) {
    reply(503, ['error' => 'private_storage_unavailable']);
}
if (random_int(1, 64) === 1) {
    foreach (new DirectoryIterator($directory) as $entry) {
        if (preg_match('/^otp-[a-f0-9-]{36}\.json(?:\.tmp)?$/D', $entry->getFilename())
            && $entry->getMTime() < time() - 86400) {
            @unlink($entry->getPathname());
        }
    }
}

// Exclusive creation reserves the ID before contacting IPPanel. An interrupted
// request leaves a reservation so a timeout cannot cause a second SMS.
$file = $directory.'/otp-'.$id.'.json';
$fingerprint = hash_hmac('sha256', $raw, $secret);
$claim = @fopen($file, 'xb');
if (!$claim) {
    if (!is_file($file)) {
        reply(503, ['error' => 'private_storage_unavailable']);
    }
    $previous = json_decode((string) @file_get_contents($file), true);
    if (isset($previous['fingerprint']) && $previous['fingerprint'] !== $fingerprint) {
        reply(409, ['error' => 'request_id_reused']);
    }
    if (isset($previous['status'], $previous['body'])) {
        reply($previous['status'], $previous['body']);
    }
    reply(409, ['error' => 'submission_pending_or_unknown', 'request_id' => $id]);
}
$reservation = json_encode(['fingerprint' => $fingerprint]);
$reserved = fwrite($claim, $reservation) === strlen($reservation) && fflush($claim);
fclose($claim);
if (!$reserved) {
    reply(503, ['error' => 'private_storage_unavailable']);
}

$curl = curl_init('https://edge.ippanel.com/v1/api/send');
curl_setopt_array($curl, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 8,
    CURLOPT_HTTPHEADER => ['Authorization: '.$apiKey, 'Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_POSTFIELDS => json_encode([
        'sending_type' => 'pattern',
        'from_number' => preg_replace('/^00/', '+', $sender),
        'code' => $pattern,
        'recipients' => [$recipient],
        'params' => (object) [$parameter => $code],
    ]),
]);
$response = curl_exec($curl);
$http = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
$errno = curl_errno($curl);
curl_close($curl);
$payload = is_string($response) ? json_decode($response, true) : null;
$outbox = $payload['data']['message_outbox_ids'][0] ?? null;
$accepted = $http >= 200 && $http < 300 && ($payload['meta']['status'] ?? false) === true
    && (is_int($outbox) || is_string($outbox)) && preg_match('/^[1-9][0-9]*$/D', (string) $outbox);
$status = $accepted ? 200 : 502;
$body = $accepted
    ? ['request_id' => $id, 'meta' => ['status' => true], 'data' => ['message_outbox_ids' => [$outbox]]]
    : ['request_id' => $id, 'error' => 'submission_unconfirmed', 'upstream_status' => $http];
$result = json_encode(['fingerprint' => $fingerprint, 'status' => $status, 'body' => $body]);
if (@file_put_contents($file.'.tmp', $result) !== strlen($result) || !@rename($file.'.tmp', $file)) {
    error_log("OTP relay id=$id result_cache_failed");
}
error_log("OTP relay id=$id upstream_http=$http curl_errno=$errno accepted=".(int) $accepted);
reply($status, $body);
