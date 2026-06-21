<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/helpers/response.php';
require_once dirname(__DIR__) . '/helpers/auth.php';

function addUser(PDO $pdo, string $jwtSecret): void
{
    $body = getJsonBody();

    if (empty($body['name']) || empty($body['email']) || empty($body['password'])) {
        sendJson(['error' => true, 'message' => 'Please fill in all fields'], 400);
    }

    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $checkStmt->execute(['email' => $body['email']]);

    if ($checkStmt->fetch()) {
        sendJson(['error' => true, 'message' => 'Email already exists']);
    }

    $hashedPassword = password_hash($body['password'], PASSWORD_BCRYPT);

    $insertStmt = $pdo->prepare(
        'INSERT INTO users (name, email, password) VALUES (:name, :email, :password)'
    );
    $insertStmt->execute([
        'name' => $body['name'],
        'email' => $body['email'],
        'password' => $hashedPassword,
    ]);

    $userId = (int) $pdo->lastInsertId();
    $userStmt = $pdo->prepare('SELECT id, name, email, created_on FROM users WHERE id = :id LIMIT 1');
    $userStmt->execute(['id' => $userId]);
    $user = $userStmt->fetch();

    sendJson([
        'error' => false,
        'token' => createAccessToken($user, $jwtSecret),
        'message' => 'Account created successfully',
    ]);
}

function logIn(PDO $pdo, string $jwtSecret): void
{
    $body = getJsonBody();

    if (empty($body['email']) || empty($body['password'])) {
        sendJson(['error' => true, 'message' => 'Please enter all fields'], 400);
    }

    $stmt = $pdo->prepare('SELECT id, name, email, password, created_on FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $body['email']]);
    $user = $stmt->fetch();

    if (!$user) {
        sendJson(['error' => true, 'message' => 'User  not found'], 400);
    }

    if (!password_verify($body['password'], $user['password'])) {
        sendJson(['error' => true, 'message' => 'Invalid password'], 400);
    }

    sendJson([
        'error' => false,
        'message' => 'Logged in successfully',
        'token' => createAccessToken($user, $jwtSecret),
        'email' => $body['email'],
    ]);
}

function getUser(PDO $pdo, string $jwtSecret): void
{
    $userId = getAuthenticatedUserId($jwtSecret);

    $stmt = $pdo->prepare('SELECT id, name, email, created_on FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch();

    if (!$user) {
        sendJson(['error' => true, 'message' => 'User  not found'], 404);
    }

    sendJson([
        'error' => false,
        'message' => 'User  found',
        'user' => formatUser($user),
    ]);
}
