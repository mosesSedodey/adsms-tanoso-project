<?php
// config/paystack.php — Paystack Sandbox Configuration Helper
const PAYSTACK_CONFIG_FILE = __DIR__ . '/paystack_keys.json';

function getPaystackConfig(): array {
    $defaults = [
        'public_key' => '',
        'secret_key' => '',
        'mode' => 'sandbox_mock' // 'sandbox_mock' or 'paystack_test'
    ];
    if (!file_exists(PAYSTACK_CONFIG_FILE)) {
        return $defaults;
    }
    $data = json_decode(file_get_contents(PAYSTACK_CONFIG_FILE), true);
    return is_array($data) ? array_merge($defaults, $data) : $defaults;
}

function savePaystackConfig(string $publicKey, string $secretKey, string $mode): bool {
    $payload = [
        'public_key' => trim($publicKey),
        'secret_key' => trim($secretKey),
        'mode' => ($mode === 'paystack_test') ? 'paystack_test' : 'sandbox_mock',
        'updated_at' => date('Y-m-d H:i:s')
    ];
    return file_put_contents(PAYSTACK_CONFIG_FILE, json_encode($payload, JSON_PRETTY_PRINT)) !== false;
}
