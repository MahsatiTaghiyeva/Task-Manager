<?php
declare(strict_types=1);

final class Category
{
    public function __construct(private PDO $db) {}

    public function getAll(): array
    {
        return $this->db->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
    }
}
