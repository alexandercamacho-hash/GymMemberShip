<?php
declare(strict_types=1);

/** AES-256-CBC encryption with a random IV. Output: base64(iv . '|' . ciphertext). */
function encrypt_value(?string $plain): ?string
{
    if ($plain === null || $plain === '') {
        return null;
    }

    $key = base64_decode(ENCRYPTION_KEY, true);
    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('Encryption key is not configured correctly.');
    }

    $iv = random_bytes(16);
    $cipher = openssl_encrypt($plain, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    if ($cipher === false) {
        throw new RuntimeException('Encryption failed.');
    }

    return base64_encode($iv . '|' . $cipher);
}

/** Reverse encrypt_value(). Only call this when showing the data to its owner. */
function decrypt_value(?string $stored): string
{
    if (empty($stored)) {
        return '';
    }

    $key = base64_decode(ENCRYPTION_KEY, true);
    $raw = base64_decode($stored, true);
    if ($key === false || $raw === false || !str_contains($raw, '|')) {
        return '';
    }

    [$iv, $cipher] = explode('|', $raw, 2);
    $plain = openssl_decrypt($cipher, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    return $plain === false ? '' : $plain;
}
