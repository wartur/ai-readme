<?php

namespace App\Core\Migration;

use PDO;

interface MigrationInterface
{
    public function up(PDO $pdo): void;
    public function down(PDO $pdo): void;
    public function getDescription(): string;
}
