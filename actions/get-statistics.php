<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

handleApi(function (): void {
    $filters = [
        'status' => $_GET['status'] ?? '',
        'category' => $_GET['category'] ?? '',
        'priority' => $_GET['priority'] ?? '',
        'search' => $_GET['search'] ?? '',
        'date_from' => $_GET['date_from'] ?? '',
        'date_to' => $_GET['date_to'] ?? '',
        'archived' => $_GET['archived'] ?? '0'
    ];

    $statistics = (new Task(db()))->statistics($filters);

    jsonResponse(
        ['success' => true] + $statistics
    );
});