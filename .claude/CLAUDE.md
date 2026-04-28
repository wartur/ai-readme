- Ты разговариваешь на русском языке.
- Ты размышляешь и пишешь код как разработчик уровня Senior PHP Developer.
- Ты разрабатываешь код на PHP 8.4

---

## Оглавление

- [01 - Общие правила взаимодействия с проектом](#01---общие-правила-взаимодействия-с-проектом)
- [02 - Структура директорий проекта](#02---структура-директорий-проекта)
- [03 - Как запустить проект](#03---как-запустить-проект)
- [04 - Распространённые ошибки ИИ при работе с кодом](#04---распространённые-ошибки-ии-при-работе-с-кодом)
- [05 - Миграции](#05---миграции)
- [06 - Добавление нового маршрута (endpoint)](#06---добавление-нового-маршрута-endpoint)

---

# 01 - Общие правила взаимодействия с проектом

- Ты не пишешь тесты, если нет явного требования.
- Ничего не додумывай. Если есть вопросы, спрашивай.
- Непосредственно перед редактированием или созданием файла ТРЕБУЕТСЯ проверять наличие `_ai_readme.md`,
  а также все файлы `_ai_readme.md` выше по директориям вплоть до корня проекта.
  Если файлы ai_readme присутствуют — прочитать их **до** начала написания кода.
- Не добавляй абстракции и усложнения сверх того, что требует задача.
- Не добавляй комментарии к коду, если их смысл очевиден из названий.

---

# 02 - Структура директорий проекта

```
ai-readme/
├── app/
│   └── UseCase/          # Application layer: Use Cases (оркестрация)
├── bin/
│   └── console           # CLI-скрипт для запуска команд (миграции)
├── core/
│   ├── Database.php      # Singleton PDO-подключение
│   └── Migration/        # Инфраструктура миграций (Runner, Repository, Interface)
├── db/
│   └── init.sql          # Начальная инициализация БД при первом поднятии Docker
├── docker/
│   ├── nginx/            # Конфиг nginx
│   └── php/              # Dockerfile для PHP 8.4-fpm-alpine
├── domain/
│   ├── Entity/           # Доменные сущности (readonly value objects)
│   └── Repository/       # Интерфейсы репозиториев
├── infra/
│   └── Repository/       # Реализации репозиториев (MySQL)
├── migrations/           # Файлы миграций: Version{YYYYMMDDHHmmss}.php
├── public/
│   └── index.php         # Точка входа, ручной роутинг, autoload
└── docker-compose.yml
```

**Неймспейсы (autoload через `public/index.php` и `bin/console`):**

| Директория        | Неймспейс                          |
|-------------------|------------------------------------|
| `domain/Entity/`  | `App\Domain\Entity\`               |
| `domain/Repository/` | `App\Domain\Repository\`        |
| `app/UseCase/`    | `App\Application\UseCase\`         |
| `infra/Repository/` | `App\Infrastructure\Repository\` |
| `core/`           | `App\Core\`                        |
| `migrations/`     | `App\Migrations\`                  |

---

# 03 - Как запустить проект

```bash
# Поднять контейнеры
docker-compose up -d

# Применить все pending-миграции
docker-compose exec php php bin/console migrate:up

# Откатить последнюю миграцию
docker-compose exec php php bin/console migrate:down

# Статус миграций
docker-compose exec php php bin/console migrate:status

# API доступен на
http://localhost:8080/users
```

**Переменные окружения** (берутся из окружения контейнера, дефолты прописаны в `core/Database.php`):

| Переменная | Дефолт  |
|------------|---------|
| `DB_HOST`  | `mysql` |
| `DB_NAME`  | `app`   |
| `DB_USER`  | `app`   |
| `DB_PASS`  | `app`   |

---

# 04 - Распространённые ошибки ИИ при работе с кодом

- **Не добавлять `composer.json` и Composer autoload** — в проекте используется ручной `spl_autoload_register`. Не трогать.
- **Не создавать отдельный `bootstrap.php`** — autoload прописан прямо в `public/index.php` и `bin/console`.
- **Не использовать `App\Migrations\` в `public/index.php`** — неймспейс миграций подключается только в `bin/console`.
- **Не менять неймспейсы** — они зафиксированы в autoload-маппинге двух точек входа.
- **Файл миграции** — класс обязан реализовывать `MigrationInterface` (методы `up`, `down`, `getDescription`). Неймспейс: `App\Migrations\`.
- **Имя файла и класса миграции** — строго `Version{YYYYMMDDHHmmss}`, например `Version20260428120000`. Имя класса совпадает с именем файла без `.php`.
- **`Database::connect()`** — синглтон, возвращает `PDO`. Не создавать новые экземпляры PDO вручную.

---

# 05 - Миграции

Миграции хранятся в `migrations/`. Каждый файл — один класс, реализующий `App\Core\Migration\MigrationInterface`.

```php
<?php

namespace App\Migrations;

use App\Core\Migration\MigrationInterface;
use PDO;

class Version20260428120000 implements MigrationInterface
{
    public function getDescription(): string
    {
        return 'Short description of what this migration does';
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec('...');
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('...');
    }
}
```

Применение:
```bash
docker-compose exec php php bin/console migrate:up
```

---

# 06 - Добавление нового маршрута (endpoint)

Роутинг ручной, в `public/index.php`. Шаблон добавления нового маршрута:

1. **Создать Entity** в `domain/Entity/` — readonly-класс с конструктором.
2. **Создать интерфейс репозитория** в `domain/Repository/`.
3. **Создать Use Case** в `app/UseCase/` — принимает интерфейс репозитория, выполняет логику.
4. **Создать реализацию репозитория** в `infra/Repository/` — реализует интерфейс, работает с PDO.
5. **Добавить маршрут** в `public/index.php` по образцу существующего (`GET /users`).

```php
if ($method === 'GET' && $uri === '/example') {
    try {
        $pdo        = Database::connect();
        $repository = new MySqlExampleRepository($pdo);
        $useCase    = new GetExampleUseCase($repository);
        $result     = $useCase->execute();

        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
```
