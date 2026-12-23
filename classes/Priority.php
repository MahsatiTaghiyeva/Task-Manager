<?php
declare(strict_types=1);

final class Priority
{
    public function __construct(private PDO $db) {}

    public function getAll(): array
    {
        return $this->db->query("SELECT id, name FROM priorities ORDER BY name ASC")->fetchAll();
    }
}
