<?php
require_once __DIR__ . '/../includes/bootstrap.php';
handleApi(function (): void {
    $filters = [
        'status' => trim($_GET['status'] ?? ''),
        'category' => trim($_GET['category'] ?? ''),
        'priority' => trim($_GET['priority'] ?? ''),
        'search' => trim($_GET['search'] ?? ''),
        'date_from' => trim($_GET['date_from'] ?? ''),
        'date_to' => trim($_GET['date_to'] ?? ''),
        'sort' => trim($_GET['sort'] ?? 'created_desc'),
        'archived' => ($_GET['archived'] ?? '0') === '1' ? '1' : '0',
    ];
    foreach (['status','category','priority'] as $key) {
        if ($filters[$key] !== '' && !ctype_digit($filters[$key])) {
            throw new InvalidArgumentException('Invalid filter value.');
        }
    }
    foreach (['date_from','date_to'] as $key) {
        if ($filters[$key] !== '') {
            $d = DateTime::createFromFormat('!Y-m-d', $filters[$key]);
            if (!$d || $d->format('Y-m-d') !== $filters[$key]) {
                throw new InvalidArgumentException('Invalid date filter.');
            }
        }
    }
    if ($filters['date_from'] && $filters['date_to'] && $filters['date_from'] > $filters['date_to']) {
        throw new InvalidArgumentException('Start date must be before end date.');
    }
    $_SESSION['last_filters'] = $filters;
    $tasks = (new Task(db()))->all($filters);
    jsonResponse(['success' => true, 'tasks' => $tasks, 'filters' => $filters]);
});
