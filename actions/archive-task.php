<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requirePost();
requireCsrf();
handleApi(function (): void {
    $data = requestData();
    $id = positiveInt($data['task_id'] ?? null, 'task');
    $archived = filter_var($data['archived'] ?? false, FILTER_VALIDATE_BOOLEAN);
    if (!(new Task(db()))->archive($id, $archived)) jsonResponse(['success'=>false,'message'=>'Task not found.'],404);
    jsonResponse(['success'=>true,'message'=>$archived ? 'Task archived.' : 'Task restored.']);
});
