<?php

namespace App\Core\Migration;

use PDO;

class MigrationRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function ensureTable(): void
    {
        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS migration_versions (
                version    VARCHAR(255) NOT NULL PRIMARY KEY,
                applied_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
            )
        ');
    }

    /** @return string[] */
    public function getApplied(): array
    {
        return $this->pdo
            ->query('SELECT version FROM migration_versions ORDER BY version ASC')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function markApplied(string $version): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO migration_versions (version) VALUES (?)');
        $stmt->execute([$version]);
    }

    public function markReverted(string $version): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM migration_versions WHERE version = ?');
        $stmt->execute([$version]);
    }
}
