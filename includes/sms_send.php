<?php
// includes/sms_send.php
// Simple wrapper to send SMS via Mocean REST API using cURL.
// Usage: sms_send(string $to, string $message, string $from = 'SmartTrash'): array

if (!defined('MOCEAN_BEARER_TOKEN')) {
    // Default token (use the token you provided). Override by defining the constant in config.php if desired.
    define('MOCEAN_BEARER_TOKEN', 'apit-IEnDJgTbk0xtOOejXRtjpwltvFB9lpKR-UVkr2');
}

function sms_send(string $to, string $message, string $from = null): array {
    $bearer_token = MOCEAN_BEARER_TOKEN;
    // Resolve sender name: explicit param > config constant > fallback
    if ($from === null) {
        if (defined('MOCEAN_SENDER_NAME') && !empty(MOCEAN_SENDER_NAME)) {
            $from = MOCEAN_SENDER_NAME;
        } else {
            $from = 'Smart Trashbin';
        }
    }

    if (empty($to) || empty($message)) {
        return ['success' => false, 'error' => 'Missing to or message'];
    }

    $post_fields = [
        'mocean-from' => $from,
        'mocean-to' => $to,
        'mocean-text' => $message,
    ];

    $ch = curl_init('https://rest.moceanapi.com/rest/2/sms');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($post_fields),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $bearer_token",
            "Accept: application/json"
        ],
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        return ['success' => false, 'error' => 'cURL Error: ' . $curl_error];
    }

    if ($http_code !== 200) {
        return ['success' => false, 'http_code' => $http_code, 'response' => $response];
    }

    $decoded = json_decode($response, true);
    if (isset($decoded['messages'][0]['status']) && intval($decoded['messages'][0]['status']) === 0) {
        return ['success' => true, 'response' => $decoded];
    }

    $error_msg = $decoded['messages'][0]['err_msg'] ?? ($decoded['message'] ?? 'Unknown error');
    return ['success' => false, 'error' => $error_msg, 'response' => $decoded];
}

?>
