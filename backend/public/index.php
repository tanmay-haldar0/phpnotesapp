<?php

declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once dirname(__DIR__) . '/helpers/response.php';
require_once dirname(__DIR__) . '/controllers/UserController.php';
require_once dirname(__DIR__) . '/controllers/NotesController.php';

$config = require dirname(__DIR__) . '/config/config.php';
$pdo = require dirname(__DIR__) . '/config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
$uri = rtrim($uri, '/') ?: '/';

$jwtSecret = $config['jwt_secret'];

match (true) {
    $method === 'POST' && $uri === '/api/user/create-account' => addUser($pdo, $jwtSecret),
    $method === 'POST' && $uri === '/api/user/login' => logIn($pdo, $jwtSecret),
    $method === 'GET' && $uri === '/api/user/get-user' => getUser($pdo, $jwtSecret),

    $method === 'POST' && $uri === '/api/notes/add' => addNotes($pdo, $jwtSecret),
    $method === 'GET' && $uri === '/api/notes' => getAllNotes($pdo, $jwtSecret),
    $method === 'GET' && $uri === '/api/notes/search' => searchNote($pdo, $jwtSecret),

    $method === 'PUT' && preg_match('#^/api/notes/edit/(\d+)$#', $uri, $matches) === 1
        => editNotes($pdo, $jwtSecret, (int) $matches[1]),

    $method === 'PUT' && preg_match('#^/api/notes/pin/(\d+)$#', $uri, $matches) === 1
        => updateIsPinned($pdo, $jwtSecret, (int) $matches[1]),

    $method === 'DELETE' && preg_match('#^/api/notes/delete/(\d+)$#', $uri, $matches) === 1
        => deleteNotes($pdo, $jwtSecret, (int) $matches[1]),

    default => sendJson(['error' => true, 'message' => 'Route not found'], 404),
};
