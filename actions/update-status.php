<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requirePost();
requireCsrf();
handleApi(function (): void {
    $data = requestData();
    $id = positiveInt($data['task_id'] ?? null, 'task');
    $status = positiveInt($data['status_id'] ?? null, 'status');
    if (!validLookup(db(), 'statuses', $status)) throw new InvalidArgumentException('Invalid status.');
    if (!(new Task(db()))->updateStatus($id, $status)) jsonResponse(['success'=>false,'message'=>'Task not found.'],404);
    jsonResponse(['success'=>true,'message'=>'Task status updated.']);
});
