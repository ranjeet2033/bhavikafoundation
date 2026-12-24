<?php
declare(strict_types=1);

const BWF_BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function totp_generate_secret(int $length = 16): string
{
    $secret = '';
    for ($i = 0; $i < $length; $i++) {
        $secret .= BWF_BASE32_ALPHABET[random_int(0, 31)];
    }
    return $secret;
}

function totp_base32_decode(string $secret): string
{
    $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?? '');
    $binaryString = '';
    foreach (str_split($secret) as $char) {
        $pos = strpos(BWF_BASE32_ALPHABET, $char);
        if ($pos !== false) {
            $binaryString .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }
    }
    $bytes = '';
    foreach (str_split($binaryString, 8) as $chunk) {
        if (strlen($chunk) === 8) {
            $bytes .= chr((int)bindec($chunk));
        }
    }
    return $bytes;
}

function totp_get_code(string $secret, int $timeSlice): string
{
    $key = totp_base32_decode($secret);
    $time = pack('N*', 0) . pack('N*', $timeSlice);
    $hmac = hash_hmac('sha1', $time, $key, true);
    $offset = ord(substr($hmac, -1)) & 0x0F;
    $part = substr($hmac, $offset, 4);
    $value = unpack('N', $part)[1] & 0x7FFFFFFF;
    return str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT);
}

function totp_verify_code(string $secret, string $code, int $window = 1): bool
{
    $code = preg_replace('/\D+/', '', $code) ?? '';
    if (strlen($code) !== 6 || $secret === '') {
        return false;
    }
    $currentSlice = (int)floor(time() / 30);
    for ($i = -$window; $i <= $window; $i++) {
        if (hash_equals(totp_get_code($secret, $currentSlice + $i), $code)) {
            return true;
        }
    }
    return false;
}

function totp_provisioning_uri(string $email, string $secret, string $issuer = 'Bhavika Welfare Foundation'): string
{
    return sprintf(
        'otpauth://totp/%s:%s?secret=%s&issuer=%s&digits=6&period=30',
        rawurlencode($issuer),
        rawurlencode($email),
        rawurlencode($secret),
        rawurlencode($issuer)
    );
}
