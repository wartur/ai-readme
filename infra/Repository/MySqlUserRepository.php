<?php

namespace App\Infrastructure\Repository;

use App\Domain\Entity\User;
use App\Domain\Repository\UserRepositoryInterface;
use PDO;

class MySqlUserRepository implements UserRepositoryInterface
{
    public function __construct(private readonly PDO $pdo) {}

    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, email, created_at FROM users ORDER BY id');

        return array_map(
            fn(array $row) => new User($row['id'], $row['name'], $row['email'], $row['created_at']),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }
}
