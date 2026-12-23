<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/task-validation.php';
requirePost();
requireCsrf();
handleApi(function (): void {
    $data = requestData();
    $id = positiveInt($data['task_id'] ?? null, 'task');
    $repo = new Task(db());
    if (!$repo->find($id)) jsonResponse(['success'=>false,'message'=>'Task not found.'],404);
    $task = validateTaskData($data, db());
    $repo->save($task, $id);
    jsonResponse(['success'=>true,'message'=>'Task updated successfully.']);
});
