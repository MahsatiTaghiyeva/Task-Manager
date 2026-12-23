<?php
declare(strict_types=1);

final class Status
{
    public function __construct(private PDO $db) {}

    public function getAll(): array
    {
        return $this->db->query("SELECT id, name FROM statuses ORDER BY name ASC")->fetchAll();
    }
}
