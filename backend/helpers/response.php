<?php

declare(strict_types=1);

function sendJson(mixed $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function getJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function formatUser(array $row): array
{
    return [
        '_id' => (string) $row['id'],
        'name' => $row['name'],
        'email' => $row['email'],
        'createdOn' => $row['created_on'],
    ];
}

function formatNote(array $row): array
{
    $tags = $row['tags'] ?? '[]';
    if (is_string($tags)) {
        $tags = json_decode($tags, true) ?: [];
    }

    return [
        '_id' => (string) $row['id'],
        'title' => $row['title'],
        'content' => $row['content'],
        'tags' => $tags,
        'isPinned' => (bool) $row['is_pinned'],
        'userId' => (string) $row['user_id'],
        'createdOn' => $row['created_on'],
    ];
}
