<?php

namespace App\Migrations;

use App\Core\Migration\MigrationInterface;
use PDO;

class Version20260428000002 implements MigrationInterface
{
    public function getDescription(): string
    {
        return 'Add bio column to users';
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec("ALTER TABLE users ADD COLUMN bio TEXT NULL AFTER email");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("ALTER TABLE users DROP COLUMN bio");
    }
}
