<?php
declare(strict_types=1);

final class Tag
{
    public function __construct(private PDO $db) {}

    public function getAll(): array
    {
        return $this->db->query("SELECT id, name FROM tags ORDER BY name ASC")->fetchAll();
    }
}
