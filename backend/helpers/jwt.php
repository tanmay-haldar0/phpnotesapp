<?php

declare(strict_types=1);

function base64UrlEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode(string $data): string
{
    $remainder = strlen($data) % 4;
    if ($remainder > 0) {
        $data .= str_repeat('=', 4 - $remainder);
    }

    $decoded = base64_decode(strtr($data, '-_', '+/'), true);
    if ($decoded === false) {
        throw new RuntimeException('Invalid token encoding');
    }

    return $decoded;
}

function jwtEncode(array $payload, string $secret): string
{
    $header = ['typ' => 'JWT', 'alg' => 'HS256'];
    $segments = [
        base64UrlEncode(json_encode($header)),
        base64UrlEncode(json_encode($payload)),
    ];

    $signature = hash_hmac('sha256', implode('.', $segments), $secret, true);
    $segments[] = base64UrlEncode($signature);

    return implode('.', $segments);
}

function jwtDecode(string $token, string $secret): array
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        throw new RuntimeException('Invalid token format');
    }

    [$headerB64, $payloadB64, $signatureB64] = $parts;
    $expectedSignature = base64UrlEncode(
        hash_hmac('sha256', $headerB64 . '.' . $payloadB64, $secret, true)
    );

    if (!hash_equals($expectedSignature, $signatureB64)) {
        throw new RuntimeException('Invalid token signature');
    }

    $payload = json_decode(base64UrlDecode($payloadB64), true);
    if (!is_array($payload)) {
        throw new RuntimeException('Invalid token payload');
    }

    if (isset($payload['exp']) && time() >= (int) $payload['exp']) {
        throw new RuntimeException('Token expired');
    }

    return $payload;
}
