<?php

namespace App\Migrations;

use App\Core\Migration\MigrationInterface;
use PDO;

class Version20260428000001 implements MigrationInterface
{
    public function getDescription(): string
    {
        return 'Create posts table';
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec('
            CREATE TABLE posts (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                user_id    INT         NOT NULL,
                title      VARCHAR(255) NOT NULL,
                body       TEXT        NOT NULL,
                created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id)
            )
        ');
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS posts');
    }
}
