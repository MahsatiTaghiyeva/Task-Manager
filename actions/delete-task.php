<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requirePost();
requireCsrf();
handleApi(function (): void {
    $data = requestData();
    $id = positiveInt($data['task_id'] ?? null, 'task');
    if (!(new Task(db()))->delete($id)) jsonResponse(['success'=>false,'message'=>'Task not found.'],404);
    jsonResponse(['success'=>true,'message'=>'Task permanently deleted.']);
});
