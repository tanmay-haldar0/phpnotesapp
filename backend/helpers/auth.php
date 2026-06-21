<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/helpers/response.php';
require_once dirname(__DIR__) . '/helpers/jwt.php';

function createAccessToken(array $user, string $secret): string
{
    return jwtEncode([
        'user' => formatUser($user),
        'exp' => time() + (20 * 60),
    ], $secret);
}

function authenticateRequest(string $secret): array
{
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!str_starts_with($authHeader, 'Bearer ')) {
        sendJson(['error' => true, 'message' => 'Unauthorized'], 401);
    }

    $token = substr($authHeader, 7);

    try {
        $payload = jwtDecode($token, $secret);

        if (!isset($payload['user']) || !is_array($payload['user']) || !isset($payload['user']['_id'])) {
            sendJson(['error' => true, 'message' => 'Unauthorized'], 401);
        }

        return $payload['user'];
    } catch (Throwable) {
        sendJson(['error' => true, 'message' => 'Unauthorized'], 403);
    }
}

function getAuthenticatedUserId(string $secret): int
{
    $user = authenticateRequest($secret);
    return (int) $user['_id'];
}
