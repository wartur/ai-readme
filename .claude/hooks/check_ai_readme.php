<?php

$raw = file_get_contents('php://stdin');
$data = json_decode($raw, true);
$fp = $data['tool_input']['file_path'] ?? '';

require __DIR__ . '/_config.php';

if (!$fp) {
    exit(0);
}

// Нормализуем Windows-путь в Docker-путь
$fp = str_replace('\\', '/', $fp);
$normalizedWindowsRoot = str_replace('\\', '/', ENV_WINDOWS_ROOT);
if (str_starts_with($fp, $normalizedWindowsRoot)) {
    $fp = ENV_DOCKER_ROOT . substr($fp, strlen($normalizedWindowsRoot));
}

// Сканируем все директории от корня проекта до директории файла
$candidates = [];
$dockerRoot = rtrim(ENV_DOCKER_ROOT, '/');
$current = dirname($fp);
while (strlen($current) >= strlen($dockerRoot)) {
    $candidates[] = "{$current}/_ai_readme.md";
    if ($current === $dockerRoot) {
        break;
    }
    $current = dirname($current);
}
$candidates = array_reverse($candidates);

$found = [];
foreach ($candidates as $path) {
    if (is_file($path)) {
        $windowsPath = str_replace('/', '\\', str_replace(ENV_DOCKER_ROOT, ENV_WINDOWS_ROOT, $path));
        $found[] = $windowsPath;
    }
}

// Проверяем _ai_readme_hard.md только в текущей директории файла
$hardReadmePath = dirname($fp) . '/_ai_readme_hard.md';
$hardReadmeContent = null;
if (is_file($hardReadmePath)) {
    $hardReadmeContent = file_get_contents($hardReadmePath);
}

if ($found || $hardReadmeContent !== null) {
    $message = '';

    if ($found) {
        $list = implode("\n-", $found);
        $message .= "ВНИМАНИЕ ВНИМАНИЕ ВНИМАНИЕ!!! Проверь что ты ПРОЧИТАЛ _ai_readme. ЭТО ОБЯЗАТЕЛЬНО. ВОТ СПИСОК ФАЙЛОВ:\n- {$list}";
    }

    if ($hardReadmeContent !== null) {
        if ($message !== '') {
            $message .= "\n\n";
        }
        $message .= $hardReadmeContent;
    }

    echo json_encode([
        'hookSpecificOutput' => [
            'hookEventName' => 'PostToolUse',
            'additionalContext' => $message,
        ],
    ], JSON_UNESCAPED_UNICODE);
}
