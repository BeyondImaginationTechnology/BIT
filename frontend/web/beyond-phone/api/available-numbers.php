<?php
declare(strict_types=1);

require_once __DIR__ . '/telecom-core.php';

$authHeader = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
if (stripos($authHeader, 'Bearer ') !== 0) {
    telecom_reply(401, ['error' => 'Beyond ID sign-in is required.']);
}

try {
    $pdo = beyond_db();
    telecom_init_schema($pdo);
    $userId = (int)telecom_resolve_user($pdo, false)['user_id'];
    if ($userId < 1) {
        telecom_reply(401, ['error' => 'Beyond ID sign-in is required.']);
    }
    $country = strtoupper(trim((string)($_GET['country'] ?? 'CA')));
    $area = trim((string)($_GET['area_code'] ?? ''));
    if (!in_array($country, ['CA', 'US'], true) || !preg_match('/^\d{3}$/', $area)) {
        telecom_reply(400, ['error' => 'Choose Canada or the United States and a three-digit area code.']);
    }
    $key = trim((string)telecom_config('telnyx_api_key', ''));
    if ($key === '' || !function_exists('curl_init')) {
        telecom_reply(503, ['error' => 'Live number search is not configured. No number was created.']);
    }
    $query = http_build_query([
        'filter[country_code]' => $country,
        'filter[national_destination_code]' => $area,
        'filter[phone_number_type]' => 'local',
        'filter[limit]' => 10,
        'filter[best_effort]' => 'false',
    ]);
    $ch = curl_init('https://api.telnyx.com/v2/available_phone_numbers?' . $query);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer ' . $key],
    ]);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    if ($status !== 200 || !is_array($decoded) || !is_array($decoded['data'] ?? null)) {
        telecom_reply(502, ['error' => 'Telnyx number search is unavailable. No number was created.']);
    }
    $numbers = [];
    foreach ($decoded['data'] as $item) {
        $phone = (string)($item['phone_number'] ?? '');
        if (preg_match('/^\+1\d{10}$/', $phone) && substr($phone, 2, 3) === $area) {
            $numbers[] = ['phone_number' => $phone, 'formatted_number' => telecom_format_display($phone)];
        }
    }
    telecom_reply(200, ['numbers' => $numbers]);
} catch (Throwable $e) {
    error_log('Beyond Phone available number search failed: ' . $e->getMessage());
    telecom_reply(500, ['error' => 'Could not search available numbers.']);
}
