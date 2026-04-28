<?php

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $map = [
        'App\\Domain\\Entity\\'          => __DIR__ . '/../domain/Entity/',
        'App\\Domain\\Repository\\'      => __DIR__ . '/../domain/Repository/',
        'App\\Application\\UseCase\\'    => __DIR__ . '/../app/UseCase/',
        'App\\Infrastructure\\Repository\\' => __DIR__ . '/../infra/Repository/',
        'App\\Core\\'                    => __DIR__ . '/../core/',
    ];

    foreach ($map as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir . substr($class, strlen($prefix)) . '.php';
            if (file_exists($file)) {
                require $file;
            }
            return;
        }
    }
});

use App\Application\UseCase\GetUsersUseCase;
use App\Core\Database;
use App\Infrastructure\Repository\MySqlUserRepository;

header('Content-Type: application/json; charset=utf-8');

$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && $uri === '/users') {
    try {
        $pdo        = Database::connect();
        $repository = new MySqlUserRepository($pdo);
        $useCase    = new GetUsersUseCase($repository);
        $users      = $useCase->execute();

        echo json_encode(
            array_map(fn($u) => [
                'id'         => $u->id,
                'name'       => $u->name,
                'email'      => $u->email,
                'created_at' => $u->createdAt,
            ], $users),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        );
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Route not found', 'available' => ['GET /users']]);
}
