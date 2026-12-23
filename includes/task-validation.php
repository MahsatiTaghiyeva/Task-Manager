<?php
require_once __DIR__ . '/bootstrap.php';

function validateTaskData(array $data, PDO $pdo): array
{
    $title = cleanText($data['title'] ?? '', 100, 'Task title', true);
    $description = cleanText($data['description'] ?? '', 1000, 'Description');
    $priority = positiveInt($data['priority_id'] ?? null, 'priority');
    $status = positiveInt($data['status_id'] ?? null, 'status');
    $category = positiveInt($data['category_id'] ?? null, 'category');
    foreach ([['priorities',$priority],['statuses',$status],['categories',$category]] as [$table,$id]) {
        if (!validLookup($pdo, $table, $id)) throw new InvalidArgumentException('One of the selected options no longer exists.');
    }
    $tags = $data['tags'] ?? [];
    if (!is_array($tags)) throw new InvalidArgumentException('Invalid tags.');
    $tagIds = [];
    foreach ($tags as $tag) {
        $id = positiveInt($tag, 'tag');
        if (!validLookup($pdo, 'tags', $id)) throw new InvalidArgumentException('One of the selected tags does not exist.');
        $tagIds[] = $id;
    }
    return ['title'=>$title,'description'=>$description,'due_date'=>validDateOrNull($data['due_date'] ?? null),
            'priority_id'=>$priority,'status_id'=>$status,'category_id'=>$category,'tags'=>array_values(array_unique($tagIds))];
}
