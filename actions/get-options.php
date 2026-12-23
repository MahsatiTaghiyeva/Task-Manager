<?php
require_once __DIR__ . '/../includes/bootstrap.php';
handleApi(function (): void {
    $_SESSION['last_seen_at'] = time();
    jsonResponse([
        'success' => true,
        'csrf_token' => $_SESSION['csrf_token'],
        'categories' => (new Category(db()))->getAll(),
        'priorities' => (new Priority(db()))->getAll(),
        'statuses' => (new Status(db()))->getAll(),
        'tags' => (new Tag(db()))->getAll(),
    ]);
});
