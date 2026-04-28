<?php

namespace App\Core\Migration;

use PDO;
use Throwable;

class MigrationRunner
{
    /** @var array<string, MigrationInterface> */
    private array $migrations = [];

    public function __construct(
        private readonly PDO                 $pdo,
        private readonly MigrationRepository $repository,
        private readonly string              $migrationsDir,
    ) {}

    public function load(): void
    {
        $files = \glob("{$this->migrationsDir}/Version*.php") ?: [];
        \sort($files);

        foreach ($files as $file) {
            require_once $file;
            $version = \basename($file, '.php');
            $class   = "App\\Migrations\\{$version}";
            $this->migrations[$version] = new $class();
        }
    }

    public function up(): void
    {
        $applied = $this->repository->getApplied();
        $pending = \array_diff_key($this->migrations, \array_flip($applied));

        if (empty($pending)) {
            echo "  Nothing to migrate.\n";
            return;
        }

        foreach ($pending as $version => $migration) {
            echo "  ++ {$version}  {$migration->getDescription()} ... ";
            try {
                $migration->up($this->pdo);
                $this->repository->markApplied($version);
                echo "done\n";
            } catch (Throwable $e) {
                echo "FAILED\n  Error: {$e->getMessage()}\n";
                break;
            }
        }
    }

    public function down(int $steps = 1): void
    {
        $applied = \array_reverse($this->repository->getApplied());

        if (empty($applied)) {
            echo "  Nothing to revert.\n";
            return;
        }

        foreach (\array_slice($applied, 0, $steps) as $version) {
            if (!isset($this->migrations[$version])) {
                echo "  !! {$version} — migration file not found, skipping\n";
                continue;
            }

            $migration = $this->migrations[$version];
            echo "  -- {$version}  {$migration->getDescription()} ... ";
            try {
                $migration->down($this->pdo);
                $this->repository->markReverted($version);
                echo "done\n";
            } catch (Throwable $e) {
                echo "FAILED\n  Error: {$e->getMessage()}\n";
                break;
            }
        }
    }

    public function status(): void
    {
        $applied = $this->repository->getApplied();

        $col1 = 45;
        $col2 = 38;
        echo \str_pad('Version', $col1) . \str_pad('Description', $col2) . "Status\n";
        echo \str_repeat('-', $col1 + $col2 + 12) . "\n";

        foreach ($this->migrations as $version => $migration) {
            $status = \in_array($version, $applied, true) ? '[v] applied' : '[ ] pending';
            echo \str_pad($version, $col1) . \str_pad($migration->getDescription(), $col2) . $status . "\n";
        }

        if (empty($this->migrations)) {
            echo "  No migration files found.\n";
        }
    }
}
