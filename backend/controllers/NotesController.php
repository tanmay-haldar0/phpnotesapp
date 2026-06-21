<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/helpers/response.php';
require_once dirname(__DIR__) . '/helpers/auth.php';

function addNotes(PDO $pdo, string $jwtSecret): void
{
    $body = getJsonBody();
    $userId = getAuthenticatedUserId($jwtSecret);

    if (empty($body['title']) || empty($body['content'])) {
        sendJson(['message' => 'Please fill in all fields.'], 400);
    }

    $tags = json_encode($body['tags'] ?? []);

    $stmt = $pdo->prepare(
        'INSERT INTO notes (title, content, tags, user_id) VALUES (:title, :content, :tags, :user_id)'
    );
    $stmt->execute([
        'title' => $body['title'],
        'content' => $body['content'],
        'tags' => $tags,
        'user_id' => $userId,
    ]);

    $noteId = (int) $pdo->lastInsertId();
    $noteStmt = $pdo->prepare('SELECT * FROM notes WHERE id = :id LIMIT 1');
    $noteStmt->execute(['id' => $noteId]);
    $note = $noteStmt->fetch();

    sendJson([
        'error' => false,
        'message' => 'Notes added successfully.',
        'data' => formatNote($note),
    ]);
}

function editNotes(PDO $pdo, string $jwtSecret, int $noteId): void
{
    $body = getJsonBody();
    $userId = getAuthenticatedUserId($jwtSecret);

    if (empty($body['title']) && empty($body['content']) && !isset($body['tags'])) {
        sendJson(['message' => 'No changes detected.'], 400);
    }

    $stmt = $pdo->prepare('SELECT * FROM notes WHERE id = :id AND user_id = :user_id LIMIT 1');
    $stmt->execute(['id' => $noteId, 'user_id' => $userId]);
    $existing = $stmt->fetch();

    if (!$existing) {
        sendJson(['message' => 'Note not found.'], 400);
    }

    $title = $body['title'] ?? $existing['title'];
    $content = $body['content'] ?? $existing['content'];
    $tags = isset($body['tags']) ? json_encode($body['tags']) : $existing['tags'];
    $isPinned = isset($body['isPinned']) ? (int) $body['isPinned'] : (int) $existing['is_pinned'];

    $updateStmt = $pdo->prepare(
        'UPDATE notes SET title = :title, content = :content, tags = :tags, is_pinned = :is_pinned WHERE id = :id AND user_id = :user_id'
    );
    $updateStmt->execute([
        'title' => $title,
        'content' => $content,
        'tags' => $tags,
        'is_pinned' => $isPinned,
        'id' => $noteId,
        'user_id' => $userId,
    ]);

    $noteStmt = $pdo->prepare('SELECT * FROM notes WHERE id = :id LIMIT 1');
    $noteStmt->execute(['id' => $noteId]);
    $note = $noteStmt->fetch();

    sendJson([
        'error' => false,
        'message' => 'Notes updated successfully.',
        'data' => formatNote($note),
    ]);
}

function getAllNotes(PDO $pdo, string $jwtSecret): void
{
    $userId = getAuthenticatedUserId($jwtSecret);

    $stmt = $pdo->prepare('SELECT * FROM notes WHERE user_id = :user_id ORDER BY is_pinned DESC, created_on DESC');
    $stmt->execute(['user_id' => $userId]);
    $rows = $stmt->fetchAll();

    $notes = array_map('formatNote', $rows);

    sendJson([
        'error' => false,
        'message' => 'Notes retrieved successfully.',
        'notes' => $notes,
    ]);
}

function deleteNotes(PDO $pdo, string $jwtSecret, int $noteId): void
{
    $userId = getAuthenticatedUserId($jwtSecret);

    $stmt = $pdo->prepare('SELECT id FROM notes WHERE id = :id AND user_id = :user_id LIMIT 1');
    $stmt->execute(['id' => $noteId, 'user_id' => $userId]);
    $note = $stmt->fetch();

    if (!$note) {
        sendJson(['message' => 'Note not found.'], 404);
    }

    $deleteStmt = $pdo->prepare('DELETE FROM notes WHERE id = :id AND user_id = :user_id');
    $deleteStmt->execute(['id' => $noteId, 'user_id' => $userId]);

    sendJson(['error' => false, 'message' => 'Note deleted successfully.']);
}

function updateIsPinned(PDO $pdo, string $jwtSecret, int $noteId): void
{
    $body = getJsonBody();
    $userId = getAuthenticatedUserId($jwtSecret);

    $stmt = $pdo->prepare('SELECT * FROM notes WHERE id = :id AND user_id = :user_id LIMIT 1');
    $stmt->execute(['id' => $noteId, 'user_id' => $userId]);
    $existing = $stmt->fetch();

    if (!$existing) {
        sendJson(['message' => 'Note not found.'], 400);
    }

    $isPinned = isset($body['isPinned']) ? (int) $body['isPinned'] : (int) $existing['is_pinned'];

    $updateStmt = $pdo->prepare(
        'UPDATE notes SET is_pinned = :is_pinned WHERE id = :id AND user_id = :user_id'
    );
    $updateStmt->execute([
        'is_pinned' => $isPinned,
        'id' => $noteId,
        'user_id' => $userId,
    ]);

    $noteStmt = $pdo->prepare('SELECT * FROM notes WHERE id = :id LIMIT 1');
    $noteStmt->execute(['id' => $noteId]);
    $note = $noteStmt->fetch();

    sendJson([
        'error' => false,
        'message' => 'Notes updated successfully.',
        'data' => formatNote($note),
    ]);
}

function searchNote(PDO $pdo, string $jwtSecret): void
{
    $userId = getAuthenticatedUserId($jwtSecret);
    $query = $_GET['query'] ?? '';

    if ($query === '') {
        sendJson(['error' => true, 'message' => 'Query is required.'], 400);
    }

    $searchTerm = '%' . $query . '%';

    $stmt = $pdo->prepare(
        'SELECT * FROM notes
         WHERE user_id = :user_id
         AND (
            title LIKE :query
            OR content LIKE :query
            OR tags LIKE :query
         )
         ORDER BY is_pinned DESC, created_on DESC'
    );
    $stmt->execute([
        'user_id' => $userId,
        'query' => $searchTerm,
    ]);
    $rows = $stmt->fetchAll();

    $notes = array_map('formatNote', $rows);

    sendJson([
        'error' => false,
        'message' => 'Notes found.',
        'notes' => $notes,
    ]);
}
