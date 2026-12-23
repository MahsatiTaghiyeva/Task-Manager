<?php
require_once __DIR__ . '/../includes/bootstrap.php';
try {
    $filters = [
        'status'=>trim($_GET['status'] ?? ''), 'category'=>trim($_GET['category'] ?? ''),
        'priority'=>trim($_GET['priority'] ?? ''), 'search'=>trim($_GET['search'] ?? ''),
        'date_from'=>trim($_GET['date_from'] ?? ''), 'date_to'=>trim($_GET['date_to'] ?? ''),
        'sort'=>trim($_GET['sort'] ?? 'created_desc'), 'archived'=>($_GET['archived'] ?? '0') === '1' ? '1' : '0'
    ];
    $tasks = (new Task(db()))->exportRows($filters);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="taskflow-export-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['ID','Title','Description','Due date','Priority','Status','Category','Tags','Created at','Archived'], ',', '"', '');
    foreach ($tasks as $t) {
        fputcsv($out, [$t['id'],$t['title'],$t['description'],$t['due_date'],$t['priority'],$t['status'],$t['category'],
            implode(', ', array_column($t['tags'], 'name')),$t['created_at'],$t['is_archived'] ? 'Yes' : 'No'], ',', '"', '');
    }
    fclose($out);
} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo 'Unable to export tasks.';
}
