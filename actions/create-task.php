<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/task-validation.php';
requirePost();
requireCsrf();
handleApi(function (): void {
    $data = requestData();
    $pdo = db();
    $task = validateTaskData($data, $pdo);
    $id = (new Task($pdo))->save($task);
    jsonResponse(['success' => true, 'message' => 'Task created successfully.', 'task_id' => $id], 201);
});
