<?php
// Automatic WhatsApp messages using Meta's WhatsApp Cloud API.
// Fill in the values below from developers.facebook.com → your app → WhatsApp → API Setup.
const WA_ENABLED  = false;                 // change to true after filling in the token and ID
const WA_TOKEN    = 'PASTE_ACCESS_TOKEN';  // access token (keep this secret)
const WA_PHONE_ID = 'PASTE_PHONE_NUMBER_ID';
const WA_TEMPLATE = 'payment_receipt';     // name of your approved message template
const WA_LANG     = 'en';                  // language code of the template
const WA_API      = 'https://graph.facebook.com/v21.0/';

// Turn a local number like "076 123 456" into WhatsApp format "23276123456"
function wa_number($phone) {
    $n = preg_replace('/\D/', '', (string)$phone);
    if (strpos($n, '232') !== 0) $n = '232' . ltrim($n, '0');
    return $n;
}

// Send the payment receipt template. Returns true if WhatsApp accepted it, or an error message.
// The template must have 4 variables in its body: {{1}} name, {{2}} amount, {{3}} order number, {{4}} reference.
function wa_send_receipt($phone, $name, $amount, $orderId, $reference) {
    if (!WA_ENABLED) return 'WhatsApp sending is turned off (WA_ENABLED is false).';
    if (!function_exists('curl_init')) return 'The PHP curl extension is not enabled.';
    $params = [];
    foreach ([$name, $amount, '#' . $orderId, $reference] as $v) $params[] = ['type' => 'text', 'text' => (string)$v];
    $payload = [
        'messaging_product' => 'whatsapp',
        'to'       => wa_number($phone),
        'type'     => 'template',
        'template' => [
            'name'       => WA_TEMPLATE,
            'language'   => ['code' => WA_LANG],
            'components' => [['type' => 'body', 'parameters' => $params]],
        ],
    ];
    $ch = curl_init(WA_API . WA_PHONE_ID . '/messages');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . WA_TOKEN, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    if ($body === false) return 'Could not reach WhatsApp: ' . $err;
    if ($code >= 200 && $code < 300) return true;
    $data = json_decode($body, true);
    return 'WhatsApp error: ' . ($data['error']['message'] ?? "HTTP $code");
}
